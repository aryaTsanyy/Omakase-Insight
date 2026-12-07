<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Filter of the admin reservation list (Figma: Daftar Reservasi): payment chip, start of the 8-day range, search text.
 * The page is a GET, so invalid input goes back to the plain list instead of the same URL (no redirect loop).
 */
class ReservationIndexRequest extends FormRequest
{
    /** Filter chips: query value => label. */
    public const FILTERS = [
        'semua' => 'Semua',
        'belum-lunas' => 'Belum lunas',
        'lunas' => 'Lunas',
        'menunggu' => 'Menunggu',
    ];

    /** @var string */
    protected $redirectRoute = 'admin.reservations.index';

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
            'from' => ['nullable', 'date_format:Y-m-d'],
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
            'filter.in' => 'Filter tidak dikenal. Pilih Semua, Belum lunas, Lunas, atau Menunggu.',
            'from.date_format' => 'Tanggal awal harus berformat YYYY-MM-DD.',
            'q.max' => 'Kata pencarian maksimal 60 karakter.',
            'page.integer' => 'Nomor halaman tidak valid.',
            'page.min' => 'Nomor halaman tidak valid.',
        ];
    }

    public function filter(): string
    {
        return $this->validated('filter') ?? 'semua';
    }

    /**
     * First day of the shown range; today when not given.
     */
    public function from(): Carbon
    {
        return Carbon::parse($this->validated('from') ?? today())->startOfDay();
    }

    public function search(): ?string
    {
        return filled($this->validated('q')) ? trim($this->validated('q')) : null;
    }

    /**
     * Query values to keep when moving between the list and a detail drawer.
     *
     * @return array<string, mixed>
     */
    public function keep(): array
    {
        return array_filter($this->safe()->only(['filter', 'from', 'q', 'page']), 'filled');
    }
}
