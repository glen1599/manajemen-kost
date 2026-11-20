<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceItemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvoiceItemRequest;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Komponen tambahan tagihan: listrik, air, biaya lain, atau potongan.
 */
class InvoiceItemController extends Controller
{
    public function __construct(private InvoiceService $invoices) {}

    public function store(InvoiceItemRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->invoices->addItem(
            $invoice,
            $request->enum('type', InvoiceItemType::class),
            $request->validated('description'),
            $request->integer('amount'),
        );

        return back()->with('status', 'Komponen biaya ditambahkan. Total tagihan sudah diperbarui.');
    }

    public function destroy(Invoice $invoice, InvoiceItem $item): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $this->invoices->removeItem($item);

        return back()->with('status', 'Komponen biaya dihapus.');
    }
}
