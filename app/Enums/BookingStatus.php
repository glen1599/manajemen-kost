<?php

namespace App\Enums;

enum BookingStatus: string
{
    /** Baru masuk dari formulir publik, belum ditanggapi. */
    case Baru = 'baru';

    /** Diterima pemilik; kamar berstatus dipesan sampai dikonversi atau dibatalkan. */
    case Diterima = 'diterima';

    case Ditolak = 'ditolak';

    /** Sudah menjadi data penyewa dan kontrak sewa. */
    case Dikonversi = 'dikonversi';

    case Batal = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::Dikonversi => 'Sudah jadi kontrak',
            self::Batal => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Baru => 'yellow',
            self::Diterima => 'green',
            self::Ditolak => 'red',
            self::Dikonversi, self::Batal => 'gray',
        };
    }

    /**
     * Penjelasan untuk calon penyewa di halaman cek status.
     */
    public function publicMessage(): string
    {
        return match ($this) {
            self::Baru => 'Booking sudah kami terima dan sedang ditinjau pemilik. Anda akan dihubungi lewat WhatsApp.',
            self::Diterima => 'Booking diterima. Kamar ditahan untuk Anda sampai batas pelunasan.',
            self::Ditolak => 'Mohon maaf, booking tidak dapat diterima.',
            self::Dikonversi => 'Selamat, kontrak sewa Anda sudah dibuat.',
            self::Batal => 'Booking ini sudah dibatalkan.',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Baru, self::Diterima], true);
    }
}
