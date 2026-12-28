<?php

namespace App\Http\Requests;

use App\Services\ReservationAccess;
use Illuminate\Foundation\Http\FormRequest;

class SimulatePaymentRequest extends FormRequest
{
    public const RESULT_SUCCESS = 'success';

    public const RESULT_FAILED = 'failed';

    public function authorize(): bool
    {
        return ReservationAccess::allows($this, $this->route('reservation'));
    }

    public function rules(): array
    {
        return [
            'result' => ['required', 'in:'.self::RESULT_SUCCESS.','.self::RESULT_FAILED],
        ];
    }

    public function messages(): array
    {
        return [
            'result.required' => 'Pilih hasil simulasi pembayaran.',
            'result.in' => 'Hasil simulasi harus berhasil atau gagal.',
        ];
    }
}
