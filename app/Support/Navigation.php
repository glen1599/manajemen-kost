<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Daftar menu untuk layout admin dan portal penyewa.
 * Menu yang route-nya belum dibuat tetap tampil tetapi nonaktif.
 */
class Navigation
{
    /**
     * @return list<array{label: string, route: string, icon: string, active: string}>
     */
    public static function admin(): array
    {
        return self::resolve([
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'active' => 'admin.dashboard'],
            ['label' => 'Kamar', 'route' => 'admin.kamar.index', 'icon' => 'door-open', 'active' => 'admin.kamar.*'],
            ['label' => 'Penyewa', 'route' => 'admin.penyewa.index', 'icon' => 'users', 'active' => 'admin.penyewa.*'],
            ['label' => 'Kontrak', 'route' => 'admin.kontrak.index', 'icon' => 'file-text', 'active' => 'admin.kontrak.*'],
            ['label' => 'Booking', 'route' => 'admin.booking.index', 'icon' => 'calendar', 'active' => 'admin.booking.*'],
            ['label' => 'Tagihan', 'route' => 'admin.tagihan.index', 'icon' => 'receipt', 'active' => 'admin.tagihan.*'],
            ['label' => 'Pengeluaran', 'route' => 'admin.pengeluaran.index', 'icon' => 'wallet', 'active' => 'admin.pengeluaran.*'],
            ['label' => 'Laporan', 'route' => 'admin.laporan.index', 'icon' => 'chart-column', 'active' => 'admin.laporan.*'],
            ['label' => 'Keluhan', 'route' => 'admin.keluhan.index', 'icon' => 'wrench', 'active' => 'admin.keluhan.*'],
            ['label' => 'Pengumuman', 'route' => 'admin.pengumuman.index', 'icon' => 'megaphone', 'active' => 'admin.pengumuman.*'],
            ['label' => 'Pengaturan', 'route' => 'admin.pengaturan.edit', 'icon' => 'settings', 'active' => 'admin.pengaturan.*'],
        ]);
    }

    /**
     * @return list<array{label: string, route: string, icon: string, active: string}>
     */
    public static function penyewa(): array
    {
        return self::resolve([
            ['label' => 'Beranda', 'route' => 'penyewa.beranda', 'icon' => 'house', 'active' => 'penyewa.beranda'],
            ['label' => 'Tagihan', 'route' => 'penyewa.tagihan.index', 'icon' => 'receipt', 'active' => 'penyewa.tagihan.*'],
            ['label' => 'Keluhan', 'route' => 'penyewa.keluhan.index', 'icon' => 'wrench', 'active' => 'penyewa.keluhan.*'],
            ['label' => 'Akun', 'route' => 'penyewa.akun.edit', 'icon' => 'user', 'active' => 'penyewa.akun.*'],
        ]);
    }

    /**
     * @param  list<array{label: string, route: string, icon: string, active: string}>  $items
     * @return list<array{label: string, route: string, icon: string, active: string, url: ?string, current: bool}>
     */
    private static function resolve(array $items): array
    {
        return array_map(fn (array $item) => $item + [
            'url' => Route::has($item['route']) ? route($item['route']) : null,
            'current' => request()->routeIs($item['active']),
        ], $items);
    }
}
