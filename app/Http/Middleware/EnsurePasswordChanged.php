<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->mustChangePassword() && ! $request->routeIs('password.first', 'password.first.update', 'logout')) {
            return redirect()->guest(route('password.first'));
        }

        return $next($request);
    }
}
