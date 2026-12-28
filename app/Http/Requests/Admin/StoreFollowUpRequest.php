<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "Tandai sudah dihubungi" on an unpaid invoice: the WhatsApp message that was sent.
 */
class StoreFollowUpRequest extends FormRequest
{
    /**
     * The routes already require auth + admin + pin.
     */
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
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * Only an invoice that is still open can be followed up.
     *
     * @return array<int, callable>
     */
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Isi pesan tidak boleh kosong.',
            'message.min' => 'Isi pesan minimal 10 karakter.',
            'message.max' => 'Isi pesan maksimal 1000 karakter.',
        ];
    }
}
