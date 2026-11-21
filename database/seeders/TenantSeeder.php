<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContractService;
use Illuminate\Database\Seeder;

/**
 * Penyewa dan kontrak CONTOH (nama fiktif) untuk demo.
 * Kontrak dibuat lewat ContractService agar status kamar ikut tersinkron.
 */
class TenantSeeder extends Seeder
{
    public function run(ContractService $contracts): void
    {
        if (Contract::query()->exists()) {
            return;
        }

        $rows = [
            // [nama, jenis kelamin, pekerjaan, kamar, mulai, durasi bulan]
            ['Budi Santoso', 'laki-laki', 'Karyawan swasta', 'K04', '2026-06-05', 12],
            ['Ani Lestari', 'perempuan', 'Mahasiswa', 'K01', '2026-01-10', 12],
            ['Rudi Hartono', 'laki-laki', 'Guru honorer', 'K02', '2026-05-01', 6],
            ['Sari Wulandari', 'perempuan', 'Perawat', 'K06', '2026-03-15', 12],
            ['Dewi Anggraini', 'perempuan', 'ASN', 'K08', '2026-08-20', 12],
            ['Yoga Pratama', 'laki-laki', 'Mahasiswa', 'K07', '2026-02-01', 12],
        ];

        foreach ($rows as $index => [$name, $gender, $occupation, $roomCode, $start, $months]) {
            $tenant = Tenant::create([
                'full_name' => $name,
                'nik' => '62060000000000'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'gender' => $gender,
                'phone' => '0800000001'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'origin_address' => 'Alamat contoh',
                'occupation' => $occupation,
                'emergency_name' => 'Keluarga '.explode(' ', $name)[0],
                'emergency_phone' => '0800000002'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'emergency_relation' => 'Orang tua',
            ]);

            $room = Room::where('code', $roomCode)->firstOrFail();

            $contracts->create($tenant, $room, [
                'start_date' => $start,
                'duration_months' => $months,
                'monthly_rent' => $room->monthly_price,
                'deposit' => 500_000,
            ]);
        }

        // Akun demo penyewa dihubungkan ke Budi Santoso (Kamar 4).
        $demoUser = User::where('email', 'penyewa@kost.test')->first();
        Tenant::where('full_name', 'Budi Santoso')->first()?->user()->associate($demoUser)->save();

        // Riwayat: penghuni lama Kamar 3 yang sudah keluar.
        $former = Tenant::create([
            'full_name' => 'Fajar Nugroho',
            'gender' => 'laki-laki',
            'phone' => '080000000199',
            'occupation' => 'Karyawan swasta',
        ]);

        $old = $contracts->create($former, Room::where('code', 'K03')->firstOrFail(), [
            'start_date' => '2025-09-01',
            'duration_months' => 12,
            'monthly_rent' => 1_400_000,
            'deposit' => 500_000,
        ]);

        $contracts->end($old, '2026-08-31', 'Pindah kerja ke Palangka Raya. Deposit sudah dikembalikan.');
    }
}
