<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Más vendidos" automáticos, calculados con las ventas reales.
 *
 * - Cuentan los pedidos pagados (pagado, preparando, enviado o entregado) de los últimos 90 días.
 *   Los pendientes de pago y los cancelados no cuentan.
 * - Un decant vendido dentro de un combo suma igual que uno vendido suelto.
 * - Llevan la etiqueta "Más vendido" los 8 frascos y los 8 decants con más unidades (si vendieron al menos 1).
 * - Se recalcula cada vez que un pedido cambia de estado, y una vez al día al visitar el inicio
 *   (para que las ventas de hace más de 90 días dejen de contar).
 */
class BestSellers
{
    public const DAYS = 90;

    public const TOP_PER_TYPE = 8;

    public const PAID_STATUSES = ['pagado', 'preparando', 'enviado', 'entregado'];

    /** Unidades vendidas por producto: [product_id => unidades] */
    public static function unitsByProduct(): array
    {
        $items = OrderItem::query()
            ->whereIn('order_id', Order::select('id')->whereIn('status', self::PAID_STATUSES)
                ->where('created_at', '>=', now()->subDays(self::DAYS)))
            ->get(['type', 'product_variant_id', 'quantity', 'meta']);

        // unidades por variante (las de combo vienen en meta.selections)
        $byVariant = [];
        foreach ($items as $item) {
            $variantIds = $item->type === 'combo'
                ? array_column($item->meta['selections'] ?? [], 'variant_id')
                : [$item->product_variant_id];
            foreach (array_filter($variantIds) as $vid) {
                $byVariant[$vid] = ($byVariant[$vid] ?? 0) + (int) $item->quantity;
            }
        }

        $productOf = ProductVariant::whereIn('id', array_keys($byVariant))->pluck('product_id', 'id');
        $units = [];
        foreach ($byVariant as $vid => $qty) {
            if ($pid = $productOf[$vid] ?? null) {
                $units[$pid] = ($units[$pid] ?? 0) + $qty;
            }
        }

        return $units;
    }

    public static function refresh(): void
    {
        try {
            $units = self::unitsByProduct();

            DB::transaction(function () use ($units) {
                Product::query()->where(fn ($q) => $q->where('units_sold', '>', 0)->orWhere('is_best_seller', true))
                    ->update(['units_sold' => 0, 'is_best_seller' => false]);

                foreach ($units as $pid => $qty) {
                    Product::whereKey($pid)->update(['units_sold' => $qty]);
                }

                foreach (['perfume', 'decant'] as $type) {
                    $top = Product::query()->active()->where('units_sold', '>', 0)
                        ->whereHas('category', fn ($c) => $c->where('type', $type))
                        ->orderByDesc('units_sold')->orderBy('id')
                        ->limit(self::TOP_PER_TYPE)->pluck('id');
                    Product::whereIn('id', $top)->update(['is_best_seller' => true]);
                }
            });

            Setting::put('best_sellers_at', now()->toDateString());
        } catch (\Throwable $e) {
            // Si algo falla, la tienda sigue funcionando con la lista anterior
            Log::warning('No se pudieron recalcular los más vendidos: '.$e->getMessage());
        }
    }

    /** Recalcula si no se hizo hoy (lo llama el inicio de la tienda) */
    public static function refreshDaily(): void
    {
        if (Setting::get('best_sellers_at') !== now()->toDateString()) {
            self::refresh();
        }
    }

    /** Si el pedido entró o salió de "pagado" (o se canceló), recalcula */
    public static function orderChanged(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }
        $was = in_array($order->getOriginal('status'), self::PAID_STATUSES, true);
        $is = in_array($order->status, self::PAID_STATUSES, true);
        if ($was !== $is) {
            self::refresh();
        }
    }
}
