<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 99);

        return [
            'code' => sprintf('K%02d', $number),
            'name' => "Kamar {$number}",
            'floor' => fake()->numberBetween(1, 2),
            'size' => fake()->randomElement(['3 × 3 m', '3 × 4 m', '4 × 4 m']),
            'monthly_price' => fake()->randomElement([700_000, 750_000, 800_000, 850_000, 900_000]),
            'description' => fake()->optional()->sentence(12),
            'status' => RoomStatus::Tersedia,
        ];
    }

    public function occupied(): static
    {
        return $this->state(fn () => ['status' => RoomStatus::Terisi]);
    }
}
