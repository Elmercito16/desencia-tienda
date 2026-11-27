<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Ajuste guardado en la base de datos (clave → valor JSON) */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    /**
     * Los ajustes se leen en casi todas las páginas: se guardan en caché para no consultar
     * a Supabase cada vez. Se borran de la caché al guardarlos con put().
     * (Si cambias un ajuste directo en Supabase, ejecuta: php artisan cache:clear)
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $cached = Cache::rememberForever(static::cacheKey($key), fn () => [
            'v' => static::where('key', $key)->first()?->value,
        ]);

        return $cached['v'] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(static::cacheKey($key));
    }

    private static function cacheKey(string $key): string
    {
        return "setting:$key";
    }
}
