<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Status kursi dihitung di SeatStatus, tidak disimpan di tabel ini.
#[Fillable(['code', 'zone', 'sort_order'])]
class Seat extends Model
{
    use HasFactory;

    public const ZONE_BAR = 'bar';

    public const ZONE_TABLE = 'table';

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class);
    }
}
