<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'pin' => ['required', 'digits:6', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'pin.required' => 'Masukkan PIN baru.',
            'pin.digits' => 'PIN baru harus 6 digit angka.',
            'pin.confirmed' => 'Ulangi PIN baru tidak sama.',
        ];
    }
}
