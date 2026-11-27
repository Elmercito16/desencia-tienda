<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** "Avísame cuando llegue" desde la ficha de un producto agotado */
class StockAlertController extends Controller
{
    public function store(Request $request)
    {
        $request->merge(['phone' => StockAlert::normalizePhone($request->input('phone'))]);

        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'phone' => ['required', 'regex:/^9\d{8}$/'],
            'name' => ['nullable', 'string', 'max:80'],
        ], [
            'phone.required' => 'Escribe tu número de WhatsApp.',
            'phone.regex' => 'Escribe un celular válido de 9 dígitos (empieza con 9).',
        ]);

        $variant = ProductVariant::with('product')->findOrFail($data['variant_id']);
        abort_unless($variant->product?->is_active, 404);

        if ($variant->stock > 0) {
            throw ValidationException::withMessages(['variant_id' => 'Este tamaño ya tiene stock: puedes agregarlo al carrito ahora.']);
        }

        // Si ya lo había pedido, no se repite (solo se actualiza el nombre)
        StockAlert::updateOrCreate(
            ['product_variant_id' => $variant->id, 'phone' => $data['phone'], 'notified_at' => null],
            ['name' => filled($data['name'] ?? null) ? trim($data['name']) : null],
        );

        return response()->json(['ok' => true], 201);
    }
}
