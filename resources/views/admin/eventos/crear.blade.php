@extends('layouts.app')

@section('titulo', 'Crear evento')

@push('cabecera')
    <style>
        .crear-grid { display: grid; grid-template-columns: minmax(0, 560px) minmax(0, 1fr); gap: 24px; align-items: start; }
        .crear-form { background: #fff; padding: 24px; border-radius: 8px; }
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
                    <label for="inicia_en">Inicio</label>
                    <input id="inicia_en" type="datetime-local" name="inicia_en" value="{{ old('inicia_en') }}" required>
                </div>

                <div class="campo">
                    <label for="termina_en">Fin</label>
                    <input id="termina_en" type="datetime-local" name="termina_en" value="{{ old('termina_en') }}" required>
                    <p id="fin-aviso" class="error-campo" hidden></p>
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
            // El fin nunca puede quedar antes del inicio, ni el mismo día con una hora anterior.
            // Si lo hace, el formulario no se envía y el navegador muestra el motivo.
            const avisoFin = document.getElementById('fin-aviso');
            const sincronizarFechas = () => {
                fin.min = inicio.value && inicio.value > minimo ? inicio.value : minimo;
                // Una hora de fin igual o anterior al inicio se borra y se avisa: no se puede elegir.
                if (inicio.value && fin.value && fin.value <= inicio.value) {
                    fin.value = '';
                    avisoFin.textContent = 'La hora de fin debe ser posterior a la de inicio. Elige otra.';
                    avisoFin.hidden = false;
                } else {
                    avisoFin.hidden = true;
                }
            };
            ['input', 'change'].forEach((evento) => {
                inicio.addEventListener(evento, sincronizarFechas);
                fin.addEventListener(evento, sincronizarFechas);
            });
            inicio.addEventListener('change', () => {
                if (!inicio.value) return;
                setTimeout(saltarAlFin, 150);
            });
            sincronizarFechas();
            inicio.addEventListener('blur', () => {
                if (inicio.value && document.activeElement !== fin) saltarAlFin();
            });
        })();

        // Vista previa: la imagen y el nombre se actualizan mientras se escribe.
        (() => {
            const url = document.getElementById('imagen_url');
            const nombre = document.getElementById('nombre');
            const contenedor = document.getElementById('previa-imagen');
            const img = document.getElementById('previa-img');
            const fondo = document.getElementById('previa-fondo');
            const texto = document.getElementById('previa-texto');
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
            const inicioFecha = document.getElementById('inicia_en');
            const lugar = document.getElementById('previa-lugar');
            const fecha = document.getElementById('previa-fecha');
            const meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

            const mostrarLugar = () => {
                const opcion = escenario.options[escenario.selectedIndex];
                lugar.textContent = opcion ? opcion.textContent : 'Escenario por elegir';
            };
            const mostrarFecha = () => {
                // datetime-local entrega "AAAA-MM-DDTHH:mm".
                const valor = inicioFecha.value;
                if (!valor) { fecha.textContent = 'Fecha y hora por elegir'; return; }
                const [dia, hora] = valor.split('T');
                const [anio, mes, d] = dia.split('-');
                fecha.textContent = `${d} ${meses[Number(mes) - 1]} ${anio} · ${hora} h`;
            };

            escenario.addEventListener('change', mostrarLugar);
            inicioFecha.addEventListener('change', mostrarFecha);
            inicioFecha.addEventListener('input', mostrarFecha);

            titulo.textContent = nombre.value.trim() || 'Nombre del evento';
            mostrarLugar();
            mostrarFecha();
            mostrarImagen();
        })();
    </script>
@endpush
