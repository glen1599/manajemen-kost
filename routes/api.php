<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1  ·  prefix /api/v1  ·  JSON
|--------------------------------------------------------------------------
|
| Publik      : kamar, booking, cek status booking
| Token       : Authorization: Bearer <token> dari POST /auth/login (Sanctum)
| Penyewa     : tagihan, pembayaran, keluhan, pengumuman
|
| Format respons: { "success": bool, "message": string, "data": ..., "meta"?: ..., "errors"?: ... }
|
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    // Autentikasi
    Route::post('auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:api-login')->name('auth.login');

    // Publik
    Route::get('kamar', [V1\RoomController::class, 'index'])->name('kamar.index');
    Route::get('kamar/{room}', [V1\RoomController::class, 'show'])->name('kamar.show');
    Route::post('booking', [V1\BookingController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
    Route::get('booking/{code}', [V1\BookingController::class, 'show'])->middleware('throttle:booking-check')->name('booking.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [V1\AuthController::class, 'me'])->name('auth.me');

        Route::middleware('role:penyewa')->group(function () {
            Route::get('tagihan', [V1\InvoiceController::class, 'index'])->name('tagihan.index');
            Route::get('tagihan/{invoice}', [V1\InvoiceController::class, 'show'])->name('tagihan.show');
            Route::post('tagihan/{invoice}/pembayaran', [V1\InvoiceController::class, 'pay'])->name('tagihan.bayar');
            Route::get('tagihan/{invoice}/kuitansi', [V1\InvoiceController::class, 'receipt'])->name('tagihan.kuitansi');
            Route::get('pembayaran', [V1\InvoiceController::class, 'payments'])->name('pembayaran.index');

            Route::get('keluhan', [V1\ComplaintController::class, 'index'])->name('keluhan.index');
            Route::post('keluhan', [V1\ComplaintController::class, 'store'])->name('keluhan.store');
            Route::get('keluhan/{complaint}', [V1\ComplaintController::class, 'show'])->name('keluhan.show');

            Route::get('pengumuman', V1\AnnouncementController::class)->name('pengumuman.index');
        });
    });
});
