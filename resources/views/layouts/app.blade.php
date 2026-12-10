<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Boletería') · Boletería en línea</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --negro: #161616;
            --morado: #683572;
            --morado-claro: #f5eef7;
            --papel: #ffffff;
            --gris: #f4f4f4;
            --texto: #484848;
            --texto-suave: #757575;
            --borde: #dcdcdc;
            --magenta: #683572;
            --error: #b42318;
            --display: 'Montserrat', system-ui, sans-serif;
            --cuerpo: 'Montserrat', system-ui, sans-serif;
        }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--cuerpo); color: var(--texto); background: var(--gris); }
        a { color: inherit; }
        button, input, select { font: inherit; }
        :focus-visible { outline: 3px solid var(--magenta); outline-offset: 2px; }

        .barra {
            background: var(--negro);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 24px;
            flex-wrap: wrap;
        }
        .marca { font-family: var(--display); font-weight: 600; font-size: 28px; text-decoration: none; letter-spacing: .02em; }
        .menu { display: flex; gap: 18px; align-items: center; flex-wrap: wrap; font-weight: 600; font-size: 15px; }
        .menu a { text-decoration: none; opacity: .9; }
        .menu a:hover { opacity: 1; text-decoration: underline; }
        .menu form { margin: 0; }
        .menu button { background: none; border: 0; color: #fff; cursor: pointer; padding: 0; font-weight: 600; }
        .cuenta { position: relative; }
        .cuenta summary { cursor: pointer; font-weight: 600; list-style: none; }
        .cuenta summary::-webkit-details-marker { display: none; }
        .cuenta summary::after { content: " ▾"; }
        .cuenta-menu {
            position: absolute; right: 0; top: calc(100% + 10px); z-index: 10;
            background: #fff; border-radius: 6px; box-shadow: 0 6px 18px rgba(0,0,0,.2); padding: 6px; min-width: 170px;
        }
        .cuenta-menu button { color: var(--texto); width: 100%; text-align: left; padding: 8px 10px; border-radius: 4px; }
        .cuenta-menu button:hover { background: var(--morado-claro); }

        .contenedor { max-width: 1200px; margin: 0 auto; padding: 24px 16px; }
        .aviso { padding: 12px 16px; border-left: 4px solid var(--morado); background: var(--papel); margin-bottom: 16px; }
        .aviso.error { border-color: var(--error); color: var(--error); }

        .boton {
            display: inline-block;
            background: var(--morado);
            color: #fff;
            border: 0;
            padding: 11px 20px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .boton:disabled { opacity: .45; cursor: not-allowed; }
        .boton.secundario { background: transparent; color: var(--morado); box-shadow: inset 0 0 0 2px var(--morado); }

        input[type=text], input[type=email], input[type=password], input[type=url], input[type=datetime-local], select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--borde);
            border-radius: 6px;
            background: #fff;
        }
        label { font-weight: 600; font-size: 14px; display: block; margin-bottom: 6px; }
        .campo { margin-bottom: 16px; }
        .error-campo { color: var(--error); font-size: 14px; margin-top: 4px; }

        h1, h2 { font-family: var(--display); font-weight: 600; line-height: 1.05; margin: 0 0 12px; }
        h1 { font-size: 44px; }
        h2 { font-size: 30px; }

        @media (max-width: 640px) {
            .barra { padding: 12px 16px; gap: 10px; }
            .marca { font-size: 24px; }
            .menu { gap: 8px 16px; font-size: 14px; }
            .contenedor { padding: 20px 16px; }
            h1 { font-size: 36px; }
            h2 { font-size: 26px; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation: none !important; }
        }
    </style>
    @stack('cabecera')
</head>
<body>
    <header class="barra">
        <a class="marca" href="/">BOLETERÍA<span>.</span></a>
        <nav class="menu">
            <a href="/">Eventos</a>
            @auth
                <a href="/compras">Compras realizadas</a>
                @if(auth()->user()->esAdmin())
                    <a href="/admin/eventos">Administrar eventos</a>
                @endif
                <details class="cuenta">
                    <summary>{{ auth()->user()->name }}</summary>
                    <div class="cuenta-menu">
                        <form method="POST" action="/logout">
                            @csrf
                            <button type="submit">Cerrar sesión</button>
                        </form>
                    </div>
                </details>
            @else
                <a href="/login">Iniciar sesión</a>
                <a href="/registro">Crear cuenta</a>
            @endauth
        </nav>
    </header>

    <main class="contenedor">
        @if(session('ok'))
            <div class="aviso">{{ session('ok') }}</div>
        @endif
        @if($errors->any())
            <div class="aviso error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('contenido')
    </main>

    @stack('scripts')
</body>
</html>
