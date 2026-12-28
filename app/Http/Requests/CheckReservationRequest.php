<?php

namespace App\Http\Requests;

use App\Models\Guest;
use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CheckReservationRequest extends FormRequest
{
    // [jumlah percobaan, detik] per IP.
    public const LIMITS = [[5, 60], [20, 3600]];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(ltrim(trim((string) $this->input('code')), '#')),
            'phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^OI-\d{4}-\d{2}$/'],
            'phone' => ['required', 'string', Guest::PHONE_RULE],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode reservasi wajib diisi.',
            'code.regex' => 'Kode reservasi berformat OI-MMDD-NN, contoh OI-1128-07.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
        ];
    }

    // Pesan gagal tidak menyebut mana yang salah, supaya kode dan nomor tidak bisa ditebak.
    public function reservation(): Reservation
    {
        $this->ensureIsNotRateLimited();

        $reservation = Reservation::query()
            ->where('code', $this->validated('code'))
            ->whereIn('status', [Reservation::STATUS_CONFIRMED, Reservation::STATUS_CANCELLED])
            ->whereHas('guest', fn ($query) => $query->where('phone', Guest::normalizePhone($this->validated('phone'))))
            ->first();

        if ($reservation === null) {
            foreach (self::LIMITS as [, $decaySeconds]) {
                RateLimiter::hit($this->throttleKey($decaySeconds), $decaySeconds);
            }

            throw ValidationException::withMessages([
                'lookup' => 'Reservasi tidak ditemukan. Periksa kode dan nomor WhatsApp, lalu coba lagi.',
            ]);
        }

        return $reservation;
    }

    private function ensureIsNotRateLimited(): void
    {
        foreach (self::LIMITS as [$maxAttempts, $decaySeconds]) {
            $key = $this->throttleKey($decaySeconds);

            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages([
                    'lookup' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit.",
                ]);
            }
        }
    }

    private function throttleKey(int $decaySeconds): string
    {
        return 'reservation-check|'.$decaySeconds.'|'.$this->ip();
    }
}
