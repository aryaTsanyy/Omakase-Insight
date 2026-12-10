<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Final submit of the Daily café wizard ("Konfirmasi reservasi"): the guest data of GuestDetailsRequest plus the
 * visit and seats carried along as hidden fields. Whether the seats are still free is decided by the controller
 * inside a locked transaction.
 */
class StoreCafeReservationRequest extends GuestDetailsRequest
{
    use ValidatesCafeVisit;

    /**
     * Anyone may book; there is no reservation yet to guard.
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
        return [...parent::rules(), ...$this->cafeVisitRules(withSeats: true)];
    }

    /**
     * The member phone check of the guest form, plus opening hours and a start time in the future.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            fn (Validator $validator) => $this->validateCafeVisit($validator, checkSeats: false),
        ];
    }

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), ...$this->cafeVisitMessages()];
    }
}
