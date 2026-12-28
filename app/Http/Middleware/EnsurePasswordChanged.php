<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isAdmin() && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun dinonaktifkan oleh owner. Hubungi Omakase untuk mengaktifkan kembali.']);
        }

        if ($user?->mustChangePassword() && ! $request->routeIs('password.first', 'password.first.update', 'logout')) {
            return redirect()->guest(route('password.first'));
        }

        return $next($request);
    }
}
