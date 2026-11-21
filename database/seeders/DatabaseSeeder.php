<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            FacilitySeeder::class,
            RoomSeeder::class,
            TenantSeeder::class,
            BookingSeeder::class,
            InvoiceSeeder::class,
            ExpenseSeeder::class,
            ComplaintSeeder::class,
        ]);
    }
}
