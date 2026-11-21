<?php

namespace Database\Factories;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'room_id' => Room::factory(),
            'title' => fake()->randomElement(['Kran kamar mandi bocor', 'Lampu kamar mati', 'Pintu lemari lepas', 'Wi-Fi lambat']),
            'description' => fake()->sentence(12),
            'status' => ComplaintStatus::Diajukan,
        ];
    }
}
