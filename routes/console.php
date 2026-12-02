<?php

use App\Services\ReservaService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Libera las reservas (holds) cuyo tiempo venció (RF-08).
Artisan::command('reservas:liberar', function (ReservaService $servicio) {
    $liberados = $servicio->liberarVencidos();

    $this->info("Asientos liberados: {$liberados}");
})->purpose('Libera las reservas temporales vencidas');

Schedule::command('reservas:liberar')->everyTenSeconds();
