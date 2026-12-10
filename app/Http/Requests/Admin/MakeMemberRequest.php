<?php

namespace App\Http\Requests\Admin;

use App\Models\Guest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Jadikan member" (Figma 10b, 154:4221): the admin creates a member account from a guest's data.
 * There is no public register; the member sets the first password through the emailed link.
 */
class MakeMemberRequest extends FormRequest
{
    /**
     * Middleware admin + pin already guard the route; eligibility is checked in after().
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
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+62|0)8\d{8,11}$/'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'background' => ['nullable', 'string', 'max:255'],
            'preferences' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * Server-side business rules: the guest is not a member yet, has at least 1 present visit,
     * and the WhatsApp number does not belong to another guest.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Guest $guest */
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
            'email.required' => 'Email wajib diisi, tautan atur kata sandi dikirim ke email ini.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'background.max' => 'Pekerjaan maksimal 255 karakter.',
            'preferences.max' => 'Preferensi minuman maksimal 200 karakter.',
        ];
    }

    /**
     * "Aceh Gayo, tanpa susu" becomes ["Aceh Gayo", "tanpa susu"].
     *
     * @return list<string>
     */
    public function preferences(): array
    {
        return GuestNotesRequest::splitPreferences($this->validated('preferences'));
    }
}
