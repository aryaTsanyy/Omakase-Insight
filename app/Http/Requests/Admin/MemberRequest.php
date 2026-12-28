<?php

namespace App\Http\Requests\Admin;

use App\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MemberRequest extends FormRequest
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
        $member = $this->route('member');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->getKey())],
            'phone' => ['required', 'string', Guest::PHONE_RULE],
            'tier' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('phone')) {
                    return;
                }

                $member = $this->route('member');

                $taken = Guest::where('phone', Guest::normalizePhone($this->input('phone')))
                    ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $member->getKey()))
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
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
            'tier.max' => 'Tier maksimal 30 karakter.',
        ];
    }

    public function memberData(): array
    {
        return [
            'name' => $this->validated('name'),
            'email' => $this->validated('email'),
            'phone' => Guest::normalizePhone($this->validated('phone')),
            'tier' => $this->validated('tier'),
        ];
    }
}
