<?php

namespace App\Models;

use Database\Factories\CafeHourOverrideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Opening hours for one specific date. Several rows on one date = several time ranges; is_closed = closed all day.
 */
#[Fillable(['date', 'open_time', 'close_time', 'is_closed', 'preset'])]
class CafeHourOverride extends Model
{
    /** @use HasFactory<CafeHourOverrideFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_closed' => 'boolean',
        ];
    }
}
