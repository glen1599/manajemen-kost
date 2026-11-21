<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ComplaintStatusRequest;
use App\Models\Complaint;
use App\Services\ComplaintService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->enum('status', ComplaintStatus::class);

        $counts = Complaint::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.complaints.index', [
            'complaints' => Complaint::query()
                ->when($status, fn ($query) => $query->where('status', $status), fn ($query) => $query->open())
                ->with(['tenant', 'room'])
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(Complaint $complaint, WhatsAppLinkBuilder $whatsApp): View
    {
        $complaint->load(['tenant', 'room']);

        return view('admin.complaints.show', [
            'complaint' => $complaint,
            'whatsAppUrl' => $whatsApp->link(
                $complaint->tenant->phone,
                "Halo {$complaint->tenant->full_name}, terkait keluhan \"{$complaint->title}\" di {$complaint->room->name}: ",
            ),
        ]);
    }

    public function update(ComplaintStatusRequest $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        $complaints->updateStatus(
            $complaint,
            $request->enum('status', ComplaintStatus::class),
            $request->validated('admin_note'),
        );

        return back()->with('status', 'Status keluhan diperbarui menjadi "'.$complaint->status->label().'".');
    }
}
