<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class GuestNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'background' => ['nullable', 'string', 'max:255'],
            'preferences' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'background.max' => 'Pekerjaan maksimal 255 karakter.',
            'preferences.max' => 'Preferensi minuman maksimal 200 karakter.',
            'notes.max' => 'Latar belakang maksimal 1000 karakter.',
        ];
    }

    public function guestData(): array
    {
        return [
            'background' => $this->validated('background'),
            'preferences' => self::splitPreferences($this->validated('preferences')),
            'notes' => $this->validated('notes'),
        ];
    }

    public static function splitPreferences(?string $text): array
    {
        return collect(explode(',', (string) $text))
            ->map(fn (string $item): string => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
