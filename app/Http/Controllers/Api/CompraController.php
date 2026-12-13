<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\Evento;
use App\Services\CompraService;
use Illuminate\Http\Request;

// Compras por API. Cada operación se hace con el usuario del token.
class CompraController extends Controller
{
    public function __construct(private CompraService $compras)
    {
    }

    public function index(Request $request)
    {
        return response()->json(
            $request->user()->compras()->with('evento:id,nombre')->latest()
                ->get(['id', 'evento_id', 'subtotal', 'descuento', 'iva', 'total', 'estado'])
        );
    }

    public function confirmar(Request $request, Evento $evento)
    {
        $compra = $this->compras->confirmar($request->user(), $evento);

        return response()->json($compra->only(['id', 'subtotal', 'descuento', 'iva', 'total', 'estado']), 201);
    }

    public function cancelar(Request $request, Compra $compra)
    {
        abort_unless($compra->user_id === $request->user()->id, 403);

        $this->compras->cancelar($compra);

        return response()->json(['ok' => true]);
    }
}
