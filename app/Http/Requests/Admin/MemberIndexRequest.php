<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberIndexRequest extends FormRequest
{
    public const TABS = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Dinonaktifkan',
    ];

    // Filter yang tidak valid kembali ke daftar awal, supaya tidak redirect berulang.
    protected $redirectRoute = 'admin.members.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
            'q' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'tab.in' => 'Tab tidak dikenal. Pilih Aktif atau Dinonaktifkan.',
            'q.max' => 'Kata pencarian maksimal 60 karakter.',
            'page.integer' => 'Nomor halaman tidak valid.',
            'page.min' => 'Nomor halaman tidak valid.',
        ];
    }

    public function tab(): string
    {
        return $this->validated('tab') ?? 'aktif';
    }

    public function search(): ?string
    {
        return $this->validated('q');
    }

    public function keep(): array
    {
        return array_filter($this->safe()->only(['tab', 'q', 'page']), 'filled');
    }
}
