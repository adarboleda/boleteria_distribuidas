<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function mostrarRegistro()
    {
        return view('auth.registro');
    }

    public function registrar(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[\pL\s.\'-]+$/u'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Escribe tu nombre',
            'email.required' => 'Escribe tu correo',
            'name.regex' => 'El nombre solo puede tener letras, espacios, puntos, apóstrofes y guiones',
            'email.email' => 'El correo no es válido',
            'email.unique' => 'Ya existe una cuenta con ese correo. Inicia sesión.',
            'password.required' => 'Escribe una contraseña',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres',
            'password.confirmed' => 'Las contraseñas no coinciden',
        ]);

        $usuario = User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'rol' => 'cliente',
        ]);

        Auth::login($usuario);

        return redirect('/');
    }

    public function mostrarLogin(Request $request)
    {
        // Solo rutas internas (empiezan con "/" y no con "//") para evitar redirecciones externas.
        $siguiente = (string) $request->query('next', '');
        if (str_starts_with($siguiente, '/') && ! str_starts_with($siguiente, '//')) {
            $request->session()->put('url.intended', $siguiente);
        }

        return view('auth.login');
    }

    public function entrar(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($datos)) {
            return back()->withInput()->withErrors(['email' => 'Correo o contraseña incorrectos']);
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
