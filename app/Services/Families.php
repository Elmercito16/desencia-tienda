<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Grupos de familia olfativa para filtrar el catálogo (Dulce, Amaderado, Fresco…).
 * Los grupos están en config/tienda.php → familias. En el panel se eligen con botones
 * (columna products.family_groups); un perfume puede estar en varios.
 */
class Families
{
    /** @return array<string, array{nombre: string, palabras: array<int, string>}> */
    public static function groups(): array
    {
        return config('tienda.familias', []);
    }

    /** [clave => nombre] para los botones del panel */
    public static function options(): array
    {
        return array_map(fn ($g) => $g['nombre'], static::groups());
    }

    /** Deja solo claves válidas, sin repetir y en el orden de la configuración */
    public static function normalize(?array $keys): array
    {
        return array_values(array_intersect(array_keys(static::groups()), (array) $keys));
    }

    /**
     * Grupos que se deducen de un texto ("Ámbar dulce" → ['dulce', 'oriental']).
     * Se usa para clasificar solos los productos que aún no tienen grupos elegidos.
     */
    public static function groupsOf(?string $family): array
    {
        $text = Str::lower(Str::ascii((string) $family));
        if ($text === '') {
            return [];
        }

        return array_keys(array_filter(
            static::groups(),
            fn (array $g) => collect($g['palabras'])->contains(fn ($w) => str_contains($text, $w))
        ));
    }

    /** [{key, label}] de unas claves (para la ficha del producto) */
    public static function labels(?array $keys): array
    {
        $groups = static::groups();

        return array_map(fn ($k) => ['key' => $k, 'label' => $groups[$k]['nombre']], static::normalize($keys));
    }

    /**
     * Grupos con su cantidad de productos, para los botones del filtro.
     *
     * @param  iterable<array|null>  $productGroups  family_groups de cada producto de la sección
     * @return array<int, array{key: string, label: string, count: int}>
     */
    public static function counts(iterable $productGroups): array
    {
        $count = [];
        foreach ($productGroups as $keys) {
            foreach (static::normalize(is_string($keys) ? json_decode($keys, true) : $keys) as $key) {
                $count[$key] = ($count[$key] ?? 0) + 1;
            }
        }

        $out = [];
        foreach (static::groups() as $key => $g) {
            if (! empty($count[$key])) {
                $out[] = ['key' => $key, 'label' => $g['nombre'], 'count' => $count[$key]];
            }
        }

        return $out;
    }
}
