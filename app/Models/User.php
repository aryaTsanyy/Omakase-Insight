<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'phone',
    'member_number',
    'tier',
    'is_active',
    'password_set_at',
])]
#[Hidden(['password', 'pin', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MEMBER = 'member';

    public const MEMBER_NUMBER_PREFIX = 'OI-M-';

    // Sandi awal akun buatan admin, wajib diganti saat login pertama.
    public const TEMPORARY_PASSWORD = 'password';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'is_active' => 'boolean',
            'password_set_at' => 'datetime',
            'pin_changed_at' => 'datetime',
        ];
    }

    public function guest(): HasOne
    {
        return $this->hasOne(Guest::class);
    }

    public function reservations(): HasManyThrough
    {
        return $this->hasManyThrough(Reservation::class, Guest::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    #[Scope]
    protected function members(Builder $query): void
    {
        $query->where('role', self::ROLE_MEMBER);
    }

    #[Scope]
    protected function withVisitStats(Builder $query): void
    {
        $query->withCount([
            'reservations as visits_count' => fn (Builder $reservations) => $reservations->where('reservations.status', Reservation::STATUS_CONFIRMED),
            'reservations as present_visits_count' => fn (Builder $reservations) => $reservations->where('reservations.attendance', 'present'),
        ]);
    }

    public static function nextMemberNumber(): string
    {
        $highest = static::query()
            ->where('member_number', 'like', self::MEMBER_NUMBER_PREFIX.'%')
            ->pluck('member_number')
            ->map(fn (string $number): int => (int) substr($number, strlen(self::MEMBER_NUMBER_PREFIX)))
            ->max() ?? 0;

        return sprintf('%s%04d', self::MEMBER_NUMBER_PREFIX, $highest + 1);
    }

    public function hasSetPassword(): bool
    {
        return $this->password_set_at !== null;
    }

    public function mustChangePassword(): bool
    {
        return ! $this->isAdmin() && ! $this->hasSetPassword();
    }
}
