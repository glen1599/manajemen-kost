<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Penyewa = 'penyewa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Pemilik',
            self::Penyewa => 'Penyewa',
        };
    }

    /**
     * Nama route halaman utama untuk peran ini setelah login.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Penyewa => 'penyewa.beranda',
        };
    }
}
