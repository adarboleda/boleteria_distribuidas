<?php

namespace Database\Seeders;

use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Datos iniciales para cualquier compañero que clone el proyecto: usuarios de prueba y los eventos
// de database/seeders/datos/eventos.json. No incluye compras ni reservas de personas reales.
// Se puede ejecutar varias veces: cada evento se identifica por su nombre y no se duplica.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->usuario('admin@boleteria.test', 'Administrador', 'admin12345', 'admin');
        $this->usuario('cliente@boleteria.test', 'Cliente Demo', 'cliente123', 'cliente');

        $servicio = app(EventoService::class);

        foreach ($this->eventos() as $datos) {
            if (Evento::where('nombre', $datos['nombre'])->exists()) {
                continue;
            }

            $servicio->crear($datos + ['publicado' => true]);
        }
    }

    private function usuario(string $email, string $nombre, string $clave, string $rol): void
    {
        User::updateOrCreate(
            ['email' => $email],
            ['name' => $nombre, 'password' => Hash::make($clave), 'rol' => $rol],
        );
    }

    private function eventos(): array
    {
        return json_decode(file_get_contents(__DIR__.'/datos/eventos.json'), true, 512, JSON_THROW_ON_ERROR);
    }
}
