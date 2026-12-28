<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->isAdmin() && $user->is_active, Response::HTTP_FORBIDDEN, 'Halaman ini hanya untuk admin.');

        return $next($request);
    }
}
