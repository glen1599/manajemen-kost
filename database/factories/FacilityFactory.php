<?php

namespace Database\Factories;

use App\Enums\FacilityScope;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Kasur', 'Lemari', 'Meja belajar', 'Kipas angin', 'AC', 'Kamar mandi dalam']),
            'icon' => 'check',
            'scope' => FacilityScope::Kamar,
            'sort_order' => 0,
        ];
    }

    public function shared(): static
    {
        return $this->state(fn () => ['scope' => FacilityScope::Umum]);
    }
}
