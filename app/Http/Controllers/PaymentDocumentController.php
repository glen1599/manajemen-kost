<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\ReceiptPdfService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Berkas pembayaran untuk admin dan penyewa: bukti transfer (privat) dan kuitansi PDF.
 * Hak akses diputuskan oleh InvoicePolicy dan PaymentPolicy.
 */
class PaymentDocumentController extends Controller
{
    public function proof(Payment $payment): StreamedResponse
    {
        Gate::authorize('viewProof', $payment);

        $disk = Storage::disk(PaymentService::PROOF_DISK);
        abort_unless($disk->exists($payment->proof_path), 404);

        return $disk->response($payment->proof_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function receipt(Invoice $invoice, ReceiptPdfService $receipts): Response
    {
        Gate::authorize('downloadReceipt', $invoice);

        return $receipts->download($invoice);
    }
}
