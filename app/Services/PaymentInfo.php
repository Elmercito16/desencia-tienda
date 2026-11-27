<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Datos para pagar que ve el cliente al terminar su pedido (número de Yape y QR, cuenta y CCI).
 * Se editan en /admin → Ventas → Datos de pago. Valores iniciales en config/tienda.php → pagos.
 */
class PaymentInfo
{
    public static function settings(): array
    {
        $saved = (array) Setting::get('pagos', []);
        $out = [];
        foreach (config('tienda.pagos') as $method => $defaults) {
            $out[$method] = array_replace($defaults, array_filter((array) ($saved[$method] ?? []), fn ($v) => $v !== null && $v !== ''));
        }
        // El QR se puede quitar: si se guardó vacío, no vuelve el valor inicial
        if (array_key_exists('yape', $saved) && array_key_exists('qr', (array) $saved['yape'])) {
            $out['yape']['qr'] = $saved['yape']['qr'] ?: null;
        }

        return $out;
    }

    /** Solo dígitos ("310-07653979-0-83" → "31007653979083"): así se pega bien en las apps de los bancos */
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }

    /** "959165627" → "959 165 627" */
    public static function formatPhone(string $digits): string
    {
        return strlen($digits) === 9 ? implode(' ', str_split($digits, 3)) : $digits;
    }

    /** Lo que recibe la página del pedido (resources/js/Pages/Order.jsx) según el método elegido */
    public static function forMethod(string $method): ?array
    {
        $s = static::settings();

        return match ($method) {
            'yape' => [
                'type' => 'yape',
                'titular' => $s['yape']['titular'],
                'numero' => static::formatPhone(static::digits($s['yape']['numero'])),
                'numero_copia' => static::digits($s['yape']['numero']),
                'qr' => $s['yape']['qr'] ? Storage::disk(Product::imageDisk())->url($s['yape']['qr']) : null,
            ],
            'transferencia' => [
                'type' => 'transferencia',
                'banco' => $s['transferencia']['banco'],
                'titular' => $s['transferencia']['titular'],
                'cuenta' => $s['transferencia']['cuenta'],
                'cuenta_copia' => static::digits($s['transferencia']['cuenta']),
                'cci' => $s['transferencia']['cci'],
                'cci_copia' => static::digits($s['transferencia']['cci']),
            ],
            default => null,
        };
    }
}
