<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Combo extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'decant_count', 'size_ml', 'price', 'badge', 'category_slugs', 'is_active'];

    protected $casts = [
        'category_slugs' => 'array',
        'price' => 'float',
        'decant_count' => 'integer',
        'size_ml' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Decants que se pueden elegir dentro de este combo */
    public function eligibleProducts()
    {
        return Product::active()
            ->whereHas('category', fn ($c) => $c->whereIn('slug', $this->category_slugs))
            ->whereHas('variants', fn ($v) => $v->where('size_ml', $this->size_ml)->where('stock', '>', 0))
            ->with(['category', 'variants'])
            ->orderBy('brand')->orderBy('name');
    }
}
