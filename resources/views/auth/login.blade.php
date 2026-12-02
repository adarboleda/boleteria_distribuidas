@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <div style="max-width:420px; margin:0 auto; background:#fff; padding:24px; border-radius:8px;">
        <h1 style="font-size:36px;">Iniciar sesión</h1>
        <form method="POST" action="/login">
            @csrf
            <div class="campo">
                <label for="email">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input id="password" type="password" name="password" required>
            </div>
            <button class="boton" type="submit" style="width:100%;">Entrar</button>
        </form>
        <p style="margin-top:16px;">¿No tienes cuenta? <a href="/registro">Crear cuenta</a></p>
    </div>
@endsection
