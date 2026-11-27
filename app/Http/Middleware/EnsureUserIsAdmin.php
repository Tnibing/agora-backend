<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-panel sections reserved to administrators (users, deletion
 * requests, categories). Editors get a 403.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(backpack_user()?->isAdmin(), 403, 'Esta sección es solo para administradores.');

        return $next($request);
    }
}
