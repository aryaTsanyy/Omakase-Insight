<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Services\ReservationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CancelOwnReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ReservationAccess::allows($this, $this->route('reservation'));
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

                if ($reservation->canBeCancelledByGuest()) {
                    return;
                }

                $validator->errors()->add('cancel', match (true) {
                    $reservation->status === Reservation::STATUS_CANCELLED => 'Reservasi ini sudah dibatalkan.',
                    $reservation->status !== Reservation::STATUS_CONFIRMED => 'Reservasi ini tidak aktif.',
                    $reservation->attendance === 'present' => 'Kamu sudah check-in, reservasi tidak bisa dibatalkan.',
                    default => 'Pembatalan ditutup 1 jam sebelum sesi (batasnya pukul '
                        .$reservation->guestCancelDeadline()->format('H:i').' WIB). Hubungi kami lewat WhatsApp.',
                });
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
