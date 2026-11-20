<?php

namespace App\Enums;

enum InvoiceItemType: string
{
    case Sewa = 'sewa';
    case Listrik = 'listrik';
    case Air = 'air';
    case Lainnya = 'lainnya';
    case Potongan = 'potongan';

    public function label(): string
    {
        return match ($this) {
            self::Sewa => 'Sewa kamar',
            self::Listrik => 'Listrik',
            self::Air => 'Air',
            self::Lainnya => 'Biaya lain',
            self::Potongan => 'Potongan',
        };
    }

    /**
     * Komponen yang boleh ditambahkan admin secara manual.
     *
     * @return list<self>
     */
    public static function extras(): array
    {
        return [self::Listrik, self::Air, self::Lainnya, self::Potongan];
    }
}
