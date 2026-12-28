<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FirstPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->mustChangePassword();
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', Rule::notIn([User::TEMPORARY_PASSWORD])],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi maksimal 72 karakter.',
            'password.confirmed' => 'Ulangi kata sandi yang sama.',
            'password.not_in' => 'Pilih kata sandi lain, bukan sandi sementara.',
        ];
    }
}
