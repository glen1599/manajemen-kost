<?php

namespace Database\Seeders;

use App\Enums\FacilityScope;
use App\Models\Facility;
use Illuminate\Database\Seeder;

/**
 * DATA CONTOH. Sesuaikan dengan fasilitas asli kost.
 */
class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            FacilityScope::Kamar->value => [
                ['Kasur & bantal', 'bed-double'],
                ['Lemari pakaian', 'archive'],
                ['Meja & kursi belajar', 'lamp-desk'],
                ['Kamar mandi dalam', 'shower-head'],
                ['AC', 'air-vent'],
                ['Kipas angin', 'fan'],
            ],
            FacilityScope::Umum->value => [
                ['Wi-Fi', 'wifi'],
                ['Dapur bersama', 'cooking-pot'],
                ['Parkir motor', 'bike'],
                ['CCTV', 'cctv'],
                ['Area jemuran', 'shirt'],
                ['Air bersih PDAM', 'droplets'],
            ],
        ];

        foreach ($facilities as $scope => $items) {
            foreach ($items as $order => [$name, $icon]) {
                Facility::updateOrCreate(
                    ['name' => $name, 'scope' => $scope],
                    ['icon' => $icon, 'sort_order' => $order],
                );
            }
        }
    }
}
