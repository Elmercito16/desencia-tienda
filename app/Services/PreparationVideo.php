<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Sección "Así preparamos tu pedido" del inicio: video de TikTok + texto.
 * Se edita en /admin → Sitio web → Video de preparación.
 *
 * El video se muestra con el reproductor oficial de TikTok (iframe www.tiktok.com/player/v1/{id}).
 * Solo hace falta el número del video, que viene en el enlace:
 *   https://www.tiktok.com/@desencia22/video/7697679780564552980  →  7697679780564552980
 */
class PreparationVideo
{
    public static function settings(): array
    {
        return array_replace(config('tienda.preparacion'), array_filter(
            (array) Setting::get('preparacion', []),
            fn ($v) => $v !== null
        ));
    }

    /** Número del video a partir del enlace de TikTok (o null si el enlace no es de un video) */
    public static function videoId(?string $url): ?string
    {
        $url = trim((string) $url);
        if (preg_match('/^\d{10,25}$/', $url)) {
            return $url;
        }
        if (! preg_match('~^https?://([a-z0-9-]+\.)*tiktok\.com/~i', $url)) {
            return null;
        }
        if (preg_match('~/(?:video|v|embed(?:/v2)?|player/v1)/(\d{10,25})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /** ¿Es un enlace corto de la app (vm.tiktok.com/…, vt.tiktok.com/…, tiktok.com/t/…)? */
    public static function isShortLink(?string $url): bool
    {
        return (bool) preg_match('~^https?://(vm|vt)\.tiktok\.com/\w+|^https?://(www\.)?tiktok\.com/t/\w+~i', trim((string) $url));
    }

    /**
     * Los enlaces cortos que comparte la app no traen el número del video: se abre el enlace
     * y se lee la dirección completa a la que redirige TikTok.
     */
    public static function resolveShortLink(string $url): ?string
    {
        // Se siguen las redirecciones una por una (máximo 5) hasta llegar al enlace con el número del video
        $current = $url;
        try {
            for ($i = 0; $i < 5; $i++) {
                $response = Http::timeout(8)->withoutRedirecting()
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0'])->get($current);
                $next = $response->header('Location');
                if (! $response->redirect() || ! $next) {
                    break;
                }
                // Location puede venir sin dominio ("/@cuenta/video/…")
                $current = str_starts_with($next, '/') ? 'https://www.tiktok.com'.$next : $next;
                if (static::videoId($current)) {
                    return $current;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return static::videoId($current) ? $current : null;
    }

    /** URL del reproductor de TikTok: sin descripción ni videos sugeridos, en bucle */
    public static function playerUrl(string $id): string
    {
        return "https://www.tiktok.com/player/v1/{$id}?".http_build_query([
            'loop' => 1,
            'description' => 0,
            'music_info' => 0,
            'rel' => 0,
            'native_context_menu' => 0,
            'closed_caption' => 0,
        ]);
    }

    /** Lo que recibe la sección del inicio (resources/js/components/Preparation.jsx); null si está apagada */
    public static function forHome(): ?array
    {
        $s = static::settings();
        if (! $s['activo']) {
            return null;
        }
        $id = static::videoId($s['tiktok_url']);
        // Video subido a la tienda: se usa en lugar del reproductor de TikTok (ningún bloqueador lo afecta)
        $file = $s['fuente'] === 'archivo' && filled($s['video'])
            ? Storage::disk(Product::imageDisk())->url($s['video'])
            : null;

        return [
            'kicker' => $s['etiqueta'],
            'title' => $s['titulo'],
            // Párrafos separados por una línea en blanco
            'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', (string) $s['texto'])))),
            'steps' => (bool) $s['pasos'],
            'video' => $file,
            'player' => ! $file && $id ? static::playerUrl($id) : null,
            // El enlace a TikTok se muestra en ambos casos ("Ver más videos en TikTok")
            'tiktok_url' => $id ? $s['tiktok_url'] : null,
        ];
    }
}
