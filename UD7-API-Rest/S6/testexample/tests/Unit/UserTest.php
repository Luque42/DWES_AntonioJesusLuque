<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function test_user_hides_credentials_when_serialized(): void
    {
        $user = new User(['name' => 'AJLuque', 'email' => 'ajluque@example.com']);
        $user->setRawAttributes($user->getAttributes() + [
            'password' => 'hashed-password',
            'remember_token' => 'remember-token',
        ]);

        $this->assertSame([
            'name' => 'AJLuque',
            'email' => 'ajluque@example.com',
        ], $user->toArray());
    }
}
