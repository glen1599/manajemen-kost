<?php

namespace App\Services;

/**
 * Membuat tautan wa.me (tanpa API berbayar) dengan pesan yang sudah terisi.
 */
class WhatsAppLinkBuilder
{
    /**
     * Ubah nomor lokal menjadi format internasional tanpa tanda "+".
     * Contoh: "0812-3456-7890" menjadi "6281234567890".
     */
    public function normalizeNumber(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function link(string $number, ?string $message = null): string
    {
        $url = 'https://wa.me/'.$this->normalizeNumber($number);

        if ($message !== null && $message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }

    /**
     * Tautan ke nomor pemilik kost.
     */
    public function toOwner(?string $message = null): string
    {
        return $this->link((string) config('kost.whatsapp'), $message);
    }
}
