<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContractStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContractRequest;
use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\ContractService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function __construct(private ContractService $contracts) {}

    public function index(Request $request): View
    {
        $request->validate(['status' => ['nullable', Rule::enum(ContractStatus::class)]]);
        $status = $request->enum('status', ContractStatus::class);

        $contracts = Contract::query()
            ->with(['tenant', 'room'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw('case when status = ? then 0 else 1 end', [ContractStatus::Aktif->value])
            ->latest('start_date')
            ->paginate(20)
            ->withQueryString();

        return view('admin.contracts.index', [
            'contracts' => $contracts,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.contracts.create', [
            'tenants' => Tenant::query()->withoutActiveContract()->orderBy('full_name')->get(['id', 'full_name', 'phone']),
            'rooms' => Room::query()->available()->ordered()->get(['id', 'code', 'name', 'monthly_price']),
            'selectedTenant' => $request->integer('penyewa') ?: null,
            'selectedRoom' => $request->integer('kamar') ?: null,
            'maxDueDay' => ContractService::MAX_DUE_DAY,
        ]);
    }

    public function store(ContractRequest $request): RedirectResponse
    {
        $contract = $this->contracts->create(
            Tenant::findOrFail($request->validated('tenant_id')),
            Room::findOrFail($request->validated('room_id')),
            $request->validated(),
        );

        return redirect()->route('admin.kontrak.show', $contract)
            ->with('status', "Kontrak {$contract->number} sudah dibuat. Kamar kini berstatus terisi.");
    }

    public function show(Contract $contract): View
    {
        $contract->load(['tenant', 'room', 'parent', 'renewal']);

        return view('admin.contracts.show', [
            'contract' => $contract,
            'maxDueDay' => ContractService::MAX_DUE_DAY,
        ]);
    }
}
