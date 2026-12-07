<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "Tandai lunas di tempat": the rest of the bill was paid at the cashier.
 */
class SettleReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * No fields; the checks below are about the reservation itself.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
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

                if ($reservation->status !== Reservation::STATUS_CONFIRMED) {
                    $validator->errors()->add('payment', 'Hanya reservasi terkonfirmasi yang bisa ditandai lunas.');
                } elseif ($reservation->payment_status === 'paid') {
                    $validator->errors()->add('payment', 'Reservasi ini sudah lunas.');
                }
            },
        ];
    }
}
