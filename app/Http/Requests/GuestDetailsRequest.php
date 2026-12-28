<?php

namespace App\Http\Requests;

use App\Models\Guest;
use App\Services\ReservationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GuestDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ReservationAccess::allows($this, $this->route('reservation'));
    }

    protected function prepareForValidation(): void
    {
        $this->whenFilled('phone', fn ($phone) => $this->merge(['phone' => preg_replace('/[\s\-().]/', '', (string) $phone)]));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', Guest::PHONE_RULE],
            'email' => ['nullable', 'email', 'max:255'],
            'background' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'agree_rules' => ['accepted'],
        ];
    }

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
