<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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
}
