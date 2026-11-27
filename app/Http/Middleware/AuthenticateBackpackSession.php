<?php

namespace App\Http\Middleware;

use Backpack\CRUD\app\Http\Middleware\AuthenticateSession;
use Closure;

/**
 * Backpack's AuthenticateSession, made compatible with Laravel 12.x.
 *
 * Since Laravel 12.x the login stores an HMAC of the password hash in the
 * session ("password_hash_backpack") and in the remember-me cookie, while
 * Backpack 6.8.17 (latest 6.x) still compares against the raw hash. The
 * values never match, so every admin was logged out right after logging in
 * ("Su sesión ha caducado"). This version accepts both formats, exactly like
 * Laravel's own AuthenticateSession, and keeps logging out other sessions
 * when the password changes.
 */
class AuthenticateBackpackSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        if (! $request->hasSession() || ! $this->user) {
            return $next($request);
        }

        $key = 'password_hash_'.backpack_guard_name();
        $password = $this->user->getAuthPassword();

        if ($this->backpackGuard()->viaRemember()) {
            $cookieHash = explode('|', (string) $request->cookies->get($this->backpackGuard()->getRecallerName()))[2] ?? null;

            if (! $this->matches($password, $cookieHash)) {
                $this->logout($request);
            }
        }

        if (! $request->session()->has($key)) {
            $this->storePasswordHashInSession($request);
        }

        if (! $this->matches($password, $request->session()->get($key))) {
            $this->logout($request);
        }

        return tap($next($request), function () use ($request) {
            if (! is_null($this->backpackGuard()->user())) {
                $this->storePasswordHashInSession($request);
            }
        });
    }

    protected function storePasswordHashInSession($request)
    {
        if (! $this->user) {
            return;
        }

        $request->session()->put([
            'password_hash_'.backpack_guard_name() => $this->backpackGuard()->hashPasswordForCookie($this->user->getAuthPassword()),
        ]);
    }

    /**
     * True when the stored value belongs to the current password, in the new
     * HMAC format or in the old raw format (sessions started before the update).
     */
    private function matches(string $password, mixed $stored): bool
    {
        if (! is_string($stored) || $stored === '') {
            return false;
        }

        return hash_equals($this->backpackGuard()->hashPasswordForCookie($password), $stored)
            || hash_equals($password, $stored);
    }

    private function backpackGuard(): \Illuminate\Auth\SessionGuard
    {
        return $this->auth->guard(backpack_guard_name());
    }
}
