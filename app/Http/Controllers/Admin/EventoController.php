<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventoRequest;
use App\Models\Evento;
use App\Services\EventoService;

class EventoController extends Controller
{
    public function index()
    {
        return view('admin.eventos.index', [
            'eventos' => Evento::orderByDesc('inicia_en')->get(),
            'recintos' => config('recintos'),
        ]);
    }

    public function crear()
    {
        return view('admin.eventos.crear', ['recintos' => config('recintos')]);
    }

    public function guardar(StoreEventoRequest $request, EventoService $servicio)
    {
        // Si el horario choca con otro evento, EventoSolapadoException vuelve al formulario con el error.
        $servicio->crear($request->validated() + ['publicado' => $request->boolean('publicado')]);

        return redirect('/admin/eventos')->with('ok', 'Evento creado');
    }

    public function destruir(Evento $evento, EventoService $servicio)
    {
        // Si el evento tiene ventas, EventoConVentasException vuelve al listado con el mensaje.
        $servicio->eliminar($evento);

        return redirect('/admin/eventos')->with('ok', 'Evento eliminado');
    }

    public function editar(Evento $evento)
    {
        return view('admin.eventos.editar', ['evento' => $evento, 'recintos' => config('recintos')]);
    }

    public function actualizar(StoreEventoRequest $request, Evento $evento, EventoService $servicio)
    {
        // El escenario no cambia después de crear el evento: los asientos ya están generados.
        $datos = $request->safe()->except('recinto') + ['publicado' => $request->boolean('publicado')];

        $servicio->actualizar($evento, $datos);

        return redirect('/admin/eventos')->with('ok', 'Evento actualizado');
    }
}
