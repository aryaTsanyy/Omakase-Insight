<?php

namespace Database\Factories;

use App\Models\OmakaseSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OmakaseSession>
 */
class OmakaseSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('next saturday', '+4 weeks')->format('Y-m-d'),
            'start_time' => fake()->unique()->randomElement(['10:00:00', '12:30:00', '15:00:00', '09:00:00', '11:00:00', '13:30:00', '16:00:00']),
            'duration_minutes' => 75,
            'brewer_name' => fake()->name(),
            'shared_topic' => fake()->optional()->sentence(3),
            'capacity' => 3,
            'is_closed' => false,
            'closed_reason' => null,
        ];
    }

    /**
     * A session closed by the admin.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_closed' => true,
            'closed_reason' => 'Tutup sementara',
        ]);
    }
}
