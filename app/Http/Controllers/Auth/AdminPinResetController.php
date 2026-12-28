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

/**
 * "Lupa PIN" (Figma 00c–00g): the admin is already logged in with email + password, gets a 6 digit code by email, then
 * chooses a new PIN. The code is kept hashed in the session, so it only works in the browser that asked for it.
 */
class AdminPinResetController extends Controller
{
    public const SESSION_KEY = 'pin_reset';

    /** Minutes a code stays valid. */
    public const CODE_MINUTES = 10;

    /** Wrong codes allowed before a new code is needed. */
    public const MAX_ATTEMPTS = 5;

    /**
     * One page, three steps: send the code, enter the code, choose the new PIN.
     */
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

    /**
     * Mail a fresh code (replaces an older one).
     */
    public function send(Request $request): RedirectResponse
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $request->session()->put(self::SESSION_KEY, [
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_MINUTES)->getTimestamp(),
            'attempts' => 0,
            'verified' => false,
        ]);

        $request->user()->notify(new PinResetCodeNotification($code, self::CODE_MINUTES));

        return redirect()->route('admin.pin.forgot');
    }

    /**
     * Check the code; after too many wrong codes the admin must ask for a new one.
     */
    public function verify(VerifyPinCodeRequest $request): RedirectResponse
    {
        $reset = $this->activeReset($request);

        if ($reset === null) {
            return $this->restart($request, 'Kode sudah kedaluwarsa. Kirim kode baru.');
        }

        if (! Hash::check($request->validated('code'), $reset['code'])) {
            $reset['attempts']++;

            if ($reset['attempts'] >= self::MAX_ATTEMPTS) {
                return $this->restart($request, 'Kode salah '.self::MAX_ATTEMPTS.' kali. Kirim kode baru.');
            }

            $request->session()->put(self::SESSION_KEY, $reset);

            return redirect()->route('admin.pin.forgot')
                ->withErrors(['code' => 'Kode salah. Sisa percobaan: '.(self::MAX_ATTEMPTS - $reset['attempts']).'.']);
        }

        $request->session()->put(self::SESSION_KEY.'.verified', true);

        return redirect()->route('admin.pin.forgot');
    }

    /**
     * Save the new PIN and open the dashboard.
     */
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

    /**
     * The running reset from the session, or null when there is none or its code expired.
     *
     * @return array{code: string, expires_at: int, attempts: int, verified: bool}|null
     */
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
