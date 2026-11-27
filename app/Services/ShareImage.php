<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Imagen para compartir un producto por WhatsApp/Facebook (1200 x 630):
 * foto del perfume sobre blanco + marca, nombre, tamaños y precio.
 *
 * Se genera una sola vez y se guarda en storage/app/public/compartir/{id}-{huella}.jpg.
 * La "huella" cambia si cambia la foto, el nombre o el precio, y entonces se genera una nueva.
 */
class ShareImage
{
    private const VERSION = 1; // súbelo si cambias el diseño, para regenerar todas

    private const W = 1200;

    private const H = 630;

    public static function url(Product $product): ?string
    {
        try {
            $product->loadMissing(['variants', 'category']);
            $disk = Storage::disk(Product::imageDisk());
            $photo = $product->imagePath();

            $fingerprint = substr(md5(json_encode([
                self::VERSION, $photo, $product->brand, $product->name, $product->category?->type,
                $product->variants->map(fn ($v) => [$v->size_ml, $v->price, $v->sale_price])->all(),
            ])), 0, 10);
            $path = "compartir/{$product->id}-{$fingerprint}.jpg";

            // Se recuerda que ya existe: así ver un producto no consulta el disco cada vez
            // (con Supabase Storage cada consulta es un viaje por internet)
            $known = 'compartir:'.Product::imageDisk().':'.$path;
            if (! Cache::has($known) && ! $disk->exists($path)) {
                foreach ($disk->files('compartir') as $old) {
                    if (str_starts_with(basename($old), $product->id.'-')) {
                        $disk->delete($old);
                    }
                }
                $source = $photo && $disk->exists($photo) ? $disk->get($photo) : null;
                $disk->put($path, self::render($product, $source));
            }
            Cache::forever($known, true);

            return url($disk->url($path));
        } catch (\Throwable $e) {
            Log::warning("No se pudo crear la imagen para compartir del producto {$product->id}: ".$e->getMessage());

            return null;
        }
    }

    /** Dibuja la imagen y devuelve el JPG */
    public static function render(Product $product, ?string $photo): string
    {
        $serif = resource_path('fonts/CormorantGaramond.ttf');
        $sans = resource_path('fonts/Jost.ttf');

        $img = imagecreatetruecolor(self::W, self::H);
        imagealphablending($img, true);
        $c = fn (string $hex) => imagecolorallocate($img, ...sscanf($hex, '#%02x%02x%02x'));
        $paper = $c('#fbf8f3');
        $white = $c('#ffffff');
        $ink = $c('#17130f');
        $muted = $c('#8a7f73');
        $gold = $c('#a8803f');
        $wine = $c('#7a1f2b');
        $line = $c('#e4dccf');

        // Fondo: foto sobre blanco a la izquierda, datos sobre crema a la derecha
        imagefilledrectangle($img, 0, 0, self::W, self::H, $paper);
        imagefilledrectangle($img, 0, 0, 599, self::H, $white);
        imagefilledrectangle($img, 600, 0, 603, self::H, $gold);

        $pic = $photo ? @imagecreatefromstring($photo) : false;
        if (! $pic && is_file(public_path('logo.png'))) {
            $pic = imagecreatefrompng(public_path('logo.png')); // sin foto: el frasco del logo
        }
        if ($pic) {
            self::fit($img, $pic, 520, 540, 300, 315);
            imagedestroy($pic);
        }

        // Textos
        $x = 650;
        $maxW = 500;
        $y = 120;

        $brand = mb_strtoupper((string) $product->brand);
        self::spaced($img, 22, $sans, $muted, $x, $y, $brand, 4);
        $y += 30;

        $lines = self::wrap((string) $product->name, $serif, 58, $maxW, 2);
        foreach ($lines as $l) {
            $y += 64;
            imagettftext($img, 58, 0, $x, $y, $ink, $serif, $l);
        }

        $isDecant = $product->category?->type === 'decant';
        $sizes = $product->variants->pluck('size_ml')->unique()->sort()->values();
        $sizeText = match (true) {
            $sizes->count() > 1 => $sizes->slice(0, -1)->implode(', ').' y '.$sizes->last().' ml',
            $sizes->count() === 1 => $sizes->first().' ml',
            default => '',
        };
        $y += 50;
        imagettftext($img, 24, 0, $x, $y, $muted, $sans, trim(($isDecant ? 'Decant' : 'Frasco original').($sizeText ? " · $sizeText" : '')));

        // Precio
        $cheapest = $product->variants->sortBy(fn ($v) => $v->finalPrice())->first();
        if ($cheapest) {
            $y += 95;
            $money = fn ($n) => 'S/ '.number_format((float) $n, 2);
            $px = $x;
            if ($product->variants->count() > 1) {
                $px += self::text($img, 26, $sans, $muted, $px, $y, 'Desde ') + 4;
            }
            self::text($img, 66, $serif, $gold, $px, $y, $money($cheapest->finalPrice()));

            // Oferta: precio anterior tachado + porcentaje, en la línea de abajo
            $offer = $cheapest->sale_price !== null && $cheapest->price > 0 && $cheapest->sale_price < $cheapest->price;
            if ($offer) {
                $y += 52;
                $px = $x;
                $pct = '-'.round(100 - $cheapest->sale_price * 100 / $cheapest->price).'%';
                $bw = self::textWidth($pct, $sans, 22) + 24;
                imagefilledrectangle($img, $px, $y - 30, $px + $bw, $y + 6, $wine);
                imagettftext($img, 22, 0, $px + 12, $y - 2, $white, $sans, $pct);
                $px += $bw + 16;
                $w = self::text($img, 26, $sans, $muted, $px, $y, 'Antes '.$money($cheapest->price));
                $sx = $px + self::textWidth('Antes ', $sans, 26);
                imagesetthickness($img, 2);
                imageline($img, $sx - 2, $y - 10, $px + $w + 2, $y - 10, $muted);
            }
        }

        // Pie: logo + nombre de la tienda
        imageline($img, $x, 520, self::W - 50, 520, $line);
        $fx = $x;
        if (is_file(public_path('img/logo-icono.png'))) {
            $logo = imagecreatefrompng(public_path('img/logo-icono.png'));
            self::fit($img, $logo, 52, 52, $fx + 26, 568);
            imagedestroy($logo);
            $fx += 64;
        }
        $fx += self::text($img, 34, $serif, $ink, $fx, 580, config('tienda.nombre', "D'esencia")) + 16;
        self::text($img, 19, $sans, $muted, $fx, 577, '100% originales');

        ob_start();
        imagejpeg($img, null, 86);
        imagedestroy($img);

        return ob_get_clean();
    }

