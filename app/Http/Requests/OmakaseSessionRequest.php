<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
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

        $ignoreId = is_object($routeSession) ? $routeSession->id : $routeSession;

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
                'required',
                'in:10:00,12:30,15:00',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId, $routeSession): void {
                    $date = $this->input('date');
                    if (! is_string($date) || $date === '' || ! is_string($value)) {
                        return;
                    }

                    $normalizedTime = substr($value, 0, 5);

                    if (is_object($routeSession) && $routeSession->reservations()->active()->exists()) {
                        $currentTime = substr((string) $routeSession->start_time, 0, 5);

                        if ($normalizedTime !== $currentTime) {
                            $fail('Jam mulai sesi tidak dapat diubah karena sesi ini sudah memiliki reservasi aktif.');

                            return;
                        }
                    }

                    $exists = DB::table('omakase_sessions')
                        ->whereDate('date', $date)
                        ->where(function ($query) use ($normalizedTime): void {
                            $query->where('start_time', $normalizedTime)
                                ->orWhere('start_time', $normalizedTime . ':00');
                        })
                        ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('Sudah ada sesi Omakase pada tanggal dan jam mulai tersebut.');
                    }
                },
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal sesi wajib diisi.',
            'date.date' => 'Format tanggal sesi tidak valid.',
            'date.after_or_equal' => 'Tanggal sesi tidak boleh di masa lalu.',
            'start_time.required' => 'Jam mulai sesi wajib dipilih.',
            'start_time.in' => 'Jam mulai hanya boleh 10:00, 12:30, atau 15:00.',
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