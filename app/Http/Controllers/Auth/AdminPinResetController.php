<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsurePinVerified;
use App\Http\Requests\Auth\ResetPinRequest;
use App\Http\Requests\Auth\VerifyPinCodeRequest;
use App\Notifications\PinResetCodeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

// Kode disimpan ter-hash di session, jadi hanya berlaku di browser yang memintanya.
class AdminPinResetController extends Controller
{
    public const SESSION_KEY = 'pin_reset';

    public const CODE_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function show(Request $request): View
    {
        $reset = $this->activeReset($request);

        return view('auth.forgot-pin', [
            'step' => match (true) {
                $reset === null => 'send',
                $reset['verified'] => 'pin',
                default => 'code',
            },
            'email' => Str::mask($request->user()->email, '•', 1, max(1, strpos($request->user()->email, '@') - 1)),
            'minutes' => self::CODE_MINUTES,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $code = sprintf('%06d', random_int(0, 999999));

        $request->session()->put(self::SESSION_KEY, [
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_MINUTES)->getTimestamp(),
            'attempts' => 0,
            'verified' => false,
        ]);

        $request->user()->notify(new PinResetCodeNotification($code, self::CODE_MINUTES));

        return redirect()->route('admin.pin.forgot');
    }

    public function verify(VerifyPinCodeRequest $request): RedirectResponse
    {
        $reset = $this->activeReset($request);

        if ($reset === null) {
            return $this->restart($request, 'Kode sudah kedaluwarsa. Kirim kode baru.');
        }

        if (! Hash::check($request->validated('code'), $reset['code'])) {
            if (++$reset['attempts'] >= self::MAX_ATTEMPTS) {
                return $this->restart($request, 'Kode salah '.self::MAX_ATTEMPTS.' kali. Kirim kode baru.');
            }

            $request->session()->put(self::SESSION_KEY, $reset);

            return redirect()->route('admin.pin.forgot')
                ->withErrors(['code' => 'Kode salah. Sisa percobaan: '.(self::MAX_ATTEMPTS - $reset['attempts']).'.']);
        }

        $request->session()->put(self::SESSION_KEY.'.verified', true);

        return redirect()->route('admin.pin.forgot');
    }

    public function update(ResetPinRequest $request): RedirectResponse
    {
        if (! ($this->activeReset($request)['verified'] ?? false)) {
            return $this->restart($request, 'Verifikasi kode dulu sebelum membuat PIN baru.');
        }

        $request->user()->forceFill([
            'pin' => $request->validated('pin'),
            'pin_failed_attempts' => 0,
        ])->save();

        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerate();
        $request->session()->put(EnsurePinVerified::SESSION_KEY, now()->toIso8601String());

        return redirect()->route('admin.dashboard')->with('success', 'PIN baru sudah tersimpan.');
    }

    private function activeReset(Request $request): ?array
    {
        $reset = $request->session()->get(self::SESSION_KEY);

        return $reset && $reset['expires_at'] > now()->getTimestamp() ? $reset : null;
    }

    private function restart(Request $request, string $message): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.pin.forgot')->withErrors(['code' => $message]);
    }
}
