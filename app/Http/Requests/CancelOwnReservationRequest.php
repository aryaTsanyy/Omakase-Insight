<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Services\ReservationAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "Batalkan reservasi" by the guest (Cek Reservasi). Allowed until 1 hour before the session (PRD); the admin cancel
 * has its own request without that deadline.
 */
class CancelOwnReservationRequest extends FormRequest
{
    /**
     * Only a visitor who passed Cek Reservasi (or made the reservation in this browser, or owns it as a member).
     */
    public function authorize(): bool
    {
        return ReservationAccess::allows($this, $this->route('reservation'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
        ];
    }

    /**
     * Business rules: still confirmed, not checked in, and before the 1-hour deadline.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Reservation $reservation */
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

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm.accepted' => 'Konfirmasi pembatalan dulu dengan tombol "Ya, batalkan".',
        ];
    }
}
