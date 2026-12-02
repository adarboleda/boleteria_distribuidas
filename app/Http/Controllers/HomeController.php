<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Panel principal: eventos activos (publicados y que aún no terminan).
    public function index(Request $request)
    {
        $consulta = Evento::activos()->orderBy('inicia_en');

        if ($request->filled('q')) {
            $consulta->where('nombre', 'ilike', '%' . $request->input('q') . '%');
        }

        if ($request->filled('recinto')) {
            $consulta->where('recinto', $request->input('recinto'));
        }

        return view('home', [
            'eventos' => $consulta->get(),
            'recintos' => config('recintos'),
        ]);
    }
}
