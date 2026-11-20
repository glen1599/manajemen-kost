<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun demo. Semua kata sandi: "password". Ganti sebelum dipakai sungguhan.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@kost.test'],
            [
                'name' => 'Pemilik Kost',
                'phone' => '080000000000',
                'role' => UserRole::Admin,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'penyewa@kost.test'],
            [
                'name' => 'Budi Santoso',
                'phone' => '080000000001',
                'role' => UserRole::Penyewa,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
    }
}
