<?php

namespace Tests\Feature;

use App\Models\Asiento;
use App\Models\Evento;
use App\Models\User;
use App\Services\CompraService;
use App\Services\EventoService;
use App\Services\ReservaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Estrategia de precio (Strategy): el descuento lo decide la estrategia configurada, sin tocar CompraService.
class EstrategiaPrecioTest extends TestCase
{
    use RefreshDatabase;

    private function evento(): Evento
    {
        return app(EventoService::class)->crear([
            'nombre' => 'Evento con estrategia',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10),
            'termina_en' => now()->addDays(10)->addHours(2),
            'publicado' => true,
        ]);
    }

    // Reserva N asientos para el usuario y devuelve la compra confirmada.
    private function comprar(int $cantidad): array
    {
        $usuario = User::factory()->create();
        $evento = $this->evento();
        $ids = Asiento::where('evento_id', $evento->id)->orderBy('id')->limit($cantidad)->pluck('id')->all();

        app(ReservaService::class)->reservar($usuario, $ids);

        $compra = app(CompraService::class)->confirmar($usuario, $evento);

        return [$compra, $cantidad];
    }

    public function test_estrategia_general_no_aplica_descuento(): void
    {
        [$compra] = $this->comprar(4);

        $this->assertSame(0.0, (float) $compra->descuento);
        $this->assertSame((float) $compra->subtotal + (float) $compra->iva, (float) $compra->total);
    }

    public function test_estrategia_grupo_descuenta_el_10_por_ciento_desde_4_asientos(): void
    {
        config(['boleteria.estrategia_precio' => 'grupo']);

        [$compra] = $this->comprar(4);

        $subtotal = (float) $compra->subtotal;
        $descuento = round($subtotal * 0.10, 2);
        $base = $subtotal - $descuento;
        $iva = round($base * config('boleteria.iva'), 2);

        $this->assertSame($descuento, (float) $compra->descuento);
        $this->assertSame($iva, (float) $compra->iva);
        $this->assertSame($base + $iva, (float) $compra->total);
    }

    public function test_estrategia_grupo_no_aplica_con_menos_de_4_asientos(): void
    {
        config(['boleteria.estrategia_precio' => 'grupo']);

        [$compra] = $this->comprar(3);

        $this->assertSame(0.0, (float) $compra->descuento);
    }
}
