<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\ValidatesCafeVisit;
use Illuminate\Foundation\Http\FormRequest;

// Jam di luar jam buka tetap dijawab, dengan semua kursi "blocked".
class CafeSeatStatusRequest extends FormRequest
{
    use ValidatesCafeVisit;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->cafeVisitRules(withSeats: false),
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return $this->cafeVisitMessages();
    }
}
