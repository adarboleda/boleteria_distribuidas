<?php

namespace Tests\Feature;

use App\Events\AsientoActualizado;
use App\Models\Asiento;
use App\Models\Compra;
use App\Models\Evento;
use App\Models\User;
use App\Services\CompraService;
use App\Services\EventoService;
use App\Services\ReservaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

// Transacciones ACID: si falla una escritura a mitad de la compra, nada queda guardado a medias.
class TransaccionTest extends TestCase
{
    use RefreshDatabase;

    public function test_si_falla_una_escritura_la_compra_se_revierte_completa(): void
    {
        $usuario = User::factory()->create();
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Evento transaccional',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10),
            'termina_en' => now()->addDays(10)->addHours(2),
            'publicado' => true,
        ]);
        $ids = Asiento::where('evento_id', $evento->id)->orderBy('id')->limit(2)->pluck('id')->all();

        app(ReservaService::class)->reservar($usuario, $ids);

        // Falla al guardar el segundo asiento: ya se creó la compra y se guardó el primer asiento.
        $primera = true;
        Event::listen(AsientoActualizado::class, function () use (&$primera): void {
            if (! $primera) {
                throw new RuntimeException('Fallo simulado al guardar');
            }
            $primera = false;
        });

        try {
            app(CompraService::class)->confirmar($usuario, $evento);
            $this->fail('Se esperaba el fallo simulado');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado al guardar', $e->getMessage());
        }

        // Nada quedó a medias: no hay compra y los dos asientos siguen reservados, no vendidos.
        $this->assertSame(0, Compra::count());
        $this->assertSame(
            ['reservado', 'reservado'],
            Asiento::whereIn('id', $ids)->orderBy('id')->pluck('estado')->all(),
        );
    }
}
