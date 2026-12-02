<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Solo los administradores pueden entrar a las rutas de /admin (RF-03 del SRS).
class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user() || ! $request->user()->esAdmin()) {
            abort(403, 'Solo para administradores');
        }

        return $next($request);
    }
}
