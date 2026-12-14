@extends('layouts.app')

@section('titulo', 'Crear evento')

@push('cabecera')
    <style>
        .crear-grid { display: grid; grid-template-columns: minmax(0, 560px) minmax(0, 1fr); gap: 24px; align-items: start; }
        .crear-form { background: #fff; padding: 24px; border-radius: 8px; }
        /* Fecha con calendario, y hora y minuto en listas separadas. */
        .fecha-hora { display: grid; grid-template-columns: minmax(0, 1fr) 84px 84px; gap: 8px; }
        .fecha-hora input, .fecha-hora select {
            width: 100%; padding: 10px 12px; border: 1px solid var(--borde); border-radius: 6px; background: #fff;
        }
        /* Vista previa con el mismo aspecto que la tarjeta del evento. */
        .previa { position: sticky; top: 16px; }
        .previa-tarjeta { background: #fff; border-radius: 15px; overflow: hidden; outline: 1px solid var(--borde); outline-offset: -1px; }
        .previa-imagen {
            position: relative; aspect-ratio: 16/8; background: #2b2730; display: grid; place-items: center;
            color: var(--texto-suave); font-weight: 600; overflow: hidden;
        }
        .previa-fondo { position: absolute; inset: -30px; background: center / cover no-repeat; filter: blur(22px); }
        .previa-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; }
        /* Cada estado muestra solo su aviso: vacía, error o imagen cargada. */
        .previa-texto, .previa-vacio { display: none; }
        .previa-imagen[data-estado="vacia"] .previa-vacio,
        .previa-imagen[data-estado="error"] .previa-texto { display: block; }
        .previa-imagen:not([data-estado="cargada"]) .previa-img { display: none; }
        .previa-imagen:not([data-estado="cargada"]) .previa-fondo { display: none; }
        .previa-cuerpo { padding: 14px 16px 16px; }
        .previa-cuerpo b { display: block; font-family: var(--display); font-size: 24px; font-weight: 600; line-height: 1.1; color: var(--texto); overflow-wrap: anywhere; }
        .previa-cuerpo p { margin: 4px 0 0; color: var(--texto-suave); font-size: 15px; }
        .previa-vacio, .previa-texto { padding: 16px; text-align: center; }
        @media (max-width: 860px) {
            .crear-grid { grid-template-columns: 1fr; }
            .previa { position: static; }
        }
    </style>
@endpush

@section('contenido')
    <div class="crear-grid">
        <div class="crear-form">
            <h1 style="font-size:36px;">Crear evento</h1>

            <form method="POST" action="/admin/eventos">
                @csrf
                <div class="campo">
                    <label for="nombre">Nombre del evento</label>
                    <input id="nombre" type="text" name="nombre" value="{{ old('nombre') }}" maxlength="60" required>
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
                    <label for="inicia_fecha">Inicio</label>
                    <div class="fecha-hora">
                        <input id="inicia_fecha" type="date" aria-label="Fecha de inicio">
                        <select id="inicia_hora" aria-label="Hora de inicio"></select>
                        <select id="inicia_minuto" aria-label="Minuto de inicio"></select>
                    </div>
                    <input id="inicia_en" type="hidden" name="inicia_en" value="{{ old('inicia_en') }}">
                </div>

                <div class="campo">
                    <label for="termina_fecha">Fin</label>
                    <div class="fecha-hora">
                        <input id="termina_fecha" type="date" aria-label="Fecha de fin">
                        <select id="termina_hora" aria-label="Hora de fin"></select>
                        <select id="termina_minuto" aria-label="Minuto de fin"></select>
                    </div>
                    <input id="termina_en" type="hidden" name="termina_en" value="{{ old('termina_en') }}">
                </div>

                <div class="campo">
                    <label for="imagen_url">URL de la imagen</label>
                    <input id="imagen_url" type="url" name="imagen_url" value="{{ old('imagen_url') }}" placeholder="https://...">
                </div>

                <div class="campo">
                    <label>Localidades y precios</label>
                    <p class="estado" style="margin:0 0 8px;">Cambia el nombre y el precio de cada localidad del escenario elegido.</p>
                    @foreach($recintos as $clave => $recinto)
                        @include('admin.eventos._localidades', [
                            'clave' => $clave,
                            'valores' => [],
                            'oculto' => $clave !== old('recinto', array_key_first($recintos)),
                        ])
                    @endforeach
                </div>

                <div class="campo" style="display:flex; gap:8px; align-items:center;">
                    <input id="publicado" type="checkbox" name="publicado" value="1" @checked(old('publicado'))>
                    <label for="publicado" style="margin:0;">Publicar ahora</label>
                </div>

                <button class="boton" type="submit">Guardar evento</button>
            </form>
        </div>

        {{-- Vista previa: cómo se verá la tarjeta del evento en el panel principal. --}}
        <aside class="previa" aria-label="Vista previa del evento">
            <div class="previa-tarjeta">
                <div class="previa-imagen" id="previa-imagen" data-estado="vacia">
                    <div class="previa-fondo" id="previa-fondo"></div>
                    <img class="previa-img" id="previa-img" alt="">
                    <span class="previa-vacio">Escribe la URL de la imagen para verla aquí</span>
                    <span class="previa-texto" id="previa-texto">No se pudo cargar la imagen</span>
                </div>
                <div class="previa-cuerpo">
                    <b id="previa-nombre">Nombre del evento</b>
                    <p id="previa-lugar">Escenario por elegir</p>
                    <p id="previa-fecha">Fecha y hora por elegir</p>
                </div>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const pad = (n) => String(n).padStart(2, '0');
            const ahora = new Date();
            const hoy = `${ahora.getFullYear()}-${pad(ahora.getMonth() + 1)}-${pad(ahora.getDate())}`;

            // Fecha con calendario, y hora y minuto en listas. Las opciones anteriores al mínimo no se muestran:
            // si la fecha es la del mínimo, las horas empiezan en la hora mínima y los minutos en el minuto mínimo
            // (solo cuando la hora es la misma). minimo() devuelve { fecha: 'AAAA-MM-DD', h, m } o null.
            function campoFechaHora(prefijo, minimo) {
                const fecha = document.getElementById(prefijo + '_fecha');
                const hora = document.getElementById(prefijo + '_hora');
                const minuto = document.getElementById(prefijo + '_minuto');
                const oculto = document.getElementById(prefijo === 'inicia' ? 'inicia_en' : 'termina_en');

                // Valor que llega por old() tras un error de validación.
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

                    // Horas: desde la mínima si es el mismo día.
                    const horaActual = hora.value || hora.dataset.inicial || '';
                    const horas = [new Option('Hora', '')];
                    for (let h = 0; h < 24; h++) {
                        if (mismoDia && h < limite.h) continue;
                        horas.push(new Option(pad(h), pad(h)));
                    }
                    hora.replaceChildren(...horas);
                    if (horaActual && [...hora.options].some((o) => o.value === horaActual)) hora.value = horaActual;

                    // Minutos: desde el mínimo solo si la hora elegida es la misma hora mínima.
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
                return { actualizar, oculto, fecha, hora, minuto };
            }

            // Inicio: no antes de este momento.
            // El mínimo se calcula con la hora actual en cada revisión, no solo al cargar la página.
            const inicio = campoFechaHora('inicia', () => {
                const ya = new Date();
                // Si ya pasaron segundos del minuto actual, ese minuto ya es pasado: el inicio más temprano es el siguiente.
                if (ya.getSeconds() > 0 || ya.getMilliseconds() > 0) ya.setMinutes(ya.getMinutes() + 1);
                return { fecha: `${ya.getFullYear()}-${pad(ya.getMonth() + 1)}-${pad(ya.getDate())}`, h: ya.getHours(), m: ya.getMinutes() };
            });

            // Fin: al menos un minuto después del inicio.
            const fin = campoFechaHora('termina', () => {
                if (!inicio.oculto.value) return null;
                const base = new Date(inicio.oculto.value + ':00');
                base.setMinutes(base.getMinutes() + 1);
                return {
                    fecha: `${base.getFullYear()}-${pad(base.getMonth() + 1)}-${pad(base.getDate())}`,
                    h: base.getHours(),
                    m: base.getMinutes(),
                };
            });

            // Al cambiar el inicio se recalcula el fin; si el fin no tiene fecha, toma la del inicio.
            inicio.oculto.addEventListener('change', () => {
                const fechaFin = document.getElementById('termina_fecha');
                if (!fechaFin.value && inicio.oculto.value) fechaFin.value = inicio.oculto.value.slice(0, 10);
                fin.actualizar();
            });
            // Al elegir el minuto del inicio, el cursor pasa a la fecha del fin.
            document.getElementById('inicia_minuto').addEventListener('change', () => {
                if (inicio.oculto.value) document.getElementById('termina_fecha').focus();
            });

            // Por defecto el evento empieza hoy: así la lista de horas arranca en la hora actual.
            const inicioFecha = document.getElementById('inicia_fecha');
            if (!inicioFecha.value) inicioFecha.value = hoy;
            inicio.actualizar();
            fin.actualizar();
            // Cada 30 segundos se quitan de las listas las horas que ya pasaron.
            setInterval(() => { inicio.actualizar(); fin.actualizar(); }, 30000);
        })();

        // Vista previa: la imagen, el nombre, el lugar y la fecha se actualizan mientras se escribe.
        (() => {
            const url = document.getElementById('imagen_url');
            const nombre = document.getElementById('nombre');
            const contenedor = document.getElementById('previa-imagen');
            const img = document.getElementById('previa-img');
            const fondo = document.getElementById('previa-fondo');
            const titulo = document.getElementById('previa-nombre');

            const mostrarImagen = () => {
                const direccion = url.value.trim();
                if (!direccion) {
                    contenedor.dataset.estado = 'vacia';
                    img.removeAttribute('src');
                    fondo.style.backgroundImage = '';
                    return;
                }
                contenedor.dataset.estado = 'cargando';
                img.src = direccion;
                fondo.style.backgroundImage = `url('${direccion.replace(/'/g, '%27')}')`;
            };

            img.addEventListener('load', () => { contenedor.dataset.estado = 'cargada'; });
            img.addEventListener('error', () => { contenedor.dataset.estado = 'error'; });
            url.addEventListener('input', mostrarImagen);
            nombre.addEventListener('input', () => { titulo.textContent = nombre.value.trim() || 'Nombre del evento'; });

            // Lugar y fecha, con el mismo formato que la tarjeta del evento.
            const escenario = document.getElementById('recinto');
            const inicioOculto = document.getElementById('inicia_en');
            const lugar = document.getElementById('previa-lugar');
            const fecha = document.getElementById('previa-fecha');
            const meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

            const mostrarLugar = () => {
                const opcion = escenario.options[escenario.selectedIndex];
                lugar.textContent = opcion ? opcion.textContent : 'Escenario por elegir';
            };
            const mostrarFecha = () => {
                // El valor oculto tiene la forma "AAAA-MM-DDTHH:mm".
                const valor = inicioOculto.value;
                if (!valor) { fecha.textContent = 'Fecha y hora por elegir'; return; }
                const [dia, hora] = valor.split('T');
                const [anio, mes, d] = dia.split('-');
                fecha.textContent = `${d} ${meses[Number(mes) - 1]} ${anio} · ${hora} h`;
            };

            // Solo se muestran las localidades del escenario elegido.
            const mostrarLocalidades = () => {
                document.querySelectorAll('.localidades').forEach((tabla) => {
                    tabla.hidden = tabla.dataset.recinto !== escenario.value;
                });
            };

            escenario.addEventListener('change', () => { mostrarLugar(); mostrarLocalidades(); });
            inicioOculto.addEventListener('change', mostrarFecha);

            titulo.textContent = nombre.value.trim() || 'Nombre del evento';
            mostrarLugar();
            mostrarLocalidades();
            mostrarFecha();
            mostrarImagen();
        })();
    </script>
@endpush
