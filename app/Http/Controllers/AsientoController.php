<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Services\ReservaService;
use Illuminate\Http\Request;

class AsientoController extends Controller
{
    public function reservar(Request $request, ReservaService $servicio)
    {
        $datos = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:' . config('boleteria.max_asientos_por_persona')],
            'ids.*' => ['integer', 'distinct', 'exists:asientos,id'],
        ]);

        // Las excepciones de negocio se convierten en 409 en App\Exceptions\NegocioException.
        $servicio->reservar($request->user(), $datos['ids']);

        return response()->json(['ok' => true]);
    }

    public function liberar(Request $request, Asiento $asiento, ReservaService $servicio)
    {
        $servicio->liberar($request->user(), $asiento);

        return response()->json(['ok' => true]);
    }
}
