<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadPaymentProofRequest;
use App\Models\Invoice;
use App\Services\LateFeeCalculator;
use App\Services\PaymentService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;

        $invoices = $tenant
            ? Invoice::query()
                ->whereHas('contract', fn ($query) => $query->where('tenant_id', $tenant->id))
                ->with('contract.room')
                ->orderByDesc('period_start')
                ->get()
            : collect();

        return view('tenant.invoices.index', [
            'unpaid' => $invoices->reject->isPaid()->sortBy('due_date')->values(),
            'paid' => $invoices->filter->isPaid()->values(),
            'hasTenant' => $tenant !== null,
        ]);
    }

    public function show(Invoice $invoice, SettingService $settings, LateFeeCalculator $lateFees): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['contract.room', 'items', 'payments']);

        return view('tenant.invoices.show', [
            'invoice' => $invoice,
            'bank' => [
                'nama' => $settings->get('bank_nama'),
                'nomor' => $settings->get('bank_nomor'),
                'atas_nama' => $settings->get('bank_atas_nama'),
            ],
            'lateFeeRule' => $lateFees->describe(),
        ]);
    }

    public function pay(UploadPaymentProofRequest $request, Invoice $invoice, PaymentService $payments): RedirectResponse
    {
        $payments->submitProof(
            $invoice,
            $request->user(),
            $request->file('proof'),
            $request->integer('amount'),
            $request->date('paid_on'),
            $request->validated('note'),
        );

        return redirect()->route('penyewa.tagihan.show', $invoice)
            ->with('status', 'Bukti transfer terkirim. Pemilik kost akan memverifikasinya, biasanya dalam 1×24 jam.');
    }
}
