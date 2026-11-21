<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Jadwal otomatis
|--------------------------------------------------------------------------
|
| Aktifkan di server dengan satu cron:
| * * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
|
*/

Schedule::command('tagihan:tandai-terlambat')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tagihan:buat')
    ->dailyAt('00:20')
    ->withoutOverlapping()
    ->onOneServer();

// Hapus token API Sanctum yang sudah kedaluwarsa lebih dari sehari.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
