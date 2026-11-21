<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Listrik = 'listrik';
    case Air = 'air';
    case Internet = 'internet';
    case Perbaikan = 'perbaikan';
    case Kebersihan = 'kebersihan';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Listrik => 'Listrik',
            self::Air => 'Air',
            self::Internet => 'Internet',
            self::Perbaikan => 'Perbaikan',
            self::Kebersihan => 'Kebersihan',
            self::Lainnya => 'Lainnya',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Listrik => 'zap',
            self::Air => 'droplets',
            self::Internet => 'wifi',
            self::Perbaikan => 'wrench',
            self::Kebersihan => 'sparkles',
            self::Lainnya => 'ellipsis',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
