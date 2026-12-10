@extends('layouts.app')

@section('titulo', 'Administrar eventos')

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
        <h1 style="font-size:36px; margin:0;">Eventos</h1>
        <a class="boton" href="/admin/eventos/crear">Crear evento</a>
    </div>

    <div style="background:#fff; border-radius:8px; overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="text-align:left; border-bottom:2px solid var(--gris);">
                    <th style="padding:12px;">Evento</th>
                    <th style="padding:12px;">Escenario</th>
                    <th style="padding:12px;">Inicio</th>
                    <th style="padding:12px;">Fin</th>
                    <th style="padding:12px;">Publicado</th>
                    <th style="padding:12px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($eventos as $evento)
                    <tr style="border-bottom:1px solid var(--gris);">
                        <td style="padding:12px;"><a href="/eventos/{{ $evento->id }}">{{ $evento->nombre }}</a></td>
                        <td style="padding:12px;">{{ $recintos[$evento->recinto]['nombre'] }}</td>
                        <td style="padding:12px;">{{ $evento->inicia_en->format('d/m/Y H:i') }}</td>
                        <td style="padding:12px;">{{ $evento->termina_en->format('d/m/Y H:i') }}</td>
                        <td style="padding:12px;">{{ $evento->publicado ? 'Sí' : 'No' }}</td>
                        <td style="padding:12px; white-space:nowrap;">
                            <a href="/admin/eventos/{{ $evento->id }}/editar" style="color:var(--morado); font-weight:600;">Editar</a>
                            <form method="POST" action="/admin/eventos/{{ $evento->id }}" style="display:inline; margin:0 0 0 12px;"
                                  data-nombre="{{ $evento->nombre }}"
                                  onsubmit="return confirm('¿Eliminar «' + this.dataset.nombre + '»? Se borran el evento, sus asientos y sus compras. Los clientes recibirán un aviso y la devolución del total pagado. Esta acción no se puede deshacer.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background:none; border:0; color:var(--error); font-weight:600; cursor:pointer; padding:0;">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td style="padding:12px;" colspan="6">Todavía no hay eventos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
