<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter chips of "Riwayat kunjungan": Semua, Omakase session, Daily café.
 */
class MemberHistoryRequest extends FormRequest
{
    /** @var string An unknown filter goes back to the plain list. */
    protected $redirectRoute = 'site.member.history';

    /**
     * The route already requires login; the controller only reads the member's own reservations.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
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
