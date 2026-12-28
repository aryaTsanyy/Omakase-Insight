<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class UpdatePinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'current_pin' => ['required', 'digits:6'],
            'pin' => ['required', 'digits:6', 'confirmed', 'different:current_pin'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('current_pin')) {
                    return;
                }

                if (! Hash::check((string) $this->input('current_pin'), (string) $this->user()->pin)) {
                    $validator->errors()->add('current_pin', 'PIN lama salah.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'current_pin.required' => 'Masukkan PIN lama.',
            'current_pin.digits' => 'PIN lama harus 6 digit angka.',
            'pin.required' => 'Masukkan PIN baru.',
            'pin.digits' => 'PIN baru harus 6 digit angka.',
            'pin.confirmed' => 'Ulangi PIN baru tidak sama.',
            'pin.different' => 'PIN baru harus berbeda dari PIN lama.',
        ];
    }
}
