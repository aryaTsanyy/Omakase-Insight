<?php

namespace App\Http\Requests;

use App\Models\MenuItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Contoh dasar dari Arya. Jani melanjutkan: dipakai juga untuk update, dan tambah aturan
 * "maks 4 course Musim ini yang Tampil" (closure yang menghitung MenuItem::visible()).
 */
class MenuItemRequest extends FormRequest
{
    /**
     * The routes are already behind auth + admin + pin; this is a second check.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * An unchecked checkbox sends nothing, so turn "Tampil" into a real boolean first.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_visible' => $this->boolean('is_visible')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('menu_items', 'name')->ignore($this->route('menu'))],
            'category' => ['required', Rule::in(array_keys(MenuItem::CATEGORIES))],
            'sort_order' => ['required', 'integer', 'min:1'],
            'price' => ['nullable', 'required_if:category,'.MenuItem::CATEGORY_EVERYDAY, 'integer', 'min:0'],
            'brew_method' => ['nullable', 'string', 'max:100'],
            'bean_origin' => ['nullable', 'string', 'max:100'],
            'tasting_notes' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_visible' => [
                'boolean',
                function ($attribute, $value, $fail) {
                    if ($this->input('category') === MenuItem::CATEGORY_OMAKASE && $value) {
                        $menuItem = $this->route('menu');
                        $menuId = $menuItem instanceof MenuItem ? $menuItem->id : $menuItem;

                        $query = MenuItem::where('category', MenuItem::CATEGORY_OMAKASE)
                            ->where('is_visible', true)
                            ->whereNull('archived_at');

                        if ($menuId) {
                            $query->where('id', '!=', $menuId);
                        }

                        if ($query->count() >= 4) {
                            $fail('Maksimal 4 menu Musim Ini yang dapat ditampilkan secara bersamaan.');
                        }
                    }
                },
            ],
        ];
    }
    /**
     * Indonesian error messages shown under each field with @error.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama menu wajib diisi.',
            'name.max' => 'Nama menu maksimal 100 karakter.',
            'category.required' => 'Pilih kategori menu.',
            'category.in' => 'Kategori harus Musim ini atau Everyday Menu.',
            'sort_order.required' => 'Urutan wajib diisi.',
            'sort_order.integer' => 'Urutan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan minimal 1.',
            'price.required_if' => 'Harga wajib diisi untuk Everyday Menu.',
            'price.integer' => 'Harga harus berupa angka bulat (rupiah, tanpa titik).',
            'price.min' => 'Harga minimal 0.',
            'brew_method.max' => 'Metode seduh maksimal 100 karakter.',
            'bean_origin.max' => 'Asal biji maksimal 100 karakter.',
            'tasting_notes.max' => 'Tasting notes maksimal 255 karakter.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ];
    }
}
