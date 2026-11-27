<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Reporte de ventas de un mes (en hora de Perú).
 *
 * - Venta = pedido pagado, preparando, enviado o entregado (igual que "Más vendidos").
 *   Los pendientes de pago y los cancelados se muestran aparte.
 * - Ganancia aproximada = lo cobrado por productos (ya con descuentos)
 *   − el costo de los productos (campo "Tu costo" del panel)
 *   − los envíos gratis que asumiste (pedidos con envío gratis × costo de envío de la tienda).
 *   Si a algún producto vendido le falta el costo, se avisa y la ganancia solo cuenta los que sí lo tienen.
 */
class SalesReport
{
    public const TZ = LocalTime::TZ;

    public const PAID = BestSellers::PAID_STATUSES;

    /** Meses que se pueden elegir: desde el primer pedido hasta el mes actual (máx. 36) */
    public static function months(): array
    {
        $now = CarbonImmutable::now(self::TZ)->startOfMonth();
        $first = Order::min('created_at');
        $from = $first ? CarbonImmutable::parse($first, 'UTC')->setTimezone(self::TZ)->startOfMonth() : $now;
        $from = $from->max($now->subMonths(35));

        $out = [];
        for ($m = $now; $m >= $from; $m = $m->subMonth()) {
            $out[$m->format('Y-m')] = static::monthName($m);
        }

        return $out;
    }

    public static function monthName(CarbonImmutable $m): string
    {
        return ucfirst($m->locale('es')->translatedFormat('F Y'));
    }

    /** Inicio del mes (hora de Perú) a partir de "2026-11" */
    public static function parseMonth(?string $ym): CarbonImmutable
    {
        $m = $ym && preg_match('/^\d{4}-\d{2}$/', $ym)
            ? CarbonImmutable::createFromFormat('Y-m-d H:i:s', "$ym-01 00:00:00", self::TZ)
            : CarbonImmutable::now(self::TZ);

        return $m->startOfMonth();
    }

    /** Pedidos creados en el mes (las fechas se guardan en UTC) */
    private static function ordersOf(CarbonImmutable $month): Collection
    {
        return Order::with('items')
            ->where('created_at', '>=', $month->utc())
            ->where('created_at', '<', $month->addMonth()->utc())
            ->orderBy('created_at')
            ->get();
    }

    public static function build(CarbonImmutable $month): array
    {
        $month = $month->setTimezone(self::TZ)->startOfMonth();
        $all = static::ordersOf($month);
        $paid = $all->whereIn('status', self::PAID)->values();

        // Costo actual de cada tamaño: se usa si el pedido es anterior al campo "costo" (no tiene unit_cost)
        $variantIds = $paid->flatMap(fn (Order $o) => $o->items->flatMap(fn (OrderItem $i) => $i->variantIds()))->unique()->values();
        $variants = ProductVariant::with('product.category')->whereIn('id', $variantIds)->get()->keyBy('id');
        $currentCosts = $variants->filter(fn ($v) => $v->cost !== null)->map(fn ($v) => $v->cost)->all();

        $shippingCost = (float) (collect(config('tienda.envio.zonas'))->first()['costo'] ?? 0);

        $summary = static::summarize($paid, $currentCosts, $shippingCost);
        $prev = static::summarize(
            static::ordersOf($month->subMonth())->whereIn('status', self::PAID)->values(),
            $currentCosts, $shippingCost, withItems: false,
        );

        $pending = $all->where('status', 'pendiente');
        $cancelled = $all->where('status', 'cancelado');

        return [
            'month' => $month->format('Y-m'),
            'label' => static::monthName($month),
            'is_current' => $month->isSameMonth(CarbonImmutable::now(self::TZ)),
            'kpis' => $summary + [
                'prev_sales' => $prev['sales'],
                'prev_orders' => $prev['orders'],
                'sales_change' => $prev['sales'] > 0 ? round(($summary['sales'] - $prev['sales']) * 100 / $prev['sales'], 1) : null,
                'orders_change' => $prev['orders'] > 0 ? round(($summary['orders'] - $prev['orders']) * 100 / $prev['orders'], 1) : null,
                'prev_label' => static::monthName($month->subMonth()),
            ],
            'daily' => static::daily($month, $paid),
            'trend' => static::trend($month, $currentCosts, $shippingCost),
            'products' => static::products($paid, $variants, $currentCosts),
            'by_type' => static::byType($paid),
            'by_payment' => static::groupOrders($paid, fn (Order $o) => config("tienda.metodos_pago.{$o->payment_method}", $o->payment_method)),
            'by_place' => static::groupOrders($paid, fn (Order $o) => $o->department ?: 'Sin dato')->take(10)->values(),
            'coupons' => $paid->whereNotNull('coupon_code')->groupBy('coupon_code')
                ->map(fn ($g, $code) => ['code' => $code, 'uses' => $g->count(), 'discount' => round($g->sum('discount'), 2), 'sales' => round($g->sum('total'), 2)])
                ->sortByDesc('uses')->values(),
            'pending' => ['count' => $pending->count(), 'amount' => round($pending->sum('total'), 2)],
            'cancelled' => ['count' => $cancelled->count(), 'amount' => round($cancelled->sum('total'), 2)],
            'orders' => $paid,
            'shipping_cost' => $shippingCost,
            'current_costs' => $currentCosts,
        ];
    }

