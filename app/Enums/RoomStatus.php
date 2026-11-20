<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Tersedia = 'tersedia';
    case Dipesan = 'dipesan';
    case Terisi = 'terisi';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipesan => 'Dipesan',
            self::Terisi => 'Terisi',
        };
    }

    /**
     * Warna badge: hijau = tersedia, kuning = dipesan, merah = terisi.
     */
    public function color(): string
    {
        return match ($this) {
            self::Tersedia => 'green',
            self::Dipesan => 'yellow',
            self::Terisi => 'red',
        };
    }
}
