<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Admin boleh membatalkan kapan saja, kecuali tamu sudah check-in.
class CancelReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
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

    public function messages(): array
    {
        return [
            'confirm.accepted' => 'Konfirmasi pembatalan dulu dengan tombol "Ya, batalkan".',
        ];
    }
}
