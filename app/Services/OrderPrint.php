<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use Carbon\CarbonImmutable;

/**
 * Impresión desde el panel: etiquetas de los decants y hoja de envío para Shalom.
 * Las páginas están en resources/views/print/.
 */
class OrderPrint
{
    /**
     * Tamaños de hoja de etiquetas (A4) más comunes en librerías y bazares.
     * Medidas en mm: ancho y alto de cada etiqueta, columnas, filas, márgenes de la hoja y separación entre columnas.
     */
    public const SHEETS = [
        'pequena' => [
            'nombre' => 'Pequeña · 38 × 21 mm (65 por hoja)',
            'w' => 38.1, 'h' => 21.2, 'cols' => 5, 'rows' => 13, 'top' => 10.7, 'left' => 4.75, 'gap' => 2.5,
        ],
        'grande' => [
            'nombre' => 'Grande · 63,5 × 38,1 mm (21 por hoja)',
            'w' => 63.5, 'h' => 38.1, 'cols' => 3, 'rows' => 7, 'top' => 15.15, 'left' => 7.25, 'gap' => 2.5,
        ],
    ];

    /**
     * Una etiqueta por cada decant del pedido (también los de los combos).
     *
     * @return array<int, array{brand: string, name: string, ml: int}>
     */
    public static function labels(Order $order): array
    {
        $order->loadMissing('items');
        $units = []; // [variant_id => cantidad]
        foreach ($order->items as $item) {
            $ids = $item->type === 'product'
                ? [$item->product_variant_id]
                : array_column($item->meta['selections'] ?? [], 'variant_id');
            foreach (array_filter($ids) as $id) {
                $units[$id] = ($units[$id] ?? 0) + $item->quantity;
            }
        }

        $variants = ProductVariant::with('product.category')->whereIn('id', array_keys($units))->get()->keyBy('id');
        $labels = [];
        foreach ($units as $id => $qty) {
            $v = $variants->get($id);
            if (! $v || $v->product?->category?->type !== 'decant') {
                continue; // los frascos ya vienen con su etiqueta
            }
            for ($i = 0; $i < $qty; $i++) {
                $labels[] = ['brand' => $v->product->brand, 'name' => $v->product->name, 'ml' => $v->size_ml];
            }
        }

        // Ordenadas por casa y nombre: más fácil de pegar
        usort($labels, fn ($a, $b) => [$a['brand'], $a['name'], $a['ml']] <=> [$b['brand'], $b['name'], $b['ml']]);

        return $labels;
    }

    /** Fecha de envasado que va en la etiqueta (hoy, hora de Perú) */
    public static function today(): string
    {
        return CarbonImmutable::now(SalesReport::TZ)->format('d/m/Y');
    }

    /**
     * Lo que va en la caja, con el detalle de los combos (lista para revisar al empacar).
     *
     * @return array<int, array{qty: int, name: string, detail: ?string, contents: array<int, string>}>
     */
    public static function packingList(Order $order): array
    {
        $order->loadMissing('items');
        $variantIds = $order->items->flatMap(fn ($i) => array_column($i->meta['selections'] ?? [], 'variant_id'))->filter()->unique();
        $variants = ProductVariant::with('product')->whereIn('id', $variantIds)->get()->keyBy('id');

        return $order->items->map(fn ($i) => [
            'qty' => $i->quantity,
            'name' => $i->name,
            'detail' => $i->type === 'product' ? $i->detail : null,
            'contents' => collect($i->meta['selections'] ?? [])->map(function ($s) use ($variants) {
                $v = $variants->get($s['variant_id'] ?? 0);

                return $v ? "{$v->product->brand} {$v->product->name} · {$v->size_ml} ml" : ($s['name'] ?? '');
            })->filter()->values()->all(),
        ])->all();
    }
}
