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
            font-size: clamp(44px, 7vw, 76px);
            margin: 0 0 6px;
            letter-spacing: -.01em;
        }
        .franja p {
            margin: 0 0 22px;
            color: #cfc8d8;
            font-size: 17px;
            max-width: 560px;
        }
        .busqueda {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            max-width: 760px;
        }
        .busqueda input,
        .busqueda select {
            border: 0;
            background: #fff;
            color: var(--texto);
            padding: 13px 14px;
            border-radius: 6px;
        }
        .busqueda input { flex: 1 1 260px; }
        .busqueda select { flex: 0 1 260px; }
        .busqueda button {
            background: #c79be0;
            color: var(--negro);
            border: 0;
            padding: 13px 20px;
            border-radius: 6px;
            font-weight: 800;
            cursor: pointer;
        }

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
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 1px 0 rgba(0,0,0,.04);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .boleto:hover, .boleto:focus-visible {
            transform: translateY(-3px);
            box-shadow: 0 14px 28px rgba(22,20,24,.14);
        }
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
            font-size: 30px;
            font-weight: 800;
        }
        .boleto-cuerpo {
            display: grid;
            grid-template-columns: 74px 1fr;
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
            padding: 14px 6px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .fecha b {
            font-family: var(--display);
            font-size: 40px;
            line-height: 1;
            font-weight: 800;
        }
        .fecha span { font-size: 13px; font-weight: 700; opacity: .9; }
        .info { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 4px; }
        .info h3 {
            font-family: var(--display);
            font-size: 26px;
            font-weight: 800;
            line-height: 1.05;
            margin: 0;
        }
        .info p { margin: 0; color: var(--texto-suave); font-size: 15px; }
        .info .ver {
            margin-top: 10px;
            color: var(--morado);
            font-weight: 700;
            font-size: 15px;
        }

        .vacio {
            background: #fff;
            border-radius: 10px;
            padding: 28px;
            text-align: center;
            color: var(--texto-suave);
        }

        @media (max-width: 560px) {
            .franja { margin: -24px -16px 22px; padding: 32px 18px 28px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .boleto { transition: none; }
            .boleto:hover, .boleto:focus-visible { transform: none; }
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
                        <div class="boleto-imagen sin">{{ $evento->nombre }}</div>
                    @endif

                    <div class="boleto-cuerpo">
                        <div class="fecha">
                            <b>{{ $evento->inicia_en->format('d') }}</b>
                            <span>{{ $meses[$evento->inicia_en->month - 1] }} {{ $evento->inicia_en->format('Y') }}</span>
                        </div>
                        <div class="info">
                            <h3>{{ $evento->nombre }}</h3>
                            <p>{{ $evento->configRecinto()['nombre'] }}</p>
                            <p>{{ $evento->inicia_en->format('H:i') }} h</p>
                            <span class="ver">Ver asientos</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
