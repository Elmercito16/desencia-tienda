<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;

/**
 * "Combina con…" en el carrito: decants con stock que el cliente aún no lleva.
 *
 * - Si le falta poco para el envío gratis, primero van los que lo completan,
 *   eligiendo el tamaño más chico que alcanza (sin hacerle gastar de más).
 * - Si no, el tamaño más barato de los decants más vendidos.
 */
class CartSuggestions
{
    public const LIMIT = 3;

    /**
     * @param  array<int>  $variantIds  tamaños que ya están en el carrito (sueltos, en combos o combos libres)
     * @param  array<int>  $productIds  productos de combos de precio fijo
     * @return array<int, array{product: Product, variant: ProductVariant, completes: bool}>
     */
    public static function for(array $variantIds, array $productIds, float $missing): array
    {
        $inCart = ProductVariant::whereIn('id', $variantIds)->pluck('product_id')->merge($productIds);

        // Tampoco se sugiere el decant de un perfume que ya lleva en frasco (misma marca y nombre)
        $namesInCart = Product::whereIn('id', $inCart)->get(['brand', 'name'])
            ->map(fn (Product $p) => mb_strtolower($p->brand.'|'.$p->name))->all();

        $candidates = Product::query()->active()
            ->whereHas('category', fn ($c) => $c->where('type', 'decant'))
            ->whereNotIn('id', $inCart)
            ->whereHas('variants', fn ($v) => $v->where('stock', '>', 0))
            ->with(['category', 'variants' => fn ($v) => $v->where('stock', '>', 0)])
            ->orderByDesc('units_sold')->orderByDesc('is_featured')->orderBy('name')
            ->limit(30)->get()
            ->reject(fn (Product $p) => in_array(mb_strtolower($p->brand.'|'.$p->name), $namesInCart, true));

        $picks = $candidates->map(function (Product $p, $rank) use ($missing) {
            $variants = $p->variants->sortBy(fn ($v) => $v->finalPrice())->values();
            $covering = $missing > 0 ? $variants->first(fn ($v) => $v->finalPrice() >= $missing) : null;
            $variant = $covering ?? $variants->first();

            return ['product' => $p, 'variant' => $variant, 'completes' => $covering !== null, 'rank' => $rank];
        });

        return $picks
            // Primero los que completan el envío gratis (y de esos, el más barato); luego los más vendidos
            ->sortBy(fn ($x) => [$x['completes'] ? 0 : 1, $x['completes'] ? $x['variant']->finalPrice() : 0, $x['rank']])
            ->take(self::LIMIT)
            ->map(fn ($x) => collect($x)->except('rank')->all())
            ->values()->all();
    }
}
