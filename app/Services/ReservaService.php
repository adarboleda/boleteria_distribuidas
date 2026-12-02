<?php

namespace App\Services;

use App\Events\AsientoActualizado;
use App\Exceptions\AsientoNoDisponibleException;
use App\Exceptions\LimiteAsientosException;
use App\Models\Asiento;
use App\Models\User;
use App\Repositories\AsientoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReservaService
{
    public function __construct(private AsientoRepository $asientos)
    {
    }

    // Reserva uno o varios asientos. Si alguno falla, no se reserva ninguno.
    public function reservar(User $usuario, array $ids): void
    {
        DB::transaction(function () use ($usuario, $ids) {
            $bloqueados = $this->asientos->buscarBloqueados($ids);

            if ($bloqueados->count() !== count($ids)) {
                throw new AsientoNoDisponibleException('Algún asiento no existe');
            }

            foreach ($bloqueados as $asiento) {
                if (! $this->estaLibre($asiento)) {
                    throw new AsientoNoDisponibleException("El asiento {$asiento->codigo()} no está disponible");
                }
            }

            $yaTiene = $this->asientos->reservasVigentesDe($usuario->id, $bloqueados->first()->evento_id);

            if ($yaTiene + $bloqueados->count() > config('boleteria.max_asientos_por_persona')) {
                throw new LimiteAsientosException(
                    'Solo puedes tener ' . config('boleteria.max_asientos_por_persona') . ' asientos por evento'
                );
            }

            foreach ($bloqueados as $asiento) {
                $asiento->estado = 'reservado';
                $asiento->user_id = $usuario->id;
                $asiento->hold_hasta = now()->addSeconds(config('boleteria.hold_segundos'));
                $asiento->save();

                Log::info('asiento.reservado', ['asiento_id' => $asiento->id, 'user_id' => $usuario->id]);
                $this->notificar($asiento);
            }
        });
    }

    // La persona libera un asiento que reservó antes de pagar.
    public function liberar(User $usuario, Asiento $asiento): void
    {
        DB::transaction(function () use ($usuario, $asiento) {
            $asiento = Asiento::whereKey($asiento->id)->lockForUpdate()->first();

            if ($asiento->estado !== 'reservado' || $asiento->user_id !== $usuario->id) {
                throw new AsientoNoDisponibleException('Ese asiento no está reservado por ti');
            }

            $this->volverLibre($asiento);
            Log::info('asiento.liberado_por_usuario', ['asiento_id' => $asiento->id, 'user_id' => $usuario->id]);
        });
    }

    // Lo llama el scheduler cada 10 segundos (RF-08).
    public function liberarVencidos(): int
    {
        $vencidos = $this->asientos->vencidos();

        foreach ($vencidos as $asiento) {
            $this->volverLibre($asiento);
            Log::info('asiento.hold_vencido', ['asiento_id' => $asiento->id]);
        }

        return $vencidos->count();
    }

    // Un asiento está libre si no tiene reserva o si su hold ya venció.
    private function estaLibre(Asiento $asiento): bool
    {
        if ($asiento->estado === 'libre') {
            return true;
        }

        return $asiento->estado === 'reservado' && $asiento->hold_hasta->isPast();
    }

    private function volverLibre(Asiento $asiento): void
    {
        $asiento->estado = 'libre';
        $asiento->user_id = null;
        $asiento->hold_hasta = null;
        $asiento->save();

        $this->notificar($asiento);
    }

    private function notificar(Asiento $asiento): void
    {
        AsientoActualizado::dispatch($asiento->evento_id, $asiento->id, $asiento->estado);
    }
}
