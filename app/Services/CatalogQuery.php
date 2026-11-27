<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consulta del catálogo compartida por las páginas de la tienda y la API (buscador).
 *
 * Filtros: category=slug[,slug] · type=perfume|decant · origin=arabe|disenador · gender=hombre|mujer
 *          q=texto · on_sale · featured · best_seller · sort=relevance|price_asc|price_desc|name|newest
 *          family=dulce|amaderado|fresco|oriental|floral|frutal (grupos de config/tienda.php)
 */
class CatalogQuery
{
    public static function query(array $f = []): Builder
    {
        $q = Product::query()->active()
            ->select('products.*')
            ->addSelect(['min_price' => ProductVariant::selectRaw('MIN(COALESCE(sale_price, price))')
                ->whereColumn('product_id', 'products.id')])
            ->with(['category', 'variants']);

        // Productos puntuales (favoritos y vistos recientemente): ids=12,5,30
        if (filled($f['ids'] ?? null)) {
            $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $f['ids']))), 0, 60);
            $q->whereIn('products.id', $ids ?: [0]);
        }
        if (filled($f['category'] ?? null)) {
            $slugs = explode(',', (string) $f['category']);
            $q->whereHas('category', fn ($c) => $c->whereIn('slug', $slugs));
        }
        if (filled($f['type'] ?? null)) {
            $q->whereHas('category', fn ($c) => $c->where('type', $f['type']));
        }
        if (filled($f['origin'] ?? null)) {
            $q->whereHas('category', fn ($c) => $c->where('origin', $f['origin']));
        }
        if (in_array($f['gender'] ?? null, ['hombre', 'mujer'], true)) {
            $q->whereIn('gender', [$f['gender'], 'unisex']);
        }
        if (filled($f['q'] ?? null)) {
            // Se escapan % y _ para que se busquen como texto y no como comodines.
            // ILIKE en PostgreSQL/Supabase no distingue mayúsculas (LIKE en SQLite/MySQL tampoco).
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim((string) $f['q'])).'%';
            $op = $q->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $q->where(function ($w) use ($term, $op) {
                foreach (['name', 'brand', 'notes', 'family'] as $col) {
                    $w->orWhereRaw("products.$col $op ? escape '!'", [$term]);
                }
            });
        }
        // Familia olfativa por grupo (dulce, amaderado, fresco…). Ver App\Services\Families
        if (filled($f['family'] ?? null) && isset(Families::groups()[$f['family']])) {
            $q->whereJsonContains('family_groups', $f['family']);
        }
        if (filter_var($f['on_sale'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $q->onSale();
        }
        if (filter_var($f['featured'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $q->where('is_featured', true);
        }
        if (filter_var($f['best_seller'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $q->where('is_best_seller', true);
        }

        match ($f['sort'] ?? 'relevance') {
            'price_asc' => $q->orderBy('min_price'),
            'price_desc' => $q->orderByDesc('min_price'),
            'name' => $q->orderBy('brand')->orderBy('name'),
            'newest' => $q->latest('id'),
            // Relevancia: primero lo que más se vende (ventas reales), luego los destacados
            default => $q->orderByDesc('units_sold')->orderByDesc('is_featured')->orderBy('name'),
        };

        return $q;
    }
}
