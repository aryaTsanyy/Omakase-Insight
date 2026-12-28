<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecapRequest extends FormRequest
{
    public const RANGES = [
        'minggu' => 'Minggu ini',
        'bulan' => 'Bulan ini',
        '3-bulan' => '3 bulan',
    ];

    public const MAX_DAYS = 366;

    protected $redirectRoute = 'admin.recap';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'range' => ['nullable', Rule::in(array_keys(self::RANGES))],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['from', 'to']) || ! $this->filled('from')) {
                    return;
                }

                if (Carbon::parse($this->input('from'))->diffInDays(Carbon::parse($this->input('to'))) >= self::MAX_DAYS) {
                    $validator->errors()->add('to', 'Rentang rekap maksimal 1 tahun.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'range.in' => 'Pilih Minggu ini, Bulan ini, atau 3 bulan.',
            'from.required_with' => 'Isi tanggal awal.',
            'to.required_with' => 'Isi tanggal akhir.',
            'from.date_format' => 'Tanggal awal tidak valid.',
            'to.date_format' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir harus sama atau sesudah tanggal awal.',
        ];
    }

    public function rangeKey(): string
    {
        return $this->filled('from') ? 'custom' : ($this->validated('range') ?? 'bulan');
    }

    public function period(): array
    {
        $today = today();

        return match ($this->rangeKey()) {
            'custom' => [Carbon::parse($this->validated('from'))->startOfDay(), Carbon::parse($this->validated('to'))->startOfDay()],
            'minggu' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()->startOfDay()],
            '3-bulan' => [$today->copy()->subMonthsNoOverflow(2)->startOfMonth(), $today->copy()->endOfMonth()->startOfDay()],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()->startOfDay()],
        };
    }

    public function rangeQuery(): array
    {
        return $this->rangeKey() === 'custom'
            ? ['from' => $this->validated('from'), 'to' => $this->validated('to')]
            : ['range' => $this->rangeKey()];
    }
}
