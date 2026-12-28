<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settle' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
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

    protected function getRedirectUrl(): string
    {
        return route('admin.check-in.index', ['code' => $this->route('reservation')->code]);
    }

    public function messages(): array
    {
        return [
            'settle.required' => 'Pilih Tandai hadir & lunas atau Hanya tandai hadir.',
            'settle.boolean' => 'Pilihan check-in tidak valid.',
        ];
    }
}
