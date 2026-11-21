<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PaymentProofRequest;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\ReceiptPdfService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tagihan dan pembayaran milik penyewa yang sedang login.
 */
class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::enum(InvoiceStatus::class)]]);

        $invoices = $this->ownInvoices($request)
            ->when($request->enum('status', InvoiceStatus::class), fn (Builder $query, InvoiceStatus $status) => $query->where('status', $status))
            ->with(['contract.room', 'items'])
            ->orderByDesc('period_start')
            ->paginate(12);

        return ApiResponse::success(InvoiceResource::collection($invoices), 'Daftar tagihan berhasil diambil.', meta: [
            'total_belum_lunas' => (int) $this->ownInvoices($request)->unpaid()->sum('total'),
        ]);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        Gate::authorize('view', $invoice);

        return ApiResponse::success(
            new InvoiceResource($invoice->load(['contract.room', 'items', 'payments'])),
            'Detail tagihan berhasil diambil.',
        );
    }

    public function pay(PaymentProofRequest $request, Invoice $invoice, PaymentService $payments): JsonResponse
    {
        $payment = $payments->submitProof(
            $invoice,
            $request->user(),
            $request->file('bukti'),
            $request->integer('jumlah'),
            $request->date('tanggal_bayar'),
            $request->validated('catatan'),
        );

        return ApiResponse::success(
            new PaymentResource($payment->load('invoice')),
            'Bukti transfer terkirim dan menunggu verifikasi pemilik.',
            201,
        );
    }

    public function receipt(Invoice $invoice, ReceiptPdfService $receipts): Response
    {
        Gate::authorize('downloadReceipt', $invoice);

        return $receipts->download($invoice);
    }

    public function payments(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant?->id;

        $payments = Payment::query()
            ->whereHas('invoice.contract', fn (Builder $query) => $query->where('tenant_id', $tenantId))
            ->with('invoice')
            ->latest()
            ->paginate(20);

        return ApiResponse::success(PaymentResource::collection($payments), 'Riwayat pembayaran berhasil diambil.');
    }

    /**
     * @return Builder<Invoice>
     */
    private function ownInvoices(Request $request): Builder
    {
        $tenantId = $request->user()->tenant?->id;

        return Invoice::query()->whereHas('contract', fn (Builder $query) => $query->where('tenant_id', $tenantId));
    }
}
