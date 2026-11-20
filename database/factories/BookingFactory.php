<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'BK-'.fake()->unique()->numerify('####-####'),
            'room_id' => Room::factory(),
            'name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'email' => fake()->optional()->safeEmail(),
            'gender' => fake()->randomElement(['laki-laki', 'perempuan']),
            'occupation' => 'Mahasiswa',
            'planned_move_in' => today()->addWeeks(2),
            'duration_months' => 12,
            'survey_at' => now()->addDays(3)->setTime(10, 0),
            'status' => BookingStatus::Baru,
        ];
    }

    public function accepted(?int $downPayment = 300_000): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Diterima,
            'dp_amount' => $downPayment,
            'dp_deadline' => today()->addDays(3),
            'handled_at' => now(),
        ]);
    }
}
