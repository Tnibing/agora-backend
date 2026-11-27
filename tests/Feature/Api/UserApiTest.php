<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_users_profiles_cannot_be_read(): void
    {
        $me = $this->makeUser();
        $other = $this->makeUser();

        $this->actingAs($me, 'sanctum')->getJson("/api/user/{$other->id}")->assertNotFound();
        $this->actingAs($me, 'sanctum')->getJson('/api/user')->assertOk()->assertJsonPath('user.id', $me->id);
    }

    public function test_profile_update_changes_password_once_hashed(): void
    {
        $me = $this->makeUser();

        $this->actingAs($me, 'sanctum')->patchJson('/api/user', [
            'name' => 'Nuevo nombre',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ])->assertOk()->assertJsonPath('user.name', 'Nuevo nombre');

        $this->assertTrue(Hash::check('nueva-clave-123', $me->fresh()->password));
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $me = $this->makeUser();

        $this->actingAs($me, 'sanctum')->patchJson('/api/user', ['role' => 'admin'])->assertOk();

        $this->assertSame('user', $me->fresh()->role);
    }

    public function test_delete_request_flow(): void
    {
        $me = $this->makeUser();

        $this->actingAs($me, 'sanctum')->getJson('/api/user/delete-request')->assertJsonPath('hasDeleteRequest', false);
        $this->actingAs($me, 'sanctum')->postJson('/api/user/delete-request')->assertOk();
        $this->actingAs($me, 'sanctum')->getJson('/api/user/delete-request')->assertJsonPath('hasDeleteRequest', true);
        $this->actingAs($me, 'sanctum')->deleteJson('/api/user/delete-request')->assertOk();
        $this->actingAs($me, 'sanctum')->getJson('/api/user/delete-request')->assertJsonPath('hasDeleteRequest', false);
    }
}
