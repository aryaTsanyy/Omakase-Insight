<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CafeVisitRequest extends FormRequest
{
    use ValidatesCafeVisit;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->cafeVisitRules(withSeats: false);
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateCafeVisit($validator, checkSeats: false)];
    }

    public function messages(): array
    {
        return $this->cafeVisitMessages();
    }

    protected function getRedirectUrl(): string
    {
        return route('site.reservations.cafe', $this->visitQuery());
    }
}
