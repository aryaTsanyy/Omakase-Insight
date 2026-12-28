<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\FirstPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FirstPasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        return $request->user()->mustChangePassword()
            ? view('auth.first-password')
            : redirect()->route('dashboard');
    }

    public function update(FirstPasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
            'password_set_at' => now(),
        ]);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
