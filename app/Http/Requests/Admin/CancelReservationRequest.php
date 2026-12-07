<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "Batalkan reservasi" by the admin. Unlike the guest (max 1 hour before the session), the admin may cancel any time,
 * except after the guest checked in.
 */
class CancelReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Reservation $reservation */
                $reservation = $this->route('reservation');

                if ($reservation->status === Reservation::STATUS_CANCELLED) {
                    $validator->errors()->add('cancel', 'Reservasi ini sudah dibatalkan.');
                } elseif ($reservation->adminStatus()[0] === 'Kedaluwarsa') {
                    $validator->errors()->add('cancel', 'Reservasi ini sudah kedaluwarsa, kursinya sudah lepas.');
                } elseif ($reservation->attendance === 'present') {
                    $validator->errors()->add('cancel', 'Tamu sudah check-in, reservasi tidak bisa dibatalkan.');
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
            'confirm.accepted' => 'Konfirmasi pembatalan dulu dengan tombol "Ya, batalkan".',
        ];
    }
}
