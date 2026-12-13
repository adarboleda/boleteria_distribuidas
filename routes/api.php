<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\ReservaController;
use Illuminate\Support\Facades\Route;

// API con autenticación JWT (tymon/jwt-auth). El inicio de sesión es público, con límite de intentos.
// Todo lo que está dentro del grupo "auth:api" exige un token válido en "Authorization: Bearer <token>".
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/reservas', [ReservaController::class, 'reservar'])->middleware('throttle:reservas');
    Route::delete('/asientos/{asiento}/reserva', [ReservaController::class, 'liberar'])->middleware('throttle:reservas');

    Route::post('/eventos/{evento}/compras', [CompraController::class, 'confirmar']);
    Route::get('/compras', [CompraController::class, 'index']);
    Route::post('/compras/{compra}/cancelar', [CompraController::class, 'cancelar']);
});
