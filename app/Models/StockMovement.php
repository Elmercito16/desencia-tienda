<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const REASONS = [
        'inicial' => 'Stock inicial',
        'venta' => 'Venta',
        'reposicion' => 'Reposición',
        'ajuste' => 'Ajuste manual',
        'merma' => 'Merma / pérdida',
        'cancelacion' => 'Pedido cancelado',
    ];

    protected $fillable = ['product_variant_id', 'quantity', 'stock_after', 'reason', 'order_id', 'user_id', 'note'];

    protected $casts = ['quantity' => 'integer', 'stock_after' => 'integer'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
