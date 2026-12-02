<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Asigna un identificador a cada petición (RNF-10) y lo agrega a todos sus logs.
// Así se puede seguir una misma petición en los registros.
class IdentificarPeticion
{
    public function handle(Request $request, Closure $next)
    {
        $id = (string) Str::uuid();

        Log::withContext(['request_id' => $id]);

        $respuesta = $next($request);
        $respuesta->headers->set('X-Request-Id', $id);

        return $respuesta;
    }
}
