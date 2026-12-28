<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static ?string $password;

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

    public function temporaryPassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'password' => User::TEMPORARY_PASSWORD,
            'password_set_at' => null,
        ]);
    }

    public function withoutPassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'password' => null,
            'password_set_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
