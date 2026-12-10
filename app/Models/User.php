<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\SetPasswordNotification;
use Database\Factories\UserFactory;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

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
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MEMBER = 'member';

    /** Prefix of the member number, e.g. OI-M-0001 (PRD: sequential, made by "Jadikan member"). */
    public const MEMBER_NUMBER_PREFIX = 'OI-M-';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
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

    /**
     * The guest record linked by "Jadikan member".
     *
     * @return HasOne<Guest, $this>
     */
    public function guest(): HasOne
    {
        return $this->hasOne(Guest::class);
    }

    /**
     * All reservations made through the member's guest record.
     *
     * @return HasManyThrough<Reservation, Guest, $this>
     */
    public function reservations(): HasManyThrough
    {
        return $this->hasManyThrough(Reservation::class, Guest::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Determine whether the user is the owner/admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Limit the query to member accounts.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function members(Builder $query): void
    {
        $query->where('role', self::ROLE_MEMBER);
    }

    /**
     * Add visits_count (confirmed reservations) and present_visits_count through the member's guest record.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function withVisitStats(Builder $query): void
    {
        $query->withCount([
            'reservations as visits_count' => fn (Builder $reservations) => $reservations->where('reservations.status', Reservation::STATUS_CONFIRMED),
            'reservations as present_visits_count' => fn (Builder $reservations) => $reservations->where('reservations.attendance', 'present'),
        ]);
    }

    /**
     * Next sequential member number: one above the highest OI-M-#### in use.
     */
    public static function nextMemberNumber(): string
    {
        $highest = static::query()
            ->where('member_number', 'like', self::MEMBER_NUMBER_PREFIX.'%')
            ->pluck('member_number')
            ->map(fn (string $number): int => (int) substr($number, strlen(self::MEMBER_NUMBER_PREFIX)))
            ->max() ?? 0;

        return self::MEMBER_NUMBER_PREFIX.str_pad((string) ($highest + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Whether the member has chosen a password through the set-password link.
     */
    public function hasSetPassword(): bool
    {
        return $this->password_set_at !== null;
    }

    /**
     * Create a fresh broker token and mail the "Atur kata sandi" link (replaces an older link).
     */
    public function sendSetPasswordLink(): void
    {
        $this->notify(new SetPasswordNotification(Password::broker()->createToken($this)));
    }

    /**
     * When the current set-password link was sent; null when none is waiting.
     */
    public function setPasswordLinkSentAt(): ?Carbon
    {
        $sentAt = DB::table('password_reset_tokens')->where('email', $this->email)->value('created_at');

        return $sentAt ? Carbon::parse($sentAt) : null;
    }
}
