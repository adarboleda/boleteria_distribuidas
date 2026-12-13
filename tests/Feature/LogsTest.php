<?php

namespace Tests\Feature;

use App\Models\Asiento;
use App\Models\User;
use App\Services\EventoService;
use App\Services\ReservaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

// Logs: las operaciones y los errores de negocio quedan registrados con contexto.
class LogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_error_de_negocio_queda_en_el_log_con_su_codigo_y_usuario(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Evento con logs',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10),
            'termina_en' => now()->addDays(10)->addHours(2),
            'publicado' => true,
        ]);
        $id = Asiento::where('evento_id', $evento->id)->value('id');
        app(ReservaService::class)->reservar($ana, [$id]);

        Log::spy();

        $this->withToken(JWTAuth::fromUser($beto))
            ->postJson('/api/reservas', ['ids' => [$id]]);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($mensaje, $contexto) => $mensaje === 'negocio.rechazado'
                && $contexto['codigo'] === 'ASIENTO_NO_DISPONIBLE'
                && $contexto['user_id'] === $beto->id);
    }

    public function test_operacion_importante_queda_en_el_log(): void
    {
        $ana = User::factory()->create();
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Evento con log de reserva',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10),
            'termina_en' => now()->addDays(10)->addHours(2),
            'publicado' => true,
        ]);
        $id = Asiento::where('evento_id', $evento->id)->value('id');

        Log::spy();

        app(ReservaService::class)->reservar($ana, [$id]);

        Log::shouldHaveReceived('info')->with('asiento.reservado', \Mockery::type('array'));
    }
}