    /** Pega $src escalado para caber en $maxW x $maxH, centrado en ($cx, $cy) */
    private static function fit($dst, $src, int $maxW, int $maxH, int $cx, int $cy): void
    {
        $s = min($maxW / imagesx($src), $maxH / imagesy($src));
        $w = (int) round(imagesx($src) * $s);
        $h = (int) round(imagesy($src) * $s);
        imagecopyresampled($dst, $src, (int) round($cx - $w / 2), (int) round($cy - $h / 2), 0, 0, $w, $h, imagesx($src), imagesy($src));
    }

    private static function textWidth(string $text, string $font, int $size): int
    {
        $b = imagettfbbox($size, 0, $font, $text);

        return (int) (max($b[2], $b[4]) - min($b[0], $b[6]));
    }

    /** Escribe y devuelve el ancho usado */
    private static function text($img, int $size, string $font, int $color, int $x, int $y, string $text): int
    {
        imagettftext($img, $size, 0, $x, $y, $color, $font, $text);

        return self::textWidth($text, $font, $size);
    }

    /** Texto con espacio entre letras (para la marca) */
    private static function spaced($img, int $size, string $font, int $color, int $x, int $y, string $text, int $gap): void
    {
        foreach (mb_str_split($text) as $ch) {
            imagettftext($img, $size, 0, $x, $y, $color, $font, $ch);
            $x += ($ch === ' ' ? (int) ($size * 0.35) : self::textWidth($ch, $font, $size)) + $gap;
        }
    }

    /** Parte el texto en líneas que quepan en $maxW (la última se corta con "…") */
    private static function wrap(string $text, string $font, int $size, int $maxW, int $maxLines): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $try = $current === '' ? $word : "$current $word";
            if ($current !== '' && self::textWidth($try, $font, $size) > $maxW) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $try;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = $lines[$maxLines - 1];
            while ($last !== '' && self::textWidth($last.'…', $font, $size) > $maxW) {
                $last = mb_substr($last, 0, -1);
            }
            $lines[$maxLines - 1] = rtrim($last).'…';
        }

        return $lines;
    }
}
