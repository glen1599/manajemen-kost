<?php

namespace Database\Seeders;

use App\Enums\ComplaintStatus;
use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ComplaintService;
use Illuminate\Database\Seeder;

/**
 * Keluhan dan pengumuman CONTOH untuk demo portal penyewa.
 */
class ComplaintSeeder extends Seeder
{
    public function run(ComplaintService $complaints): void
    {
        if (Complaint::query()->exists()) {
            return;
        }

        $tenant = fn (string $name) => Tenant::where('full_name', $name)->firstOrFail();

        $leak = $complaints->submit($tenant('Budi Santoso'), 'Kran kamar mandi bocor', 'Kran di kamar mandi menetes terus sejak dua hari lalu, lantai jadi licin.');
        $leak->forceFill(['created_at' => now()->subDays(2)])->save();
        $complaints->updateStatus($leak, ComplaintStatus::Diproses, 'Tukang datang Sabtu pagi untuk mengganti kran.');

        $lamp = $complaints->submit($tenant('Ani Lestari'), 'Lampu kamar mati', 'Lampu utama kamar tidak menyala walaupun sudah ganti saklar.');
        $lamp->forceFill(['created_at' => now()->subDays(12)])->save();
        $complaints->updateStatus($lamp, ComplaintStatus::Selesai, 'Lampu sudah diganti dengan LED 12 watt.');

        $complaints->submit($tenant('Dewi Anggraini'), 'Wi-Fi sering putus malam hari', 'Mulai pukul 20.00 koneksi sering putus, terutama di kamar lantai 2.');

        $admin = User::where('email', 'admin@kost.test')->first();

        foreach ([
            ['Pemadaman air hari Sabtu', "Pada Sabtu pukul 08.00–12.00 air PDAM dimatikan karena perbaikan pipa. Silakan menampung air sebelumnya.\n\nTerima kasih atas pengertiannya.", true, now()->subDays(2)],
            ['Kerja bakti bulanan', 'Kerja bakti membersihkan area jemuran dan parkir diadakan Minggu terakhir setiap bulan pukul 07.00.', false, now()->subDays(9)],
            ['Pembayaran sewa lewat transfer', 'Mulai bulan ini bukti transfer bisa diunggah langsung di portal penyewa, menu Tagihan. Kuitansi PDF terbit otomatis setelah diverifikasi.', false, now()->subDays(20)],
        ] as [$title, $body, $pinned, $publishedAt]) {
            $announcement = new Announcement(['title' => $title, 'body' => $body, 'is_pinned' => $pinned, 'published_at' => $publishedAt]);
            $announcement->author()->associate($admin);
            $announcement->save();
        }
    }
}
