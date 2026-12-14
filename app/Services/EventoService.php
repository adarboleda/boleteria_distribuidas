<?php

namespace App\Services;

use App\Exceptions\EventoSolapadoException;
use App\Notifications\EventoCancelado;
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

            $localidades = $this->normalizarLocalidades($datos['recinto'], $datos['localidades'][$datos['recinto']] ?? []);
            unset($datos['localidades']);

            $evento = Evento::create($datos + ['localidades' => $localidades ?: null]);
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

            // Nombres y precios por localidad. Solo cambian los asientos libres: lo ya reservado o vendido conserva su precio.
            if (isset($datos['localidades'][$evento->recinto])) {
                $datos['localidades'] = $this->normalizarLocalidades($evento->recinto, $datos['localidades'][$evento->recinto]);
            } else {
                unset($datos['localidades']);
            }

            $evento->update($datos);

            foreach (array_keys($evento->configRecinto()['localidades']) as $clave) {
                $evento->asientos()->where('localidad', $clave)->where('estado', 'libre')
                    ->update(['precio' => $evento->datosLocalidad($clave)['precio']]);
            }

            Log::info('evento.actualizado', ['evento_id' => $evento->id]);

            return $evento;
        });
    }

    // Elimina el evento en cascada: avisa a cada cliente con compras o reservas, registra la
    // devolución de lo pagado y borra compras, asientos y el evento.
    public function eliminar(Evento $evento): void
    {
        DB::transaction(function () use ($evento) {
            $nombre = $evento->nombre;

            foreach ($evento->compras()->with('usuario')->get() as $compra) {
                $total = (float) $compra->total;

                $compra->usuario->notify(new EventoCancelado($nombre, $total));

                Log::info('evento.eliminado.devolucion', [
                    'evento_id' => $evento->id,
                    'compra_id' => $compra->id,
                    'user_id' => $compra->user_id,
                    'monto' => $total,
                ]);
            }

            // Asientos reservados sin compra (reservas en curso): se avisa y se liberan.
            $reservasSinCompra = $evento->asientos()->where('estado', 'reservado')->whereNull('compra_id')
                ->whereNotNull('user_id')->with('usuario')->get()
                ->unique('user_id');

            foreach ($reservasSinCompra as $asiento) {
                $asiento->usuario->notify(new EventoCancelado($nombre));
            }

            $evento->asientos()->delete();
            $evento->delete(); // Las compras se borran por la clave foránea en cascada.

            Log::info('evento.eliminado', ['evento_id' => $evento->id]);
        });
    }

    // Deja solo las localidades que existen en el escenario, con nombre y precio limpios.
    private function normalizarLocalidades(string $recinto, array $lista): array
    {
        $validas = array_keys(config("recintos.{$recinto}.localidades"));
        $resultado = [];

        foreach ($lista as $item) {
            if (! in_array($item['clave'], $validas, true)) {
                continue;
            }

            $resultado[$item['clave']] = [
                'nombre' => trim($item['nombre']),
                'precio' => round((float) $item['precio'], 2),
            ];
        }

        return $resultado;
    }

    // Recorre localidades y bloques de config/recintos.php y crea un asiento por cada lugar.
    private function generarAsientos(Evento $evento): void
    {
        $recinto = $evento->configRecinto();

        foreach ($recinto['localidades'] as $localidad => $datos) {
            $precio = $evento->datosLocalidad($localidad)['precio'];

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
                            'precio' => $precio,
                            'estado' => 'libre',
                        ]);
                    }
                }
            }
        }
    }
}
