<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "pin": after logging in, the admin must enter the 6 digit PIN once per session.
 */
class EnsurePinVerified
{
    /**
     * Session key set by AdminPinController after a correct PIN.
     */
    public const SESSION_KEY = 'admin_pin_verified_at';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->guest(route('admin.pin.create'));
        }

        return $next($request);
    }
}
