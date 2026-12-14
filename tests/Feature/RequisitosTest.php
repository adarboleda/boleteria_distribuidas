<?php

namespace Tests\Feature;

use App\Events\AsientoActualizado;
use App\Models\Asiento;
use App\Models\Compra;
use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Pruebas que comprueban los requisitos del SRS (IEEE 830) con el código real.
// Cada prueba indica el requisito que verifica.
class RequisitosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El cambio de asientos se emite por WebSocket. Aquí no hace falta un servidor Reverb.
        Event::fake([AsientoActualizado::class]);
        Mail::fake();
    }

    private function cliente(): User
    {
        return User::factory()->create(['rol' => 'cliente']);
    }

    private function admin(): User
    {
        return User::factory()->create(['rol' => 'admin']);
    }

    // Crea un evento con su distribución de asientos, igual que lo hace el administrador.
    private function evento(string $recinto = 'estadio_atahualpa'): Evento
    {
        return app(EventoService::class)->crear([
            'nombre' => 'Evento de prueba',
            'recinto' => $recinto,
            'inicia_en' => now()->addDays(10),
            'termina_en' => now()->addDays(10)->addHours(3),
            'publicado' => true,
        ]);
    }

    private function asientoDe(Evento $evento, string $localidad, ?string $bloque = null): Asiento
    {
        return $evento->asientos()->where('localidad', $localidad)
            ->when($bloque, fn ($q) => $q->where('bloque', $bloque))
            ->orderBy('id')->firstOrFail();
    }

    // RF-02 / RF-03: el evento se crea con su escenario y genera los asientos de la configuración.
    public function test_RF02_RF03_crear_evento_genera_asientos_del_escenario(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/eventos', [
            'nombre' => 'Karol G',
            'recinto' => 'estadio_atahualpa',
            'imagen_url' => 'https://example.com/karol.jpg',
            'inicia_en' => now()->addDays(20)->format('Y-m-d H:i:s'),
            'termina_en' => now()->addDays(20)->addHours(3)->format('Y-m-d H:i:s'),
            'publicado' => '1',
        ])->assertRedirect('/admin/eventos');

        $evento = Evento::where('nombre', 'Karol G')->firstOrFail();
        $esperados = 0;
        foreach (config('recintos.estadio_atahualpa.localidades') as $loc) {
            foreach ($loc['bloques'] as $m) {
                $esperados += $m['filas'] * $m['asientos'];
            }
        }

        $this->assertSame($esperados, $evento->asientos()->count());
        $this->assertSame('https://example.com/karol.jpg', $evento->imagen_url);
    }

    // Las URLs de imagen de buscadores superan 255 caracteres: la columna debe aceptarlas.
    public function test_imagen_url_larga_se_guarda_completa(): void
    {
        $url = 'https://imgs.search.brave.com/'.str_repeat('a', 400).'.jpg';
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/eventos', [
            'nombre' => 'Fuerza Regida',
            'recinto' => 'teatro_bolivar',
            'imagen_url' => $url,
            'inicia_en' => now()->addDays(30)->format('Y-m-d H:i:s'),
            'termina_en' => now()->addDays(30)->addHours(2)->format('Y-m-d H:i:s'),
            'publicado' => '1',
        ])->assertRedirect('/admin/eventos');

        $this->assertSame($url, Evento::where('nombre', 'Fuerza Regida')->firstOrFail()->imagen_url);
    }

    // RF-21: no se permiten dos eventos con horario cruzado en el mismo escenario.
    public function test_RF21_no_permite_horarios_cruzados_en_el_mismo_escenario(): void
    {
        $existente = $this->evento();

        $this->actingAs($this->admin())->postJson('/admin/eventos', [
            'nombre' => 'Choque',
            'recinto' => 'estadio_atahualpa',
            'inicia_en' => $existente->inicia_en->addHour()->format('Y-m-d H:i:s'),
            'termina_en' => $existente->termina_en->addHour()->format('Y-m-d H:i:s'),
        ])->assertStatus(409)->assertJsonFragment(['codigo' => 'EVENTO_SOLAPADO']);

        // En otro escenario el mismo horario sí se permite.
        $this->actingAs($this->admin())->postJson('/admin/eventos', [
            'nombre' => 'Otro escenario',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => $existente->inicia_en->addHour()->format('Y-m-d H:i:s'),
            'termina_en' => $existente->termina_en->addHour()->format('Y-m-d H:i:s'),
        ])->assertRedirect('/admin/eventos');
    }

    // RF-18: datos inválidos responden 422 con el campo con error.
    public function test_RF18_datos_invalidos_responden_422(): void
    {
        $this->actingAs($this->admin())->postJson('/admin/eventos', [
            'nombre' => '',
            'recinto' => 'lugar_inexistente',
        ])->assertStatus(422)->assertJsonValidationErrors(['nombre', 'recinto']);
    }

    // RF-04: el panel solo muestra eventos publicados que todavía no terminan.
    public function test_RF04_panel_solo_muestra_eventos_activos(): void
    {
        Evento::create(['nombre' => 'Visible', 'recinto' => 'teatro_bolivar', 'inicia_en' => now()->addDay(), 'termina_en' => now()->addDays(2), 'publicado' => true]);
        Evento::create(['nombre' => 'Oculto', 'recinto' => 'teatro_bolivar', 'inicia_en' => now()->addDay(), 'termina_en' => now()->addDays(2), 'publicado' => false]);
        Evento::create(['nombre' => 'Terminado', 'recinto' => 'teatro_bolivar', 'inicia_en' => now()->subDays(3), 'termina_en' => now()->subDays(2), 'publicado' => true]);

        $this->get('/')->assertOk()->assertSee('Visible')->assertDontSee('Oculto')->assertDontSee('Terminado');
    }

    // RF-04: el mapa de un evento no publicado o terminado no se abre.
    public function test_RF04_mapa_de_evento_no_publicado_responde_404(): void
    {
        $oculto = Evento::create(['nombre' => 'Oculto', 'recinto' => 'teatro_bolivar', 'inicia_en' => now()->addDay(), 'termina_en' => now()->addDays(2), 'publicado' => false]);

        $this->get('/eventos/'.$oculto->id)->assertNotFound();
    }

    // RF-05: el mapa muestra el estado de cada asiento y marca los asientos propios.
    public function test_RF05_mapa_entrega_estado_y_asientos_propios(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $cliente = $this->cliente();
        $a = $this->asientoDe($evento, 'PLATEA');

        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])->assertOk();

        $this->actingAs($cliente)->get("/eventos/{$evento->id}")
            ->assertOk()
            ->assertSee('"mio":true', false)
            ->assertSee('"estado":"reservado"', false);
    }

    // RF-06 / RF-07: un asiento lo logra solo una persona; la segunda recibe 409.
    public function test_RF06_RF07_dos_personas_no_pueden_reservar_el_mismo_asiento(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $a = $this->asientoDe($evento, 'PLATEA');

        $this->actingAs($this->cliente())->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])->assertOk();

        $this->actingAs($this->cliente())->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])
            ->assertStatus(409)
            ->assertJsonFragment(['codigo' => 'ASIENTO_NO_DISPONIBLE']);
    }

    // RF-06: máximo 6 asientos por persona y evento.
    public function test_RF06_limite_de_6_asientos_por_persona(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $cliente = $this->cliente();
        $ids = $evento->asientos()->where('localidad', 'PLATEA')->orderBy('id')->take(7)->pluck('id')->all();

        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => array_slice($ids, 0, 6)])->assertOk();

        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$ids[6]]])
            ->assertStatus(409)
            ->assertJsonFragment(['codigo' => 'LIMITE_ASIENTOS']);
    }

    // RF-08: el comando del scheduler libera los holds vencidos.
    public function test_RF08_hold_vencido_se_libera(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $a = $this->asientoDe($evento, 'PLATEA');
        $cliente = $this->cliente();
        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])->assertOk();

        $a->refresh()->forceFill(['hold_hasta' => now()->subSecond()])->save();

        $this->artisan('reservas:liberar')->assertExitCode(0);

        $this->assertSame('libre', $a->fresh()->estado);
    }

    // RF-10 / RF-11: la compra usa pago simulado, calcula IVA del 15 % y deja notificación local sin correo.
    public function test_RF10_RF11_compra_con_iva_y_notificacion_local_sin_correo(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $cliente = $this->cliente();
        $ids = $evento->asientos()->where('localidad', 'PLATEA')->orderBy('id')->take(2)->pluck('id')->all();
        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => $ids])->assertOk();

        $this->actingAs($cliente)->post("/eventos/{$evento->id}/comprar")->assertRedirect('/compras');

        $compra = Compra::firstOrFail();
        $this->assertSame('60.00', number_format((float) $compra->subtotal, 2, '.', ''));
        $this->assertSame('9.00', number_format((float) $compra->iva, 2, '.', ''));
        $this->assertSame('69.00', number_format((float) $compra->total, 2, '.', ''));
        $this->assertSame(1, $cliente->notifications()->count());
        Mail::assertNothingSent();
    }

    // RF-12: cancelar una compra antes del evento libera sus asientos.
    public function test_RF12_cancelar_compra_libera_asientos(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $cliente = $this->cliente();
        $a = $this->asientoDe($evento, 'PLATEA');
        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])->assertOk();
        $this->actingAs($cliente)->post("/eventos/{$evento->id}/comprar");

        $compra = Compra::firstOrFail();
        $this->actingAs($cliente)->post("/compras/{$compra->id}/cancelar")->assertRedirect('/compras');

        $this->assertSame('cancelada', $compra->fresh()->estado);
        $this->assertSame('libre', $a->fresh()->estado);
    }

    // RF-13: el usuario ve sus compras y sus notificaciones en "Compras realizadas".
    public function test_RF13_compras_realizadas_muestra_compras_y_notificaciones(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $cliente = $this->cliente();
        $a = $this->asientoDe($evento, 'PLATEA');
        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])->assertOk();
        $this->actingAs($cliente)->post("/eventos/{$evento->id}/comprar");

        $this->actingAs($cliente)->get('/compras')->assertOk()->assertSee('Compra confirmada para');
    }

    // RF-17: un error de regla de negocio responde 409 con código y no cambia el asiento.
    public function test_RF17_error_de_negocio_no_modifica_el_asiento(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $a = $this->asientoDe($evento, 'PLATEA');
        $this->actingAs($this->cliente())->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]]);
        $antes = $a->fresh()->estado;

        $this->actingAs($this->cliente())->postJson("/eventos/{$evento->id}/reservar", ['ids' => [$a->id]])->assertStatus(409);

        $this->assertSame($antes, $a->fresh()->estado);
    }

    // RF-03: solo el administrador entra a la administración de eventos.
    public function test_RF03_cliente_no_entra_a_administracion(): void
    {
        $this->actingAs($this->cliente())->get('/admin/eventos')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/eventos')->assertOk();
    }

    // RF-01: registro e inicio de sesión.
    public function test_RF01_registro_e_inicio_de_sesion(): void
    {
        $this->post('/registro', [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'clave12345', 'password_confirmation' => 'clave12345',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('users', ['email' => 'ana@example.com', 'rol' => 'cliente']);
    }

    // RF-15: más de 10 reservas por minuto responden 429.
    public function test_RF15_limite_de_10_reservas_por_minuto(): void
    {
        $evento = $this->evento('teatro_bolivar');
        $cliente = $this->cliente();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [999999]]);
        }

        $this->actingAs($cliente)->postJson("/eventos/{$evento->id}/reservar", ['ids' => [999999]])->assertStatus(429);
    }

    // RF-14 / RNF-10: cada respuesta lleva un identificador de trazabilidad.
    public function test_RF14_RNF10_cada_peticion_tiene_identificador(): void
    {
        $this->get('/')->assertHeader('X-Request-Id');
    }

    // RNF-04 / RNF-12 / RNF-13: la estructura de capas existe (repositorio, servicios, excepciones de dominio).
    public function test_RNF12_RNF13_capas_y_excepciones_de_dominio_existen(): void
    {
        $this->assertTrue(class_exists(\App\Repositories\AsientoRepository::class));
        $this->assertTrue(class_exists(\App\Services\ReservaService::class));
        $this->assertTrue(class_exists(\App\Services\CompraService::class));
        $this->assertTrue(class_exists(\App\Exceptions\AsientoNoDisponibleException::class));
        $this->assertTrue(is_subclass_of(\App\Exceptions\LimiteAsientosException::class, \App\Exceptions\NegocioException::class));
    }
}
