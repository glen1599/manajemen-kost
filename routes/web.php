<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Public;
use App\Http\Controllers\Tenant;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', Public\HomeController::class)->name('beranda');
Route::get('/kamar', [Public\RoomController::class, 'index'])->name('kamar.index');
Route::get('/kamar/{room}', [Public\RoomController::class, 'show'])->name('kamar.show');

Route::controller(Public\BookingController::class)->prefix('booking')->name('booking.')->group(function () {
    Route::get('/', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:booking')->name('store');
    Route::get('cek', 'checkForm')->name('cek');
    Route::post('cek', 'check')->middleware('throttle:booking-check')->name('cek.store');
    Route::get('status/{booking}', 'status')->middleware('signed')->name('status');
});

Route::get('/sitemap.xml', Public\SitemapController::class)->name('sitemap');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Area pemilik / admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Kamar + foto
        Route::resource('kamar', Admin\RoomController::class)->parameters(['kamar' => 'room']);
        Route::scopeBindings()->group(function () {
            Route::post('kamar/{room}/foto', [Admin\RoomPhotoController::class, 'store'])->name('kamar.foto.store');
            Route::patch('kamar/{room}/foto/{photo}/utama', [Admin\RoomPhotoController::class, 'cover'])->name('kamar.foto.utama');
            Route::delete('kamar/{room}/foto/{photo}', [Admin\RoomPhotoController::class, 'destroy'])->name('kamar.foto.destroy');
        });

        // Penyewa, scan KTP (privat), akun portal
        Route::resource('penyewa', Admin\TenantController::class)->parameters(['penyewa' => 'tenant']);
        Route::get('penyewa/{tenant}/ktp', [Admin\TenantController::class, 'ktp'])->name('penyewa.ktp');
        Route::post('penyewa/{tenant}/akun', [Admin\TenantAccountController::class, 'store'])->name('penyewa.akun.store');

        // Kontrak sewa
        Route::resource('kontrak', Admin\ContractController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['kontrak' => 'contract']);
        Route::post('kontrak/{contract}/perpanjang', [Admin\ContractLifecycleController::class, 'extend'])->name('kontrak.perpanjang');
        Route::post('kontrak/{contract}/akhiri', [Admin\ContractLifecycleController::class, 'end'])->name('kontrak.akhiri');

        // Booking dari calon penyewa
        Route::controller(Admin\BookingController::class)->prefix('booking')->name('booking.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{booking}', 'show')->name('show');
            Route::post('{booking}/terima', 'accept')->name('terima');
            Route::post('{booking}/tolak', 'reject')->name('tolak');
            Route::post('{booking}/batal', 'cancel')->name('batal');
            Route::post('{booking}/dp', 'downPayment')->name('dp');
            Route::get('{booking}/konversi', 'convertForm')->name('konversi');
            Route::post('{booking}/konversi', 'convert')->name('konversi.store');
        });

        // Pengaturan profil kost
        Route::get('pengaturan', [Admin\SettingsController::class, 'edit'])->name('pengaturan.edit');
        Route::put('pengaturan', [Admin\SettingsController::class, 'update'])->name('pengaturan.update');
    });

/*
|--------------------------------------------------------------------------
| Portal penyewa
|--------------------------------------------------------------------------
*/
Route::prefix('penyewa')
    ->name('penyewa.')
    ->middleware(['auth', 'role:penyewa'])
    ->group(function () {
        Route::get('/', Tenant\HomeController::class)->name('beranda');
    });
