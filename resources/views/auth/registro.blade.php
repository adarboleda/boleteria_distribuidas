@extends('layouts.app')

@section('titulo', 'Crear cuenta')

@section('contenido')
    <div style="max-width:420px; margin:0 auto; background:#fff; padding:24px; border-radius:8px;">
        <h1 style="font-size:36px;">Crear cuenta</h1>
        <form method="POST" action="/registro">
            @csrf
            <div class="campo">
                <label for="name">Nombre</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="campo">
                <label for="email">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="campo">
                <label for="password">Contraseña (mínimo 8 caracteres)</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div class="campo">
                <label for="password_confirmation">Repite la contraseña</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>
            <button class="boton" type="submit" style="width:100%;">Crear cuenta</button>
        </form>
    </div>
@endsection
