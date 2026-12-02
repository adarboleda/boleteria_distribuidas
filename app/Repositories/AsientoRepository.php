<?php

namespace App\Repositories;

use App\Models\Asiento;
use Illuminate\Database\Eloquent\Collection;

// Repositorio: aquí están todas las consultas a la tabla asientos.
// Los servicios piden datos a esta clase y no escriben SQL ni Eloquent directo.
class AsientoRepository
{
    public function buscarBloqueados(array $ids): Collection
    {
        // lockForUpdate bloquea las filas hasta terminar la transacción.
        // Así dos personas no pueden reservar el mismo asiento a la vez.
        return Asiento::whereIn('id', $ids)->lockForUpdate()->get();
    }

    public function reservasVigentesDe(int $userId, int $eventoId): int
    {
        return Asiento::where('evento_id', $eventoId)
            ->where('user_id', $userId)
            ->where(function ($q) {
                $q->where('estado', 'vendido')
                    ->orWhere(fn ($r) => $r->where('estado', 'reservado')->where('hold_hasta', '>', now()));
            })
            ->count();
    }

    public function reservadosVigentesDe(int $userId, int $eventoId): Collection
    {
        return Asiento::where('evento_id', $eventoId)
            ->where('user_id', $userId)
            ->where('estado', 'reservado')
            ->where('hold_hasta', '>', now())
            ->lockForUpdate()
            ->get();
    }

    public function vencidos(): Collection
    {
        return Asiento::where('estado', 'reservado')
            ->where('hold_hasta', '<=', now())
            ->get();
    }
}
