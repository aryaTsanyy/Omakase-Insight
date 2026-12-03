<?php

namespace App\Models;

use Database\Factories\OmakaseSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['date', 'start_time', 'duration_minutes', 'brewer_name', 'shared_topic', 'capacity', 'is_closed', 'closed_reason'])]
class OmakaseSession extends Model
{
    /** @use HasFactory<OmakaseSessionFactory> */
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

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Seats still free: capacity minus seats taken by active reservations (confirmed or a hold that has not expired).
     */
    public function seatsLeft(): int
    {
        $takenSeats = $this->reservations()
            ->active()
            ->withCount('seats')
            ->get()
            ->sum('seats_count');

        return max(0, $this->capacity - $takenSeats);
    }
}
