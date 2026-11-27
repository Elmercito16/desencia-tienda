<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\CartPricing;
use App\Services\CartSuggestions;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function quote(Request $request, CartPricing $pricing)
    {
        $data = $request->validate([
            ...$this->itemRules(),
            'coupon' => ['nullable', 'string', 'max:40'],
            'shipping_zone' => ['nullable', 'in:'.implode(',', array_keys(config('tienda.envio.zonas')))],
        ]);

        return response()->json($pricing->quote($data['items'] ?? [], $data['coupon'] ?? null, $data['shipping_zone'] ?? null));
    }

    public function coupon(Request $request, CartPricing $pricing)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            ...$this->itemRules(),
        ]);
        $quote = $pricing->quote($data['items'] ?? [], $data['code']);

        return response()->json($quote['coupon'] + ['discount' => $quote['discount']]);
    }

    /** "Combina con…": decants sugeridos según lo que ya lleva y lo que le falta para el envío gratis */
    public function suggestions(Request $request, CartPricing $pricing)
    {
        $data = $request->validate($this->itemRules());
        $items = $data['items'] ?? [];

        // El monto que falta lo calcula el servidor (no se confía en el navegador)
        $quote = $pricing->quote($items);
        $missing = (float) ($quote['missing_for_free_shipping'] ?? 0);

        $variantIds = [];
        $productIds = [];
        foreach ($items as $item) {
            match ($item['type'] ?? null) {
                'product' => $variantIds[] = (int) $item['variant_id'],
                'custom' => array_push($variantIds, ...array_map('intval', $item['variant_ids'] ?? [])),
                'combo' => array_push($productIds, ...array_map('intval', $item['product_ids'] ?? [])),
                default => null,
            };
        }

        $picks = CartSuggestions::for($variantIds, $productIds, $missing);

        return response()->json([
            'missing' => $missing,
            'suggestions' => array_map(fn ($x) => [
                'product' => (new ProductResource($x['product']))->resolve($request),
                'variant_id' => $x['variant']->id,
                'completes_free_shipping' => $x['completes'],
            ], $picks),
        ]);
    }

    private function itemRules(): array
    {
        return CartPricing::itemRules();
    }
}
