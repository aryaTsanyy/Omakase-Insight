<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Check-in by click: "Tandai hadir & lunas" (settle=1) or "Hanya tandai hadir" (settle=0).
 */
class CheckInRequest extends FormRequest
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
        return [
            'settle' => ['required', 'boolean'],
        ];
    }

    /**
     * A guest checks in once, on the session day, with a confirmed reservation.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Reservation $reservation */
                $reservation = $this->route('reservation');
                $reservation->expireIfLapsed();

                $error = match (true) {
                    $reservation->status === Reservation::STATUS_CANCELLED => 'Reservasi ini sudah dibatalkan.',
                    $reservation->status === Reservation::STATUS_EXPIRED => 'Reservasi ini sudah kedaluwarsa.',
                    $reservation->status === Reservation::STATUS_HOLD => 'DP belum dibayar, reservasi belum terkonfirmasi.',
                    $reservation->attendance === 'present' => 'Kode ini sudah dipakai untuk check-in.',
                    ! $reservation->date->isToday() => 'Check-in hanya pada hari sesi ('.$reservation->date->locale('id')->translatedFormat('j F Y').').',
                    default => null,
                };

                if ($error) {
                    $validator->errors()->add('code', $error);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'settle.required' => 'Pilih Tandai hadir & lunas atau Hanya tandai hadir.',
            'settle.boolean' => 'Pilihan check-in tidak valid.',
        ];
    }
}
