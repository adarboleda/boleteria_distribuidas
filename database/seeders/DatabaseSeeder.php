<?php

namespace Database\Seeders;

use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Datos iniciales para cualquier compañero que clone el proyecto: usuarios de prueba y los eventos
// que ya estaban cargados. No incluye compras ni reservas de personas reales.
// Se puede ejecutar varias veces: cada evento se identifica por su nombre y no se duplica.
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
                'imagen_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR2AaBaxgrLud7_doI-K4W8_sA4Zj6YDeQT6rnYBlAe21983TSLTFxSqdRL&s=10',
                'inicia_en' => '2027-01-15 20:00:00',
                'termina_en' => '2027-01-15 23:00:00',
            ],
            [
                'nombre' => 'Obra de teatro: Hamlet',
                'recinto' => 'teatro_bolivar',
                'imagen_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ3xlR3mFi0lip7oQrQd9X1f6hKpDT5jAVn9_ZYb7pYTaGNfUJr43poMfgR&s=10',
                'inicia_en' => '2027-01-20 19:00:00',
                'termina_en' => '2027-01-20 21:00:00',
            ],
            [
                'nombre' => 'Concierto de verano en Quito',
                'recinto' => 'estadio_atahualpa',
                'imagen_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQGuct3fKYR6D8DYPncBnMp6To5G8C3RHpSX_FY1u_1D4eD6u5QMva7v0w&s=10',
                'inicia_en' => '2027-02-05 20:00:00',
                'termina_en' => '2027-02-05 23:00:00',
            ],
            [
                'nombre' => 'Festival de jazz del centro histórico',
                'recinto' => 'teatro_bolivar',
                'imagen_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTGuXtec3oBHhYlzefjn25jUWfCOZjgtudQnjbrK7fwiiMrx62y9lqG0wg&s=10',
                'inicia_en' => '2027-02-12 19:00:00',
                'termina_en' => '2027-02-12 21:00:00',
            ],
            [
                'nombre' => 'Noche de ópera',
                'recinto' => 'teatro_bolivar',
                'imagen_url' => 'https://images.squarespace-cdn.com/content/v1/5477b6e0e4b07ec2525f51b0/1790699924198-BFMKGL3SIRZBKPXJ1F2C/17-OBRA-QUEEN-A-NIGTH-AT-THE-OPERA.jpg?format=2500w',
                'inicia_en' => '2027-02-26 19:30:00',
                'termina_en' => '2027-02-26 21:30:00',
            ],
            [
                'nombre' => 'Gira acústica en el Atahualpa',
                'recinto' => 'estadio_atahualpa',
                'imagen_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQh58HklGChO65-fcrhFWIx-6PL1QpjCov2dS34MDa_9YiU_qHmfVtWURk&s=10',
                'inicia_en' => '2027-03-06 19:00:00',
                'termina_en' => '2027-03-06 22:00:00',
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
