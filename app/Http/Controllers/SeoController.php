<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Combo;
use App\Models\Product;
use App\Services\ComboLibre;
use Illuminate\Http\Response;

/**
 * Para buscadores como Google:
 * - /sitemap.xml: lista de todas las páginas de la tienda (se actualiza sola al agregar productos)
 * - /robots.txt: qué páginas no deben aparecer en Google y dónde está el mapa del sitio
 *
 * Al publicar la tienda, registra el dominio en Google Search Console y envía tudominio/sitemap.xml
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $products = Product::active()->orderBy('id')->get();
        $lastProduct = $products->max('updated_at');

        $urls = [];
        $add = function (string $loc, $lastmod = null, string $freq = 'weekly', string $priority = '0.5', ?string $image = null) use (&$urls) {
            $urls[] = compact('loc', 'lastmod', 'freq', 'priority', 'image');
        };

        // Páginas principales
        $add(route('home'), $lastProduct, 'daily', '1.0');
        $add(route('catalog'), $lastProduct, 'daily', '0.9');
        foreach (Category::orderBy('sort_order')->get() as $c) {
            $add(route('category', $c->slug), $products->where('category_id', $c->id)->max('updated_at'), 'daily', '0.9');
        }
        $add(route('promotions'), $lastProduct, 'daily', '0.8');
        $add(route('combos'), null, 'weekly', '0.8');
        foreach (Combo::where('is_active', true)->orderBy('price')->get() as $combo) {
            $add(route('combos', $combo->slug), $combo->updated_at, 'weekly', '0.7');
        }
        if (ComboLibre::settings()['activo'] ?? false) {
            $add(route('combos', 'libre'), null, 'weekly', '0.7');
        }

        // Cada perfume y decant, con su foto (así también aparece en Google Imágenes)
        foreach ($products as $p) {
            $image = $p->imageUrl();
            $add(route('product', $p->slug), $p->updated_at, 'weekly', '0.8', $image ? url($image) : null);
        }

        // Test y páginas de información
        $add(route('quiz'), null, 'monthly', '0.7');
        $add(route('faq'), null, 'monthly', '0.5');
        $add(route('complaints.create'), null, 'yearly', '0.2');
        $add(route('legal.terms'), null, 'yearly', '0.2');
        $add(route('legal.privacy'), null, 'yearly', '0.2');

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            // Páginas privadas o sin valor para Google
            'Disallow: /admin',
            'Disallow: /api/',
            'Disallow: /checkout',
            'Disallow: /pedido/',
            'Disallow: /libro-de-reclamaciones/', // constancias de cada reclamo (el formulario sí se indexa)
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
