<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Catatan: factory menulis langsung ke database. Untuk alur bisnis lengkap
 * (status kamar ikut berubah) gunakan ContractService.
 *
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = today()->subMonths(fake()->numberBetween(1, 6))->startOfMonth()->addDays(fake()->numberBetween(0, 20));

        return [
            'number' => 'KTR-'.fake()->unique()->numerify('######-####'),
            'tenant_id' => Tenant::factory(),
            'room_id' => Room::factory()->occupied(),
            'start_date' => $start,
            'end_date' => $start->copy()->addMonthsNoOverflow(12)->subDay(),
            'duration_months' => 12,
            'monthly_rent' => 800_000,
            'deposit' => 500_000,
            'due_day' => min($start->day, 28),
            'status' => ContractStatus::Aktif,
        ];
    }

    public function finished(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContractStatus::Selesai,
            'ended_at' => $attributes['end_date'],
        ]);
    }
}
