<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\AdminAlerts;
use App\Services\CartPricing;
use App\Services\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request, CartPricing $pricing)
    {
        $zones = implode(',', array_keys(config('tienda.envio.zonas')));
        $methods = implode(',', array_keys(config('tienda.metodos_pago')));

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s]{9,15}$/'],
            'document' => ['nullable', 'string', 'max:15'],
            'shipping_zone' => ['required', "in:$zones"],
            'department' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:200'],
            'reference' => ['nullable', 'string', 'max:200'],
            'payment_method' => ['required', "in:$methods"],
            'notes' => ['nullable', 'string', 'max:500'],
            'coupon' => ['nullable', 'string', 'max:40'],
            ...CartPricing::itemRules(),
            'items' => ['required', 'array', 'min:1', 'max:50'],
        ], [
            'phone.regex' => 'Ingresa un celular válido (9 dígitos).',
        ]);

        $order = DB::transaction(function () use ($data, $pricing) {
            $quote = $pricing->quote($data['items'], $data['coupon'] ?? null, $data['shipping_zone']);
            if ($quote['errors'] || ! $quote['lines']) {
                throw ValidationException::withMessages($quote['errors'] ?: ['items' => 'Tu carrito está vacío.']);
            }

            $order = Order::create([
                ...collect($data)->except(['items', 'coupon'])->all(),
                'code' => Order::newCode(),
                'coupon_code' => ($quote['coupon']['valid'] ?? false) ? $quote['coupon']['code'] : null,
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'shipping' => $quote['shipping'],
                'total' => $quote['total'],
            ]);

            // Descontar stock con bloqueo para evitar sobreventa (queda en el historial como "venta")
            foreach ($quote['lines'] as $line) {
                $variantIds = $line['type'] === 'product'
                    ? [$line['variant_id']]
                    : array_column($line['selections'], 'variant_id');
                foreach ($variantIds as $vid) {
                    $this->takeStock($vid, $line['quantity'], $order);
                }
            }

            // Costo de cada tamaño al momento de la venta (para la ganancia del reporte de ventas)
            $costs = ProductVariant::whereIn('id', collect($quote['lines'])->flatMap(fn ($l) => $l['type'] === 'product'
                ? [$l['variant_id']] : array_column($l['selections'], 'variant_id'))->unique()->all())
                ->whereNotNull('cost')->pluck('cost', 'id')->all();

            foreach ($quote['lines'] as $line) {
                $order->items()->create([
                    'unit_cost' => OrderItem::costFor(
                        $line['type'] === 'product' ? [$line['variant_id']] : array_column($line['selections'], 'variant_id'),
                        $costs,
                    ),
                    'type' => $line['type'],
                    'product_variant_id' => $line['variant_id'] ?? null,
                    'combo_id' => $line['combo_id'] ?? null,
                    'name' => $line['name'],
                    'detail' => Str::limit($line['detail'], 250), // la columna admite 255 caracteres
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'total' => $line['total'],
                    'meta' => isset($line['selections'])
                        ? array_filter([
                            'selections' => $line['selections'],
                            'libre' => $line['libre'] ?? null,
                            'discount_percent' => $line['discount_percent'] ?? null,
                        ], fn ($v) => $v !== null)
                        : null,
                ]);
            }

            return $order;
        });

        // Campanita del panel: aviso de pedido nuevo
        AdminAlerts::newOrder($order->load('items'));

        return response()->json($this->present($order->load('items')), 201);
    }

    public function show(string $code)
    {
        return response()->json($this->present(Order::with('items')->where('code', $code)->firstOrFail()));
    }

    private function takeStock(int $variantId, int $qty, Order $order): void
    {
        $v = ProductVariant::whereKey($variantId)->lockForUpdate()->first();
        if (! $v || $v->stock < $qty) {
            throw ValidationException::withMessages(['items' => 'Uno de los productos se agotó mientras comprabas. Revisa tu carrito.']);
        }
        Inventory::adjust($v, -$qty, 'venta', $order);
    }

    private function present(Order $order): array
    {
        return $order->loadMissing('items')->toPublicArray();
    }
}
