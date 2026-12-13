<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asiento;
use App\Services\ReservaService;
use Illuminate\Http\Request;

// Reservas por API. El usuario que reserva es el del token (lo pone el middleware jwt).
class ReservaController extends Controller
{
    public function __construct(private ReservaService $reservas)
    {
    }

    public function reservar(Request $request)
    {
        $datos = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:' . config('boleteria.max_asientos_por_persona')],
            'ids.*' => ['integer', 'distinct', 'exists:asientos,id'],
        ]);

        $this->reservas->reservar($request->user(), $datos['ids']);

        return response()->json(['ok' => true]);
    }

    public function liberar(Request $request, Asiento $asiento)
    {
        $this->reservas->liberar($request->user(), $asiento);

        return response()->json(['ok' => true]);
    }
}
