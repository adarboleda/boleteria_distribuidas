<?php

namespace Tests\Feature;

use App\Events\AsientoActualizado;
use App\Models\Asiento;
use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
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
