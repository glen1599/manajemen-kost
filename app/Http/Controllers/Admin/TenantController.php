<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContractStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TenantRequest;
use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantController extends Controller
{
    public function __construct(private TenantService $tenants) {}

    public function index(Request $request): View
    {
        $filter = $request->query('status', 'aktif');

        $tenants = Tenant::query()
            ->search($request->query('cari'))
            ->when($filter === 'aktif', fn ($query) => $query->whereHas('activeContract'))
            ->when($filter === 'tidak-aktif', fn ($query) => $query->withoutActiveContract())
            ->with(['activeContract.room', 'user'])
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.tenants.index', [
            'tenants' => $tenants,
            'filter' => $filter,
            'search' => $request->query('cari'),
        ]);
    }

    public function create(): View
    {
        return view('admin.tenants.create', ['tenant' => new Tenant]);
    }

    public function store(TenantRequest $request): RedirectResponse
    {
        $tenant = $this->tenants->create($request->tenantData(), $request->file('ktp'));

        return redirect()->route('admin.penyewa.show', $tenant)
            ->with('status', "Data {$tenant->full_name} sudah disimpan.");
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load(['user', 'contracts.room']);

        return view('admin.tenants.show', [
            'tenant' => $tenant,
            'activeContract' => $tenant->contracts->firstWhere('status', ContractStatus::Aktif),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        return view('admin.tenants.edit', ['tenant' => $tenant]);
    }

    public function update(TenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->tenants->update($tenant, $request->tenantData(), $request->file('ktp'));

        return redirect()->route('admin.penyewa.show', $tenant)->with('status', 'Perubahan data penyewa sudah disimpan.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $decision = Gate::inspect('delete', $tenant);

        if ($decision->denied()) {
            return back()->with('error', $decision->message());
        }

        $this->tenants->delete($tenant);

        return redirect()->route('admin.penyewa.index')->with('status', "Data {$tenant->full_name} sudah dihapus.");
    }

    /**
     * Menampilkan scan KTP dari disk privat. Tidak ada URL publik untuk berkas ini.
     */
    public function ktp(Tenant $tenant): StreamedResponse
    {
        Gate::authorize('viewKtp', $tenant);

        $disk = Storage::disk(TenantService::KTP_DISK);
        abort_unless($disk->exists($tenant->ktp_path), 404);

        return $disk->response($tenant->ktp_path, 'ktp-'.$tenant->id.'.'.pathinfo($tenant->ktp_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
