<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_MEMBER,
            'phone' => fake()->numerify('628##########'),
            'member_number' => fake()->unique()->numerify('OI-M-####'),
            'tier' => 'Regular',
            'is_active' => true,
            'password_set_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is the owner/admin with the default PIN 000000.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
            'phone' => null,
            'member_number' => null,
            'tier' => null,
            'pin' => '000000',
            'pin_failed_attempts' => 0,
            'pin_changed_at' => null,
        ]);
    }

    /**
     * Indicate that the member account was created by the admin but has no password yet.
     */
    public function withoutPassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'password' => null,
            'password_set_at' => null,
        ]);
    }

    /**
     * Indicate that the account was deactivated by the owner.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
