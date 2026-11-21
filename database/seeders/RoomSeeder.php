<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * 8 kamar (8 pintu). DATA CONTOH: harga sekitar Rp1,5 juta sesuai arahan pemilik;
 * ukuran dan fasilitas perlu dicocokkan dengan kondisi asli.
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        // Gambaran kost sekitar Rp1,5 juta di Palangka Raya: AC, kamar mandi dalam, perabot lengkap.
        $facilities = ['Kasur & bantal', 'Lemari pakaian', 'Meja & kursi belajar', 'Kamar mandi dalam', 'AC'];

        $descriptions = [
            1 => 'Kamar lantai bawah, ber-AC dengan kamar mandi dalam. Sudah termasuk kasur, lemari, serta meja dan kursi belajar.',
            2 => 'Kamar lantai atas, ber-AC dengan kamar mandi dalam. Sudah termasuk kasur, lemari, serta meja dan kursi belajar.',
        ];

        $layout = [];
        foreach (range(1, 8) as $number) {
            $floor = $number <= 4 ? 1 : 2;
            $layout[$number] = ['floor' => $floor, 'description' => $descriptions[$floor]];
        }

        $facilityIds = Facility::query()->forRooms()->pluck('id', 'name');

        foreach ($layout as $number => $spec) {
            $room = Room::updateOrCreate(
                ['code' => sprintf('K%02d', $number)],
                [
                    'name' => "Kamar {$number}",
                    'floor' => $spec['floor'],
                    'size' => '3 × 4 m',
                    'monthly_price' => 1_500_000,
                    'description' => $spec['description'],
                ],
            );

            $room->facilities()->sync($facilityIds->only($facilities)->values());
        }
    }
}
