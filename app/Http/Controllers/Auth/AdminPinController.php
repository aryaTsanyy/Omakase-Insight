<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsurePinVerified;
use App\Http\Requests\Auth\UpdatePinRequest;
use App\Http\Requests\Auth\VerifyPinRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminPinController extends Controller
{
    /**
     * Wrong PINs allowed before the admin is logged out and must log in again.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Show the 6 digit PIN form that follows the admin login.
     */
    public function create(): View|RedirectResponse
    {
        if (session()->has(EnsurePinVerified::SESSION_KEY)) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-pin');
    }

    /**
     * Check the PIN, count wrong attempts and unlock the admin pages for this session.
     */
    public function store(VerifyPinRequest $request): RedirectResponse
    {
        $admin = $request->user();

        if (! Hash::check($request->validated('pin'), (string) $admin->pin)) {
            $admin->increment('pin_failed_attempts');
            $remaining = self::MAX_ATTEMPTS - $admin->pin_failed_attempts;

            if ($remaining <= 0) {
                $admin->forceFill(['pin_failed_attempts' => 0])->save();

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'PIN salah '.self::MAX_ATTEMPTS.' kali. Silakan login ulang.']);
            }

            return back()->withErrors(['pin' => "PIN salah. Sisa percobaan: {$remaining}."]);
        }

        $admin->forceFill(['pin_failed_attempts' => 0])->save();

        $request->session()->regenerate();
        $request->session()->put(EnsurePinVerified::SESSION_KEY, now()->toIso8601String());

        return redirect()->intended(route('admin.dashboard', absolute: false));
    }

    /**
     * "Ganti PIN": keypad PIN lama → PIN baru → ulangi (Figma "00e/00f Lupa PIN" keypad, inside the admin layout).
     */
    public function edit(): View
    {
        return view('admin.pin.edit');
    }

    /**
     * Save the new PIN (hashed by the User cast) and reset the wrong-PIN counter.
     */
    public function update(UpdatePinRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'pin' => $request->validated('pin'),
            'pin_failed_attempts' => 0,
        ])->save();

        return redirect()->route('admin.dashboard')->with('success', 'PIN admin sudah diganti. Gunakan PIN baru saat membuka dashboard berikutnya.');
    }
}
