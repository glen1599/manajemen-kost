<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * 8 kamar (8 pintu). DATA CONTOH: ukuran dan harga perlu diganti dengan data asli.
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $standard = ['Kasur & bantal', 'Lemari pakaian', 'Meja & kursi belajar'];

        $types = [
            'ekonomi' => [
                'size' => '3 × 3 m',
                'price' => 700_000,
                'facilities' => [...$standard, 'Kipas angin'],
                'description' => 'Kamar ringkas dengan kamar mandi luar yang dipakai bersama dua kamar lain. Cocok untuk pelajar yang ingin hemat.',
            ],
            'standar' => [
                'size' => '3 × 4 m',
                'price' => 800_000,
                'facilities' => [...$standard, 'Kamar mandi dalam', 'Kipas angin'],
                'description' => 'Kamar mandi dalam, jendela besar, dan cukup ruang untuk meja kerja.',
            ],
            'ac' => [
                'size' => '3 × 4 m',
                'price' => 950_000,
                'facilities' => [...$standard, 'Kamar mandi dalam', 'AC'],
                'description' => 'Kamar ber-AC dengan kamar mandi dalam di lantai atas yang lebih tenang.',
            ],
        ];

        $layout = [
            1 => ['floor' => 1, 'type' => 'standar'],
            2 => ['floor' => 1, 'type' => 'standar'],
            3 => ['floor' => 1, 'type' => 'ekonomi'],
            4 => ['floor' => 1, 'type' => 'ekonomi'],
            5 => ['floor' => 2, 'type' => 'standar'],
            6 => ['floor' => 2, 'type' => 'standar'],
            7 => ['floor' => 2, 'type' => 'ac'],
            8 => ['floor' => 2, 'type' => 'ac'],
        ];

        $facilityIds = Facility::query()->forRooms()->pluck('id', 'name');

        foreach ($layout as $number => $spec) {
            $type = $types[$spec['type']];

            $room = Room::updateOrCreate(
                ['code' => sprintf('K%02d', $number)],
                [
                    'name' => "Kamar {$number}",
                    'floor' => $spec['floor'],
                    'size' => $type['size'],
                    'monthly_price' => $type['price'],
                    'description' => $type['description'],
                ],
            );

            $room->facilities()->sync($facilityIds->only($type['facilities'])->values());
        }
    }
}
