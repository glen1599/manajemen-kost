<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CashPaymentRequest;
use App\Http\Requests\Admin\CloseBookingRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function verify(Invoice $invoice, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        $this->payments->verify($payment, request()->user());

        return back()->with('status', "Pembayaran diterima. Tagihan lunas dan kuitansi {$payment->receipt_number} sudah terbit.");
    }

    public function reject(CloseBookingRequest $request, Invoice $invoice, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        $this->payments->reject($payment, $request->user(), $request->validated('reason'));

        return back()->with('status', 'Bukti bayar ditolak. Penyewa bisa mengunggah ulang.');
    }

    public function storeCash(CashPaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $payment = $this->payments->recordCash(
            $invoice,
            $request->user(),
            $request->integer('amount'),
            $request->date('paid_on'),
            $request->validated('note'),
        );

        return back()->with('status', "Pembayaran tunai dicatat. Kuitansi {$payment->receipt_number} sudah terbit.");
    }
}
