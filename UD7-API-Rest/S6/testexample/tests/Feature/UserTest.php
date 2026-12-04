<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const USER_FIELDS = [
        'id',
        'name',
        'email',
        'email_verified_at',
        'created_at',
        'updated_at',
    ];

    public function test_set_database_config(): void
    {
        $this->assertSame('sqlite_testing', DB::getDefaultConnection());
        $this->assertDatabaseCount('users', 4);
        $this->getJson('/api')->assertOk();
    }

    public function test_get_users_list(): void
    {
        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure(['*' => self::USER_FIELDS])
            ->assertJsonFragment(['name' => 'AJLuque'])
            ->assertJsonCount(4);
    }

    public function test_get_user_detail(): void
    {
        $user = User::query()->where('name', 'AJLuque')->firstOrFail();

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonStructure(self::USER_FIELDS)
            ->assertJsonFragment([
                'id' => $user->id,
                'name' => 'AJLuque',
                'email' => $user->email,
            ])
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('remember_token');
    }

    public function test_get_non_existing_user_detail(): void
    {
        $this->getJson('/api/users/9999')
            ->assertNotFound()
            ->assertExactJson(['error' => 'User not found']);
    }
}
