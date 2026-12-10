<?php

namespace App\Http\Requests\Admin;

use App\Models\Guest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Ubah data member" in Kelola Membership: name, email, WhatsApp number and tier (free text, PRD).
 */
class MemberRequest extends FormRequest
{
    /**
     * Middleware admin + pin already guard the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Strip spaces and dashes from the WhatsApp number before the format check.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone'))]);
        }

        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $member */
        $member = $this->route('member');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->getKey())],
            'phone' => ['required', 'string', 'regex:/^(\+62|0)8\d{8,11}$/'],
            'tier' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * The WhatsApp number cannot belong to another guest (one number = one guest).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('phone')) {
                    return;
                }

                /** @var User $member */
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
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
            'tier.max' => 'Tier maksimal 30 karakter.',
        ];
    }

    /**
     * Validated values ready for User::update(), the phone stored as 628….
     *
     * @return array{name: string, email: string, phone: string, tier: ?string}
     */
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
