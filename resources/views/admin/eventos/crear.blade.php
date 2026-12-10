@extends('layouts.app')

@section('titulo', 'Crear evento')

@section('contenido')
    <div style="max-width:560px; background:#fff; padding:24px; border-radius:8px;">
        <h1 style="font-size:36px;">Crear evento</h1>

        <form method="POST" action="/admin/eventos">
            @csrf
            <div class="campo">
                <label for="nombre">Nombre del evento</label>
                <input id="nombre" type="text" name="nombre" value="{{ old('nombre') }}" required>
            </div>

            <div class="campo">
                <label for="recinto">Escenario</label>
                <select id="recinto" name="recinto" required>
                    @foreach($recintos as $clave => $recinto)
                        <option value="{{ $clave }}" @selected(old('recinto') === $clave)>{{ $recinto['nombre'] }} ({{ $recinto['ciudad'] }})</option>
                    @endforeach
                </select>
            </div>

            <div class="campo">
                <label for="inicia_en">Inicio</label>
                <input id="inicia_en" type="datetime-local" name="inicia_en" value="{{ old('inicia_en') }}" required>
            </div>

            <div class="campo">
                <label for="termina_en">Fin</label>
                <input id="termina_en" type="datetime-local" name="termina_en" value="{{ old('termina_en') }}" required>
            </div>

            <div class="campo">
                <label for="imagen_url">URL de la imagen</label>
                <input id="imagen_url" type="url" name="imagen_url" value="{{ old('imagen_url') }}" placeholder="https://...">
            </div>

            <div class="campo" style="display:flex; gap:8px; align-items:center;">
                <input id="publicado" type="checkbox" name="publicado" value="1" @checked(old('publicado'))>
                <label for="publicado" style="margin:0;">Publicar ahora</label>
            </div>

            <button class="boton" type="submit">Guardar evento</button>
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
            // Tras elegir el inicio, el cursor pasa al fin. Se espera a que se cierre el calendario del inicio.
            const saltarAlFin = () => {
                fin.focus();
                try { fin.showPicker?.(); } catch (e) { /* el navegador puede impedir abrirlo sin clic */ }
            };
            inicio.addEventListener('change', () => {
                if (!inicio.value) return;
                fin.min = inicio.value > minimo ? inicio.value : minimo;
                setTimeout(saltarAlFin, 150);
            });
            inicio.addEventListener('blur', () => {
                if (inicio.value && document.activeElement !== fin) saltarAlFin();
            });
        })();
    </script>
@endpush
