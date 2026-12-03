<?php

namespace App\Models;

use Database\Factories\SeatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Master data of the 8 seats (B1–B3 bar, T1–T5 table). Seat status is computed per session, never stored here.
 */
#[Fillable(['code', 'zone', 'sort_order'])]
class Seat extends Model
{
    /** @use HasFactory<SeatFactory> */
    use HasFactory;

    public const ZONE_BAR = 'bar';

    public const ZONE_TABLE = 'table';

    /**
     * @return BelongsToMany<Reservation, $this>
     */
    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class);
    }
}
