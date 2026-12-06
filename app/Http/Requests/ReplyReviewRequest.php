<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplyReviewRequest extends FormRequest
{
    // Halaman admin sudah dijaga middleware auth + admin + pin.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'hide', 'reply'])],
            'reply' => ['required_if:action,reply', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Aksi tidak valid.',
            'action.in' => 'Aksi tidak valid.',
            'reply.required_if' => 'Isi balasan terlebih dahulu.',
            'reply.max' => 'Balasan maksimal 500 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'reply' => 'balasan',
        ];
    }
}
