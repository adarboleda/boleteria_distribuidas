<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

    // Cada regla de negocio rechazada queda en el log, con el usuario y el código.
    public function report(): bool
    {
        Log::warning('negocio.rechazado', [
            'codigo' => $this->codigo,
            'mensaje' => $this->getMessage(),
            'user_id' => auth()->id(),
        ]);

        return false;
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => $this->getMessage(),
                'codigo' => $this->codigo,
            ], 409);
        }

        return back()->withInput()->withErrors(['negocio' => $this->getMessage()]);
    }
}
