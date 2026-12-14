@extends('layouts.app')

@section('titulo', $evento->nombre)

@push('cabecera')
    <style>
        .cabecera-evento { text-align: center; margin-bottom: 20px; }
        .cabecera-evento h1 { font-size: 38px; margin-bottom: 4px; }
        .cabecera-evento p { margin: 0; font-weight: 600; color: var(--texto-suave); }

        /* Imagen del evento: banda ancha con el nombre y los datos sobre ella. */
        .evento-banner {
            position: relative; margin: 0 0 20px; border-radius: 15px; overflow: hidden; aspect-ratio: 16/5;
            background: #2b2730; display: flex; align-items: flex-end;
        }
        .evento-banner-fondo {
            position: absolute; inset: -30px; background: center / cover no-repeat; filter: blur(22px);
        }
        .evento-banner-img {
            position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain;
        }
        .evento-banner-texto {
            position: relative; z-index: 1; width: 100%; margin: 0; padding: 18px 22px;
            background: rgba(22, 22, 22, .6); color: #fff;
        }
        .evento-banner-texto h1 { font-size: 36px; margin: 0 0 4px; color: #fff; }
        .evento-banner-texto p { margin: 0; font-weight: 600; color: #e6e1ec; }
        @media (max-width: 560px) {
            .evento-banner { aspect-ratio: 16/9; }
            .evento-banner-texto { padding: 14px 16px; }
            .evento-banner-texto h1 { font-size: 26px; }
        }

        .leyenda { display: flex; justify-content: center; gap: 22px; flex-wrap: wrap; margin: 14px 0 20px; font-size: 13px; font-weight: 700; }
        .leyenda span { display: inline-flex; align-items: center; gap: 8px; }
        .leyenda i { width: 18px; height: 18px; border-radius: 50%; display: inline-block; }

        .escena { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 24px; align-items: start; }
        .lienzo { background: #fff; border-radius: 8px; padding: 12px; position: relative; min-height: 420px; }
        .lienzo svg { width: 100%; height: auto; display: block; }
        .lienzo.estadio { background: #1d1c22; }
        .lienzo.estadio h2, .lienzo.estadio .fila small { color: #ece9f2; }
        .lienzo.estadio .fila small { color: #a9a5b4; }
        .zona { cursor: pointer; transition: filter .15s ease; }
        .zona:hover, .zona:focus-visible { filter: brightness(1.15); outline: none; }
        .zona-fija { pointer-events: none; }

        .tooltip {
            position: absolute; pointer-events: none; display: none;
            background: #fff; color: var(--texto); padding: 8px 12px; border-radius: 6px;
            box-shadow: 0 6px 18px rgba(0,0,0,.18); font-size: 14px; white-space: nowrap; z-index: 5;
        }
        .tooltip strong { display: block; font-family: var(--display); font-size: 18px; }

        .vista-bloque { display: none; }
        .vista-bloque.activa { display: block; }
        .vista-cabecera { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
        .vista-cabecera h2 { font-size: 26px; margin: 0; }
        .filas { display: grid; gap: 8px; justify-content: center; overflow-x: auto; padding: 8px 0; }
        .fila { display: flex; gap: 6px; justify-content: center; align-items: center; }
        .fila small { width: 34px; text-align: right; font-weight: 700; color: var(--texto-suave); font-size: 12px; }

        .asiento {
            width: 26px; height: 26px; border-radius: 50%; border: 2px solid #b9b3c2; background: #fff;
            cursor: pointer; padding: 0; flex: 0 0 auto;
        }
        .asiento.mio { background: var(--magenta); border-color: var(--magenta); }
        .asiento.ocupado { cursor: not-allowed; background: #8a8a93; border-color: #5f5f68; }
        .asiento:hover:not(:disabled) { transform: scale(1.12); }
        .asiento:disabled { cursor: not-allowed; }

        .pedido { background: #fff; border-radius: 10px; position: sticky; top: 16px; overflow: hidden; }
        .pedido-cabecera { background: var(--negro); color: #fff; padding: 14px 18px; }
        .pedido-cabecera h2 { font-size: 26px; margin: 0; }
        .pedido-cabecera p { margin: 2px 0 0; color: #cfc8d8; font-size: 14px; }
        .pedido-cuerpo { padding: 16px 18px 18px; }
        .pedido-cuerpo .vacio { background: transparent; padding: 18px 0; }
        .pedido ul { list-style: none; padding: 0; margin: 0 0 14px; }
        .pedido li { display: grid; grid-template-columns: 1fr auto auto; gap: 8px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--gris); }
        .pedido li small { display: block; color: var(--texto-suave); }
        .quitar { background: none; border: 0; color: var(--error); font-size: 18px; cursor: pointer; padding: 4px; }
        .totales { display: grid; grid-template-columns: 1fr auto; gap: 4px 12px; text-align: right; margin: 6px 0 16px; padding-top: 12px; border-top: 2px dashed #d5cfdc; }
        .totales .total { font-family: var(--display); font-weight: 800; color: var(--morado); font-size: 30px; line-height: 1; padding-top: 4px; }
        .vacio { text-align: center; color: var(--texto-suave); background: var(--gris); padding: 12px; border-radius: 6px; }
        .estado { font-size: 14px; color: var(--texto-suave); margin-top: 10px; min-height: 20px; }
        .aviso {
            margin: 0 auto 16px; max-width: 560px; padding: 12px 18px; border-radius: 8px;
            background: #ffd23f; color: #3b2600; border: 2px solid #ffb703; font-weight: 700;
            font-size: 16px; text-align: center; box-shadow: 0 6px 18px rgba(255,183,3,.35);
        }
        .aviso[hidden] { display: none; }

        @media (max-width: 860px) {
            .escena { grid-template-columns: 1fr; }
            .pedido { position: static; }
        }
    </style>
@endpush

@section('contenido')
    @if($evento->imagen_url)
        <figure class="evento-banner">
            {{-- Fondo: la misma imagen, ampliada y desenfocada, para llenar el espacio sobrante. --}}
            <div class="evento-banner-fondo" style="background-image:url('{{ $evento->imagen_url }}')" aria-hidden="true"></div>
            {{-- Imagen completa, sin recortar. --}}
            <img class="evento-banner-img" src="{{ $evento->imagen_url }}" alt="Imagen del evento {{ $evento->nombre }}">
            <figcaption class="evento-banner-texto">
                <h1>{{ $evento->nombre }}</h1>
                <p>{{ $recinto['nombre'] }}, {{ $recinto['ciudad'] }} · {{ $evento->inicia_en->format('d/m/Y · H:i') }}</p>
            </figcaption>
        </figure>
    @else
        <div class="cabecera-evento">
            <h1>{{ $evento->nombre }}</h1>
            <p>{{ $recinto['nombre'] }}, {{ $recinto['ciudad'] }}</p>
            <p>{{ $evento->inicia_en->format('d/m/Y · H:i') }}</p>
        </div>
    @endif

    <div class="leyenda" aria-label="Leyenda">
        <span><i style="background:var(--magenta)"></i>Tu asiento</span>
        <span><i style="background:#fff; border:2px solid #b9b3c2"></i>Disponible</span>
        <span><i style="background:#8a8a93; border:2px solid #5f5f68"></i>No disponible</span>
    </div>

    <div class="escena">
        <section>
            <div class="lienzo {{ $recinto['tipo'] }}" id="lienzo">
                <div class="tooltip" id="tooltip"><strong id="tooltip-nombre"></strong><span id="tooltip-precio"></span></div>

                <div id="vista-general">
                    <svg viewBox="0 0 1000 700" role="img" aria-label="Mapa del escenario">
                        @if($recinto['tipo'] === 'estadio')
                            <ellipse cx="500" cy="350" rx="330" ry="215" fill="#2b2a31"/>
                            @foreach($recinto['campo'] ?? [] as $c)
                                <rect x="{{ $c['x'] }}" y="{{ $c['y'] }}" width="{{ $c['w'] }}" height="{{ $c['h'] }}" rx="3" fill="{{ $c['color'] }}" stroke="#16151a" stroke-width="2" class="zona-fija"/>
                                <text x="{{ $c['x'] + $c['w'] / 2 }}" y="{{ $c['y'] + $c['h'] / 2 + 5 }}" text-anchor="middle" fill="#fff" font-family="Barlow Condensed, sans-serif" font-weight="700" font-size="{{ $c['w'] < 50 ? 13 : 18 }}" class="zona-fija">{{ $c['texto'] }}</text>
                            @endforeach
                        @endif

                        <rect x="{{ $recinto['escenario']['x'] }}" y="{{ $recinto['escenario']['y'] }}" width="{{ $recinto['escenario']['w'] }}" height="{{ $recinto['escenario']['h'] }}" rx="6" fill="#5a5a5a"/>
                        <text x="{{ $recinto['escenario']['x'] + $recinto['escenario']['w'] / 2 }}" y="{{ $recinto['escenario']['y'] + $recinto['escenario']['h'] / 2 + 8 }}" text-anchor="middle" fill="#fff" font-family="Barlow Condensed, Arial Narrow, sans-serif" font-weight="800" font-size="24">ESCENARIO</text>

                        

                        @foreach($zonas['gradas'] as $grada)
                            <path d="{{ $grada['d'] }}" fill="#3a3942" class="zona-fija"/>
                        @endforeach

                        @if(isset($recinto['gradas_texto']))
                            <text x="500" y="92" text-anchor="middle" fill="#9b98a4" font-family="Barlow Condensed, sans-serif" font-weight="700" font-size="18" letter-spacing="3" class="zona-fija">{{ $recinto['gradas_texto'] }}</text>
                        @endif

                        @foreach($zonas['zonas'] as $z)
                            <g class="zona" tabindex="0" role="button" aria-label="{{ $z['nombre'] }} bloque {{ $z['bloque'] }}"
                               data-localidad="{{ $z['localidad'] }}" data-nombre="{{ $z['nombre'] }}" data-bloque="{{ $z['bloque'] }}" data-precio="{{ $z['precio'] }}">
                                <path d="{{ $z['d'] }}" fill="{{ $z['color'] }}" stroke="#16151a" stroke-width="2"/>
                                <text x="{{ $z['lx'] }}" y="{{ $z['ly'] + 6 }}" text-anchor="middle" fill="#fff" font-family="Barlow Condensed, sans-serif" font-weight="700" font-size="{{ $z['pequena'] ? 13 : 20 }}" class="zona-fija">{{ $z['etiqueta'] }}</text>
                            </g>
                        @endforeach
                    </svg>
                </div>

                <div id="vista-bloque" class="vista-bloque">
                    <div class="vista-cabecera">
                        <button type="button" class="boton secundario" id="volver">Volver al mapa</button>
                        <h2 id="bloque-titulo"></h2>
                    </div>
                    <div class="aviso" id="aviso-bloque" role="alert" hidden></div>
                    <div class="filas" id="filas"></div>
                </div>
            </div>
            <div class="estado" id="estado" role="status" aria-live="polite"></div>
        </section>

        <aside class="pedido" aria-labelledby="pedido-titulo">
            <div class="pedido-cabecera">
                <h2 id="pedido-titulo">Detalle del pedido</h2>
                <p>Máximo {{ $max }} asientos por persona</p>
            </div>
            <div class="pedido-cuerpo">
                <div id="lista"></div>
                <div class="totales" id="totales"></div>
                <button type="button" class="boton" id="siguiente" style="width:100%;" disabled>Siguiente</button>
                <p class="estado" id="mensaje"></p>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.19.0/dist/echo.iife.js"></script>
    <script>
        const EVENTO_ID = {{ $evento->id }};
        const MAX = {{ $max }};
        const IVA = {{ $iva }};
        const RECINTO = @json($recinto);
        const CSRF = document.querySelector('meta[name=csrf-token]').content;

        // Estado de cada asiento, indexado por id.
        const asientos = {};
        @json($asientos->values()).forEach((a) => asientos[a.id] = a);

        let vista = null; // null = mapa general; si no, { localidad, bloque }

        const lienzo = document.getElementById('lienzo');
        const tooltip = document.getElementById('tooltip');
        const mensaje = document.getElementById('mensaje');

        function mios() {
            return Object.values(asientos).filter((a) => a.mio);
        }

        // Dentro de la vista de un bloque el aviso aparece sobre los asientos; si no, en el panel del pedido.
        function mostrarError(texto) {
            const aviso = document.getElementById('aviso-bloque');
            aviso.textContent = texto;
            aviso.hidden = !texto;
            mensaje.textContent = vista ? '' : texto;
        }

        // ---- Mapa general: hover muestra nombre y precio, clic abre los asientos del bloque ----
        document.querySelectorAll('.zona').forEach((zona) => {
            zona.addEventListener('mousemove', (e) => {
                const rect = lienzo.getBoundingClientRect();
                tooltip.style.display = 'block';
                tooltip.style.left = (e.clientX - rect.left + 14) + 'px';
                tooltip.style.top = (e.clientY - rect.top + 14) + 'px';
                document.getElementById('tooltip-nombre').textContent = zona.dataset.nombre;
                document.getElementById('tooltip-precio').textContent = 'Precio: $' + zona.dataset.precio;
            });
            zona.addEventListener('mouseleave', () => tooltip.style.display = 'none');
            zona.addEventListener('click', () => abrirBloque(zona.dataset.localidad, zona.dataset.bloque));
            zona.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    abrirBloque(zona.dataset.localidad, zona.dataset.bloque);
                }
            });
        });

        function abrirBloque(localidad, bloque) {
            vista = { localidad, bloque };
            tooltip.style.display = 'none';
            document.getElementById('vista-general').style.display = 'none';
            document.getElementById('vista-bloque').classList.add('activa');
            dibujarBloque();
        }

        document.getElementById('volver').addEventListener('click', () => {
            vista = null;
            document.getElementById('vista-bloque').classList.remove('activa');
            document.getElementById('vista-general').style.display = 'block';
        });

        // ---- Vista de asientos del bloque elegido ----
        function dibujarBloque() {
            if (!vista) return;

            const lista = Object.values(asientos).filter((a) => a.localidad === vista.localidad && a.bloque === vista.bloque);
            document.getElementById('bloque-titulo').textContent = (lista[0]?.localidad_nombre ?? vista.localidad) + ' · Bloque ' + vista.bloque;

            const filas = {};
            lista.forEach((a) => (filas[a.fila] = filas[a.fila] || []).push(a));

            const contenedor = document.getElementById('filas');
            contenedor.innerHTML = '';

            Object.keys(filas).forEach((fila) => {
                const fila_el = document.createElement('div');
                fila_el.className = 'fila';

                const etiqueta = document.createElement('small');
                etiqueta.textContent = fila;
                fila_el.appendChild(etiqueta);

                filas[fila].sort((x, y) => x.numero - y.numero).forEach((a) => {
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.className = 'asiento ' + claseEstado(a);
                    boton.title = a.codigo + ' · $' + a.precio.toFixed(2);
                    boton.setAttribute('aria-label', 'Asiento ' + a.codigo);
                    boton.dataset.id = a.id;
                    boton.disabled = a.estado !== 'libre' && !a.mio;
                    boton.addEventListener('click', () => alHacerClicEnAsiento(a));
                    fila_el.appendChild(boton);
                });

                contenedor.appendChild(fila_el);
            });
        }

        function claseEstado(a) {
            if (a.mio) return 'mio';
            if (a.estado !== 'libre') return 'ocupado';
            return 'libre';
        }

        async function alHacerClicEnAsiento(a) {
            mostrarError('');

            if (a.mio) {
                await liberar(a.id);
                return;
            }

            if (mios().length + 1 > MAX) {
                mostrarError('Solo puedes tener ' + MAX + ' asientos por evento');
                return;
            }

            await reservar([a.id]);
        }

        async function reservar(ids) {
            const respuesta = await fetch('/eventos/' + EVENTO_ID + '/reservar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ ids }),
            });

            if (respuesta.status === 401) {
                window.location.href = '/login?next=' + encodeURIComponent(window.location.pathname);
                return;
            }

            if (!respuesta.ok) {
                const datos = await respuesta.json().catch(() => ({}));
                if (respuesta.status === 419) {
                    mostrarError('Tu sesión caducó. Recarga la página e inténtalo de nuevo.');
                } else if (respuesta.status === 429) {
                    mostrarError('Hiciste demasiadas reservas seguidas. Espera un minuto e inténtalo de nuevo.');
                } else {
                    mostrarError(datos.error || 'Ese asiento ya no está disponible. Elige otro.');
                }
                return;
            }

            ids.forEach((id) => { asientos[id].estado = 'reservado'; asientos[id].mio = true; });
            pintar();
        }

        async function liberar(id) {
            const respuesta = await fetch('/asientos/' + id + '/reserva', {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            });

            if (!respuesta.ok) {
                const datos = await respuesta.json().catch(() => ({}));
                mostrarError(datos.error || 'No se pudo quitar el asiento');
                return;
            }

            asientos[id].estado = 'libre';
            asientos[id].mio = false;
            pintar();
        }

        // ---- Detalle del pedido ----
        function pintarPedido() {
            const seleccion = mios().sort((x, y) => x.localidad.localeCompare(y.localidad) || x.codigo.localeCompare(y.codigo));
            const lista = document.getElementById('lista');
            const boton = document.getElementById('siguiente');

            if (seleccion.length === 0) {
                lista.innerHTML = '<div class="vacio">No has seleccionado asientos</div>';
                document.getElementById('totales').innerHTML = '';
                boton.disabled = true;
                return;
            }

            // El nombre de la localidad lo escribe el administrador: se escapa antes de ir al HTML.
            const escapar = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
            lista.innerHTML = '<ul>' + seleccion.map((a) =>
                '<li><div>' + escapar(a.localidad_nombre) + '<small>Asiento: ' + a.codigo + '</small></div>' +
                '<span>$' + a.precio.toFixed(2) + '</span>' +
                '<button type="button" class="quitar" data-id="' + a.id + '" aria-label="Quitar ' + a.codigo + '">✖</button></li>'
            ).join('') + '</ul>';

            lista.querySelectorAll('.quitar').forEach((b) => b.addEventListener('click', () => liberar(b.dataset.id)));

            const subtotal = seleccion.reduce((suma, a) => suma + a.precio, 0);
            const iva = subtotal * IVA;
            document.getElementById('totales').innerHTML =
                '<span>Subtotal</span><span>$' + subtotal.toFixed(2) + '</span>' +
                '<span>IVA 15%</span><span>$' + iva.toFixed(2) + '</span>' +
                '<span class="total">Total</span><span class="total">$' + (subtotal + iva).toFixed(2) + '</span>';

            boton.disabled = false;
        }

        document.getElementById('siguiente').addEventListener('click', async () => {
            const boton = document.getElementById('siguiente');
            boton.disabled = true;
            mostrarError('');

            const respuesta = await fetch('/eventos/' + EVENTO_ID + '/comprar', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            });

            if (respuesta.redirected) {
                window.location = respuesta.url;
                return;
            }

            const datos = await respuesta.json().catch(() => ({}));
            mostrarError(datos.error || 'No se pudo completar la compra');
            boton.disabled = false;
        });

        function pintar() {
            if (vista) {
                dibujarBloque();
            }
            pintarPedido();
        }

        // ---- Tiempo real: Echo escucha los cambios de asientos de este evento ----
        const reverbPublico = @json(config('boleteria.reverb_publico'));
        const echo = new Echo({
            broadcaster: 'reverb',
            key: '{{ config('broadcasting.connections.reverb.key') }}',
            wsHost: reverbPublico.host || window.location.hostname,
            wsPort: reverbPublico.port,
            forceTLS: reverbPublico.tls,
            enabledTransports: reverbPublico.tls ? ['ws', 'wss'] : ['ws'],
        });

        echo.channel('evento.' + EVENTO_ID).listen('AsientoActualizado', (e) => {
            const a = asientos[e.asientoId];
            if (!a) return;

            a.estado = e.estado;
            if (e.estado === 'libre') {
                a.mio = false;
            }

            pintar();
        });

        pintarPedido();
    </script>
@endpush
