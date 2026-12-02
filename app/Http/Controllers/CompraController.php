<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Evento;
use App\Services\CompraService;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    // "Compras realizadas": compras del usuario y sus notificaciones locales (RF-13).
    public function index(Request $request)
    {
        return view('compras.index', [
            'compras' => $request->user()->compras()->with('evento')->latest()->get(),
            'notificaciones' => $request->user()->notifications()->latest()->get(),
        ]);
    }

    public function confirmar(Request $request, Evento $evento, CompraService $servicio)
    {
        $compra = $servicio->confirmar($request->user(), $evento);

        return redirect('/compras')->with('ok', "Compra confirmada. Total: $" . number_format($compra->total, 2));
    }

    public function cancelar(Request $request, Compra $compra, CompraService $servicio)
    {
        abort_unless($compra->user_id === $request->user()->id, 403);

        $servicio->cancelar($compra);

        return redirect('/compras')->with('ok', 'Compra cancelada');
    }
}
