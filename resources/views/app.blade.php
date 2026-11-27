<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @php
            // Vista previa al compartir por WhatsApp o Facebook. Cada producto manda la suya (StoreController::productMeta)
            $meta = array_merge([
                'title' => config('tienda.nombre').' · Perfumes y decants originales',
                'description' => 'Perfumes de diseñador y árabes 100% originales, decants sellados a mano y combos. Envíos a todo el Perú.',
                'image' => url('/img/og-imagen.png?v=2'),
                'url' => url()->current(),
                'type' => 'website',
                'price' => null,
            ], $meta ?? []);
        @endphp
        <meta name="description" content="{{ $meta['description'] }}">
        {{-- Dirección principal de la página (los filtros ?family=… no crean páginas duplicadas para Google) --}}
        <link rel="canonical" href="{{ $meta['url'] }}">
        @if (request()->routeIs('checkout', 'order', 'complaints.show', 'favorites'))
        {{-- Checkout, pedidos y constancias de reclamos: privados, no van a Google --}}
        <meta name="robots" content="noindex, nofollow">
        @endif
        @foreach ($jsonld ?? [] as $data)
        <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endforeach
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png?v=2">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
        <meta name="theme-color" content="#17130f">
        <meta property="og:site_name" content="{{ config('tienda.nombre') }}">
        <meta property="og:locale" content="es_PE">
        <meta property="og:type" content="{{ $meta['type'] }}">
        <meta property="og:url" content="{{ $meta['url'] }}">
        <meta property="og:title" content="{{ $meta['title'] }}">
        <meta property="og:description" content="{{ $meta['description'] }}">
        <meta property="og:image" content="{{ $meta['image'] }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        @if ($meta['price'])
        <meta property="product:price:amount" content="{{ number_format($meta['price'], 2, '.', '') }}">
        <meta property="product:price:currency" content="PEN">
        @endif
        <meta name="twitter:card" content="summary_large_image">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500;1,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
        @viteReactRefresh
        @vite(['resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
