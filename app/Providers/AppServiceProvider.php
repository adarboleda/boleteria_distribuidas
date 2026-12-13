<?php

namespace App\Providers;

use App\Services\Precios\DescuentoPorGrupo;
use App\Services\Precios\EstrategiaPrecio;
use App\Services\Precios\SinDescuento;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Elige la estrategia de precio según config/boleteria.php (ESTRATEGIA_PRECIO en .env).
    // Para cambiarla basta con el valor de configuración; los servicios no cambian.
    public function register(): void
    {
        $this->app->bind(EstrategiaPrecio::class, fn () => match (config('boleteria.estrategia_precio')) {
            'grupo' => new DescuentoPorGrupo(config('boleteria.grupo_minimo'), config('boleteria.descuento_grupo')),
            default => new SinDescuento(),
        });
    }

    public function boot(): void
    {
        // Máximo 10 solicitudes de reserva por minuto y por persona (RF-15).
        RateLimiter::for('reservas', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
