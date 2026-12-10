<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Ubah catatan" of Data Tamu: job, drink preferences and background notes the brewer reads before a session.
 */
class GuestNotesRequest extends FormRequest
{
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
            'background' => ['nullable', 'string', 'max:255'],
            'preferences' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'background.max' => 'Pekerjaan maksimal 255 karakter.',
            'preferences.max' => 'Preferensi minuman maksimal 200 karakter.',
            'notes.max' => 'Latar belakang maksimal 1000 karakter.',
        ];
    }

    /**
     * Validated values ready for Guest::update().
     *
     * @return array{background: ?string, preferences: list<string>, notes: ?string}
     */
    public function guestData(): array
    {
        return [
            'background' => $this->validated('background'),
            'preferences' => self::splitPreferences($this->validated('preferences')),
            'notes' => $this->validated('notes'),
        ];
    }

    /**
     * Split a comma separated text into trimmed, unique chips.
     *
     * @return list<string>
     */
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
