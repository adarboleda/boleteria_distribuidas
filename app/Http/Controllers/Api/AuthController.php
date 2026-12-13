<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Autenticación de la API con JWT (guard "api"). Entrega, consulta y revoca tokens.
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! $token = auth('api')->attempt($credenciales)) {
            Log::warning('jwt.login_fallido');

            return response()->json(['error' => 'Credenciales inválidas', 'codigo' => 'CREDENCIALES_INVALIDAS'], 401);
        }

        Log::info('jwt.emitido', ['user_id' => auth('api')->id()]);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'usuario' => auth('api')->user()->name,
        ]);
    }

    // El usuario sale del token (auth:api), no de la petición.
    public function me()
    {
        return response()->json(auth('api')->user()->only(['id', 'name', 'email', 'rol']));
    }

    public function logout()
    {
        auth('api')->logout();

        return response()->json(['mensaje' => 'Sesión cerrada correctamente']);
    }
}
