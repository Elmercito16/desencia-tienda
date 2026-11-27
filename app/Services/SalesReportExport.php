<?php

namespace App\Services;

use App\Models\Order;
use App\Support\XlsxWriter;
use Carbon\CarbonImmutable;

/** Excel del reporte de ventas de un mes: Resumen, Pedidos, Productos, Por día y Últimos 12 meses */
class SalesReportExport
{
    public static function make(array $r): XlsxWriter
    {
        $k = $r['kpis'];
        $tienda = config('tienda.nombre');
        $x = new XlsxWriter;

        // 1) Resumen
        $resumen = [
            ['Ventas (cobrado a clientes)', $k['sales']],
            ['Pedidos pagados', $k['orders']],
            ['Ticket promedio', $k['avg_ticket']],
            ['Productos vendidos (unidades)', $k['units']],
            [''],
            ['Productos (precio de lista)', $k['products_gross']],
            ['Descuentos con cupón', -$k['discount']],
            ['Productos (cobrado)', $k['net_products']],
            ['Envíos cobrados', $k['shipping_charged']],
            [''],
            ['Costo de los productos', -$k['cost']],
            ['Envíos gratis que asumiste ('.$k['free_shipping_orders'].' × S/ '.number_format($r['shipping_cost'], 2).')', -$k['assumed_shipping']],
            ['__bold' => true, 'Ganancia aproximada', $k['profit'] ?? '— (faltan costos)'],
            ['Margen', $k['margin'] !== null ? $k['margin'].'%' : '—'],
            ['Ventas con costo registrado', $k['cost_coverage'].'%'],
            [''],
            ['Mes anterior ('.$k['prev_label'].')', $k['prev_sales']],
            ['Pendientes de pago (no cuentan como venta)', $r['pending']['count'].' pedidos · S/ '.number_format($r['pending']['amount'], 2)],
            ['Cancelados', $r['cancelled']['count'].' pedidos · S/ '.number_format($r['cancelled']['amount'], 2)],
        ];
        foreach ($r['by_type'] as $t) {
            $resumen[] = ["Ventas en {$t['label']}", $t['sales']];
        }
        foreach ($r['by_payment'] as $p) {
            $resumen[] = ["Cobrado por {$p['label']} ({$p['orders']} pedidos)", $p['sales']];
        }
        $x->sheet('Resumen', ['Concepto', 'Monto'], $resumen, money: [1], widths: [52, 18],
            title: "$tienda · Reporte de ventas de {$r['label']}");

        // 2) Pedidos pagados del mes
        $pedidos = [];
        foreach ($r['orders'] as $o) {
            /** @var Order $o */
            $p = SalesReport::orderProfit($o, $r['current_costs'], $r['shipping_cost']);
            $pedidos[] = [
                CarbonImmutable::parse($o->created_at)->setTimezone(SalesReport::TZ)->format('d/m/Y H:i'),
                $o->code,
                Order::STATUSES[$o->status] ?? $o->status,
                $o->customer_name,
                (string) $o->document,
                (string) $o->phone,
                (string) $o->email,
                (string) $o->department,
                (string) $o->city,
                config("tienda.metodos_pago.{$o->payment_method}", $o->payment_method),
                (string) $o->coupon_code,
                (int) $o->items->sum('quantity'),
                $o->subtotal,
                $o->discount,
                $o->shipping,
                $o->total,
                $p['cost'] ?? 'Falta costo',
                $p['profit'] ?? 'Falta costo',
            ];
        }
        $pedidos[] = ['__bold' => true, 'TOTAL', '', '', '', '', '', '', '', '', '', '', (int) $r['orders']->sum(fn ($o) => $o->items->sum('quantity')),
            $k['products_gross'], $k['discount'], $k['shipping_charged'], $k['sales'], $k['cost'], $k['profit'] ?? '—'];
        $x->sheet('Pedidos', ['Fecha', 'Pedido', 'Estado', 'Cliente', 'DNI/CE', 'Celular', 'Correo', 'Departamento', 'Ciudad', 'Pago', 'Cupón', 'Ítems',
            'Productos', 'Descuento', 'Envío', 'Total', 'Costo', 'Ganancia aprox.'], $pedidos,
            money: [12, 13, 14, 15, 16, 17], widths: [16, 12, 14, 26, 11, 12, 26, 14, 14, 18, 12, 7, 12, 11, 10, 12, 12, 14]);

        // 3) Productos vendidos
        $productos = $r['products']->map(fn ($p) => [
            $p['name'], $p['type'], $p['size'], $p['units'], $p['in_combo'], $p['sales'],
            $p['missing_cost'] ? 'Falta costo' : $p['cost'],
            $p['profit'] ?? 'Falta costo',
        ])->all();
        $x->sheet('Productos', ['Producto', 'Tipo', 'Tamaño', 'Unidades', 'De ellas en combos', 'Ventas', 'Costo', 'Ganancia aprox.'], $productos,
            money: [5, 6, 7], widths: [36, 10, 9, 10, 17, 13, 13, 15]);

        // 4) Por día
        $dias = collect($r['daily'])->map(fn ($d) => [
            CarbonImmutable::createFromFormat('Y-m-d', $r['month'].'-'.str_pad((string) $d['day'], 2, '0', STR_PAD_LEFT), SalesReport::TZ)
                ->locale('es')->translatedFormat('D d/m'),
            $d['orders'], $d['sales'],
        ])->all();
        $dias[] = ['__bold' => true, 'TOTAL', $k['orders'], $k['sales']];
        $x->sheet('Por día', ['Día', 'Pedidos', 'Ventas'], $dias, money: [2], widths: [14, 10, 14]);

        // 5) Últimos 12 meses
        $meses = collect($r['trend'])->map(fn ($m) => [$m['label'], $m['orders'], $m['sales'], $m['profit'] ?? '—'])->all();
        $x->sheet('Últimos 12 meses', ['Mes', 'Pedidos', 'Ventas', 'Ganancia aprox.'], $meses, money: [2, 3], widths: [12, 10, 14, 16]);

        return $x;
    }

    public static function filename(array $r): string
    {
        return 'ventas-desencia-'.$r['month'].'.xlsx';
    }
}
