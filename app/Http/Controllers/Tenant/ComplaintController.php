<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComplaintRequest;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;

        return view('tenant.complaints.index', [
            'complaints' => $tenant ? $tenant->complaints()->with('room')->get() : collect(),
            'canCreate' => $request->user()->can('create', Complaint::class),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Complaint::class);

        return view('tenant.complaints.create');
    }

    public function store(ComplaintRequest $request, ComplaintService $complaints): RedirectResponse
    {
        $complaint = $complaints->submit(
            $request->user()->tenant,
            $request->validated('title'),
            $request->validated('description'),
            $request->file('photo'),
        );

        return redirect()->route('penyewa.keluhan.show', $complaint)
            ->with('status', 'Keluhan terkirim. Pemilik kost akan menindaklanjuti dan statusnya bisa dipantau di sini.');
    }

    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        return view('tenant.complaints.show', ['complaint' => $complaint->load('room')]);
    }
}
