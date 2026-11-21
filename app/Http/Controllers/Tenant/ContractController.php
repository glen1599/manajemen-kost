<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    /**
     * Kontrak milik penyewa yang sedang login: kontrak aktif dan riwayatnya.
     */
    public function __invoke(Request $request): View
    {
        $tenant = $request->user()->tenant?->load(['contracts.room.facilities']);

        return view('tenant.contract', [
            'tenant' => $tenant,
            'active' => $tenant?->contracts->first(fn ($contract) => $contract->isActive()),
            'history' => $tenant?->contracts->reject(fn ($contract) => $contract->isActive()) ?? collect(),
        ]);
    }
}
