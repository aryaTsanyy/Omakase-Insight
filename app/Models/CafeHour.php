<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable(['day_of_week', 'open_time', 'close_time', 'is_closed'])]
class CafeHour extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_closed' => 'boolean',
        ];
    }

    // Jam khusus per tanggal menang atas jam standar mingguan.
    public static function forDate(CarbonInterface|string $date): Collection
    {
        $date = Carbon::parse($date);

        $overrides = CafeHourOverride::query()
            ->whereDate('date', $date)
            ->orderBy('open_time')
            ->get();

        return $overrides->isNotEmpty()
            ? $overrides
            : static::query()->where('day_of_week', $date->dayOfWeekIso)->get();
    }
}
