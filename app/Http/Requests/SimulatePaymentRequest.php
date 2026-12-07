<?php

namespace App\Http\Requests;

use App\Services\ReservationAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Wizard step "Payment" (simulated QRIS): the result button the guest pressed.
 */
class SimulatePaymentRequest extends FormRequest
{
    public const RESULT_SUCCESS = 'success';

    public const RESULT_FAILED = 'failed';

    /**
     * Only the browser that holds the seats (or the member who owns the reservation) may pay.
     */
    public function authorize(): bool
    {
        return ReservationAccess::allows($this, $this->route('reservation'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'result' => ['required', 'in:'.self::RESULT_SUCCESS.','.self::RESULT_FAILED],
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
            'result.required' => 'Pilih hasil simulasi pembayaran.',
            'result.in' => 'Hasil simulasi harus berhasil atau gagal.',
        ];
    }
}