    /**
     * Totales de un grupo de pedidos pagados.
     *
     * @param  array<int, float>  $currentCosts
     */
    private static function summarize(Collection $paid, array $currentCosts, float $shippingCost, bool $withItems = true): array
    {
        $sales = round($paid->sum('total'), 2);
        $orders = $paid->count();
        $out = ['sales' => $sales, 'orders' => $orders];
        if (! $withItems) {
            return $out;
        }

        $productsGross = $paid->sum('subtotal');
        $discount = $paid->sum('discount');
        $shippingCharged = $paid->sum('shipping');
        $freeShipping = $paid->where('shipping', '<=', 0)->count();

        $units = 0;
        $cost = 0.0;
        $revenueWithCost = 0.0;
        $revenueWithoutCost = 0.0;
        foreach ($paid as $o) {
            // El descuento del cupón se reparte entre los productos según su precio
            $factor = $o->subtotal > 0 ? max(0, ($o->subtotal - $o->discount) / $o->subtotal) : 1;
            foreach ($o->items as $i) {
                $units += $i->quantity * max(1, count($i->variantIds()));
                $unitCost = static::itemCost($i, $currentCosts);
                $net = $i->total * $factor;
                if ($unitCost === null) {
                    $revenueWithoutCost += $net;
                } else {
                    $cost += $unitCost * $i->quantity;
                    $revenueWithCost += $net;
                }
            }
        }

        $assumedShipping = $freeShipping * $shippingCost;
        $netProducts = $productsGross - $discount;
        // Sin ningún costo registrado no se puede calcular (null = "—" en el reporte)
        $profit = $revenueWithCost > 0 || $revenueWithoutCost <= 0
            ? round($revenueWithCost - $cost - $assumedShipping, 2)
            : null;

        return $out + [
            'products_gross' => round($productsGross, 2),
            'discount' => round($discount, 2),
            'net_products' => round($netProducts, 2),
            'shipping_charged' => round($shippingCharged, 2),
            'free_shipping_orders' => $freeShipping,
            'assumed_shipping' => round($assumedShipping, 2),
            'units' => $units,
            'avg_ticket' => $orders ? round($sales / $orders, 2) : 0,
            'cost' => round($cost, 2),
            'profit' => $profit,
            'margin' => $profit !== null && $revenueWithCost > 0 ? round($profit * 100 / $revenueWithCost, 1) : null,
            // Qué parte de lo vendido tiene costo registrado (100 = ganancia completa)
            'cost_coverage' => $netProducts > 0 ? round($revenueWithCost * 100 / ($revenueWithCost + $revenueWithoutCost), 0) : 100,
        ];
    }

    /** Costo de una unidad del ítem: el guardado al vender o, si no hay, el costo actual */
    private static function itemCost(OrderItem $i, array $currentCosts): ?float
    {
        return $i->unit_cost ?? OrderItem::costFor($i->variantIds(), $currentCosts);
    }

    /**
     * Costo y ganancia aproximada de un pedido (para el Excel).
     * Null si a algún producto le falta el costo.
     *
     * @return array{cost: ?float, profit: ?float}
     */
    public static function orderProfit(Order $o, array $currentCosts, float $shippingCost): array
    {
        $cost = 0.0;
        foreach ($o->items as $i) {
            $unit = static::itemCost($i, $currentCosts);
            if ($unit === null) {
                return ['cost' => null, 'profit' => null];
            }
            $cost += $unit * $i->quantity;
        }
        $assumed = $o->shipping <= 0 ? $shippingCost : 0;

        return ['cost' => round($cost, 2), 'profit' => round($o->subtotal - $o->discount - $cost - $assumed, 2)];
    }

    /** Ventas por día del mes (hora de Perú) */
    private static function daily(CarbonImmutable $month, Collection $paid): array
    {
        $days = [];
        for ($d = 1; $d <= $month->daysInMonth; $d++) {
            $days[$d] = ['day' => $d, 'sales' => 0.0, 'orders' => 0];
        }
        foreach ($paid as $o) {
            $d = (int) CarbonImmutable::parse($o->created_at)->setTimezone(self::TZ)->format('j');
            $days[$d]['sales'] = round($days[$d]['sales'] + $o->total, 2);
            $days[$d]['orders']++;
        }

        return array_values($days);
    }

