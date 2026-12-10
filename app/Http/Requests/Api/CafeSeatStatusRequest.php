<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\ValidatesCafeVisit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query of GET /api/cafe/seats?date=&start=&hours=. Only the format is checked: a visit outside the opening hours
 * or in the past answers with every seat "blocked" (SeatStatus::forCafe), so the seat map keeps polling.
 * Invalid input answers 422 JSON.
 */
class CafeSeatStatusRequest extends FormRequest
{
    use ValidatesCafeVisit;

    /**
     * Public API without login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. Past dates are allowed here (they come back blocked).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->cafeVisitRules(withSeats: false),
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->cafeVisitMessages();
    }
}
