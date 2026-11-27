<?php

namespace Tests\Feature;

use App\Models\City;
use Database\Seeders\CitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_cities_formatted_with_city_resource(): void
    {
        City::factory()->create([
            'name' => 'Córdoba',
            'population' => 326039,
            'postalcode' => '14001',
        ]);

        $response = $this->getJson('/api/city');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'population', 'postalcode', 'example'],
                ],
            ])
            ->assertJsonFragment([
                'name' => 'City: Córdoba',
                'population' => 326039,
                'postalcode' => '14001',
                'example' => 'This is an example',
            ]);
    }

    public function test_store_validates_and_creates_city(): void
    {
        $invalidResponse = $this->postJson('/api/city', [
            'name' => 'A',
            'population' => -5,
        ]);

        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'population']);

        $response = $this->postJson('/api/city', [
            'name' => 'Córdoba',
            'population' => 328000,
            'postalcode' => '14001',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'City: Córdoba',
                    'population' => 328000,
                    'postalcode' => '14001',
                    'example' => 'This is an example',
                ],
            ]);

        $this->assertDatabaseHas('cities', [
            'name' => 'Córdoba',
            'population' => 328000,
            'postalcode' => '14001',
        ]);
    }

    public function test_show_returns_city_without_hidden_timestamps_and_404_when_missing(): void
    {
        $city = City::factory()->create([
            'name' => 'Sevilla',
            'population' => 687488,
            'postalcode' => '41001',
        ]);

        $response = $this->getJson("/api/city/{$city->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $city->id,
                'name' => 'Sevilla',
                'population' => 687488,
                'postalcode' => '41001',
            ])
            ->assertJsonMissingPath('created_at')
            ->assertJsonMissingPath('updated_at');

        $this->getJson('/api/city/99999')->assertStatus(404);
    }

    public function test_update_modifies_city_and_returns_city_resource(): void
    {
        $city = City::factory()->create([
            'name' => 'Córdoba',
            'population' => 326039,
            'postalcode' => '14001',
        ]);

        $response = $this->putJson("/api/city/{$city->id}", [
            'name' => 'Córdoba',
            'population' => 328000,
            'postalcode' => '14002',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $city->id,
                    'name' => 'City: Córdoba',
                    'population' => 328000,
                    'postalcode' => '14002',
                    'example' => 'This is an example',
                ],
            ]);

        $this->assertDatabaseHas('cities', [
            'id' => $city->id,
            'population' => 328000,
            'postalcode' => '14002',
        ]);

        $this->putJson('/api/city/99999', [
            'name' => 'Inexistente',
            'population' => 1000,
        ])->assertStatus(404);
    }

    public function test_destroy_deletes_city(): void
    {
        $city = City::factory()->create();

        $response = $this->deleteJson("/api/city/{$city->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('cities', ['id' => $city->id]);
    }

    public function test_city_seeder_loads_at_least_ten_cities(): void
    {
        $this->seed(CitySeeder::class);

        $this->assertGreaterThanOrEqual(10, City::count());
        $this->assertDatabaseHas('cities', ['name' => 'Córdoba', 'postalcode' => '14001']);
    }
}