    /** Últimos 12 meses (hasta el mes elegido) */
    private static function trend(CarbonImmutable $month, array $currentCosts, float $shippingCost): array
    {
        $from = $month->subMonths(11);
        $orders = Order::with('items')->whereIn('status', self::PAID)
            ->where('created_at', '>=', $from->utc())
            ->where('created_at', '<', $month->addMonth()->utc())
            ->get()
            ->groupBy(fn (Order $o) => CarbonImmutable::parse($o->created_at)->setTimezone(self::TZ)->format('Y-m'));

        $out = [];
        for ($m = $from; $m <= $month; $m = $m->addMonth()) {
            $s = static::summarize($orders->get($m->format('Y-m'), collect()), $currentCosts, $shippingCost);
            $out[] = [
                'month' => $m->format('Y-m'),
                'label' => ucfirst($m->locale('es')->translatedFormat('M y')),
                'sales' => $s['sales'],
                'orders' => $s['orders'],
                'profit' => $s['profit'],
            ];
        }

        return $out;
    }

    /**
     * Productos vendidos (por tamaño). Los decants de un combo cuentan por separado,
     * y el precio del combo se reparte entre ellos según su precio normal.
     */
    private static function products(Collection $paid, Collection $variants, array $currentCosts): Collection
    {
        $rows = [];
        foreach ($paid as $o) {
            foreach ($o->items as $i) {
                $ids = $i->variantIds();
                if (! $ids) {
                    continue;
                }
                $weights = array_map(fn ($id) => (float) ($variants->get($id)?->price ?: 1), $ids);
                $totalWeight = array_sum($weights) ?: count($ids);
                $storedCost = $i->unit_cost !== null && count($ids) === 1 ? $i->unit_cost : null;

                foreach ($ids as $k => $id) {
                    $v = $variants->get($id);
                    $row = $rows[$id] ?? [
                        'variant_id' => $id,
                        'name' => $v ? trim($v->product->brand.' '.$v->product->name) : $i->name,
                        'type' => $v?->product->category?->type === 'decant' ? 'Decant' : 'Frasco',
                        'size' => $v ? $v->size_ml.' ml' : '',
                        'units' => 0, 'in_combo' => 0, 'sales' => 0.0, 'cost' => 0.0, 'missing_cost' => false,
                    ];
                    $row['units'] += $i->quantity;
                    if ($i->type !== 'product') {
                        $row['in_combo'] += $i->quantity;
                    }
                    $row['sales'] += $i->total * $weights[$k] / $totalWeight;
                    $unitCost = $storedCost ?? ($currentCosts[$id] ?? null);
                    if ($unitCost === null) {
                        $row['missing_cost'] = true;
                    } else {
                        $row['cost'] += $unitCost * $i->quantity;
                    }
                    $rows[$id] = $row;
                }
            }
        }

        return collect($rows)->map(fn ($r) => [
            ...$r,
            'sales' => round($r['sales'], 2),
            'cost' => round($r['cost'], 2),
            'profit' => $r['missing_cost'] ? null : round($r['sales'] - $r['cost'], 2),
        ])->sort(fn ($a, $b) => [$b['units'], $b['sales']] <=> [$a['units'], $a['sales']])->values();
    }

    /** Frascos, decants sueltos y combos */
    private static function byType(Collection $paid): array
    {
        $types = [
            'frasco' => ['label' => 'Frascos', 'sales' => 0.0, 'units' => 0],
            'decant' => ['label' => 'Decants sueltos', 'sales' => 0.0, 'units' => 0],
            'combo' => ['label' => 'Combos', 'sales' => 0.0, 'units' => 0],
        ];
        $variantTypes = ProductVariant::with('product.category')
            ->whereIn('id', $paid->flatMap(fn ($o) => $o->items->where('type', 'product')->pluck('product_variant_id'))->filter()->unique())
            ->get()->mapWithKeys(fn ($v) => [$v->id => $v->product->category?->type]);

        foreach ($paid as $o) {
            foreach ($o->items as $i) {
                $key = $i->type === 'product'
                    ? (($variantTypes[$i->product_variant_id] ?? 'perfume') === 'decant' ? 'decant' : 'frasco')
                    : 'combo';
                $types[$key]['sales'] += $i->total;
                $types[$key]['units'] += $i->quantity;
            }
        }
        $total = array_sum(array_column($types, 'sales')) ?: 1;

        return array_values(array_map(fn ($t) => [...$t, 'sales' => round($t['sales'], 2), 'share' => round($t['sales'] * 100 / $total)], $types));
    }

    private static function groupOrders(Collection $paid, callable $key): Collection
    {
        $total = $paid->sum('total') ?: 1;

        return $paid->groupBy($key)
            ->map(fn ($g, $label) => ['label' => $label, 'orders' => $g->count(), 'sales' => round($g->sum('total'), 2), 'share' => round($g->sum('total') * 100 / $total)])
            ->sortByDesc('sales')->values();
    }
}
