<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CheckInLookupRequest extends FormRequest
{
    protected $redirectRoute = 'admin.check-in.index';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $code = strtoupper(ltrim(trim((string) $this->input('code')), '#'));

            // Boleh diketik singkat, mis. 120437 menjadi OI-1204-37.
            $this->merge(['code' => preg_replace('/^(?:OI)?-?(\d{4})-?(\d{2})$/', 'OI-$1-$2', $code)]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'regex:/^OI-\d{4}-\d{2}$/'],
        ];
    }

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
