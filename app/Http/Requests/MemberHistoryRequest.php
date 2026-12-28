<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberHistoryRequest extends FormRequest
{
    protected $redirectRoute = 'site.member.history';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service' => ['nullable', Rule::in(array_keys(Reservation::SERVICE_LABELS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function service(): ?string
    {
        return $this->validated('service');
    }
}
