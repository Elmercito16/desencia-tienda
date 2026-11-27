<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'type', 'product_variant_id', 'combo_id', 'name', 'detail', 'quantity', 'unit_price', 'unit_cost', 'total', 'meta'];

    protected $casts = [
        'meta' => 'array',
        'unit_price' => 'float',
        'unit_cost' => 'float', // costo al momento de la venta (null si el producto no tenía costo)
        'total' => 'float',
        'quantity' => 'integer',
    ];

    /** Tamaños que salieron del inventario por cada unidad (1 si es suelto; los decants elegidos si es combo) */
    public function variantIds(): array
    {
        return $this->type === 'product'
            ? array_filter([$this->product_variant_id])
            : array_values(array_filter(array_column($this->meta['selections'] ?? [], 'variant_id')));
    }

    /**
     * Costo de una unidad: suma el costo de cada tamaño que la compone.
     * Null si a alguno le falta el costo (así la ganancia no sale inflada).
     *
     * @param  array<int, float|null>  $costs  [variant_id => costo]
     */
    public static function costFor(array $variantIds, array $costs): ?float
    {
        if (! $variantIds) {
            return null;
        }
        $sum = 0.0;
        foreach ($variantIds as $id) {
            if (! isset($costs[$id])) {
                return null;
            }
            $sum += (float) $costs[$id];
        }

        return round($sum, 2);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
