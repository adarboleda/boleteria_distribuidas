@extends('layouts.app')

@section('titulo', 'Editar evento')

@section('contenido')
    <div style="max-width:560px; background:#fff; padding:24px; border-radius:8px;">
        <h1 style="font-size:36px;">Editar evento</h1>

        <form method="POST" action="/admin/eventos/{{ $evento->id }}">
            @csrf
            @method('PUT')

            <div class="campo">
                <label for="nombre">Nombre del evento</label>
                <input id="nombre" type="text" name="nombre" value="{{ old('nombre', $evento->nombre) }}" required>
            </div>

            <div class="campo">
                <label for="recinto_visible">Escenario</label>
                <select id="recinto_visible" disabled>
                    @foreach($recintos as $clave => $recinto)
                        <option value="{{ $clave }}" @selected($evento->recinto === $clave)>{{ $recinto['nombre'] }} ({{ $recinto['ciudad'] }})</option>
                    @endforeach
                </select>
                <p class="estado" style="margin:6px 0 0;">El escenario no se puede cambiar: los asientos ya están creados.</p>
            </div>

            <div class="campo">
                <label for="inicia_en">Inicio</label>
                <input id="inicia_en" type="datetime-local" name="inicia_en"
                       value="{{ old('inicia_en', $evento->inicia_en->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="campo">
                <label for="termina_en">Fin</label>
                <input id="termina_en" type="datetime-local" name="termina_en"
                       value="{{ old('termina_en', $evento->termina_en->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="campo">
                <label for="imagen_url">URL de la imagen</label>
                <input id="imagen_url" type="url" name="imagen_url" value="{{ old('imagen_url', $evento->imagen_url) }}" placeholder="https://...">
            </div>

            <div class="campo" style="display:flex; gap:8px; align-items:center;">
                <input id="publicado" type="checkbox" name="publicado" value="1" @checked(old('publicado', $evento->publicado))>
                <label for="publicado" style="margin:0;">Publicado</label>
            </div>

            {{-- El escenario viaja oculto para que la validación lo acepte; el servidor usa el que ya tiene el evento. --}}
            <input type="hidden" name="recinto" value="{{ $evento->recinto }}">

            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
                <button class="boton" type="submit">Guardar cambios</button>
                <a href="/admin/eventos" style="font-weight:600;">Cancelar</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        // No se pueden elegir fechas anteriores a este momento (hora local del navegador).
        (() => {
            const pad = (n) => String(n).padStart(2, '0');
            const ahora = new Date();
            const minimo = `${ahora.getFullYear()}-${pad(ahora.getMonth() + 1)}-${pad(ahora.getDate())}T${pad(ahora.getHours())}:${pad(ahora.getMinutes())}`;
            const inicio = document.getElementById('inicia_en');
            const fin = document.getElementById('termina_en');

            inicio.min = minimo;
            fin.min = minimo;
            // El fin no puede ser anterior al inicio elegido.
            inicio.addEventListener('change', () => { if (inicio.value) fin.min = inicio.value > minimo ? inicio.value : minimo; });
        })();
    </script>
@endpush
