<?php

namespace App\Services;

use App\Models\Combo;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;

/**
 * Calcula el carrito SIEMPRE en el servidor: el precio que envía el navegador nunca se usa.
 *
 * Formato de cada ítem:
 *   ['type' => 'product', 'variant_id' => 12, 'quantity' => 1]
 *   ['type' => 'combo', 'combo_id' => 3, 'product_ids' => [4, 9, 11], 'quantity' => 1]
 */
class CartPricing
{
    /** Reglas de validación de los ítems del carrito (cotización, cupones y pedidos) */
    public static function itemRules(): array
    {
        return [
            'items' => ['array', 'max:50'],
            'items.*.type' => ['required', 'in:product,combo,custom'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.combo_id' => ['nullable', 'integer'],
            'items.*.product_ids' => ['nullable', 'array', 'max:10'],
            'items.*.product_ids.*' => ['integer'],
            'items.*.variant_ids' => ['nullable', 'array', 'max:20'],
            'items.*.variant_ids.*' => ['integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function quote(array $items, ?string $couponCode = null, ?string $zone = null): array
    {
        $lines = [];
        $errors = [];

        foreach (array_values($items) as $i => $item) {
            $qty = max(1, min(20, (int) ($item['quantity'] ?? 1)));
            $type = $item['type'] ?? 'product';

            if ($type === 'combo') {
                [$line, $err] = $this->comboLine($item, $qty);
            } elseif ($type === 'custom') {
                [$line, $err] = $this->customLine($item, $qty);
            } else {
                [$line, $err] = $this->productLine($item, $qty);
            }

            if ($err) {
                $errors["items.$i"] = $err;
            }
            if ($line) {
                $line['index'] = $i;
                $lines[] = $line;
            }
        }

        $subtotal = round(array_sum(array_column($lines, 'total')), 2);

        $coupon = null;
        $discount = 0.0;
        if ($couponCode) {
            $c = Coupon::findValid($couponCode);
            if (! $c) {
                $coupon = ['code' => strtoupper($couponCode), 'valid' => false, 'message' => 'Cupón no válido o vencido.'];
            } elseif ($subtotal < $c->min_subtotal) {
                $coupon = ['code' => $c->code, 'valid' => false, 'message' => 'Este cupón requiere una compra mínima de S/ '.number_format($c->min_subtotal, 2).'.'];
            } else {
                $discount = $c->discountFor($subtotal);
                $coupon = ['code' => $c->code, 'valid' => true, 'message' => $c->type === 'percent' ? "{$c->value}% de descuento aplicado." : 'Descuento de S/ '.number_format($c->value, 2).' aplicado.'];
            }
        }

        $zones = config('tienda.envio.zonas');
        $freeFrom = config('tienda.envio.gratis_desde');
        $afterDiscount = $subtotal - $discount;
        $shipping = 0.0;
        if ($zone && isset($zones[$zone]) && $subtotal > 0) {
            $shipping = $afterDiscount >= $freeFrom ? 0.0 : (float) $zones[$zone]['costo'];
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon,
            'shipping' => $shipping,
            'shipping_zone' => $zone,
            'free_shipping_from' => $freeFrom,
            'missing_for_free_shipping' => max(0, round($freeFrom - $afterDiscount, 2)),
            'total' => round($afterDiscount + $shipping, 2),
            'errors' => $errors,
        ];
    }

    private function productLine(array $item, int $qty): array
    {
        $variant = ProductVariant::with('product.category')->find($item['variant_id'] ?? 0);
        if (! $variant || ! $variant->product?->is_active) {
            return [null, 'El producto ya no está disponible.'];
        }

        $err = null;
        if ($variant->stock < $qty) {
            $err = $variant->stock > 0
                ? "Solo quedan {$variant->stock} unidades de {$variant->product->name}."
                : "{$variant->product->name} ({$variant->size_ml} ml) está agotado.";
        }

        $unit = $variant->finalPrice();
        $isDecant = $variant->product->category->type === 'decant';

        return [[
            'type' => 'product',
            'variant_id' => $variant->id,
            'product_slug' => $variant->product->slug,
            'name' => $variant->product->brand.' '.$variant->product->name,
            'detail' => ($isDecant ? 'Decant ' : 'Frasco ').$variant->size_ml.' ml',
            'color' => $variant->product->color,
            'quantity' => $qty,
            'unit_price' => $unit,
            'regular_unit_price' => $variant->price,
            'total' => round($unit * $qty, 2),
        ], $err];
    }

    /**
     * Combo libre: decants elegidos por el cliente (cualquier sección y tamaño).
     * Se guarda como un combo sin combo_id, con los decants en "selections".
     */
    private function customLine(array $item, int $qty): array
    {
        $s = ComboLibre::settings();
        if (! $s['activo']) {
            return [null, 'El combo libre no está disponible por ahora.'];
        }

        $ids = array_map('intval', (array) ($item['variant_ids'] ?? []));
        $n = count($ids);
        if ($n < $s['minimo'] || $n > $s['maximo']) {
            return [null, "Tu combo libre debe tener entre {$s['minimo']} y {$s['maximo']} decants."];
        }

        $variants = ProductVariant::with('product.category')->whereIn('id', array_unique($ids))->get()->keyBy('id');
        foreach ($ids as $id) {
            $v = $variants->get($id);
            if (! $v || ! $v->product?->is_active || $v->product->category?->type !== 'decant') {
                return [null, 'Uno de los decants de tu combo libre ya no está disponible.'];
            }
        }

        $pct = ComboLibre::percentFor($n, $s);
        $chosen = [];
        $unit = 0.0;
        $regular = 0.0;
        foreach ($ids as $id) {
            $v = $variants[$id];
            $price = ComboLibre::itemPrice($v, $pct);
            $unit += $price;
            $regular += $v->finalPrice();
            $chosen[] = [
                'product_id' => $v->product_id,
                'variant_id' => $v->id,
                'name' => $v->product->brand.' '.$v->product->name,
                'size_ml' => $v->size_ml,
                'price' => $price,
            ];
        }

        $err = null;
        foreach (array_count_values($ids) as $id => $times) {
            $v = $variants[$id];
            if ($v->stock < $times * $qty) {
                $err = "No hay stock suficiente de {$v->product->name} ({$v->size_ml} ml).";
            }
        }

        $unit = round($unit, 2);

        return [[
            'type' => 'combo',
            'libre' => true,
            'combo_id' => null,
            'variant_ids' => $ids,
            'name' => "Combo libre · {$n} decants",
            'detail' => ($pct > 0 ? '−'.rtrim(rtrim(number_format($pct, 2), '0'), '.').' %: ' : '')
                .implode(', ', array_map(fn ($c) => "{$c['name']} {$c['size_ml']} ml", $chosen)),
            'selections' => $chosen,
            'discount_percent' => $pct,
            'quantity' => $qty,
            'unit_price' => $unit,
            'regular_unit_price' => round($regular, 2),
            'total' => round($unit * $qty, 2),
        ], $err];
    }

    private function comboLine(array $item, int $qty): array
    {
        $combo = Combo::where('is_active', true)->find($item['combo_id'] ?? 0);
        if (! $combo) {
            return [null, 'El combo ya no está disponible.'];
        }

        $ids = array_map('intval', (array) ($item['product_ids'] ?? []));
        if (count($ids) !== $combo->decant_count) {
            return [null, "El combo {$combo->name} requiere exactamente {$combo->decant_count} decants."];
        }

        $eligible = $combo->eligibleProducts()->whereIn('id', array_unique($ids))->get()->keyBy('id');
        $chosen = [];
        $need = array_count_values($ids);
        foreach ($ids as $id) {
            if (! $eligible->has($id)) {
                return [null, "Uno de los decants elegidos no está disponible para {$combo->name}."];
            }
            $p = $eligible[$id];
            $chosen[] = [
                'product_id' => $p->id,
                'variant_id' => $p->variants->firstWhere('size_ml', $combo->size_ml)?->id,
                'name' => $p->brand.' '.$p->name,
            ];
        }

        $err = null;
        foreach ($need as $id => $n) {
            $v = $eligible[$id]->variants->firstWhere('size_ml', $combo->size_ml);
            if ($v->stock < $n * $qty) {
                $err = "No hay stock suficiente de {$eligible[$id]->name} ({$combo->size_ml} ml).";
            }
        }

        return [[
            'type' => 'combo',
            'combo_id' => $combo->id,
            'product_ids' => $ids,
            'name' => $combo->name,
            'detail' => $combo->decant_count.' decants de '.$combo->size_ml.' ml: '.implode(', ', array_column($chosen, 'name')),
            'selections' => $chosen,
            'quantity' => $qty,
            'unit_price' => $combo->price,
            'regular_unit_price' => $combo->price,
            'total' => round($combo->price * $qty, 2),
        ], $err];
    }
}
