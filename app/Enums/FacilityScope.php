<?php

namespace App\Enums;

enum FacilityScope: string
{
    /** Fasilitas di dalam kamar tertentu. */
    case Kamar = 'kamar';

    /** Fasilitas bersama untuk semua penghuni. */
    case Umum = 'umum';

    public function label(): string
    {
        return match ($this) {
            self::Kamar => 'Fasilitas kamar',
            self::Umum => 'Fasilitas umum',
        };
    }
}
