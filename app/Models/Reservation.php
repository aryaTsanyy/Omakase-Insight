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
use Illuminate\Support\Facades\DB;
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

    /** A guest may cancel until this many minutes before the session starts (PRD: max 1 hour before). */
    public const GUEST_CANCEL_DEADLINE_MINUTES = 60;

    /** Maximum seats in one reservation per service: Omakase uses the bar (B1–B3), Daily café the table (T1–T5). */
    public const MAX_SEATS = [
        self::SERVICE_OMAKASE => 3,
        self::SERVICE_DAILY_CAFE => 5,
    ];

    /** Screen labels (values are stored in English, labels are Indonesian). */
    public const SERVICE_LABELS = [
        self::SERVICE_OMAKASE => 'Omakase session',
        self::SERVICE_DAILY_CAFE => 'Daily café',
    ];

    public const STATUS_LABELS = [
        self::STATUS_HOLD => 'Ditahan',
        self::STATUS_CONFIRMED => 'Terkonfirmasi',
        self::STATUS_EXPIRED => 'Kedaluwarsa',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const PAYMENT_LABELS = [
        'unpaid' => 'Belum lunas',
        'paid' => 'Lunas',
        'pay_at_venue' => 'Bayar di tempat',
    ];

    public const ATTENDANCE_LABELS = [
        'pending' => 'Belum hadir',
        'present' => 'Hadir',
        'absent' => 'Tidak hadir',
    ];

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
     * Date and start time combined, in the app timezone (Asia/Jakarta).
     */
    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->start_time);
    }

    /**
     * A hold whose 10 minutes have not run out yet.
     */
    public function isHoldActive(): bool
    {
        return $this->status === self::STATUS_HOLD
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isFuture();
    }

    /**
     * Mark a hold whose time has run out as expired. No cron is needed: pages call this when they open the
     * reservation, and SeatStatus already treats a lapsed hold as a free seat.
     */
    public function expireIfLapsed(): void
    {
        if ($this->status === self::STATUS_HOLD && ! $this->isHoldActive()) {
            $this->update(['status' => self::STATUS_EXPIRED]);
        }
    }

    /**
     * Seat codes joined for display, e.g. "B1, B2".
     */
    public function seatCodes(): string
    {
        return $this->seats->sortBy('sort_order')->pluck('code')->implode(', ');
    }

    /**
     * Money still to pay at the venue after the DP.
     */
    public function remainingAmount(): int
    {
        return max(0, $this->total_amount - $this->dp_amount);
    }

    /**
     * Money already received: the full total once paid, the DP for a confirmed Omakase reservation, otherwise nothing.
     */
    public function paidAmount(): int
    {
        return match (true) {
            $this->payment_status === 'paid' => $this->total_amount,
            $this->status === self::STATUS_CONFIRMED && $this->service_type === self::SERVICE_OMAKASE => $this->dp_amount,
            default => 0,
        };
    }

    /**
     * Admin status badge (Figma: Status Badge): label plus tone solid (Lunas), danger (Belum lunas),
     * muted (Menunggu DP) or off (Dibatalkan / Kedaluwarsa).
     *
     * @return array{0: string, 1: string}
     */
    public function adminStatus(): array
    {
        return match (true) {
            $this->status === self::STATUS_CANCELLED => ['Dibatalkan', 'off'],
            $this->status === self::STATUS_EXPIRED, $this->status === self::STATUS_HOLD && ! $this->isHoldActive() => ['Kedaluwarsa', 'off'],
            $this->status === self::STATUS_HOLD => ['Menunggu', 'muted'],
            $this->payment_status === 'paid' => ['Lunas', 'solid'],
            default => ['Belum lunas', 'danger'],
        };
    }

    /**
     * Status in the member's own history (Figma: Riwayat kunjungan): label plus the Tailwind class of its dot.
     *
     * @return array{0: string, 1: string}
     */
    public function memberStatus(): array
    {
        $endsAt = Carbon::parse($this->date->toDateString().' '.$this->end_time);

        return match (true) {
            $this->status === self::STATUS_CANCELLED => ['Dibatalkan', 'bg-danger'],
            $this->attendance === 'present' => ['Hadir', 'bg-success'],
            $this->attendance === 'absent' => ['Tidak hadir', 'bg-ink-disabled'],
            $endsAt->isFuture() => ['Mendatang', 'bg-espresso'],
            default => ['Selesai', 'bg-ink-disabled'],
        };
    }

    /**
     * Place and seats for the guest, e.g. "Brewer Bar B1, B2" or "Sharing table T3".
     */
    public function seatPlace(): string
    {
        return trim(($this->service_type === self::SERVICE_OMAKASE ? 'Brewer Bar ' : 'Sharing table ').$this->seatCodes());
    }

    /**
     * Record the rest of the bill as paid at the venue ("Tandai lunas di tempat").
     */
    public function markPaidOnSite(): void
    {
        DB::transaction(function (): void {
            $remaining = $this->service_type === self::SERVICE_OMAKASE ? $this->remainingAmount() : $this->total_amount;

            if ($remaining > 0) {
                $this->payments()->create([
                    'type' => 'settlement',
                    'method' => 'on_site',
                    'amount' => $remaining,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
            }

            $this->update(['payment_status' => 'paid']);
        });
    }

    /**
     * Set attendance; "present" stamps the check-in time once, the other values clear it.
     */
    public function setAttendance(string $attendance): void
    {
        $this->update([
            'attendance' => $attendance,
            'checked_in_at' => $attendance === 'present' ? ($this->checked_in_at ?? now()) : null,
        ]);
    }

    /**
     * Cancel the reservation from the admin side. The seats are free again at once, because SeatStatus only counts
     * confirmed reservations and active holds. A DP is refunded manually via WhatsApp (PRD).
     */
    public function cancelByAdmin(): void
    {
        $this->cancelAs('admin');
    }

    /**
     * Last moment the guest may cancel: 1 hour before the session starts.
     */
    public function guestCancelDeadline(): Carbon
    {
        return $this->startsAt()->subMinutes(self::GUEST_CANCEL_DEADLINE_MINUTES);
    }

    /**
     * Whether the guest may still cancel from Cek Reservasi: confirmed, not checked in, and before the deadline.
     */
    public function canBeCancelledByGuest(): bool
    {
        return $this->status === self::STATUS_CONFIRMED
            && $this->attendance !== 'present'
            && now()->lt($this->guestCancelDeadline());
    }

    /**
     * Cancel the reservation from Cek Reservasi. Like the admin cancel, the seats are free again at once and a DP is
     * refunded manually by the owner via WhatsApp.
     */
    public function cancelByGuest(): void
    {
        $this->cancelAs('guest');
    }

    /**
     * Money received through successful payments (DP and settlement), used to say whether a refund is due.
     */
    public function receivedAmount(): int
    {
        return (int) $this->payments()->where('status', 'success')->sum('amount');
    }

    /**
     * Mark the reservation cancelled by "guest" or "admin".
     */
    private function cancelAs(string $by): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancelled_by' => $by,
        ]);
    }

    /**
     * The guest's number for wa.me (628…), or null when it is empty or not a valid Indonesian mobile number.
     */
    public function whatsAppNumber(): ?string
    {
        $phone = Guest::normalizePhone($this->guest?->phone);

        return preg_match('/^628\d{7,12}$/', $phone) ? $phone : null;
    }

    /**
     * Draft of the invoice reminder (Figma: Invoice & follow up, "Draft pesan"); the admin may edit it before sending.
     */
    public function followUpMessage(): string
    {
        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
        $day = $this->date->isToday() ? 'hari ini' : 'pada '.$this->date->locale('id')->translatedFormat('l, j F');

        return 'Halo Kak '.strtok((string) $this->guest?->name, ' ').', ini Omakase Insight. Kami mengingatkan sesi Coffee Omakase Kakak '
            .$day.' pukul '.substr($this->start_time, 0, 5).', kursi '.$this->seatCodes().".\n\n"
            .'DP '.$rupiah($this->dp_amount).' sudah kami terima. Sisa pembayaran '.$rupiah($this->remainingAmount())
            .' dapat dibayar langsung di tempat. Mohon hadir tepat waktu (toleransi 10 menit). Terima kasih.';
    }

    /**
     * wa.me link with a prefilled follow-up message, or null when the guest has no valid WhatsApp number (628…).
     */
    public function whatsAppUrl(): ?string
    {
        $phone = $this->whatsAppNumber();

        if ($phone === null) {
            return null;
        }

        $message = 'Halo '.strtok((string) $this->guest->name, ' ').', ini Omakase Insight. Kami mengingatkan reservasi '
            .$this->code.' ('.self::SERVICE_LABELS[$this->service_type].') pada '
            .$this->date->locale('id')->translatedFormat('l, j F').' pukul '.substr($this->start_time, 0, 5).' WIB'
            .($this->seats->isNotEmpty() ? ', kursi '.$this->seatCodes() : '').'.';

        if ($this->status === self::STATUS_CONFIRMED && $this->payment_status !== 'paid' && $this->remainingAmount() > 0) {
            $message .= ' Sisa pembayaran Rp '.number_format($this->remainingAmount(), 0, ',', '.').' dibayar di tempat.';
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message.' Sampai bertemu!');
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
     * "Invoice belum lunas": confirmed Omakase reservations from today on that still owe the rest.
     *
     * @param  Builder<Reservation>  $query
     */
    #[Scope]
    protected function unpaidInvoices(Builder $query): void
    {
        $query->where('service_type', self::SERVICE_OMAKASE)
            ->where('status', self::STATUS_CONFIRMED)
            ->where('payment_status', '!=', 'paid')
            ->whereDate('date', '>=', today());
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
