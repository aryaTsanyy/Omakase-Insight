<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CafeHourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Standard café opening hours, one row per ISO weekday (1 = Monday … 7 = Sunday).
 */
#[Fillable(['day_of_week', 'open_time', 'close_time', 'is_closed'])]
class CafeHour extends Model
{
    /** @use HasFactory<CafeHourFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_closed' => 'boolean',
        ];
    }

    /**
     * Opening hours that apply on a date: the overrides for that date if any exist, otherwise the standard weekday row.
     *
     * @return Collection<int, CafeHour|CafeHourOverride>
     */
    public static function forDate(CarbonInterface|string $date): Collection
    {
        $date = Carbon::parse($date);

        $overrides = CafeHourOverride::query()
            ->whereDate('date', $date)
            ->orderBy('open_time')
            ->get();

        if ($overrides->isNotEmpty()) {
            return $overrides;
        }

        return static::query()->where('day_of_week', $date->dayOfWeekIso)->get();
    }
}
