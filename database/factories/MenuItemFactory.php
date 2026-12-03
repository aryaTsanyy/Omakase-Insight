<?php

namespace Database\Factories;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => MenuItem::CATEGORY_EVERYDAY,
            'name' => fake()->words(2, true),
            'sort_order' => fake()->numberBetween(0, 20),
            'brew_method' => fake()->randomElement(['V60', 'Aeropress', 'Espresso', 'Cold brew']),
            'bean_origin' => fake()->randomElement(['Gayo, Aceh', 'Kintamani, Bali', 'Toraja', 'Flores Bajawa']),
            'tasting_notes' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(20, 45) * 1000,
            'is_visible' => true,
            'archived_at' => null,
        ];
    }

    /**
     * A course of the Omakase setlist (no price on the homepage).
     */
    public function omakase(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => MenuItem::CATEGORY_OMAKASE,
            'price' => null,
        ]);
    }

    /**
     * A menu item moved to the "Arsip" tab.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
