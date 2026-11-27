<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ config('tienda.nombre') }}</title>
    <link rel="icon" type="image/png" href="/favicon-32.png?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #17130f; --muted: #6f655b; --gold: #a8803f; --line: #d9cfbf; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9e4dc; color: var(--ink); font: 400 14px/1.45 'Jost', system-ui, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .serif { font-family: 'Cormorant Garamond', Georgia, serif; }
        /* Barra de herramientas (no se imprime) */
        .toolbar { position: sticky; top: 0; z-index: 5; background: var(--ink); color: #f5efe6; padding: .8rem 1.2rem; display: flex; flex-wrap: wrap; gap: .8rem 1.2rem; align-items: center; }
        .toolbar a { color: #e6c98f; }
        .toolbar strong { font-weight: 600; }
        .toolbar form { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; margin: 0; }
        .toolbar select, .toolbar input[type=number] { font: inherit; padding: .35rem .5rem; border-radius: 8px; border: 1px solid #5a5048; background: #2a241e; color: #f5efe6; }
        .toolbar input[type=number] { width: 4.5rem; }
        .toolbar label { font-size: .85rem; color: #cfc5b6; display: inline-flex; gap: .4rem; align-items: center; }
        .btn { font: 600 .9rem 'Jost', sans-serif; border: 0; border-radius: 999px; padding: .55rem 1.2rem; cursor: pointer; background: #c9a25e; color: var(--ink); }
        .btn--ghost { background: transparent; color: #f5efe6; border: 1px solid #6a5f55; }
        .tip { font-size: .8rem; color: #bfb4a5; flex-basis: 100%; margin: 0; }
        .spacer { flex: 1; }
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; }
            .toolbar, .no-print { display: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    @yield('content')
</body>
</html>
