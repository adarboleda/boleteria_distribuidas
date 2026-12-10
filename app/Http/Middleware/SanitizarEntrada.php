<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Limpia todas las entradas de texto antes de validarlas: quita etiquetas HTML y caracteres de
// control, y recorta y normaliza los espacios. Las contraseñas no se tocan.
class SanitizarEntrada
{
    private const SIN_LIMPIAR = ['password', 'password_confirmation', '_token'];

    public function handle(Request $request, Closure $next)
    {
        $request->merge($this->limpiar($request->except(self::SIN_LIMPIAR)));

        return $next($request);
    }

    private function limpiar(array $datos): array
    {
        foreach ($datos as $clave => $valor) {
            if (is_array($valor)) {
                $datos[$clave] = $this->limpiar($valor);
            } elseif (is_string($valor)) {
                $datos[$clave] = $this->limpiarTexto($valor);
            }
        }

        return $datos;
    }

    private function limpiarTexto(string $texto): string
    {
        $texto = strip_tags($texto);
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto) ?? $texto;

        return trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
    }
}
