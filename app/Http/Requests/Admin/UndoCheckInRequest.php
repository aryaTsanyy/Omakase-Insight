<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * "Batalkan check-in" when a code was checked in by mistake.
 */
class UndoCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->route('reservation')->attendance !== 'present') {
                    $validator->errors()->add('code', 'Tamu ini belum check-in.');
                }
            },
        ];
    }
}
