<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthLabTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear rate limiters between tests so throttle:5,1 does not bleed across test cases
        RateLimiter::clear('create');
    }

    private function createAna(): array
    {
        return [
            'name' => 'Ana Demo',
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
            'password_confirmation' => 'Demo1234!',
        ];
    }

    private function createCarlos(): array
    {
        return [
            'name' => 'Carlos Ruiz',
            'email' => 'carlos@test.es',
            'password' => 'Demo1234!',
            'password_confirmation' => 'Demo1234!',
        ];
    }

    public function test_prueba_1_y_2_registro_y_validacion(): void
    {
        // Prueba 1: Crear usuario -> 201
        $response = $this->postJson('/api/create', $this->createAna());
        $response->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'name', 'email']])
            ->assertJsonPath('data.name', 'Ana Demo')
            ->assertJsonPath('data.email', 'ana@test.es');

        $this->assertDatabaseHas('users', ['email' => 'ana@test.es']);

        // Prueba 2a: Email duplicado -> 422
        $this->postJson('/api/create', $this->createAna())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Prueba 2b: Contraseña corta -> 422
        $this->postJson('/api/create', [
            'name' => 'Otra Demo',
            'email' => 'otra@test.es',
            'password' => '1234',
            'password_confirmation' => '1234',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_prueba_3_y_4_credenciales_sin_sesion(): void
    {
        $this->postJson('/api/create', $this->createAna())->assertCreated();

        // Prueba 3: Credenciales correctas -> 200 sin token
        $ok = $this->postJson('/api/credentials', [
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
        ]);
        $ok->assertOk()
            ->assertJsonPath('data.email', 'ana@test.es')
            ->assertJsonMissingPath('token');

        // Prueba 4a: Contraseña incorrecta -> 401
        $this->postJson('/api/credentials', [
            'email' => 'ana@test.es',
            'password' => 'incorrecta',
        ])->assertStatus(401);

        // Prueba 4b: Sin password -> 422
        $this->postJson('/api/credentials', [
            'email' => 'ana@test.es',
        ])->assertStatus(422);
    }

    public function test_prueba_5_y_6_http_basic_sin_sesion(): void
    {
        $this->postJson('/api/create', $this->createAna())->assertCreated();

        // Prueba 5: HTTP Basic válido -> 200
        $basic = base64_encode('ana@test.es:Demo1234!');
        $this->getJson('/api/basic/profile', [
            'Authorization' => "Basic {$basic}",
        ])->assertOk()
            ->assertJsonPath('data.email', 'ana@test.es');

        $this->app['auth']->forgetGuards();

        // Prueba 6a: Sin cabecera -> 401
        $this->getJson('/api/basic/profile')->assertStatus(401);

        $this->app['auth']->forgetGuards();

        // Prueba 6b: Contraseña incorrecta -> 401
        $badBasic = base64_encode('ana@test.es:incorrecta');
        $this->getJson('/api/basic/profile', [
            'Authorization' => "Basic {$badBasic}",
        ])->assertStatus(401);
    }

    public function test_pruebas_7_a_13_sanctum_login_user_y_abilities(): void
    {
        $this->postJson('/api/create', $this->createAna())->assertCreated();

        // Prueba 8: Login fallido -> 401
        $this->postJson('/api/login', [
            'email' => 'ana@test.es',
            'password' => 'incorrecta',
        ])->assertStatus(401)
            ->assertJsonMissingPath('token');

        // Prueba 7: Login correcto -> 200 con token Bearer
        $login = $this->postJson('/api/login', [
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
        ])->assertOk()
            ->assertJsonStructure(['token', 'token_type'])
            ->assertJsonPath('token_type', 'Bearer');

        $token = $login->json('token');

        $this->app['auth']->forgetGuards();

        // Prueba 9: Sin token -> 401
        $this->getJson('/api/user')->assertStatus(401);

        // Prueba 10: Token válido -> 200
        $this->getJson('/api/user', [
            'Authorization' => "Bearer {$token}",
        ])->assertOk()
            ->assertJsonPath('data.email', 'ana@test.es');

        $this->app['auth']->forgetGuards();

        // Prueba 11: Token incorrecto -> 401
        $this->getJson('/api/user', [
            'Authorization' => 'Bearer token-invalido',
        ])->assertStatus(401);

        $this->app['auth']->forgetGuards();

        // Prueba 12: Ability suficiente (profile:read) -> 200
        $this->getJson('/api/profile', [
            'Authorization' => "Bearer {$token}",
        ])->assertOk()
            ->assertJsonPath('data.email', 'ana@test.es');

        $this->app['auth']->forgetGuards();

        // Prueba 13: Ability insuficiente (reports:read) -> 403
        $this->getJson('/api/reports', [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(403);
    }

    public function test_pruebas_14_a_16_logout_y_logout_all(): void
    {
        $this->postJson('/api/create', $this->createAna())->assertCreated();

        $tokenA = $this->postJson('/api/login', [
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
        ])->assertOk()->json('token');

        $this->app['auth']->forgetGuards();

        // Prueba 14: Revocar token A -> 204
        $this->deleteJson('/api/logout', [], [
            'Authorization' => "Bearer {$tokenA}",
        ])->assertNoContent();

        $this->app['auth']->forgetGuards();

        // Prueba 15: Token A ya revocado -> 401
        $this->getJson('/api/user', [
            'Authorization' => "Bearer {$tokenA}",
        ])->assertStatus(401);

        // Prueba 16: Dos tokens B y C, revocar todos con logout-all
        $tokenB = $this->postJson('/api/login', [
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
        ])->assertOk()->json('token');

        $tokenC = $this->postJson('/api/login', [
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
        ])->assertOk()->json('token');

        $this->app['auth']->forgetGuards();

        $this->deleteJson('/api/logout-all', [], [
            'Authorization' => "Bearer {$tokenB}",
        ])->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user', ['Authorization' => "Bearer {$tokenB}"])->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user', ['Authorization' => "Bearer {$tokenC}"])->assertStatus(401);
    }

    public function test_pruebas_17_y_18_api_key(): void
    {
        config(['lab.api_key' => 'test-secret-api-key']);

        // Prueba 17: API Key válida -> 200
        $this->getJson('/api/integration/status', [
            'X-API-Key' => 'test-secret-api-key',
        ])->assertOk()
            ->assertJson(['status' => 'online']);

        // Prueba 18: API Key inválida -> 401
        $this->getJson('/api/integration/status', [
            'X-API-Key' => 'incorrecta',
        ])->assertStatus(401);

        // Sin API Key -> 401
        $this->getJson('/api/integration/status')->assertStatus(401);
    }

    public function test_seccion_12_segundo_usuario_ping_reports_y_mecanismos_cruzados(): void
    {
        // Crear Ana (sin reports:read) y Carlos (con reports:read definido en servidor)
        $this->postJson('/api/create', $this->createAna())->assertCreated();
        $this->postJson('/api/create', $this->createCarlos())->assertCreated();

        $anaToken = $this->postJson('/api/login', [
            'email' => 'ana@test.es',
            'password' => 'Demo1234!',
        ])->assertOk()->json('token');

        $carlosToken = $this->postJson('/api/login', [
            'email' => 'carlos@test.es',
            'password' => 'Demo1234!',
        ])->assertOk()->json('token');

        $this->app['auth']->forgetGuards();

        // 1. Segundo usuario devuelve sus propios datos
        $this->getJson('/api/user', [
            'Authorization' => "Bearer {$carlosToken}",
        ])->assertOk()
            ->assertJsonPath('data.name', 'Carlos Ruiz')
            ->assertJsonPath('data.email', 'carlos@test.es');

        $this->app['auth']->forgetGuards();

        // 2. /api/private/ping: sin auth 401, con Bearer 200
        $this->getJson('/api/private/ping')->assertStatus(401);
        $this->getJson('/api/private/ping', [
            'Authorization' => "Bearer {$carlosToken}",
        ])->assertOk()
            ->assertJson(['pong' => true]);

        $this->app['auth']->forgetGuards();

        // 3. /api/reports: Carlos 200, Ana 403
        $this->getJson('/api/reports', [
            'Authorization' => "Bearer {$carlosToken}",
        ])->assertOk()
            ->assertJson(['reports' => ['Report A', 'Report B']]);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/reports', [
            'Authorization' => "Bearer {$anaToken}",
        ])->assertStatus(403);

        $this->app['auth']->forgetGuards();

        // 4. Basic Auth no sustituye Bearer en /api/user -> 401
        $basic = base64_encode('ana@test.es:Demo1234!');
        $this->getJson('/api/user', [
            'Authorization' => "Basic {$basic}",
        ])->assertStatus(401);

        // API Key no identifica a Ana en /api/user -> 401
        config(['lab.api_key' => 'test-secret-api-key']);
        $this->getJson('/api/user', [
            'X-API-Key' => 'test-secret-api-key',
        ])->assertStatus(401);
    }
}
