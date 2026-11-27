<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Logs in through the real login form (the permission tests use actingAs,
 * which skips it). Guards against the Laravel 12 / Backpack 6.8 session bug
 * that logged every admin out right after logging in.
 */
class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private function loginThroughForm(string $email, string $password, bool $remember = false)
    {
        return $this->post('/admin/login', array_filter([
            'email' => $email,
            'password' => $password,
            'remember' => $remember ? 'on' : null,
        ]));
    }

    public function test_admin_stays_logged_in_after_the_login_form(): void
    {
        $this->makeUser(RoleEnum::ADMIN, ['email' => 'admin@agora.test', 'password' => 'secret-pass']);

        $this->loginThroughForm('admin@agora.test', 'secret-pass')->assertRedirect('/admin/dashboard');

        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/article')->assertOk();
        $this->get('/admin/user')->assertOk();
    }

    public function test_editor_stays_logged_in_and_sees_their_section(): void
    {
        $this->makeUser(RoleEnum::EDITOR, ['email' => 'editor@agora.test', 'password' => 'secret-pass']);

        $this->loginThroughForm('editor@agora.test', 'secret-pass')->assertRedirect('/admin/dashboard');

        $this->get('/admin/article')->assertOk();
        $this->get('/admin/user')->assertForbidden();
    }

    public function test_remember_me_login_works(): void
    {
        $this->makeUser(RoleEnum::ADMIN, ['email' => 'admin@agora.test', 'password' => 'secret-pass']);

        $this->loginThroughForm('admin@agora.test', 'secret-pass', remember: true)->assertRedirect('/admin/dashboard');

        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->makeUser(RoleEnum::ADMIN, ['email' => 'admin@agora.test', 'password' => 'secret-pass']);

        $this->loginThroughForm('admin@agora.test', 'wrong-pass');

        $this->get('/admin/dashboard')->assertRedirect();
        $this->assertGuest(backpack_guard_name());
    }

    public function test_changing_the_password_logs_out_open_sessions(): void
    {
        $admin = $this->makeUser(RoleEnum::ADMIN, ['email' => 'admin@agora.test', 'password' => 'secret-pass']);

        $this->loginThroughForm('admin@agora.test', 'secret-pass');
        $this->get('/admin/dashboard')->assertOk();

        // Password changed elsewhere (e.g. by another admin in the panel).
        User::whereKey($admin->id)->first()->update(['password' => 'brand-new-pass']);

        // Like a real new request: no user cached in memory from the previous one.
        $this->app['auth']->forgetGuards();

        $this->get('/admin/dashboard')->assertRedirect();
    }
}
