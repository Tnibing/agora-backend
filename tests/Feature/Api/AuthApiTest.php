<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_and_logout(): void
    {
        $this->postJson('/api/user', [
            'name' => 'Lectora',
            'email' => 'lectora@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()->assertJsonPath('user.role', 'user');

        $token = $this->postJson('/api/login', [
            'email' => 'lectora@example.com',
            'password' => 'password123',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/user')->assertOk()
            ->assertJsonPath('user.email', 'lectora@example.com');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // The token was revoked on the server, not just forgotten by the browser.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_registration_cannot_choose_a_role(): void
    {
        $this->postJson('/api/user', [
            'name' => 'Pirata',
            'email' => 'pirata@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('user.role', 'user');
    }

    public function test_password_needs_eight_characters(): void
    {
        $this->postJson('/api/user', [
            'name' => 'Corta',
            'email' => 'corta@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_login_is_rate_limited(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertTooManyRequests();
    }
}
