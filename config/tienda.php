<?php

// Configuración comercial de D'esencia
return [
    'nombre' => env('TIENDA_NOMBRE', "D'esencia"),
    'moneda' => 'PEN',
    // Dónde se guardan fotos y videos: 'public' (el servidor, storage/app/public) o 'supabase' (Supabase Storage)
    'disco_fotos' => env('IMAGES_DISK', 'public'),
    // Por debajo de esta cantidad el panel avisa "stock bajo"
    'stock_bajo' => (int) env('STOCK_BAJO', 5),
    // Con esta cantidad o menos, la tienda muestra "¡Quedan solo N!" al cliente
    'stock_urgencia' => (int) env('STOCK_URGENCIA', 3),
    // Datos para pagar (valores iniciales). Se cambian en /admin → Ventas → Datos de pago, donde también se sube el QR de Yape.
    'pagos' => [
        'yape' => [
            'numero' => '959165627',
            'titular' => 'Elmer Trujillo Pineda',
            'qr' => null, // imagen del QR (storage/app/public/pagos)
        ],
        'transferencia' => [
            'banco' => 'BCP',
            'titular' => 'Elmer Trujillo Pineda',
            'cuenta' => '310-07653979-0-83',
            'cci' => '002-310-107653979083-11',
        ],
    ],
    'whatsapp' => env('TIENDA_WHATSAPP', '51915183103'),
    // Datos del proveedor para el Libro de Reclamaciones y las páginas legales.
    // Se completan en /admin → Sitio web → Datos legales (estos son solo los valores iniciales).
    'negocio' => [
        'razon_social' => null, // nombre o razón social que figura en SUNAT
        'ruc' => null,
        'direccion' => null,    // domicilio fiscal o dirección del negocio
        'correo' => null,       // correo donde llegan los reclamos y desde donde se responden
    ],
    'envio' => [
        'gratis_desde' => (float) env('ENVIO_GRATIS_DESDE', 150),
        // Todos los pedidos se envían por agencia Shalom
        'zonas' => [
            'provincia' => ['nombre' => 'Provincias (agencia Shalom)', 'costo' => (float) env('ENVIO_PROVINCIA', 15)],
        ],
    ],
    // Combo libre de decants: valores iniciales. Se cambian en /admin → Ventas → Combo libre
    'combo_libre' => [
        'activo' => true,
        'minimo' => 3,
        'maximo' => 10,
        'imagen' => null, // foto de la tarjeta "Crea tu combo libre" (se sube desde el panel)
        'descuentos' => [
            ['desde' => 3, 'porcentaje' => 5],
            ['desde' => 4, 'porcentaje' => 10],
            ['desde' => 5, 'porcentaje' => 15],
        ],
    ],
    // Sección "Así preparamos tu pedido" del inicio (video de TikTok + texto): valores iniciales.
    // Se cambian en /admin → Sitio web → Video de preparación.
    'preparacion' => [
        'activo' => true,
        // De dónde sale el video: 'tiktok' (reproductor de TikTok) o 'archivo' (video subido a la tienda;
        // se ve aunque el cliente tenga un bloqueador de anuncios)
        'fuente' => 'tiktok',
        'video' => null, // ruta del video subido (storage/app/public/videos)
        'tiktok_url' => 'https://www.tiktok.com/@desencia22/video/7697679780564552980',
        'etiqueta' => 'Transparencia',
        'titulo' => "Así preparamos tu pedido en D'esencia",
        'texto' => "Cada pedido se arma a mano: elegimos tu fragancia, revisamos su calidad y la preparamos con una presentación impecable.\n\n"
            ."Trabajamos solo con perfumes originales. Tus decants van en atomizadores de vidrio nuevos, sellados y rotulados, para que disfrutes variedad y exclusividad sin pagar de más.\n\n"
            .'Desde la selección hasta el empaque final cuidamos cada detalle, para que tu compra llegue segura a cualquier parte del Perú.',
        'pasos' => true, // mostrar los 4 pasos (frasco original, decantado, sellado, empaque) debajo del texto
    ],
    // Invitación al test "Encuentra tu perfume ideal" en el inicio (valores iniciales).
    // Se cambian en /admin → Sitio web → Test de perfumes, donde también se sube la imagen.
    'test_inicio' => [
        'activo' => true,
        'etiqueta' => 'Test de 1 minuto',
        'titulo' => '¿No sabes cuál elegir?',
        'titulo_acento' => 'Descubre tu perfume ideal.',
        'texto' => 'Responde 5 preguntas sencillas y te recomendamos los perfumes y decants que van contigo.',
        'boton' => 'Hacer el test',
        'imagen' => null, // si no hay, se dibujan tres frasquitos (storage/app/public/test)
    ],
    // Galería "Nuestros clientes" del inicio: textos iniciales.
    // Se cambian en /admin → Sitio web → Nuestros clientes → "Texto de la sección".
    'clientes' => [
        'activo' => true,
        'etiqueta' => 'Nuestros clientes',
        'titulo' => "Clientes que confían en D'esencia",
        'texto' => 'Cada pedido llega a alguien que eligió su fragancia con nosotros. Gracias por confiar en D’esencia y compartir tu foto: ¡tú también puedes aparecer aquí!',
    ],
    // Filtro "Familia olfativa" del catálogo. Cada producto entra en los grupos cuyas palabras
    // aparezcan en su familia (p. ej., "Ámbar dulce" → Dulce y Oriental). Sin tildes ni mayúsculas.
    'familias' => [
        'dulce' => ['nombre' => 'Dulce', 'palabras' => ['dulce', 'gourmand', 'vainilla', 'caramelo']],
        'amaderado' => ['nombre' => 'Amaderado', 'palabras' => ['amaderado', 'madera', 'oud', 'cuero', 'chipre']],
        'fresco' => ['nombre' => 'Fresco', 'palabras' => ['fresco', 'acuatico', 'aromatico', 'fougere', 'citrico', 'lavanda']],
        'oriental' => ['nombre' => 'Oriental y especiado', 'palabras' => ['oriental', 'especiado', 'ambar']],
        'floral' => ['nombre' => 'Floral', 'palabras' => ['floral']],
        'frutal' => ['nombre' => 'Frutal', 'palabras' => ['frutal']],
    ],
    'metodos_pago' => [
        'yape' => 'Yape',
        'transferencia' => 'Transferencia bancaria',
    ],
];
