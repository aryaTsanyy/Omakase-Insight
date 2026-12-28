<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Models\Seat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class HoldSeatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seats' => ['required', 'array', 'min:1', 'max:'.Reservation::MAX_SEATS[Reservation::SERVICE_OMAKASE]],
            'seats.*' => ['required', 'string', 'distinct', Rule::in(Seat::where('zone', Seat::ZONE_BAR)->pluck('code'))],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $session = $this->route('omakaseSession');

                if ($session->is_closed) {
                    $validator->errors()->add('seats', 'Sesi ini sudah ditutup. Pilih sesi lain.');
                } elseif ($session->startsAt()->isPast()) {
                    $validator->errors()->add('seats', 'Sesi ini sudah dimulai. Pilih sesi lain.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'seats.required' => 'Pilih minimal 1 kursi.',
            'seats.min' => 'Pilih minimal 1 kursi.',
            'seats.max' => 'Omakase maksimal 3 kursi per reservasi.',
            'seats.*.distinct' => 'Kursi yang sama dipilih dua kali.',
            'seats.*.in' => 'Sesi Omakase hanya memakai kursi Brewer Bar B1–B3.',
        ];
    }
}
