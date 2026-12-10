<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query of GET /api/members: optional tier filter (free text, max 30 like users.tier).
 * Invalid input answers 422 JSON (bootstrap/app.php renders api/* as JSON).
 */
class MemberIndexRequest extends FormRequest
{
    /**
     * Public API without login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tier' => ['nullable', 'string', 'max:30'],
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
            'tier.max' => 'Tier maksimal 30 karakter.',
        ];
    }
}
