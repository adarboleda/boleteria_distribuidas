@extends('layouts.app')

@section('titulo', 'SB-Eventos')

@push('cabecera')
    <style>
        .franja {
            background: var(--negro);
            color: #fff;
            margin: -24px -16px 28px;
            padding: 44px 24px 36px;
        }
        .franja h1 {
            font-size: clamp(48px, 7vw, 84px);
            margin: 0 0 10px;
            letter-spacing: -.005em;
        }
        .franja p {
            margin: 0 0 26px;
            color: #cfc8d8;
            font-size: 17px;
            max-width: 560px;
        }
        /* Una sola barra continua: campo, escenario y botón comparten borde. */
        .busqueda {
            display: flex;
            max-width: 780px;
            background: #fff;
            border-radius: 50px;
            overflow: hidden;
            flex-wrap: wrap;
        }
        .busqueda input,
        .busqueda select {
            border: 0;
            background: transparent;
            color: var(--texto);
            padding: 15px 16px;
            border-radius: 0;
        }
        .busqueda input { flex: 1 1 260px; }
        .busqueda select { flex: 0 1 240px; border-left: 1px solid var(--borde); }
        .busqueda button {
            background: var(--morado);
            color: #fff;
            border: 0;
            padding: 15px 26px;
            font-weight: 600;
            cursor: pointer;
        }
        .busqueda button:hover { background: #4f2a57; }

        .encabezado-lista {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .encabezado-lista p { margin: 0; color: var(--texto-suave); font-weight: 600; }

        .boletos {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
            gap: 22px;
        }

        /* Boleto: imagen arriba, línea de corte punteada y cuerpo con la fecha a la izquierda. */
        .boleto {
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: inherit;
            outline: 1px solid var(--borde);
            outline-offset: -1px;
        }
        /* Al pasar, solo cambia el borde: sin elevar la tarjeta. */
        .boleto:hover, .boleto:focus-visible { outline-color: var(--morado); }
        .boleto-imagen {
            aspect-ratio: 16/8;
            background: #2a2730 center / cover no-repeat;
            position: relative;
        }
        .boleto-imagen.sin {
            display: grid;
            place-items: center;
            background: var(--morado);
            color: #fff;
            font-family: var(--display);
            font-size: 24px;
            font-weight: 600;
            line-height: 1.1;
            padding: 16px;
            text-align: center;
        }
        .boleto-cuerpo {
            display: flex;
            align-items: stretch;
            flex: 1 0 auto;
            position: relative;
        }
        .boleto-cuerpo::before {
            content: "";
            position: absolute;
            left: 74px;
            top: 0;
            bottom: 0;
            border-left: 2px dashed #d5cfdc;
        }
        .fecha {
            background: var(--morado);
            color: #fff;
            text-align: center;
            flex: 0 0 74px;
            padding: 14px 6px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .fecha b {
            font-family: var(--display);
            font-size: 40px;
            line-height: 1;
            font-weight: 600;
        }
        .fecha span { font-size: 13px; font-weight: 600; opacity: .9; }
        .info { flex: 1 1 auto; min-width: 0; padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 4px; }
        /* Títulos de máximo dos líneas; lo que sobre se corta con puntos suspensivos. */
        .recortar {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        /* El título reserva el alto de dos líneas; el lugar y la hora quedan centrados debajo. */
        .info h3 {
            font-family: var(--display);
            font-size: 26px;
            font-weight: 600;
            line-height: 1.05;
            min-height: 2.1em;
            margin: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .info .meta {
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 4px;
        }
        .info p { margin: 0; color: var(--texto-suave); font-size: 15px; }
        .info .ver {
            margin-top: auto;
            padding-top: 10px;
            color: var(--morado);
            font-weight: 600;
            font-size: 15px;
            text-decoration: underline;
            text-decoration-thickness: 2px;
            text-underline-offset: 3px;
        }

        /* Carrusel de destacados: se desliza con el dedo o la rueda; sin JavaScript. */
        .destacados {
            display: flex;
            gap: 16px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scrollbar-width: none;
            margin: 0 0 32px;
            padding-bottom: 8px;
        }
        .destacado {
            flex: 0 0 min(88%, 760px);
            aspect-ratio: 16/7;
            border-radius: 15px;
            overflow: hidden;
            position: relative;
            scroll-snap-align: start;
            background: #2b2730 center / cover no-repeat;
            color: #fff;
            text-decoration: none;
            display: flex;
            align-items: flex-end;
        }
        .destacado-texto {
            width: 100%;
            padding: 18px 22px;
            background: rgba(22, 22, 22, .6);
            display: grid;
            gap: 4px;
        }
        .destacado-texto b { font-size: 24px; font-weight: 600; line-height: 1.2; }
        .destacado-texto span { font-size: 14px; opacity: .9; }

        .vacio {
            background: #fff;
            border-radius: 10px;
            padding: 28px;
            text-align: center;
            color: var(--texto-suave);
        }

        @media (max-width: 560px) {
            .franja { margin: -20px -16px 22px; padding: 28px 18px 24px; }
            .franja h1 { font-size: 44px; }
            .franja p { font-size: 16px; margin-bottom: 20px; }
            /* En celular la búsqueda se apila: campo, escenario y botón a todo el ancho. */
            .busqueda { flex-direction: column; border-radius: 14px; }
            .busqueda input,
            .busqueda select { flex: none; width: 100%; border-left: 0; border-top: 1px solid var(--borde); }
            .busqueda input { border-top: 0; }
            .busqueda button { width: 100%; padding: 15px; border-radius: 0 0 14px 14px; }
            .boletos { grid-template-columns: 1fr; }
            .destacado { flex-basis: 90%; }
            .destacado-texto b { font-size: 20px; }
        }
    </style>
@endpush

@section('contenido')
    <section class="franja">
        <h1>Eventos en Quito</h1>
        <p>Elige tu evento, mira el mapa del escenario y reserva tus asientos en minutos.</p>

        <form method="GET" action="/" class="busqueda">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Busca por nombre del evento" aria-label="Buscar evento">
            <select name="recinto" aria-label="Escenario">
                <option value="">Todos los escenarios</option>
                @foreach($recintos as $clave => $recinto)
                    <option value="{{ $clave }}" @selected(request('recinto') === $clave)>{{ $recinto['nombre'] }}</option>
                @endforeach
            </select>
            <button type="submit">Buscar</button>
        </form>
    </section>

    @if($eventos->isNotEmpty())
        @php($meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'])
        <section class="destacados" aria-label="Eventos destacados">
            @foreach($eventos->take(5) as $destacado)
                <a class="destacado" href="/eventos/{{ $destacado->id }}"
                   style="background-image:url('{{ $destacado->imagen_url }}')">
                    <span class="destacado-texto">
                        <b>{{ $destacado->nombre }}</b>
                        <span>{{ $destacado->configRecinto()['nombre'] }} · {{ $destacado->inicia_en->format('d') }} {{ $meses[$destacado->inicia_en->month - 1] }} {{ $destacado->inicia_en->format('Y') }}</span>
                    </span>
                </a>
            @endforeach
        </section>
    @endif

    <div class="encabezado-lista">
        <h2 style="margin:0;">Próximos eventos</h2>
        <p>{{ $eventos->count() }} {{ $eventos->count() === 1 ? 'evento' : 'eventos' }}</p>
    </div>

    @if($eventos->isEmpty())
        <div class="vacio">No hay eventos activos con esos filtros. Prueba con otro nombre o escenario.</div>
    @else
        @php($meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'])
        <div class="boletos">
            @foreach($eventos as $evento)
                <a class="boleto" href="/eventos/{{ $evento->id }}">
                    @if($evento->imagen_url)
                        <div class="boleto-imagen" style="background-image:url('{{ $evento->imagen_url }}')" role="img" aria-label="{{ $evento->nombre }}"></div>
                    @else
                        <div class="boleto-imagen sin"><span class="recortar">{{ $evento->nombre }}</span></div>
                    @endif

                    <div class="boleto-cuerpo">
                        <div class="fecha">
                            <b>{{ $evento->inicia_en->format('d') }}</b>
                            <span>{{ $meses[$evento->inicia_en->month - 1] }} {{ $evento->inicia_en->format('Y') }}</span>
                        </div>
                        <div class="info">
                            <h3 title="{{ $evento->nombre }}"><span class="recortar">{{ $evento->nombre }}</span></h3>
                            <div class="meta">
                                <p>{{ $evento->configRecinto()['nombre'] }}</p>
                                <p>{{ $evento->inicia_en->format('H:i') }} h</p>
                            </div>
                            <span class="ver">Ver asientos</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        // Carrusel de destacados: cambia de evento cada 4 segundos. Se pausa al pasar el mouse o
        // al enfocar una tarjeta, y no se mueve si el sistema pide reducir el movimiento.
        (() => {
            const carrusel = document.querySelector('.destacados');
            if (!carrusel || carrusel.children.length < 2) return;

            const tarjetas = [...carrusel.children];
            const reducirMovimiento = matchMedia('(prefers-reduced-motion: reduce)').matches;
            let indice = 0;
            let pausado = false;

            const irA = (n) => {
                indice = n;
                carrusel.scrollTo({ left: tarjetas[n].offsetLeft - carrusel.offsetLeft, behavior: reducirMovimiento ? 'auto' : 'smooth' });
            };

            setInterval(() => {
                if (!pausado) irA((indice + 1) % tarjetas.length);
            }, 4000);

            // Si la persona desliza a mano, el siguiente cambio sale de la tarjeta visible.
            carrusel.addEventListener('scroll', () => {
                const cercana = tarjetas.reduce((mejor, t, i) =>
                    Math.abs(t.offsetLeft - carrusel.offsetLeft - carrusel.scrollLeft) <
                    Math.abs(tarjetas[mejor].offsetLeft - carrusel.offsetLeft - carrusel.scrollLeft) ? i : mejor, 0);
                indice = cercana;
            }, { passive: true });

            carrusel.addEventListener('mouseenter', () => pausado = true);
            carrusel.addEventListener('mouseleave', () => pausado = false);
            carrusel.addEventListener('focusin', () => pausado = true);
            carrusel.addEventListener('focusout', () => pausado = false);
        })();
    </script>
@endpush
