<?php

namespace Tests\Feature;

use App\Events\AsientoActualizado;
use App\Models\Asiento;
use App\Models\Evento;
use App\Models\User;
use App\Notifications\EventoCancelado;
use App\Services\CompraService;
use App\Services\EventoService;
use App\Services\ReservaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// Pruebas de validación y sanitización de entradas.
class ValidacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([AsientoActualizado::class]);
    }

    private function admin(): User
    {
        return User::factory()->create(['rol' => 'admin']);
    }

    private function datosEvento(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Evento válido',
            'recinto' => 'teatro_bolivar',
            'imagen_url' => 'https://example.com/imagen.jpg',
            'inicia_en' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'termina_en' => now()->addDays(5)->addHours(2)->format('Y-m-d H:i:s'),
            'publicado' => '1',
        ], $cambios);
    }

    public function test_el_inicio_no_puede_ser_anterior_a_hoy(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'inicia_en' => now()->subDay()->format('Y-m-d H:i:s'),
                'termina_en' => now()->addDay()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('inicia_en');

        $this->assertSame(0, Evento::count());
    }

    public function test_el_fin_no_puede_ser_anterior_a_hoy(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'inicia_en' => now()->subDays(3)->format('Y-m-d H:i:s'),
                'termina_en' => now()->subDay()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors(['inicia_en', 'termina_en']);

        $this->assertSame(0, Evento::count());
    }

    public function test_el_fin_debe_ser_posterior_al_inicio(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'inicia_en' => now()->addDays(6)->format('Y-m-d H:i:s'),
                'termina_en' => now()->addDays(5)->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('termina_en');
    }

    public function test_el_nombre_se_sanitiza_quitando_etiquetas_html(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'nombre' => '  <b>Concierto</b>   de   prueba  ',
            ]))
            ->assertRedirect('/admin/eventos');

        $this->assertDatabaseHas('eventos', ['nombre' => 'Concierto de prueba']);
    }

    public function test_el_nombre_no_conserva_codigo_script(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'nombre' => 'Evento <script>alert(1)</script>',
            ]))
            ->assertRedirect('/admin/eventos');

        $this->assertDatabaseMissing('eventos', ['nombre' => 'Evento <script>alert(1)</script>']);
        $this->assertDatabaseHas('eventos', ['nombre' => 'Evento alert(1)']);
    }

    public function test_el_nombre_rechaza_caracteres_no_permitidos(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'nombre' => 'Evento # 1 ~ prueba',
            ]))
            ->assertSessionHasErrors('nombre');
    }

    public function test_la_imagen_solo_acepta_http_o_https(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/eventos', $this->datosEvento([
                'imagen_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors('imagen_url');
    }

    public function test_el_admin_edita_un_evento_y_no_cambia_el_escenario(): void
    {
        $evento = Evento::create([
            'nombre' => 'Original', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10), 'termina_en' => now()->addDays(10)->addHours(2), 'publicado' => false,
        ]);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/eventos/' . $evento->id . '/editar')->assertOk();

        $this->actingAs($admin)
            ->put('/admin/eventos/' . $evento->id, $this->datosEvento([
                'nombre' => 'Editado',
                'recinto' => 'estadio_atahualpa',
                'inicia_en' => now()->addDays(12)->format('Y-m-d H:i:s'),
                'termina_en' => now()->addDays(12)->addHours(3)->format('Y-m-d H:i:s'),
            ]))
            ->assertRedirect('/admin/eventos');

        $evento->refresh();
        $this->assertSame('Editado', $evento->nombre);
        $this->assertSame('teatro_bolivar', $evento->recinto);
        $this->assertTrue($evento->publicado);
    }

    public function test_al_editar_no_se_permite_cruzar_otro_evento(): void
    {
        $otro = Evento::create([
            'nombre' => 'Otro', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(20), 'termina_en' => now()->addDays(20)->addHours(2), 'publicado' => true,
        ]);
        $evento = Evento::create([
            'nombre' => 'Editable', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(5), 'termina_en' => now()->addDays(5)->addHours(2), 'publicado' => true,
        ]);

        $this->actingAs($this->admin())
            ->put('/admin/eventos/' . $evento->id, $this->datosEvento([
                'inicia_en' => $otro->inicia_en->format('Y-m-d H:i:s'),
                'termina_en' => $otro->termina_en->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors();

        $this->assertSame('Editable', $evento->fresh()->nombre);
    }

    public function test_el_admin_elimina_un_evento_sin_ventas(): void
    {
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Sin ventas', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(30), 'termina_en' => now()->addDays(30)->addHours(2), 'publicado' => true,
        ]);

        $this->actingAs($this->admin())
            ->delete('/admin/eventos/' . $evento->id)
            ->assertRedirect('/admin/eventos');

        $this->assertDatabaseMissing('eventos', ['id' => $evento->id]);
        $this->assertSame(0, Asiento::where('evento_id', $evento->id)->count());
    }

    public function test_eliminar_evento_con_compra_devuelve_avisa_y_borra_en_cascada(): void
    {
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Con compra', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(30), 'termina_en' => now()->addDays(30)->addHours(2), 'publicado' => true,
        ]);
        $cliente = User::factory()->create(['rol' => 'cliente']);
        $asiento = Asiento::where('evento_id', $evento->id)->firstOrFail();
        app(ReservaService::class)->reservar($cliente, [$asiento->id]);
        $compra = app(CompraService::class)->confirmar($cliente, $evento);

        $this->actingAs($this->admin())
            ->delete('/admin/eventos/' . $evento->id)
            ->assertRedirect('/admin/eventos');

        $this->assertDatabaseMissing('eventos', ['id' => $evento->id]);
        $this->assertDatabaseMissing('compras', ['id' => $compra->id]);
        $this->assertSame(0, Asiento::where('evento_id', $evento->id)->count());

        $aviso = $cliente->fresh()->notifications()->where('type', EventoCancelado::class)->first();
        $this->assertNotNull($aviso);
        $this->assertStringContainsString('fue cancelado', $aviso->data['mensaje']);
        $this->assertStringContainsString('devolución', $aviso->data['mensaje']);
    }

    public function test_eliminar_evento_con_reserva_en_curso_avisa_y_libera(): void
    {
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Con reserva', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(30), 'termina_en' => now()->addDays(30)->addHours(2), 'publicado' => true,
        ]);
        $cliente = User::factory()->create(['rol' => 'cliente']);
        $asiento = Asiento::where('evento_id', $evento->id)->firstOrFail();
        app(ReservaService::class)->reservar($cliente, [$asiento->id]);

        $this->actingAs($this->admin())
            ->delete('/admin/eventos/' . $evento->id)
            ->assertRedirect('/admin/eventos');

        $this->assertDatabaseMissing('eventos', ['id' => $evento->id]);
        $aviso = $cliente->fresh()->notifications()->where('type', EventoCancelado::class)->first();
        $this->assertStringContainsString('liberaron', $aviso->data['mensaje']);
    }

    public function test_reservar_rechaza_ids_repetidos(): void
    {
        $evento = app(EventoService::class)->crear([
            'nombre' => 'Teatro', 'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10), 'termina_en' => now()->addDays(10)->addHours(2),
            'publicado' => true,
        ]);
        $asiento = Asiento::where('evento_id', $evento->id)->firstOrFail();
        $cliente = User::factory()->create(['rol' => 'cliente']);

        $this->actingAs($cliente)
            ->postJson('/eventos/' . $evento->id . '/reservar', ['ids' => [$asiento->id, $asiento->id]])
            ->assertStatus(422);
    }
}
