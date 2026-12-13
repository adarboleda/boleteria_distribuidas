<?php

namespace App\Services;

use App\Events\AsientoActualizado;
use App\Exceptions\AsientoNoDisponibleException;
use App\Exceptions\CompraNoCancelableException;
use App\Models\Asiento;
use App\Models\Compra;
use App\Models\Evento;
use App\Models\User;
use App\Notifications\CompraRealizada;
use App\Repositories\AsientoRepository;
use App\Services\Precios\EstrategiaPrecio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CompraService
{
    // La estrategia de precio llega por inyección: el servicio no decide qué descuento aplica.
    public function __construct(private AsientoRepository $asientos, private EstrategiaPrecio $precios)
    {
    }

    // Convierte los asientos reservados por la persona en una compra (pago simulado).
    public function confirmar(User $usuario, Evento $evento): Compra
    {
        return DB::transaction(function () use ($usuario, $evento) {
            $reservados = $this->asientos->reservadosVigentesDe($usuario->id, $evento->id);

            if ($reservados->isEmpty()) {
                throw new AsientoNoDisponibleException('No tienes asientos reservados para este evento');
            }

            $subtotal = (float) $reservados->sum('precio');
            $descuento = min($subtotal, $this->precios->descuento($subtotal, $reservados->count()));
            $base = $subtotal - $descuento;
            $iva = round($base * config('boleteria.iva'), 2);

            $compra = Compra::create([
                'user_id' => $usuario->id,
                'evento_id' => $evento->id,
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'iva' => $iva,
                'total' => $base + $iva,
                'estado' => 'confirmada',
            ]);

            foreach ($reservados as $asiento) {
                $asiento->estado = 'vendido';
                $asiento->hold_hasta = null;
                $asiento->compra_id = $compra->id;
                $asiento->codigo_boleto = 'BOL-' . Str::upper(Str::random(8));
                $asiento->save();

                AsientoActualizado::dispatch($evento->id, $asiento->id, 'vendido');
            }

            // Notificación local dentro de la cuenta (no se envía correo).
            $usuario->notify(new CompraRealizada($compra, $evento));

            Log::info('compra.confirmada', [
                'compra_id' => $compra->id,
                'total' => $compra->total,
                'descuento' => $descuento,
                'estrategia' => $this->precios->nombre(),
            ]);

            return $compra;
        });
    }

    // Cancela una compra y libera sus asientos. Solo antes del inicio del evento.
    public function cancelar(Compra $compra): void
    {
        DB::transaction(function () use ($compra) {
            $compra->load('evento');

            if ($compra->estado !== 'confirmada' || $compra->evento->inicia_en->isPast()) {
                throw new CompraNoCancelableException('Esta compra ya no se puede cancelar');
            }

            foreach (Asiento::where('compra_id', $compra->id)->get() as $asiento) {
                $asiento->estado = 'libre';
                $asiento->user_id = null;
                $asiento->compra_id = null;
                $asiento->codigo_boleto = null;
                $asiento->save();

                AsientoActualizado::dispatch($compra->evento_id, $asiento->id, 'libre');
            }

            $compra->estado = 'cancelada';
            $compra->save();

            Log::info('compra.cancelada', ['compra_id' => $compra->id]);
        });
    }
}
