<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Contract;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Untuk test. Tagihan sungguhan dibuat oleh InvoiceGenerator.
 *
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = today()->startOfMonth();

        return [
            'number' => 'INV-'.fake()->unique()->numerify('######-####'),
            'contract_id' => Contract::factory(),
            'period_start' => $start,
            'period_end' => $start->copy()->endOfMonth(),
            'due_date' => today()->addDays(5),
            'subtotal' => 800_000,
            'late_fee' => 0,
            'total' => 800_000,
            'status' => InvoiceStatus::BelumBayar,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Invoice $invoice) {
            $invoice->items()->create([
                'type' => 'sewa',
                'description' => 'Sewa kamar',
                'amount' => $invoice->subtotal,
            ]);
        });
    }

    public function overdue(int $days = 10): static
    {
        return $this->state(fn () => ['due_date' => today()->subDays($days), 'status' => InvoiceStatus::Terlambat]);
    }
}
