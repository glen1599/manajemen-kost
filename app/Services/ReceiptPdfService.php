<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kuitansi PDF untuk tagihan yang sudah lunas.
 */
class ReceiptPdfService
{
    public function __construct(private SettingService $settings) {}

    public function download(Invoice $invoice): Response
    {
        $invoice->loadMissing(['contract.tenant', 'contract.room', 'items', 'acceptedPayment.verifier']);
        $payment = $invoice->acceptedPayment;

        $pdf = Pdf::loadView('pdf.receipt', [
            'invoice' => $invoice,
            'payment' => $payment,
            'settings' => $this->settings->all(),
        ])->setPaper('a5', 'landscape');

        return $pdf->download('kuitansi-'.($payment?->receipt_number ?? $invoice->number).'.pdf');
    }
}
