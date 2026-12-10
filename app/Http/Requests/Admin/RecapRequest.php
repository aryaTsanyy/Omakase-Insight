<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Range of the admin Rekap (Figma "Admin / 09 Rekap Omzet" 128:2949): a chip (Minggu ini, Bulan ini, 3 bulan) or a
 * custom from–to range of at most one year. The page is a GET, so invalid input goes back to the plain Rekap.
 */
class RecapRequest extends FormRequest
{
    /** Range chips: query value => label. */
    public const RANGES = [
        'minggu' => 'Minggu ini',
        'bulan' => 'Bulan ini',
        '3-bulan' => '3 bulan',
    ];

    /** Longest custom range in days. */
    public const MAX_DAYS = 366;

    /** @var string */
    protected $redirectRoute = 'admin.recap';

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
            'range' => ['nullable', Rule::in(array_keys(self::RANGES))],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * A custom range may not span more than a year.
     *
     * @return array<int, callable>
     */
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

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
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

    /**
     * Active chip, or "custom" for a from–to range. Default: Bulan ini.
     */
    public function rangeKey(): string
    {
        return $this->filled('from') ? 'custom' : ($this->validated('range') ?? 'bulan');
    }

    /**
     * First and last day of the range.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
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

    /**
     * The range as query parameters, for links (export, chips).
     *
     * @return array<string, string>
     */
    public function rangeQuery(): array
    {
        return $this->rangeKey() === 'custom'
            ? ['from' => $this->validated('from'), 'to' => $this->validated('to')]
            : ['range' => $this->rangeKey()];
    }
}
