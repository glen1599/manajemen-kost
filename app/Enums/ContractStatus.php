<?php

namespace App\Enums;

enum ContractStatus: string
{
    case Aktif = 'aktif';
    case Diperpanjang = 'diperpanjang';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Diperpanjang => 'Diperpanjang',
            self::Selesai => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Aktif => 'green',
            self::Diperpanjang => 'gray',
            self::Selesai => 'gray',
        };
    }
}
