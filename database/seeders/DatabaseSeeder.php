<?php

namespace Database\Seeders;

use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@boleteria.test'],
            ['name' => 'Administrador', 'password' => Hash::make('admin12345'), 'rol' => 'admin'],
        );

        User::updateOrCreate(
            ['email' => 'cliente@boleteria.test'],
            ['name' => 'Cliente Demo', 'password' => Hash::make('cliente123'), 'rol' => 'cliente'],
        );

        $servicio = app(EventoService::class);

        $eventos = [
            [
                'nombre' => 'Karol G - Viajando por el mundo',
                'recinto' => 'estadio_atahualpa',
                'imagen_url' => 'https://picsum.photos/seed/karolg/800/450',
                'inicia_en' => '2027-01-15 20:00:00',
                'termina_en' => '2027-01-15 23:00:00',
            ],
            [
                'nombre' => 'Obra de teatro: Hamlet',
                'recinto' => 'teatro_bolivar',
                'imagen_url' => 'https://picsum.photos/seed/hamlet/800/450',
                'inicia_en' => '2027-01-20 19:00:00',
                'termina_en' => '2027-01-20 21:00:00',
            ],
        ];

        foreach ($eventos as $datos) {
            if (Evento::where('nombre', $datos['nombre'])->exists()) {
                continue;
            }

            $servicio->crear($datos + ['publicado' => true]);
        }
    }
}
