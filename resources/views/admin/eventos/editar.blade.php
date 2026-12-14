@extends('layouts.app')

@section('titulo', 'Editar evento')

@push('cabecera')
    <style>
        /* Fecha con calendario, y hora y minuto en listas separadas. */
        .fecha-hora { display: grid; grid-template-columns: minmax(0, 1fr) 84px 84px; gap: 8px; }
        .fecha-hora input, .fecha-hora select {
            width: 100%; padding: 10px 12px; border: 1px solid var(--borde); border-radius: 6px; background: #fff;
        }
    </style>
@endpush

@section('contenido')
    <div style="max-width:560px; background:#fff; padding:24px; border-radius:8px;">
        <h1 style="font-size:36px;">Editar evento</h1>

        <form method="POST" action="/admin/eventos/{{ $evento->id }}">
            @csrf
            @method('PUT')

            <div class="campo">
                <label for="nombre">Nombre del evento</label>
                <input id="nombre" type="text" name="nombre" value="{{ old('nombre', $evento->nombre) }}" maxlength="60" required>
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
                <label for="inicia_fecha">Inicio</label>
                <div class="fecha-hora">
                    <input id="inicia_fecha" type="date" aria-label="Fecha de inicio">
                    <select id="inicia_hora" aria-label="Hora de inicio"></select>
                    <select id="inicia_minuto" aria-label="Minuto de inicio"></select>
                </div>
                <input id="inicia_en" type="hidden" name="inicia_en" value="{{ old('inicia_en', $evento->inicia_en->format('Y-m-d\TH:i')) }}">
            </div>

            <div class="campo">
                <label for="termina_fecha">Fin</label>
                <div class="fecha-hora">
                    <input id="termina_fecha" type="date" aria-label="Fecha de fin">
                    <select id="termina_hora" aria-label="Hora de fin"></select>
                    <select id="termina_minuto" aria-label="Minuto de fin"></select>
                </div>
                <input id="termina_en" type="hidden" name="termina_en" value="{{ old('termina_en', $evento->termina_en->format('Y-m-d\TH:i')) }}">
            </div>

            <div class="campo">
                <label for="imagen_url">URL de la imagen</label>
                <input id="imagen_url" type="url" name="imagen_url" value="{{ old('imagen_url', $evento->imagen_url) }}" placeholder="https://...">
            </div>

            <div class="campo">
                <label>Localidades y precios</label>
                <p class="estado" style="margin:0 0 8px;">Los cambios de precio solo afectan a los asientos que todavía están libres.</p>
                @include('admin.eventos._localidades', [
                    'clave' => $evento->recinto,
                    'valores' => $evento->localidades ?? [],
                    'oculto' => false,
                ])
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
        (() => {
            const pad = (n) => String(n).padStart(2, '0');
            const aFecha = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

            // Fecha con calendario, y hora y minuto en listas. Las opciones anteriores al mínimo no se muestran.
            // minimo() devuelve { fecha: 'AAAA-MM-DD', h, m } o null.
            function campoFechaHora(prefijo, minimo) {
                const fecha = document.getElementById(prefijo + '_fecha');
                const hora = document.getElementById(prefijo + '_hora');
                const minuto = document.getElementById(prefijo + '_minuto');
                const oculto = document.getElementById(prefijo === 'inicia' ? 'inicia_en' : 'termina_en');

                // Valor actual del evento (o el que llegó por old()).
                if (oculto.value) {
                    const [dia, tiempo] = oculto.value.split('T');
                    fecha.value = dia;
                    hora.dataset.inicial = tiempo.slice(0, 2);
                    minuto.dataset.inicial = tiempo.slice(3, 5);
                }

                const actualizar = () => {
                    const limite = minimo();
                    const mismoDia = !!limite && fecha.value === limite.fecha;

                    if (limite) {
                        fecha.min = limite.fecha;
                        if (fecha.value && fecha.value < limite.fecha) fecha.value = '';
                    }

                    const horaActual = hora.value || hora.dataset.inicial || '';
                    const horas = [new Option('Hora', '')];
                    for (let h = 0; h < 24; h++) {
                        if (mismoDia && h < limite.h) continue;
                        horas.push(new Option(pad(h), pad(h)));
                    }
                    hora.replaceChildren(...horas);
                    if (horaActual && [...hora.options].some((o) => o.value === horaActual)) hora.value = horaActual;

                    const horaElegida = hora.value === '' ? -1 : Number(hora.value);
                    const minutoActual = minuto.value || minuto.dataset.inicial || '';
                    const minutos = [new Option('Min', '')];
                    for (let m = 0; m < 60; m++) {
                        if (mismoDia && horaElegida === limite.h && m < limite.m) continue;
                        minutos.push(new Option(pad(m), pad(m)));
                    }
                    minuto.replaceChildren(...minutos);
                    if (minutoActual && [...minuto.options].some((o) => o.value === minutoActual)) minuto.value = minutoActual;

                    delete hora.dataset.inicial;
                    delete minuto.dataset.inicial;

                    const nuevo = fecha.value && hora.value !== '' && minuto.value !== ''
                        ? `${fecha.value}T${hora.value}:${minuto.value}`
                        : '';
                    if (nuevo !== oculto.value) {
                        oculto.value = nuevo;
                        oculto.dispatchEvent(new Event('change'));
                    }
                };

                [fecha, hora, minuto].forEach((el) => el.addEventListener('change', actualizar));
                return { actualizar, oculto };
            }

            // Inicio: no antes de este momento. Si ya pasaron segundos del minuto actual, el mínimo es el siguiente.
            const inicio = campoFechaHora('inicia', () => {
                const ya = new Date();
                if (ya.getSeconds() > 0 || ya.getMilliseconds() > 0) ya.setMinutes(ya.getMinutes() + 1);
                return { fecha: aFecha(ya), h: ya.getHours(), m: ya.getMinutes() };
            });

            // Fin: al menos un minuto después del inicio.
            const fin = campoFechaHora('termina', () => {
                if (!inicio.oculto.value) return null;
                const base = new Date(inicio.oculto.value + ':00');
                base.setMinutes(base.getMinutes() + 1);
                return { fecha: aFecha(base), h: base.getHours(), m: base.getMinutes() };
            });

            inicio.oculto.addEventListener('change', fin.actualizar);
            inicio.actualizar();
            fin.actualizar();
            // Cada 30 segundos se quitan de las listas las horas que ya pasaron.
            setInterval(() => { inicio.actualizar(); fin.actualizar(); }, 30000);
        })();
    </script>
@endpush
