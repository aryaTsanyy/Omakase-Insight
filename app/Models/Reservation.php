<?php

namespace App\Models;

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
    use HasFactory;

    public const SERVICE_OMAKASE = 'omakase';

    public const SERVICE_DAILY_CAFE = 'daily_cafe';

    public const STATUS_HOLD = 'hold';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const OMAKASE_SEAT_PRICE = 125000;

    public const HOLD_MINUTES = 10;

    public const GUEST_CANCEL_DEADLINE_MINUTES = 60;

    public const MAX_SEATS = [
        self::SERVICE_OMAKASE => 3,
        self::SERVICE_DAILY_CAFE => 5,
    ];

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

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation): void {
            if (blank($reservation->code)) {
                $reservation->code = static::generateCode($reservation->date);
            }
        });
    }

    // Dua digit terakhir acak, bukan urutan, supaya kode sulit ditebak.
    public static function generateCode(Carbon|string|null $date): string
    {
        $prefix = 'OI-'.Carbon::parse($date ?? now())->format('md').'-';

        foreach (collect(range(0, 99))->shuffle() as $number) {
            $code = sprintf('%s%02d', $prefix, $number);

            if (! static::where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException("Semua kode reservasi untuk {$prefix}NN sudah terpakai.");
    }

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

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->start_time);
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->end_time);
    }

    public function isHoldActive(): bool
    {
        return $this->status === self::STATUS_HOLD && (bool) $this->hold_expires_at?->isFuture();
    }

    // Pengganti cron: dipanggil saat halaman reservasi dibuka.
    public function expireIfLapsed(): void
    {
        if ($this->status === self::STATUS_HOLD && ! $this->isHoldActive()) {
            $this->update(['status' => self::STATUS_EXPIRED]);
        }
    }

    public function seatCodes(): string
    {
        return $this->seats->sortBy('sort_order')->pluck('code')->implode(', ');
    }

    public static function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public function remainingAmount(): int
    {
        return max(0, $this->total_amount - $this->dp_amount);
    }

    public function paidAmount(): int
    {
        return match (true) {
            $this->payment_status === 'paid' => $this->total_amount,
            $this->status === self::STATUS_CONFIRMED && $this->service_type === self::SERVICE_OMAKASE => $this->dp_amount,
            default => 0,
        };
    }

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

    public function memberStatus(): array
    {
        return match (true) {
            $this->status === self::STATUS_CANCELLED => ['Dibatalkan', 'bg-danger'],
            $this->attendance === 'present' => ['Hadir', 'bg-success'],
            $this->attendance === 'absent' => ['Tidak hadir', 'bg-ink-disabled'],
            $this->endsAt()->isFuture() => ['Mendatang', 'bg-espresso'],
            default => ['Selesai', 'bg-ink-disabled'],
        };
    }

    public function seatPlace(): string
    {
        return trim(($this->service_type === self::SERVICE_OMAKASE ? 'Brewer Bar ' : 'Sharing table ').$this->seatCodes());
    }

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

    public function setAttendance(string $attendance): void
    {
        $this->update([
            'attendance' => $attendance,
            'checked_in_at' => $attendance === 'present' ? ($this->checked_in_at ?? now()) : null,
        ]);
    }

    public function cancelByAdmin(): void
    {
        $this->cancelAs('admin');
    }

    public function guestCancelDeadline(): Carbon
    {
        return $this->startsAt()->subMinutes(self::GUEST_CANCEL_DEADLINE_MINUTES);
    }

    public function canBeCancelledByGuest(): bool
    {
        return $this->status === self::STATUS_CONFIRMED
            && $this->attendance !== 'present'
            && now()->lt($this->guestCancelDeadline());
    }

    public function cancelByGuest(): void
    {
        $this->cancelAs('guest');
    }

    public function receivedAmount(): int
    {
        return (int) $this->payments()->where('status', 'success')->sum('amount');
    }

    // DP dikembalikan manual oleh owner lewat WhatsApp.
    private function cancelAs(string $by): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancelled_by' => $by,
        ]);
    }

    public function whatsAppNumber(): ?string
    {
        $phone = Guest::normalizePhone($this->guest?->phone);

        return preg_match('/^628\d{7,12}$/', $phone) ? $phone : null;
    }

    public function followUpMessage(): string
    {
        $day = $this->date->isToday() ? 'hari ini' : 'pada '.$this->date->locale('id')->translatedFormat('l, j F');

        return 'Halo Kak '.$this->guest?->firstName().', ini Omakase Insight. Kami mengingatkan sesi Coffee Omakase Kakak '
            .$day.' pukul '.substr($this->start_time, 0, 5).', kursi '.$this->seatCodes().".\n\n"
            .'DP '.self::rupiah($this->dp_amount).' sudah kami terima. Sisa pembayaran '.self::rupiah($this->remainingAmount())
            .' dapat dibayar langsung di tempat. Mohon hadir tepat waktu (toleransi 10 menit). Terima kasih.';
    }

    public function whatsAppUrl(): ?string
    {
        $phone = $this->whatsAppNumber();

        if ($phone === null) {
            return null;
        }

        $message = 'Halo '.$this->guest->firstName().', ini Omakase Insight. Kami mengingatkan reservasi '
            .$this->code.' ('.self::SERVICE_LABELS[$this->service_type].') pada '
            .$this->date->locale('id')->translatedFormat('l, j F').' pukul '.substr($this->start_time, 0, 5).' WIB'
            .($this->seats->isNotEmpty() ? ', kursi '.$this->seatCodes() : '').'.';

        if ($this->status === self::STATUS_CONFIRMED && $this->payment_status !== 'paid' && $this->remainingAmount() > 0) {
            $message .= ' Sisa pembayaran '.self::rupiah($this->remainingAmount()).' dibayar di tempat.';
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message.' Sampai bertemu!');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function omakaseSession(): BelongsTo
    {
        return $this->belongsTo(OmakaseSession::class);
    }

    public function seats(): BelongsToMany
    {
        return $this->belongsToMany(Seat::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(ReservationFollowUp::class);
    }

    // Kursi terpakai: sudah terkonfirmasi, atau hold yang belum habis waktunya.
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('status', self::STATUS_CONFIRMED)
            ->orWhere(fn (Builder $query) => $query->where('status', self::STATUS_HOLD)->where('hold_expires_at', '>', now())));
    }

    #[Scope]
    protected function unpaidInvoices(Builder $query): void
    {
        $query->where('service_type', self::SERVICE_OMAKASE)
            ->where('status', self::STATUS_CONFIRMED)
            ->where('payment_status', '!=', 'paid')
            ->whereDate('date', '>=', today());
    }

    #[Scope]
    protected function overlapping(Builder $query, Carbon|string $date, string $start, string $end): void
    {
        $query->where('service_type', self::SERVICE_DAILY_CAFE)
            ->whereDate('date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }
}
