<?php

namespace Tests\Feature;

use App\Models\Asiento;
use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

// Autenticación con JWT (tymon/jwt-auth): las rutas protegidas exigen un token válido
// y el usuario se obtiene del token, no de la petición.
class JwtTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create(['password' => Hash::make('clave-segura')]);
    }

    private function evento(): Evento
    {
        return app(EventoService::class)->crear([
            'nombre' => 'Evento con JWT',
            'recinto' => 'teatro_bolivar',
            'inicia_en' => now()->addDays(10),
            'termina_en' => now()->addDays(10)->addHours(2),
            'publicado' => true,
        ]);
    }

    private function tokenDe(User $usuario): string
    {
        return $this->postJson('/api/login', [
            'email' => $usuario->email,
            'password' => 'clave-segura',
        ])->json('access_token');
    }

    public function test_login_entrega_un_token_y_me_identifica_al_usuario_por_el_token(): void
    {
        $usuario = $this->usuario();

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'clave-segura'])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'usuario']);

        $this->withToken($this->tokenDe($usuario))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('id', $usuario->id)
            ->assertJsonPath('email', $usuario->email);
    }

    public function test_credenciales_incorrectas_responden_401(): void
    {
        $usuario = $this->usuario();

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'otra-clave'])
            ->assertStatus(401)
            ->assertJsonPath('codigo', 'CREDENCIALES_INVALIDAS');
    }

    public function test_ruta_protegida_sin_token_responde_401(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_token_con_firma_falsa_responde_401(): void
    {
        $this->withToken('eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOjF9.firma-falsa')
            ->getJson('/api/me')
            ->assertStatus(401);
    }

    public function test_token_vencido_responde_401(): void
    {
        $usuario = $this->usuario();

        $token = JWTAuth::fromUser($usuario);

        // Se mueve el reloj más allá del TTL (60 minutos): el token ya no es válido.
        Carbon::setTestNow(now()->addMinutes(config('jwt.ttl') + 5));

        try {
            $this->withToken($token)
                ->getJson('/api/me')
                ->assertStatus(401);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_el_usuario_que_reserva_sale_del_token_y_no_del_cuerpo(): void
    {
        $ana = $this->usuario();
        $beto = $this->usuario();
        $evento = $this->evento();
        $ids = Asiento::where('evento_id', $evento->id)->orderBy('id')->limit(2)->pluck('id')->all();

        // Beto envía su propio id en el cuerpo: debe ignorarse, la reserva es de Ana (la del token).
        $this->withToken($this->tokenDe($ana))
            ->postJson('/api/reservas', ['ids' => $ids, 'user_id' => $beto->id])
            ->assertOk();

        $this->assertSame(
            [$ana->id, $ana->id],
            Asiento::whereIn('id', $ids)->orderBy('id')->pluck('user_id')->all(),
        );
    }

    public function test_reserva_por_api_respeta_la_exclusion_mutua(): void
    {
        $ana = $this->usuario();
        $beto = $this->usuario();
        $id = Asiento::where('evento_id', $this->evento()->id)->value('id');

        $this->withToken($this->tokenDe($ana))->postJson('/api/reservas', ['ids' => [$id]])->assertOk();

        $this->withToken($this->tokenDe($beto))
            ->postJson('/api/reservas', ['ids' => [$id]])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'ASIENTO_NO_DISPONIBLE');
    }

    public function test_compra_por_api_con_token(): void
    {
        $ana = $this->usuario();
        $evento = $this->evento();
        $id = Asiento::where('evento_id', $evento->id)->value('id');
        $token = $this->tokenDe($ana);

        $this->withToken($token)->postJson('/api/reservas', ['ids' => [$id]])->assertOk();

        $this->withToken($token)
            ->postJson("/api/eventos/{$evento->id}/compras")
            ->assertStatus(201)
            ->assertJsonPath('estado', 'confirmada');
    }

    public function test_logout_invalida_el_token(): void
    {
        $usuario = $this->usuario();
        $token = $this->tokenDe($usuario);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // El token ya no sirve después de cerrar sesión (lista negra de tymon).
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertStatus(401);
    }
}
