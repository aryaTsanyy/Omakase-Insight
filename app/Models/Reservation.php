<?php

namespace App\Models;

use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use RuntimeException;

#[Fillable([
    'guest_id',
    'service_type',
    'omakase_session_id',
    'date',
    'start_time',
    'end_time',
    'duration_hours',
    'guest_count',
    'notes',
    'agreed_rules_at',
    'status',
    'hold_expires_at',
    'payment_status',
    'total_amount',
    'dp_amount',
    'attendance',
    'checked_in_at',
    'cancelled_at',
    'cancelled_by',
])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    public const SERVICE_OMAKASE = 'omakase';

    public const SERVICE_DAILY_CAFE = 'daily_cafe';

    public const STATUS_HOLD = 'hold';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /** Price of one Omakase seat in rupiah. */
    public const OMAKASE_SEAT_PRICE = 125000;

    /** Minutes a seat hold lasts before it is released. */
    public const HOLD_MINUTES = 10;

    /**
     * Generate the reservation code (OI-MMDD-NN) when a reservation is created.
     */
    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation): void {
            if (blank($reservation->code)) {
                $reservation->code = static::generateCode($reservation->date);
            }
        });
    }

    /**
     * Build a unique code "OI-MMDD-NN": MMDD = session date, NN = random 00–99 (not a sequence, so codes are hard to guess).
     */
    public static function generateCode(Carbon|string|null $date): string
    {
        $prefix = 'OI-'.Carbon::parse($date ?? now())->format('md').'-';

        foreach (collect(range(0, 99))->shuffle() as $number) {
            $code = $prefix.str_pad((string) $number, 2, '0', STR_PAD_LEFT);

            if (! static::where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException("Semua kode reservasi untuk {$prefix}NN sudah terpakai.");
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'agreed_rules_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Guest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * @return BelongsTo<OmakaseSession, $this>
     */
    public function omakaseSession(): BelongsTo
    {
        return $this->belongsTo(OmakaseSession::class);
    }

    /**
     * @return BelongsToMany<Seat, $this>
     */
    public function seats(): BelongsToMany
    {
        return $this->belongsToMany(Seat::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * @return HasMany<ReservationFollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(ReservationFollowUp::class);
    }

    /**
     * Reservations that occupy seats: confirmed, or a hold whose hold_expires_at is still in the future.
     *
     * @param  Builder<Reservation>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('status', self::STATUS_CONFIRMED)
                ->orWhere(function (Builder $query): void {
                    $query->where('status', self::STATUS_HOLD)
                        ->where('hold_expires_at', '>', now());
                });
        });
    }

    /**
     * Daily café reservations on a date whose time range intersects [start, end).
     *
     * @param  Builder<Reservation>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, Carbon|string $date, string $start, string $end): void
    {
        $query->where('service_type', self::SERVICE_DAILY_CAFE)
            ->whereDate('date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }
}
