<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CafeHourRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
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
            'day_of_week' => [
                'nullable',
                'integer',
                'between:1,7',
            ],
            'date' => [
                'nullable',
                'date',
            ],
            'open_time' => [
                'nullable',
                'required_unless:is_closed,true',
                'date_format:H:i,H:i:s',
            ],
            'close_time' => [
                'nullable',
                'required_unless:is_closed,true',
                'date_format:H:i,H:i:s',
                new class($this->input('open_time'), $this->boolean('is_closed')) implements ValidationRule
                {
                    public function __construct(
                        private readonly mixed $openTime,
                        private readonly bool $isClosed,
                    ) {}

                    public function validate(string $attribute, mixed $value, \Closure $fail): void
                    {
                        if ($this->isClosed) {
                            return;
                        }

                        if (! is_string($this->openTime) || $this->openTime === '' || ! is_string($value) || $value === '') {
                            return;
                        }

                        $normalizedOpen = substr($this->openTime, 0, 5);
                        $normalizedClose = substr($value, 0, 5);

                        if (strlen($normalizedOpen) === 5 && strlen($normalizedClose) === 5 && $normalizedClose <= $normalizedOpen) {
                            $fail('Jam tutup harus setelah jam buka.');
                        }
                    }
                },
            ],
            'is_closed' => [
                'nullable',
                'boolean',
            ],
            'preset' => [
                'nullable',
                'string',
                'max:50',
            ],
            'apply_dates' => [
                'nullable',
                'array',
            ],
            'apply_dates.*' => [
                'date',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'day_of_week.integer' => 'Hari dalam sepekan harus berupa angka.',
            'day_of_week.between' => 'Hari dalam sepekan harus bernilai antara 1 (Senin) sampai 7 (Minggu).',

            'date.date' => 'Format tanggal tidak valid.',

            'open_time.required_unless' => 'Jam buka wajib diisi jika café tidak ditutup.',
            'open_time.date_format' => 'Format jam buka harus menggunakan format HH:MM (contoh: 08:00).',

            'close_time.required_unless' => 'Jam tutup wajib diisi jika café tidak ditutup.',
            'close_time.date_format' => 'Format jam tutup harus menggunakan format HH:MM (contoh: 19:00).',

            'is_closed.boolean' => 'Status tutup tidak valid.',

            'preset.string' => 'Preset jam harus berupa teks.',
            'preset.max' => 'Preset jam maksimal 50 karakter.',

            'apply_dates.array' => 'Daftar hari lain tidak valid.',
            'apply_dates.*.date' => 'Tanggal hari lain tidak valid.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'day_of_week' => 'hari dalam sepekan',
            'date' => 'tanggal',
            'open_time' => 'jam buka',
            'close_time' => 'jam tutup',
            'is_closed' => 'status tutup',
            'preset' => 'preset jam',
        ];
    }
}
