<?php

namespace App\Http\Requests\Admin;

use App\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MakeMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->whenFilled('phone', fn ($phone) => $this->merge(['phone' => preg_replace('/[\s\-().]/', '', (string) $phone)]));
        $this->whenFilled('email', fn ($email) => $this->merge(['email' => mb_strtolower(trim((string) $email))]));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', Guest::PHONE_RULE],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'background' => ['nullable', 'string', 'max:255'],
            'preferences' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $guest = $this->route('guest');

                if ($guest->user_id !== null) {
                    $validator->errors()->add('guest', $guest->name.' sudah menjadi member.');

                    return;
                }

                if ($guest->presentVisitsCount() < Guest::MIN_PRESENT_VISITS_FOR_MEMBER) {
                    $validator->errors()->add('guest', 'Belum memenuhi syarat: tamu perlu minimal '.Guest::MIN_PRESENT_VISITS_FOR_MEMBER.' kunjungan hadir.');
                }

                if ($validator->errors()->has('phone')) {
                    return;
                }

                $taken = Guest::where('phone', Guest::normalizePhone($this->input('phone')))
                    ->whereKeyNot($guest->getKey())
                    ->exists();

                if ($taken) {
                    $validator->errors()->add('phone', 'Nomor WhatsApp ini sudah dipakai tamu lain.');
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
            'email.required' => 'Email wajib diisi, dipakai member untuk masuk.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'background.max' => 'Pekerjaan maksimal 255 karakter.',
            'preferences.max' => 'Preferensi minuman maksimal 200 karakter.',
        ];
    }

    public function preferences(): array
    {
        return GuestNotesRequest::splitPreferences($this->validated('preferences'));
    }
}
