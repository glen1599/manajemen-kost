<?php

namespace Database\Seeders;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Pengeluaran CONTOH: biaya rutin bulanan sejak September 2025 dan beberapa perbaikan.
 */
class ExpenseSeeder extends Seeder
{
    public function run(): void
    {
        if (Expense::query()->exists()) {
            return;
        }

        $admin = User::where('email', 'admin@kost.test')->firstOrFail();
        $month = today()->copy()->setDate(2025, 9, 1);
        $index = 0;

        while ($month->lte(today())) {
            $label = $month->translatedFormat('F Y');

            $rows = [
                [ExpenseCategory::Listrik, 320_000 + ($index * 37_000) % 120_000, 3, "Token listrik area bersama {$label}"],
                [ExpenseCategory::Air, 140_000 + ($index * 13_000) % 50_000, 8, "Tagihan PDAM {$label}"],
                [ExpenseCategory::Internet, 385_000, 10, "Internet Wi-Fi {$label}"],
                [ExpenseCategory::Kebersihan, 300_000, 25, "Upah kebersihan dan iuran sampah {$label}"],
            ];

            if ($index % 3 === 1) {
                $rows[] = [ExpenseCategory::Perbaikan, 175_000 + ($index * 25_000) % 200_000, 17, 'Perbaikan kran dan saluran air kamar mandi'];
            }

            if ($index === 6) {
                $rows[] = [ExpenseCategory::Lainnya, 650_000, 12, 'Cat ulang pagar depan'];
            }

            foreach ($rows as [$category, $amount, $day, $description]) {
                $date = $month->copy()->setDay(min($day, $month->daysInMonth));

                if ($date->gt(today())) {
                    continue;
                }

                $expense = new Expense([
                    'category' => $category,
                    'amount' => $amount,
                    'spent_on' => $date,
                    'description' => $description,
                ]);
                $expense->creator()->associate($admin);
                $expense->save();
            }

            $month->addMonth();
            $index++;
        }
    }
}
