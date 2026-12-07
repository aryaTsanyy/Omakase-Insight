<?php

namespace App\Http\Requests;

use App\Models\Guest;
use App\Services\ReservationAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Wizard step "Guest Form": who the seats are for, plus the house rules checkbox.
 */
class GuestDetailsRequest extends FormRequest
{
    /**
     * Only the browser that holds the seats (or the member who owns the reservation) may fill it in.
     */
    public function authorize(): bool
    {
        return ReservationAccess::allows($this, $this->route('reservation'));
    }

    /**
     * Remove spaces and dashes from the WhatsApp number before checking its format.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // +62 or 08 at the start, 10–13 digits counted in the 08… form.
            'phone' => ['required', 'string', 'regex:/^(\+62|0)8\d{8,11}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'background' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'agree_rules' => ['accepted'],
        ];
    }

    /**
     * A member without guest data yet cannot take a WhatsApp number that already belongs to another member.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if ($validator->errors()->has('phone') || $user === null || $user->isAdmin() || $user->guest !== null) {
                    return;
                }

                $owner = Guest::where('phone', Guest::normalizePhone($this->input('phone')))->value('user_id');

                if ($owner !== null && $owner !== $user->id) {
                    $validator->errors()->add('phone', 'Nomor WhatsApp ini sudah dipakai member lain.');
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
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
            'email.email' => 'Format email tidak valid.',
            'background.max' => 'Latar belakang maksimal 255 karakter.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
            'agree_rules.accepted' => 'Centang dulu aturan rumah untuk melanjutkan.',
        ];
    }
}
