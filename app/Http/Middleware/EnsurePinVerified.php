<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePinVerified
{
    public const SESSION_KEY = 'admin_pin_verified_at';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin() && ! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->guest(route('admin.pin.create'));
        }

        return $next($request);
    }
}
