<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    /**
     * Hanya member yang login, untuk reservasi miliknya,
     * berstatus hadir (attendance = present), dan belum diulas.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $reservation = Reservation::with('guest')->find($this->input('reservation_id'));

        return $user && $reservation && Review::canBeReviewedBy($reservation, $user);
    }

    protected function prepareForValidation(): void
    {
        // Checkbox yang tidak dicentang tidak ikut terkirim.
        $this->merge([
            'show_first_name' => $this->boolean('show_first_name'),
        ]);
    }

    public function rules(): array
    {
        return [
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:10', 'max:1000'],
            'show_first_name' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'reservation_id.required' => 'Reservasi tidak ditemukan.',
            'reservation_id.exists' => 'Reservasi tidak ditemukan.',
            'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.between' => 'Rating harus antara 1 sampai 5.',
            'body.required' => 'Ceritakan pengalamanmu terlebih dahulu.',
            'body.min' => 'Cerita minimal 10 karakter.',
            'body.max' => 'Cerita maksimal 1000 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'rating' => 'rating',
            'body' => 'cerita',
        ];
    }
}
