<?php

use App\Services\SettingService;

if (! function_exists('kost')) {
    /**
     * Membaca pengaturan profil kost, misalnya kost('nama') atau kost('whatsapp').
     */
    function kost(string $key, ?string $default = null): ?string
    {
        return app(SettingService::class)->get($key, $default);
    }
}
