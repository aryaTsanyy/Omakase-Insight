<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter of Data Tamu (Figma "Admin / 10 Data Tamu" 128:3332): chip and search text from the top Search Pill.
 * The page is a GET, so invalid input goes back to the plain list instead of the same URL (no redirect loop).
 */
class GuestIndexRequest extends FormRequest
{
    /** Filter chips: query value => label. */
    public const FILTERS = [
        'semua' => 'Semua tamu',
        'sering' => 'Sering datang',
        'baru' => 'Baru bulan ini',
    ];

    /** @var string */
    protected $redirectRoute = 'admin.guests.index';

    /**
     * Middleware admin + pin already guard the route.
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
        return [
            'filter' => ['nullable', Rule::in(array_keys(self::FILTERS))],
            'q' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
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
            'filter.in' => 'Filter tidak dikenal. Pilih Semua tamu, Sering datang, atau Baru bulan ini.',
            'q.max' => 'Kata pencarian maksimal 60 karakter.',
            'page.integer' => 'Nomor halaman tidak valid.',
            'page.min' => 'Nomor halaman tidak valid.',
        ];
    }

    public function filter(): string
    {
        return $this->validated('filter') ?? 'semua';
    }

    public function search(): ?string
    {
        return filled($this->validated('q')) ? trim($this->validated('q')) : null;
    }

    /**
     * Query values to keep when moving between the list and a guest's detail.
     *
     * @return array<string, mixed>
     */
    public function keep(): array
    {
        return array_filter($this->safe()->only(['filter', 'q', 'page']), 'filled');
    }
}
