<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;

/**
 * Único punto para mover stock con un motivo.
 * Los cambios hechos al editar un producto en el panel se registran como "ajuste".
 */
class Inventory
{
    public static function adjust(ProductVariant $variant, int $delta, string $reason, ?Order $order = null, ?string $note = null): ProductVariant
    {
        ProductVariant::$movementContext = ['reason' => $reason, 'order_id' => $order?->id, 'note' => $note];

        try {
            $variant->stock = max(0, $variant->stock + $delta);
            $variant->save();
        } finally {
            ProductVariant::$movementContext = [];
        }

        return $variant;
    }

    public static function setTo(ProductVariant $variant, int $stock, string $reason = 'ajuste', ?string $note = null): ProductVariant
    {
        return static::adjust($variant, $stock - $variant->stock, $reason, null, $note);
    }
}
