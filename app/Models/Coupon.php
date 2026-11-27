<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'type', 'value', 'min_subtotal', 'expires_at', 'is_active'];

    protected $casts = [
        'value' => 'float',
        'min_subtotal' => 'float',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public static function findValid(?string $code): ?self
    {
        if (! $code) {
            return null;
        }

        return static::where('code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    public function discountFor(float $subtotal): float
    {
        if ($subtotal < $this->min_subtotal) {
            return 0;
        }
        $d = $this->type === 'percent' ? $subtotal * $this->value / 100 : $this->value;

        return round(min($d, $subtotal), 2);
    }
}
