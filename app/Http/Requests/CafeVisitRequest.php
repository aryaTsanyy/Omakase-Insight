<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Daily café wizard step "Take a seat" (GET ?date=&start=&hours=): the visit picked in step 01 must be valid and
 * inside the opening hours. A failure goes back to step 01 with the message.
 */
class CafeVisitRequest extends FormRequest
{
    use ValidatesCafeVisit;

    /**
     * Anyone may book, with or without an account.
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
        return $this->cafeVisitRules(withSeats: false);
    }

    /**
     * Opening hours and start time in the future.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateCafeVisit($validator, checkSeats: false)];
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

    /**
     * Back to step 01 on the same day, so the guest can pick another time.
     */
    protected function getRedirectUrl(): string
    {
        return route('site.reservations.cafe', $this->visitQuery());
    }
}
