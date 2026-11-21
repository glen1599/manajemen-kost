<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tenant = $request->user()->tenant?->load('activeContract.room');

        $nextInvoice = $tenant
            ? Invoice::query()
                ->unpaid()
                ->whereHas('contract', fn ($query) => $query->where('tenant_id', $tenant->id))
                ->with('items')
                ->orderBy('due_date')
                ->first()
            : null;

        return view('tenant.home', [
            'tenant' => $tenant,
            'contract' => $tenant?->activeContract,
            'nextInvoice' => $nextInvoice,
            'announcements' => Announcement::query()->visible()->limit(2)->get(),
            'openComplaints' => $tenant ? $tenant->complaints()->open()->limit(3)->get() : collect(),
        ]);
    }
}
