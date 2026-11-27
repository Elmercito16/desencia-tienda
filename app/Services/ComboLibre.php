<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Combo libre: el cliente elige sus decants (árabes o de diseñador, de 3, 5 o 10 ml)
 * y recibe un descuento según cuántos lleve. Los precios son los de cada decant en el panel.
 * Los ajustes se editan en /admin → Ventas → Combo libre (valores iniciales en config/tienda.php).
 */
class ComboLibre
{
    /** @return array{activo: bool, minimo: int, maximo: int, descuentos: array<int, array{desde: int, porcentaje: float}>} */
    public static function settings(): array
    {
        $s = array_replace(config('tienda.combo_libre'), (array) Setting::get('combo_libre', []));

        $tiers = collect($s['descuentos'] ?? [])
            ->map(fn ($t) => ['desde' => max(1, (int) ($t['desde'] ?? 0)), 'porcentaje' => min(90, max(0, (float) ($t['porcentaje'] ?? 0)))])
            ->sortBy('desde')->values()->all();

        $min = max(1, (int) $s['minimo']);

        return [
            'activo' => (bool) $s['activo'],
            'minimo' => $min,
            'maximo' => max($min, min(20, (int) $s['maximo'])),
            'descuentos' => $tiers,
            'imagen' => filled($s['imagen'] ?? null) ? (string) $s['imagen'] : null,
        ];
    }

    /** URL pública de la foto de la tarjeta (o null para dibujar los frasquitos) */
    public static function imageUrl(?array $settings = null): ?string
    {
        $path = ($settings ?? static::settings())['imagen'];

        return $path ? Storage::disk(Product::imageDisk())->url($path) : null;
    }

    /** Porcentaje de descuento para una cantidad de decants */
    public static function percentFor(int $count, ?array $settings = null): float
    {
        $pct = 0.0;
        foreach (($settings ?? static::settings())['descuentos'] as $t) {
            if ($count >= $t['desde']) {
                $pct = $t['porcentaje'];
            }
        }

        return $pct;
    }

    /**
     * Precio de un decant dentro del combo: el menor entre su precio con el descuento del combo
     * y su precio de oferta (los descuentos no se suman).
     */
    public static function itemPrice(ProductVariant $variant, float $percent): float
    {
        return round(min($variant->finalPrice(), $variant->price * (1 - $percent / 100)), 2);
    }

    /** Decants que se pueden elegir: activos, de una sección de decants y con stock */
    public static function products(): Builder
    {
        return Product::active()
            ->whereHas('category', fn ($c) => $c->where('type', 'decant'))
            ->whereHas('variants', fn ($v) => $v->where('stock', '>', 0))
            ->with(['category', 'variants'])
            ->orderBy('brand')->orderBy('name');
    }
}
