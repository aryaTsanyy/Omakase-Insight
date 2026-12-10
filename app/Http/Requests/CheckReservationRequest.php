<?php

namespace App\Http\Requests;

use App\Models\Guest;
use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Cek Reservasi: reservation code (OI-MMDD-NN) plus the WhatsApp number used when booking. Both must match.
 * Failed lookups are rate limited per IP, so codes and numbers cannot be guessed in bulk.
 */
class CheckReservationRequest extends FormRequest
{
    /**
     * Failed lookups allowed per IP: [attempts, decay seconds]. A short window against bursts, a long one against
     * slow guessing.
     *
     * @var list<array{0: int, 1: int}>
     */
    public const LIMITS = [[5, 60], [20, 3600]];

    /**
     * Anyone may look up a reservation; the code + number pair is the proof.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Accept "#oi-1128-07" and "+62 812-3456 7890" as typed: strip "#", spaces and dashes, uppercase the code.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(ltrim(trim((string) $this->input('code')), '#')),
            'phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^OI-\d{4}-\d{2}$/'],
            'phone' => ['required', 'string', 'regex:/^(\+62|0)8\d{8,11}$/'],
        ];
    }

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode reservasi wajib diisi.',
            'code.regex' => 'Kode reservasi berformat OI-MMDD-NN, contoh OI-1128-07.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
        ];
    }

    /**
     * Find the confirmed or cancelled reservation with this code whose guest has this WhatsApp number.
     * "Not found" never says which of the two was wrong. Successful lookups do not reset the counter, so a valid
     * pair cannot be used to keep guessing.
     *
     * @throws ValidationException
     */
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

    /**
     * Stop when this IP used up one of its windows.
     *
     * @throws ValidationException
     */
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

    /**
     * Rate limiter key for one window.
     */
    private function throttleKey(int $decaySeconds): string
    {
        return 'reservation-check|'.$decaySeconds.'|'.$this->ip();
    }
}
