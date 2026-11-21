<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case BelumBayar = 'belum_bayar';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Lunas = 'lunas';
    case Terlambat = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum bayar',
            self::MenungguVerifikasi => 'Menunggu verifikasi',
            self::Lunas => 'Lunas',
            self::Terlambat => 'Terlambat',
        };
    }

    /**
     * Hijau = lunas, kuning = menunggu, merah = terlambat.
     */
    public function color(): string
    {
        return match ($this) {
            self::BelumBayar => 'gray',
            self::MenungguVerifikasi => 'yellow',
            self::Lunas => 'green',
            self::Terlambat => 'red',
        };
    }

    /**
     * Status yang masih harus dibayar (tunggakan bila lewat jatuh tempo).
     *
     * @return list<self>
     */
    public static function unpaid(): array
    {
        return [self::BelumBayar, self::Terlambat, self::MenungguVerifikasi];
    }
}
