<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\IdentificarPeticion;
use App\Http\Middleware\SanitizarEntrada;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Detrás del túnel de Dev Tunnels, el dominio público llega en X-Forwarded-Host.
        // Confiar en ese encabezado hace que las redirecciones usen el dominio del túnel y no localhost.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Cada petición web y de API lleva un identificador de trazabilidad.
        $middleware->web(append: [IdentificarPeticion::class, SanitizarEntrada::class]);
        $middleware->api(append: [IdentificarPeticion::class]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Token JWT vencido, falso o revocado: 401 con código, no un error 500.
        $exceptions->render(function (JWTException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Token no válido o vencido',
                    'codigo' => 'TOKEN_INVALIDO',
                ], 401);
            }
        });
    })->create();
