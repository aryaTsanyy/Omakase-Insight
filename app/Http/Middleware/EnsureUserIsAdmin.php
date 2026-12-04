<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "admin": only an active owner account (role admin, is_active) may continue; anyone else gets 403.
 */
class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->isAdmin() && $user->is_active, Response::HTTP_FORBIDDEN, 'Halaman ini hanya untuk admin.');

        return $next($request);
    }
}
