<?php

namespace App\Http\Requests;

use App\Models\OmakaseSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class OmakaseSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $routeSession = $this->route('schedule')
            ?? $this->route('omakase_session')
            ?? $this->route('session');

        return [
            'date' => [
                'required',
                'date',
                'after_or_equal:today',
                function (string $attribute, mixed $value, \Closure $fail) use ($routeSession): void {
                    if (! is_object($routeSession) || ! is_string($value) || $value === '') {
                        return;
                    }

                    if (! $routeSession->reservations()->active()->exists()) {
                        return;
                    }

                    $currentDate = Carbon::parse($routeSession->date)->toDateString();
                    $newDate = Carbon::parse($value)->toDateString();

                    if ($newDate !== $currentDate) {
                        $fail('Tanggal sesi tidak dapat diubah karena sesi ini sudah memiliki reservasi aktif.');
                    }
                },
            ],
            'start_time' => [
                'bail',
                'required',
                'date_format:H:i',
                fn (string $attribute, string $value, \Closure $fail) => $this->checkStartTime($value, $routeSession, $fail),
            ],
            'brewer_name' => [
                'required', 
                'string', 
                'max:100'
            ],
            'shared_topic' => [
                'required', 
                'string', 
                'max:100'
            ],
            'duration_minutes' => [
                'nullable', 
                'integer', 
                'min:1'
            ],
            'capacity' => [
                'nullable', 
                'integer', 
                'min:1', 
                'max:3',
                function (string $attribute, mixed $value, \Closure $fail) use ($routeSession): void {
                    if (! is_object($routeSession) || $value === null) {
                        return;
                    }

                    $bookedSeats = $routeSession->capacity - $routeSession->seatsLeft();

                    if ((int) $value < $bookedSeats) {
                        $fail("Kapasitas tidak boleh kurang dari jumlah kursi yang sudah terpesan ({$bookedSeats} kursi).");
                    }
                },
            ],
            'is_closed' => [
                'nullable', 
                'boolean'
            ],
            'closed_reason' => [
                'nullable', 
                'string', 
                'max:255'
            ],
        ];
    }

    private function checkStartTime(string $time, ?OmakaseSession $current, \Closure $fail): void
    {
        if (! strtotime((string) $this->input('date'))) {
            return;
        }

        $duration = max(1, (int) ($this->input('duration_minutes') ?? $current?->duration_minutes ?? 75));
        $startsAt = Carbon::parse($this->input('date'))->setTimeFromTimeString($time);
        $endsAt = $startsAt->copy()->addMinutes($duration);

        if ($current && $startsAt->eq($current->startsAt()) && $endsAt->eq($current->endsAt())) {
            return;
        }

        if ($current && $startsAt->format('H:i') !== $current->startsAt()->format('H:i') && $current->reservations()->active()->exists()) {
            $fail('Jam mulai sesi tidak dapat diubah karena sesi ini sudah memiliki reservasi aktif.');

            return;
        }

        if (! $endsAt->isSameDay($startsAt)) {
            $fail("Sesi {$duration} menit harus selesai sebelum tengah malam. Pilih jam yang lebih awal.");

            return;
        }

        if ($startsAt->isToday() && $endsAt->isPast()) {
            $fail("Sesi ini sudah selesai pukul {$endsAt->format('H:i')}. Pilih jam yang lebih baru.");

            return;
        }

        $clash = OmakaseSession::query()
            ->whereDate('date', $startsAt->toDateString())
            ->when($current, fn ($query) => $query->whereKeyNot($current->id))
            ->orderBy('start_time')
            ->get()
            ->first(fn (OmakaseSession $session): bool => $session->startsAt()->lt($endsAt) && $session->endsAt()->gt($startsAt));

        if ($clash) {
            $fail("Bentrok dengan sesi {$clash->startsAt()->format('H:i')}–{$clash->endsAt()->format('H:i')}. Pilih jam lain.");
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal sesi wajib diisi.',
            'date.date' => 'Format tanggal sesi tidak valid.',
            'date.after_or_equal' => 'Tanggal sesi tidak boleh di masa lalu.',
            'start_time.required' => 'Jam mulai sesi wajib diisi.',
            'start_time.date_format' => 'Jam mulai harus berupa jam dan menit, misalnya 16:58.',
            'brewer_name.required' => 'Nama brewer wajib diisi.',
            'brewer_name.max' => 'Nama brewer maksimal 100 karakter.',
            'shared_topic.required' => 'Topik sesi wajib diisi.',
            'shared_topic.max' => 'Topik sesi maksimal 100 karakter.',
            'duration_minutes.integer' => 'Durasi harus berupa angka bulat.',
            'duration_minutes.min' => 'Durasi minimal 1 menit.',
            'capacity.integer' => 'Kapasitas kursi harus berupa angka bulat.',
            'capacity.min' => 'Kapasitas kursi minimal 1.',
            'capacity.max' => 'Kapasitas kursi maksimal 3 kursi (B1–B3).',
            'closed_reason.max' => 'Alasan penutupan maksimal 255 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'date' => 'tanggal sesi',
            'start_time' => 'jam mulai',
            'brewer_name' => 'nama brewer',
            'shared_topic' => 'topik sesi',
            'duration_minutes' => 'durasi sesi',
            'capacity' => 'kapasitas kursi',
            'is_closed' => 'status tutup',
            'closed_reason' => 'alasan penutupan',
        ];
    }
}