<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Seeder;

/**
 * Booking CONTOH (nama fiktif): satu diterima (Kamar 5 jadi dipesan),
 * dua baru masuk, dan satu ditolak.
 */
class BookingSeeder extends Seeder
{
    public function run(BookingService $bookings): void
    {
        if (Booking::query()->exists()) {
            return;
        }

        $admin = User::where('email', 'admin@kost.test')->firstOrFail();
        $room = fn (string $code) => Room::where('code', $code)->firstOrFail()->id;

        $accepted = $bookings->submit([
            'room_id' => $room('K05'),
            'name' => 'Rina Marlina',
            'phone' => '080000000301',
            'gender' => 'perempuan',
            'occupation' => 'Mahasiswa',
            'planned_move_in' => today()->addDays(10)->toDateString(),
            'duration_months' => 12,
            'survey_at' => now()->subDays(2)->setTime(10, 0),
            'message' => 'Saya kuliah di dekat sini, ingin masuk awal bulan depan.',
        ]);
        $bookings->accept($accepted, $admin, 300_000, today()->addDays(3), 'Sudah survei, cocok dengan kamar 5.');

        $bookings->submit([
            'room_id' => $room('K03'),
            'name' => 'Andi Saputra',
            'phone' => '080000000302',
            'gender' => 'laki-laki',
            'occupation' => 'Karyawan swasta',
            'planned_move_in' => today()->addDays(14)->toDateString(),
            'duration_months' => 6,
            'survey_at' => now()->addDays(2)->setTime(16, 0),
        ]);

        $bookings->submit([
            'room_id' => $room('K03'),
            'name' => 'Lukas Pratama',
            'phone' => '080000000303',
            'gender' => 'laki-laki',
            'occupation' => 'Mahasiswa',
            'planned_move_in' => today()->addMonth()->toDateString(),
            'duration_months' => 12,
            'message' => 'Apakah boleh bawa motor?',
        ]);

        $rejected = $bookings->submit([
            'room_id' => $room('K03'),
            'name' => 'Nanda Putri',
            'phone' => '080000000304',
            'gender' => 'perempuan',
            'planned_move_in' => today()->addWeek()->toDateString(),
            'duration_months' => 1,
        ]);
        $bookings->reject($rejected, $admin, 'Sewa minimal 3 bulan.');
    }
}
