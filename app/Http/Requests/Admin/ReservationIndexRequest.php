<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReservationIndexRequest extends FormRequest
{
    public const FILTERS = [
        'semua' => 'Semua',
        'belum-lunas' => 'Belum lunas',
        'lunas' => 'Lunas',
        'menunggu' => 'Menunggu',
    ];

    // Filter yang tidak valid kembali ke daftar awal, supaya tidak redirect berulang.
    protected $redirectRoute = 'admin.reservations.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filter' => ['nullable', Rule::in(array_keys(self::FILTERS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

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

    public function from(): Carbon
    {
        return Carbon::parse($this->validated('from') ?? today())->startOfDay();
    }

    public function search(): ?string
    {
        return $this->validated('q');
    }

    public function keep(): array
    {
        return array_filter($this->safe()->only(['filter', 'from', 'q', 'page']), 'filled');
    }
}
