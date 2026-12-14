<?php

namespace Tests\Feature;

use App\Models\Asiento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalidadesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['rol' => 'admin']);
    }

    // Lo que envía el formulario de crear o editar: localidades[escenario][i][clave|nombre|precio].
    private function localidadesDelFormulario(string $recinto, array $cambios = []): array
    {
        $lista = [];
        foreach (array_keys(config("recintos.{$recinto}.localidades")) as $i => $clave) {
            $lista[$i] = [
                'clave' => $clave,
                'nombre' => $cambios[$clave]['nombre'] ?? $clave,
                'precio' => $cambios[$clave]['precio'] ?? config("recintos.{$recinto}.localidades.{$clave}.precio"),
            ];
        }

        return [$recinto => $lista];
    }

    public function test_crear_evento_usa_el_nombre_y_el_precio_de_la_localidad(): void
    {
        $this->actingAs($this->admin())->post('/admin/eventos', [
            'nombre' => 'Obra de prueba',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(40)->format('Y-m-d H:i:s'),
            'termina_en' => now()->addDays(40)->addHours(2)->format('Y-m-d H:i:s'),
            'publicado' => '1',
            'localidades' => $this->localidadesDelFormulario('teatro_bolivar', [
                'PLATEA' => ['nombre' => 'Platea premium', 'precio' => 45.5],
            ]),
        ])->assertRedirect('/admin/eventos');

        $evento = Evento::where('nombre', 'Obra de prueba')->firstOrFail();

        $this->assertSame('Platea premium', $evento->datosLocalidad('PLATEA')['nombre']);
        $this->assertSame(45.5, $evento->datosLocalidad('PLATEA')['precio']);
        $this->assertSame(15.0, $evento->datosLocalidad('GALERIA')['precio']); // sin cambio: el de config
        $this->assertSame(45.5, (float) $evento->asientos()->where('localidad', 'PLATEA')->first()->precio);
    }

    public function test_editar_evento_cambia_precio_de_asientos_libres_y_nombre_en_el_mapa(): void
    {
        $this->actingAs($this->admin())->post('/admin/eventos', [
            'nombre' => 'Concierto prueba',
            'recinto' => 'estadio_atahualpa',
            'inicia_en' => now()->addDays(50)->format('Y-m-d H:i:s'),
            'termina_en' => now()->addDays(50)->addHours(3)->format('Y-m-d H:i:s'),
            'publicado' => '1',
        ])->assertRedirect('/admin/eventos');

        $evento = Evento::where('nombre', 'Concierto prueba')->firstOrFail();
        $vendido = $evento->asientos()->where('localidad', 'TRIBUNA')->firstOrFail();
        $vendido->update(['estado' => 'vendido']);

        $this->actingAs($this->admin())->put("/admin/eventos/{$evento->id}", [
            'nombre' => 'Concierto prueba',
            'inicia_en' => $evento->inicia_en->format('Y-m-d H:i:s'),
            'termina_en' => $evento->termina_en->format('Y-m-d H:i:s'),
            'publicado' => '1',
            'recinto' => 'estadio_atahualpa',
            'localidades' => $this->localidadesDelFormulario('estadio_atahualpa', [
                'TRIBUNA' => ['nombre' => 'Tribuna norte', 'precio' => 50],
            ]),
        ])->assertRedirect('/admin/eventos');

        $evento->refresh();
        $this->assertSame('Tribuna norte', $evento->datosLocalidad('TRIBUNA')['nombre']);
        $this->assertSame(50.0, (float) $evento->asientos()->where('localidad', 'TRIBUNA')->where('estado', 'libre')->first()->precio);
        // El asiento vendido conserva el precio con el que se vendió.
        $this->assertSame(35.0, (float) $vendido->fresh()->precio);

        $this->get("/eventos/{$evento->id}")->assertOk()->assertSee('Tribuna norte');
    }

    public function test_precio_negativo_o_localidad_sin_nombre_se_rechazan(): void
    {
        $this->actingAs($this->admin())->post('/admin/eventos', [
            'nombre' => 'Evento invalido',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(60)->format('Y-m-d H:i:s'),
            'termina_en' => now()->addDays(60)->addHours(2)->format('Y-m-d H:i:s'),
            'publicado' => '1',
            'localidades' => ['teatro_bolivar' => [0 => ['clave' => 'PLATEA', 'nombre' => '', 'precio' => -5]]],
        ])->assertSessionHasErrors(['localidades.teatro_bolivar.0.nombre', 'localidades.teatro_bolivar.0.precio']);

        $this->assertDatabaseMissing('eventos', ['nombre' => 'Evento invalido']);
    }
}
