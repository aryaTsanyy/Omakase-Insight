<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Cek kode" on the Check-in page (GET). The code is tidied first, so "#oi-1204-37 " also works.
 */
class CheckInLookupRequest extends FormRequest
{
    /** @var string */
    protected $redirectRoute = 'admin.check-in.index';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(ltrim(trim((string) $this->input('code')), '#'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'regex:/^OI-\d{4}-\d{2}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Format kode pass: OI-MMDD-NN, contoh OI-1204-37.',
        ];
    }

    public function code(): ?string
    {
        return $this->validated('code') ?: null;
    }
}
