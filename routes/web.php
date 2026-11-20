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
