<?php

namespace App\Support;

/**
 * Format uang rupiah. Nominal disimpan sebagai bilangan bulat (tanpa sen).
 */
class Rupiah
{
    /**
     * Contoh: 850000 menjadi "Rp850.000".
     */
    public static function format(int|float|null $amount): string
    {
        $amount = (int) round($amount ?? 0);
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Untuk nilai awal kolom input, misalnya "850.000".
     */
    public static function input(int|float|null $amount): string
    {
        return $amount === null ? '' : number_format((int) $amount, 0, ',', '.');
    }
}
