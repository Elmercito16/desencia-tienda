<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [HandleInertiaRequests::class]);

        // En Render la conexión segura (https) la recibe su proxy y la pasa al servidor:
        // se confía en él para que los enlaces, formularios y el panel usen https.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Las rutas /api siempre responden en JSON (también los errores de validación)
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));

        // Página 404 con el diseño de la tienda (no aplica al panel ni a la API)
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() === 404 && ! $request->is('api/*', 'admin', 'admin/*')) {
                return Inertia::render('NotFound')->toResponse($request)->setStatusCode(404);
            }

            return $response;
        });
    })->create();
