<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UndoCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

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

    protected function getRedirectUrl(): string
    {
        return route('admin.check-in.index', ['code' => $this->route('reservation')->code]);
    }
}
