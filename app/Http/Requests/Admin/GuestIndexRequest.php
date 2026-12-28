<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuestIndexRequest extends FormRequest
{
    public const FILTERS = [
        'semua' => 'Semua tamu',
        'sering' => 'Sering datang',
        'baru' => 'Baru bulan ini',
    ];

    // Filter yang tidak valid kembali ke daftar awal, supaya tidak redirect berulang.
    protected $redirectRoute = 'admin.guests.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filter' => ['nullable', Rule::in(array_keys(self::FILTERS))],
            'q' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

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
        return $this->validated('q');
    }

    public function keep(): array
    {
        return array_filter($this->safe()->only(['filter', 'q', 'page']), 'filled');
    }
}
