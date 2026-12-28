<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CafeSeatsRequest extends FormRequest
{
    use ValidatesCafeVisit;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->cafeVisitRules(withSeats: true);
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateCafeVisit($validator, checkSeats: true)];
    }

    public function messages(): array
    {
        return $this->cafeVisitMessages();
    }

    protected function getRedirectUrl(): string
    {
        return route('site.reservations.cafe.seats', $this->visitQuery());
    }
}
