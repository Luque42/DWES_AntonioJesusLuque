<?php

namespace Tests\Feature;

use App\Models\EventVenue;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventVenueApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_admin_and_five_venues(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'name' => 'Admin',
        ]);
        $this->assertDatabaseCount('event_venues', 5);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => '1234',
        ]);

        $loginResponse->assertOk()->assertJsonStructure(['token']);
    }

    public function test_public_endpoints_list_and_show_venues(): void
    {
        $venues = EventVenue::factory()->count(3)->create();

        $this->get('/api/v1/event-venues')
            ->assertOk()
            ->assertJsonCount(3);

        $this->get('/api/v1/event-venues/'.$venues[0]->id)
            ->assertOk()
            ->assertJsonFragment([
                'id' => $venues[0]->id,
                'name' => $venues[0]->name,
            ]);
    }

    public function test_protected_endpoints_require_authentication_and_return_json(): void
    {
        $venue = EventVenue::factory()->create();

        // Sin cabecera Accept: application/json también debe devolver 401 JSON en /api/*
        $this->post('/api/v1/event-venues', [
            'name' => 'Test',
            'capacity' => 100,
            'city' => 'Madrid',
            'country' => 'España',
        ])->assertStatus(401);

        $this->put('/api/v1/event-venues/'.$venue->id, ['name' => 'Nuevo'])
            ->assertStatus(401);

        $this->delete('/api/v1/event-venues/'.$venue->id)
            ->assertStatus(401);
    }

    public function test_register_login_crud_validation_and_logout_flow(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Profe',
            'email' => 'profe@demo.com',
            'password' => '123456',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        // Credenciales inválidas
        $this->postJson('/api/v1/auth/login', [
            'email' => 'profe@demo.com',
            'password' => 'wrong-password',
        ])->assertStatus(422);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'profe@demo.com',
            'password' => '123456',
        ]);
        $loginResponse->assertOk()->assertJsonStructure(['token']);
        $token = $loginResponse->json('token');

        // Validación al crear con datos incorrectos
        $this->withToken($token)->postJson('/api/v1/event-venues', [
            'name' => '',
            'capacity' => -5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'capacity', 'city', 'country']);

        // Crear venue
        $createResponse = $this->withToken($token)->postJson('/api/v1/event-venues', [
            'name' => 'Auditorio Marín',
            'capacity' => 1200,
            'city' => 'Sevilla',
            'country' => 'España',
        ]);
        $createResponse->assertStatus(201)
            ->assertJsonFragment(['name' => 'Auditorio Marín', 'capacity' => 1200]);
        $venueId = $createResponse->json('id');

        // Actualizar con PATCH
        $this->withToken($token)->patchJson("/api/v1/event-venues/{$venueId}", [
            'capacity' => 1500,
        ])->assertOk()
            ->assertJsonFragment(['capacity' => 1500]);

        // Actualizar con PUT
        $this->withToken($token)->putJson("/api/v1/event-venues/{$venueId}", [
            'name' => 'Auditorio Marín Renovado',
            'capacity' => 2000,
            'city' => 'Córdoba',
            'country' => 'España',
        ])->assertOk()
            ->assertJsonFragment(['name' => 'Auditorio Marín Renovado', 'city' => 'Córdoba']);

        // Eliminar
        $this->withToken($token)->deleteJson("/api/v1/event-venues/{$venueId}")
            ->assertNoContent();
        $this->assertDatabaseMissing('event_venues', ['id' => $venueId]);

        // Logout e intento de reutilizar el token
        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJson(['message' => 'Logout OK']);

        // Limpiar caché de guard en memoria entre peticiones del mismo test
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->postJson('/api/v1/event-venues', [
            'name' => 'No Permitido',
            'capacity' => 100,
            'city' => 'Sevilla',
            'country' => 'España',
        ])->assertStatus(401);
    }
}
