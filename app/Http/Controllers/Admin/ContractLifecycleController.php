<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EndContractRequest;
use App\Http\Requests\Admin\ExtendContractRequest;
use App\Models\Contract;
use App\Services\ContractService;
use Illuminate\Http\RedirectResponse;

/**
 * Perpanjang dan akhiri kontrak.
 */
class ContractLifecycleController extends Controller
{
    public function __construct(private ContractService $contracts) {}

    public function extend(ExtendContractRequest $request, Contract $contract): RedirectResponse
    {
        $renewal = $this->contracts->extend(
            $contract,
            $request->integer('duration_months'),
            $request->integer('monthly_rent'),
            $request->validated('notes'),
        );

        return redirect()->route('admin.kontrak.show', $renewal)
            ->with('status', "Kontrak diperpanjang sampai {$renewal->end_date->translatedFormat('j F Y')}.");
    }

    public function end(EndContractRequest $request, Contract $contract): RedirectResponse
    {
        $this->contracts->end($contract, $request->validated('ended_at'), $request->validated('notes'));

        return redirect()->route('admin.kontrak.show', $contract)
            ->with('status', 'Kontrak sudah diakhiri. Kamar kembali tersedia.');
    }
}
