<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.edit', ['settings' => $this->settings->all()]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        // Setelah pemilik menyimpan data asli, penanda "data contoh" dihilangkan.
        $this->settings->update([...$request->validated(), 'data_contoh' => false]);

        return redirect()->route('admin.pengaturan.edit')->with('status', 'Pengaturan kost sudah disimpan.');
    }
}
