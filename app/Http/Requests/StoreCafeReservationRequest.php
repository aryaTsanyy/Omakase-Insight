<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class StoreCafeReservationRequest extends GuestDetailsRequest
{
    use ValidatesCafeVisit;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [...parent::rules(), ...$this->cafeVisitRules(withSeats: true)];
    }

    public function after(): array
    {
        return [
            ...parent::after(),
            fn (Validator $validator) => $this->validateCafeVisit($validator, checkSeats: false),
        ];
    }

    public function messages(): array
    {
        return [...parent::messages(), ...$this->cafeVisitMessages()];
    }
}
