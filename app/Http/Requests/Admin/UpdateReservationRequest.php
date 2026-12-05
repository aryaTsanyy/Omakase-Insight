<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Simpan perubahan" in the detail drawer: the attendance segmented control (Belum hadir / Hadir / Tidak hadir).
 */
class UpdateReservationRequest extends FormRequest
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
            'attendance' => ['required', Rule::in(array_keys(Reservation::ATTENDANCE_LABELS))],
        ];
    }

    /**
     * Attendance only for a confirmed reservation, and Hadir / Tidak hadir not before the session day.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Reservation $reservation */
                $reservation = $this->route('reservation');

                if ($reservation->status !== Reservation::STATUS_CONFIRMED) {
                    $validator->errors()->add('attendance', 'Kehadiran hanya bisa diubah untuk reservasi yang sudah terkonfirmasi.');
                } elseif ($this->input('attendance') !== 'pending' && $reservation->date->isAfter(today())) {
                    $validator->errors()->add('attendance', 'Kehadiran baru bisa dicatat pada hari sesi ('.$reservation->date->locale('id')->translatedFormat('j F').').');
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
            'attendance.required' => 'Pilih status kehadiran.',
            'attendance.in' => 'Status kehadiran harus Belum hadir, Hadir, atau Tidak hadir.',
        ];
    }
}
