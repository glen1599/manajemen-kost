<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Diajukan = 'diajukan';
    case Diproses = 'diproses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Diajukan => 'red',
            self::Diproses => 'yellow',
            self::Selesai => 'green',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Selesai;
    }

    /**
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Diajukan, self::Diproses];
    }
}
