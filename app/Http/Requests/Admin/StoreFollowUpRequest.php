<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! Reservation::query()->unpaidInvoices()->whereKey($this->route('reservation')->id)->exists()) {
                    $validator->errors()->add('invoice', 'Reservasi ini sudah lunas, dibatalkan, atau sudah lewat.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Isi pesan tidak boleh kosong.',
            'message.min' => 'Isi pesan minimal 10 karakter.',
            'message.max' => 'Isi pesan maksimal 1000 karakter.',
        ];
    }
}
