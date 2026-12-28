<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'name', 'phone', 'email', 'background', 'preferences', 'notes'])]
class Guest extends Model
{
    use HasFactory;

    public const MIN_PRESENT_VISITS_FOR_MEMBER = 1;

    // Diawali +62 atau 08, total 10–13 digit.
    public const PHONE_RULE = 'regex:/^(\+62|0)8\d{8,11}$/';

    public const FREQUENT_VISITS = 3;

    protected function casts(): array
    {
        return [
            'preferences' => 'array',
        ];
    }

    // 0812…, +62 812…, dan 62812… disimpan sama sebagai 628…
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }

    public static function phoneLabel(?string $phone): string
    {
        $digits = self::normalizePhone($phone);

        if ($digits === '') {
            return '—';
        }

        return '+62 '.implode('-', array_filter([substr($digits, 2, 3), substr($digits, 5, 4), substr($digits, 9)]));
    }

    public function firstName(): string
    {
        return Str::before(trim((string) $this->name), ' ');
    }

    // Tamu lama hanya dilengkapi kolom kosongnya, supaya orang yang tahu nomornya tidak bisa mengganti namanya.
    public static function resolveForBooking(?User $user, array $data): self
    {
        $member = $user?->isAdmin() ? null : $user;

        if ($member?->guest) {
            return $member->guest;
        }

        $guest = static::firstOrNew(['phone' => static::normalizePhone($data['phone'])]);

        $guest->name ??= $data['name'];
        $guest->email ??= $data['email'] ?? null;
        $guest->background ??= $data['background'] ?? null;
        $guest->user_id ??= $member?->id;
        $guest->save();

        return $guest;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function canBecomeMember(): bool
    {
        return $this->user_id === null && $this->presentVisitsCount() >= self::MIN_PRESENT_VISITS_FOR_MEMBER;
    }

    public function presentVisitsCount(): int
    {
        return (int) ($this->present_visits_count
            ?? $this->reservations()->where('attendance', 'present')->count());
    }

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
