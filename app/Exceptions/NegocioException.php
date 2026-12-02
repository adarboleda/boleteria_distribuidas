<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

// Base de las excepciones de negocio (RF-17).
// Cada subclase define su código. Así todas responden igual: HTTP 409 con
// el mensaje y el código, sin repetir el código de respuesta en cada clase.
abstract class NegocioException extends RuntimeException
{
    protected string $codigo = 'ERROR_NEGOCIO';

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'error' => $this->getMessage(),
                'codigo' => $this->codigo,
            ], 409);
        }

        return back()->withInput()->withErrors(['negocio' => $this->getMessage()]);
    }
}
