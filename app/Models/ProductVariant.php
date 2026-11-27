<?php

namespace App\Models;

use App\Services\AdminAlerts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'size_ml', 'price', 'sale_price', 'cost', 'stock'];

    protected $casts = [
        'price' => 'float',
        'sale_price' => 'float',
        'cost' => 'float', // lo que te cuesta (opcional): para la ganancia del reporte de ventas
        'stock' => 'integer',
        'size_ml' => 'integer',
    ];

    /** Motivo del próximo cambio de stock (lo fija App\Services\Inventory) */
    public static array $movementContext = [];

    protected static function booted(): void
    {
        // Todo cambio de stock queda en el historial, venga del panel, de una venta o del seeder
        static::created(function (ProductVariant $v) {
            if ($v->stock > 0) {
                $v->logMovement($v->stock, static::$movementContext['reason'] ?? 'inicial');
            }
        });

        static::updated(function (ProductVariant $v) {
            if ($v->wasChanged('stock')) {
                $delta = $v->stock - (int) $v->getOriginal('stock');
                $v->logMovement($delta, static::$movementContext['reason'] ?? 'ajuste');

                // Volvió el stock: si alguien pidió "Avísame cuando llegue", sale el aviso en la campanita
                if ((int) $v->getOriginal('stock') <= 0 && $v->stock > 0) {
                    AdminAlerts::restocked($v);
                }
            }
        });
    }

    private function logMovement(int $delta, string $reason): void
    {
        if ($delta === 0) {
            return;
        }
        $this->movements()->create([
            'quantity' => $delta,
            'stock_after' => $this->stock,
            'reason' => $reason,
            'order_id' => static::$movementContext['order_id'] ?? null,
            'note' => static::$movementContext['note'] ?? null,
            'user_id' => auth()->id(),
        ]);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Clientes que pidieron "Avísame cuando llegue" para este tamaño */
    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function scopeLowStock(Builder $q): Builder
    {
        return $q->where('stock', '<=', config('tienda.stock_bajo', 5));
    }

    /** Precio que realmente se cobra */
    public function finalPrice(): float
    {
        return $this->sale_price !== null && $this->sale_price < $this->price
            ? (float) $this->sale_price
            : (float) $this->price;
    }

    public function label(): string
    {
        return $this->product->brand.' '.$this->product->name.' · '.$this->size_ml.' ml';
    }
}
