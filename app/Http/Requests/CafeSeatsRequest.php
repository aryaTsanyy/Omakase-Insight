<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Daily café wizard step "Your details" (GET ?date=&start=&hours=&seats[]=): the visit plus table seats that are
 * still free. Nothing is held (PRD: Daily café has no hold), so the final submit checks the seats again.
 */
class CafeSeatsRequest extends FormRequest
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
        return $this->cafeVisitRules(withSeats: true);
    }

    /**
     * Opening hours, start time in the future, and seats still free.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateCafeVisit($validator, checkSeats: true)];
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
     * Back to the seat map of the same visit.
     */
    protected function getRedirectUrl(): string
    {
        return route('site.reservations.cafe.seats', $this->visitQuery());
    }
}
