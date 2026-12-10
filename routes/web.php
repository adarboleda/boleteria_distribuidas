<?php

use App\Http\Controllers\Admin\EventoController as AdminEventoController;
use App\Http\Controllers\AsientoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Panel principal con los eventos activos
Route::get('/', [HomeController::class, 'index']);

// Autenticación
Route::get('/registro', [AuthController::class, 'mostrarRegistro']);
Route::post('/registro', [AuthController::class, 'registrar']);
Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
Route::post('/login', [AuthController::class, 'entrar']);
Route::post('/logout', [AuthController::class, 'salir']);

// Mapa de asientos de un evento
Route::get('/eventos/{evento}', [EventoController::class, 'mapa']);

// Reservas y compras (necesitan sesión)
Route::middleware(['auth'])->group(function () {
    Route::post('/eventos/{evento}/reservar', [AsientoController::class, 'reservar'])->middleware('throttle:reservas');
    Route::delete('/asientos/{asiento}/reserva', [AsientoController::class, 'liberar'])->middleware('throttle:reservas');

    Route::post('/eventos/{evento}/comprar', [CompraController::class, 'confirmar']);
    Route::get('/compras', [CompraController::class, 'index']);
    Route::post('/compras/{compra}/cancelar', [CompraController::class, 'cancelar']);
});

// Administración de eventos (solo admin)
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/eventos', [AdminEventoController::class, 'index']);
    Route::get('/eventos/crear', [AdminEventoController::class, 'crear']);
    Route::post('/eventos', [AdminEventoController::class, 'guardar']);
    Route::get('/eventos/{evento}/editar', [AdminEventoController::class, 'editar']);
    Route::put('/eventos/{evento}', [AdminEventoController::class, 'actualizar']);
    Route::delete('/eventos/{evento}', [AdminEventoController::class, 'destruir']);
});
