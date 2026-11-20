<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TenantAccountRequest;
use App\Models\Tenant;
use App\Services\TenantService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;

class TenantAccountController extends Controller
{
    public function store(TenantAccountRequest $request, Tenant $tenant, TenantService $tenants, WhatsAppLinkBuilder $whatsApp): RedirectResponse
    {
        ['user' => $user, 'password' => $password] = $tenants->createPortalAccount(
            $tenant,
            $request->validated('email'),
            $request->validated('password'),
        );

        $message = "Halo {$tenant->full_name}, akun portal penyewa ".config('kost.nama')." sudah dibuat.\n"
            .'Alamat: '.route('login')."\n"
            ."Email: {$user->email}\n"
            ."Kata sandi: {$password}\n"
            .'Segera ganti kata sandi setelah masuk.';

        // Kata sandi hanya ditampilkan sekali di halaman berikutnya.
        return redirect()->route('admin.penyewa.show', $tenant)
            ->with('status', 'Akun portal sudah dibuat.')
            ->with('new_account', [
                'email' => $user->email,
                'password' => $password,
                'whatsapp_url' => $whatsApp->link($tenant->phone, $message),
            ]);
    }
}
