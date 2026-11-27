<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Datos legales del negocio (razón social, RUC, dirección, correo) y textos de las páginas
 * de Política de privacidad y Términos y condiciones. Se editan en /admin → Sitio web → Datos legales.
 */
class Negocio
{
    public const PAGES = [
        'privacidad' => 'Política de privacidad',
        'terminos' => 'Términos y condiciones',
    ];

    /** @return array{razon_social: ?string, ruc: ?string, direccion: ?string, correo: ?string} */
    public static function datos(): array
    {
        $saved = (array) Setting::get('negocio', []);
        $out = [];
        foreach (config('tienda.negocio') as $key => $default) {
            $value = trim((string) ($saved[$key] ?? $default ?? ''));
            $out[$key] = $value !== '' ? $value : null;
        }

        return $out;
    }

    /** Lo que falta completar para que el Libro de Reclamaciones identifique al proveedor */
    public static function faltantes(): array
    {
        $labels = ['razon_social' => 'razón social', 'ruc' => 'RUC', 'direccion' => 'dirección', 'correo' => 'correo'];

        return array_values(array_map(fn ($k) => $labels[$k], array_keys(array_filter(static::datos(), fn ($v) => $v === null))));
    }

    /** Datos que se muestran en la tienda (pie de página y Libro de Reclamaciones) */
    public static function publicos(): array
    {
        $d = static::datos();

        return [
            'razon_social' => $d['razon_social'] ?? config('tienda.nombre'),
            'ruc' => $d['ruc'],
            'direccion' => $d['direccion'],
            'correo' => $d['correo'],
        ];
    }

    /** HTML de una página legal (el texto guardado en el panel o la plantilla inicial), con los datos ya puestos */
    public static function pagina(string $key): string
    {
        $html = Setting::get("legal_$key") ?: static::plantilla($key);

        return static::reemplazar($html);
    }

    public static function plantilla(string $key): string
    {
        $file = resource_path("legal/$key.html");

        return is_file($file) ? file_get_contents($file) : '';
    }

    /** Cambia {razon_social}, {ruc}, {direccion}, {correo}, {whatsapp}, {envio} y {envio_gratis} por los datos actuales */
    public static function reemplazar(string $html): string
    {
        $d = static::publicos();
        $t = config('tienda');
        $soles = fn ($n) => 'S/ '.rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $pendiente = '[por completar]';

        // Sin dirección: se quita la frase ", con domicilio en {direccion}" en vez de mostrar "[por completar]"
        if (blank($d['direccion'])) {
            $html = preg_replace('/,?\s*con domicilio en \{direccion\}/u', '', $html);
        }

        return strtr($html, array_map('e', [
            '{razon_social}' => $d['razon_social'],
            '{ruc}' => $d['ruc'] ?? $pendiente,
            '{direccion}' => $d['direccion'] ?? '',
            '{correo}' => $d['correo'] ?? $pendiente,
            '{whatsapp}' => preg_replace('/^51(\d{3})(\d{3})(\d{3})$/', '$1 $2 $3', $t['whatsapp']),
            '{envio}' => $soles(collect($t['envio']['zonas'])->first()['costo'] ?? 0),
            '{envio_gratis}' => $soles($t['envio']['gratis_desde']),
        ]));
    }
}
