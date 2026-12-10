<?php

namespace Database\Seeders;

use App\Models\Evento;
use App\Services\EventoService;
use Illuminate\Database\Seeder;

// Eventos de demostración para ver el carrusel y la lista con varios eventos.
// Son ficticios: nombres, fechas e imágenes de prueba. Se puede ejecutar varias veces sin duplicar.
class EventosDemoSeeder extends Seeder
{
    public function run(): void
    {
        $eventos = [
            ['Concierto de verano en Quito', 'estadio_atahualpa', '2027-02-05 20:00', '2027-02-05 23:00', 'verano'],
            ['Festival de jazz del centro histórico', 'teatro_bolivar', '2027-02-12 19:00', '2027-02-12 21:00', 'jazz'],
            ['Noche de ópera', 'teatro_bolivar', '2027-02-26 19:30', '2027-02-26 21:30', 'opera'],
            ['Gira acústica en el Atahualpa', 'estadio_atahualpa', '2027-03-06 19:00', '2027-03-06 22:00', 'acustica'],
        ];

        $servicio = app(EventoService::class);

        foreach ($eventos as [$nombre, $recinto, $inicia, $termina, $semilla]) {
            if (Evento::where('nombre', $nombre)->exists()) {
                continue;
            }

            $servicio->crear([
                'nombre' => $nombre,
                'recinto' => $recinto,
                'imagen_url' => "https://picsum.photos/seed/{$semilla}/800/450",
                'inicia_en' => $inicia,
                'termina_en' => $termina,
                'publicado' => true,
            ]);
        }
    }
}
