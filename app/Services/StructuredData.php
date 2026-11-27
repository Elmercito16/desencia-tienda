<?php

namespace App\Services;

use App\Models\Product;

/**
 * Datos estructurados (schema.org, formato JSON-LD) para Google.
 * Con esto Google puede mostrar tus perfumes con precio y disponibilidad en los resultados.
 * Se imprimen en el HTML (app.blade.php), no dependen de JavaScript.
 * Puedes probarlos con la "Prueba de resultados enriquecidos" de Google cuando la tienda esté publicada.
 */
class StructuredData
{
    /** Producto + migas de pan (Inicio › Sección › Producto) */
    public static function product(Product $product, ?string $shareImage = null): array
    {
        $product->loadMissing(['category', 'variants']);
        $isDecant = $product->category?->type === 'decant';
        $url = route('product', $product->slug);
        $name = trim(($isDecant ? 'Decant ' : '').$product->brand.' '.$product->name);
        $prices = $product->variants->map(fn ($v) => $v->finalPrice());
        $inStock = $product->variants->contains(fn ($v) => $v->stock > 0);
        $availability = 'https://schema.org/'.($inStock ? 'InStock' : 'OutOfStock');

        // Todas las fotos (principal y galería) y la imagen para compartir
        $images = array_values(array_filter([...array_map(fn ($u) => url($u), $product->galleryUrls()), $shareImage]));

        $offers = $product->variants->count() > 1
            ? [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'PEN',
                'lowPrice' => number_format($prices->min(), 2, '.', ''),
                'highPrice' => number_format($prices->max(), 2, '.', ''),
                'offerCount' => $product->variants->count(),
                'availability' => $availability,
                'url' => $url,
            ]
            : [
                '@type' => 'Offer',
                'priceCurrency' => 'PEN',
                'price' => number_format((float) $prices->first(), 2, '.', ''),
                'availability' => $availability,
                'itemCondition' => 'https://schema.org/NewCondition',
                'url' => $url,
                'seller' => ['@type' => 'Organization', 'name' => config('tienda.nombre')],
            ];

        $sizes = $product->variants->pluck('size_ml')->sort()->implode(', ');

        return [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $name,
                'description' => $product->description ?: $product->notes,
                'image' => $images ?: null,
                'sku' => $product->slug,
                'brand' => ['@type' => 'Brand', 'name' => $product->brand],
                'category' => $product->category?->name,
                'size' => $sizes ? "$sizes ml" : null,
                'offers' => $prices->isNotEmpty() ? $offers : null,
            ]),
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_values(array_filter([
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => route('home')],
                    $product->category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => route('category', $product->category->slug)] : null,
                    ['@type' => 'ListItem', 'position' => $product->category ? 3 : 2, 'name' => $name, 'item' => $url],
                ])),
            ],
        ];
    }

    /** La tienda (para el inicio): nombre, logo y contacto */
    public static function store(): array
    {
        $negocio = Negocio::publicos();

        return [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'OnlineStore',
                'name' => config('tienda.nombre'),
                'legalName' => $negocio['razon_social'] ?? null,
                'url' => route('home'),
                'logo' => url('/img/icono-512.png'),
                'image' => url('/img/og-imagen.png?v=2'),
                'description' => 'Perfumes de diseñador y árabes 100% originales, decants sellados a mano y combos. Envíos a todo el Perú.',
                'email' => $negocio['correo'] ?? null,
                'telephone' => '+'.config('tienda.whatsapp'),
                'areaServed' => ['@type' => 'Country', 'name' => 'Perú'],
                'currenciesAccepted' => 'PEN',
                'paymentAccepted' => implode(', ', config('tienda.metodos_pago')),
            ]),
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => config('tienda.nombre'),
                'url' => route('home'),
                'inLanguage' => 'es-PE',
            ],
        ];
    }
}
