<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SettleReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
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
