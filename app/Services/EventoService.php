<?php

namespace App\Services;

use App\Exceptions\EventoConVentasException;
use App\Exceptions\EventoSolapadoException;
use App\Models\Asiento;
use App\Models\Evento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EventoService
{
    // Crea el evento y genera todos sus asientos según el escenario elegido.
    public function crear(array $datos): Evento
    {
        return DB::transaction(function () use ($datos) {
            $hayChoque = Evento::queSeSolapan($datos['recinto'], $datos['inicia_en'], $datos['termina_en'])->first();

            if ($hayChoque) {
                throw new EventoSolapadoException(
                    "El horario se cruza con \"{$hayChoque->nombre}\" "
                    . "({$hayChoque->inicia_en->format('d/m/Y H:i')} - {$hayChoque->termina_en->format('d/m/Y H:i')})"
                );
            }

            $evento = Evento::create($datos);
            $this->generarAsientos($evento);

            Log::info('evento.creado', ['evento_id' => $evento->id, 'recinto' => $evento->recinto]);

            return $evento;
        });
    }

    // Actualiza nombre, fechas, imagen o publicación. El escenario no se cambia (ver el controlador).
    public function actualizar(Evento $evento, array $datos): Evento
    {
        return DB::transaction(function () use ($evento, $datos) {
            $hayChoque = Evento::queSeSolapan($evento->recinto, $datos['inicia_en'], $datos['termina_en'])
                ->where('id', '!=', $evento->id)
                ->first();

            if ($hayChoque) {
                throw new EventoSolapadoException(
                    "El horario se cruza con \"{$hayChoque->nombre}\" "
                    . "({$hayChoque->inicia_en->format('d/m/Y H:i')} - {$hayChoque->termina_en->format('d/m/Y H:i')})"
                );
            }

            $evento->update($datos);

            Log::info('evento.actualizado', ['evento_id' => $evento->id]);

            return $evento;
        });
    }

    // Elimina el evento y sus asientos. No se permite si ya tiene reservas o compras.
    public function eliminar(Evento $evento): void
    {
        DB::transaction(function () use ($evento) {
            $tieneVentas = $evento->compras()->exists()
                || $evento->asientos()->where('estado', '!=', 'libre')->exists();

            if ($tieneVentas) {
                throw new EventoConVentasException(
                    'No se puede eliminar: el evento ya tiene reservas o compras. Puedes despublicarlo.'
                );
            }

            $evento->asientos()->delete();
            $evento->delete();

            Log::info('evento.eliminado', ['evento_id' => $evento->id]);
        });
    }

    // Recorre localidades y bloques de config/recintos.php y crea un asiento por cada lugar.
    private function generarAsientos(Evento $evento): void
    {
        $recinto = $evento->configRecinto();

        foreach ($recinto['localidades'] as $localidad => $datos) {
            foreach ($datos['bloques'] as $bloque => $medidas) {
                for ($f = 1; $f <= $medidas['filas']; $f++) {
                    // Si el bloque tiene una sola fila (por ejemplo, un palco) la fila queda vacía.
                    $fila = $medidas['filas'] === 1 ? '' : 'F' . $f;

                    for ($numero = 1; $numero <= $medidas['asientos']; $numero++) {
                        Asiento::create([
                            'evento_id' => $evento->id,
                            'localidad' => $localidad,
                            'bloque' => $bloque,
                            'fila' => $fila,
                            'numero' => $numero,
                            'precio' => $datos['precio'],
                            'estado' => 'libre',
                        ]);
                    }
                }
            }
        }
    }
}
