<?php

namespace App\Http\Middleware;

use App\Services\Negocio;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** Plantilla raíz: resources/views/app.blade.php */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** Datos disponibles en todas las páginas (usePage().props.tienda) */
    public function share(Request $request): array
    {
        $t = config('tienda');

        return [
            ...parent::share($request),
            'tienda' => [
                'nombre' => $t['nombre'],
                'whatsapp' => $t['whatsapp'],
                'envio_gratis_desde' => $t['envio']['gratis_desde'],
                'zonas' => $t['envio']['zonas'],
                'metodos_pago' => $t['metodos_pago'],
                // Con esta cantidad o menos se muestra "¡Quedan solo N!"
                'stock_urgencia' => $t['stock_urgencia'],
            ],
            // Razón social, RUC y dirección para el pie de página (se editan en /admin → Sitio web → Datos legales)
            'negocio' => fn () => Negocio::publicos(),
        ];
    }
}
