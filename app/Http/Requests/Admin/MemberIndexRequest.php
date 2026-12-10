<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tab and search of Kelola Membership (Figma "Admin / 13 Kelola Membership" 154:4643).
 * The page is a GET, so invalid input goes back to the plain list instead of the same URL (no redirect loop).
 */
class MemberIndexRequest extends FormRequest
{
    /** Tabs: query value => label. */
    public const TABS = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Dinonaktifkan',
    ];

    /** @var string */
    protected $redirectRoute = 'admin.members.index';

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
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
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
        return filled($this->validated('q')) ? trim($this->validated('q')) : null;
    }

    /**
     * Query values to keep when moving between the list and a member's detail.
     *
     * @return array<string, mixed>
     */
    public function keep(): array
    {
        return array_filter($this->safe()->only(['tab', 'q', 'page']), 'filled');
    }
}
