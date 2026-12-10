<?php

namespace App\Models;

use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name', 'phone', 'email', 'background', 'preferences', 'notes'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    /** "Jadikan member" needs at least this many reservations with attendance = present (PRD). */
    public const MIN_PRESENT_VISITS_FOR_MEMBER = 1;

    /** "Sering datang" filter of Data Tamu: at least this many present visits. */
    public const FREQUENT_VISITS = 3;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'preferences' => 'array',
        ];
    }

    /**
     * Store every WhatsApp number in one format (628…), so "0812…", "+62 812…" and "62812…" are the same guest.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }

    /**
     * Display a stored 628… number as "+62 812-3456-7890" (Figma Data Tamu); "—" when empty.
     */
    public static function phoneLabel(?string $phone): string
    {
        $digits = self::normalizePhone($phone);

        if ($digits === '') {
            return '—';
        }

        return '+62 '.implode('-', array_filter([substr($digits, 2, 3), substr($digits, 5, 4), substr($digits, 9)]));
    }

    /**
     * Guest record for a wizard form: the member's own guest record, or the guest with the same WhatsApp number
     * (one person, one row), or a new guest. Existing guests only get their empty fields filled, so someone who
     * knows a number cannot rename another guest.
     *
     * @param  array{name: string, phone: string, email?: string|null, background?: string|null}  $data
     */
    public static function resolveForBooking(?User $user, array $data): self
    {
        $isMember = $user !== null && ! $user->isAdmin();

        if ($isMember && $user->guest !== null) {
            return $user->guest;
        }

        $guest = static::firstOrNew(['phone' => static::normalizePhone($data['phone'])]);

        $guest->name ??= $data['name'];
        $guest->email ??= $data['email'] ?? null;
        $guest->background ??= $data['background'] ?? null;

        if ($isMember && $guest->user_id === null) {
            $guest->user_id = $user->id;
        }

        $guest->save();

        return $guest;
    }

    /**
     * The member account, filled after "Jadikan member".
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Whether "Jadikan member" may run: no account yet and enough present visits.
     */
    public function canBecomeMember(): bool
    {
        return $this->user_id === null && $this->presentVisitsCount() >= self::MIN_PRESENT_VISITS_FOR_MEMBER;
    }

    /**
     * Reservations with attendance = present, from withVisitStats() when loaded.
     */
    public function presentVisitsCount(): int
    {
        return (int) ($this->present_visits_count
            ?? $this->reservations()->where('attendance', 'present')->count());
    }

    /**
     * Add visits_count (confirmed reservations), present_visits_count and last_visit_date (latest confirmed visit up to today) to each guest.
     *
     * @param  Builder<Guest>  $query
     */
    #[Scope]
    protected function withVisitStats(Builder $query): void
    {
        $query->withCount([
            'reservations as visits_count' => fn (Builder $reservations) => $reservations->where('status', Reservation::STATUS_CONFIRMED),
            'reservations as present_visits_count' => fn (Builder $reservations) => $reservations->where('attendance', 'present'),
        ])->withMax([
            'reservations as last_visit_date' => fn (Builder $reservations) => $reservations->where('status', Reservation::STATUS_CONFIRMED)->whereDate('date', '<=', today()),
        ], 'date');
    }
}
