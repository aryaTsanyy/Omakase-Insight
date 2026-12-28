<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['date', 'start_time', 'duration_minutes', 'brewer_name', 'shared_topic', 'capacity', 'is_closed', 'closed_reason'])]
class OmakaseSession extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_closed' => 'boolean',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->start_time);
    }

    public function endsAt(): Carbon
    {
        return $this->startsAt()->addMinutes($this->duration_minutes);
    }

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
