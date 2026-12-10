<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;
use Illuminate\Support\Str;

#[Fillable(['reservation_id', 'user_id', 'rating', 'body', 'show_first_name', 'status', 'approved_at', 'reply', 'replied_at'])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_first_name' => 'boolean',
            'approved_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Reviews shown on the website ("What guests say").
     *
     * @param  Builder<Review>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', 'approved');
    }

        public function getDisplayNameAttribute(): string
    {
        $name = $this->user?->name ?? 'Tamu';

        return $this->show_first_name
            ? Str::of($name)->before(' ')->toString()
            : 'Tamu Omakase Insight';
    }

    public function getServiceLabelAttribute(): string
    {
        return $this->reservation?->service_type === 'omakase'
            ? 'Omakase session'
            : 'Daily café';
    }

    public function getVisitDateAttribute(): ?Carbon
    {
        return $this->reservation?->date
            ? Carbon::parse($this->reservation->date)
            : null;
    }

    public static function canBeReviewedBy(Reservation $reservation, User $user): bool
    {
        return (int) $reservation->guest?->user_id === (int) $user->id
            && $reservation->attendance === 'present'
            && ! static::where('reservation_id', $reservation->id)->exists();
    }
}
