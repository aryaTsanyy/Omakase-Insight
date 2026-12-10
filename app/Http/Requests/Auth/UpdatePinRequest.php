<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

/**
 * "Ganti PIN" admin: the current PIN, then the new 6 digit PIN twice. The PIN is stored hashed (User casts).
 */
class UpdatePinRequest extends FormRequest
{
    /**
     * Only a logged in admin who already passed the PIN (route middleware auth + admin + pin).
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_pin' => ['required', 'digits:6'],
            'pin' => ['required', 'digits:6', 'confirmed', 'different:current_pin'],
        ];
    }

    /**
     * The current PIN must match the stored one.
     *
     * @return array<int, callable>
     */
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

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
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
