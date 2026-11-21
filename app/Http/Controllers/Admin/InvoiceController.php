<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InvoiceGenerator;
use App\Services\InvoiceService;
use App\Services\LateFeeCalculator;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * @var array<string, array{label: string, statuses: list<InvoiceStatus>}>
     */
    private const FILTERS = [
        'aktif' => ['label' => 'Belum lunas', 'statuses' => [InvoiceStatus::BelumBayar, InvoiceStatus::Terlambat, InvoiceStatus::MenungguVerifikasi]],
        'verifikasi' => ['label' => 'Perlu verifikasi', 'statuses' => [InvoiceStatus::MenungguVerifikasi]],
        'terlambat' => ['label' => 'Terlambat', 'statuses' => [InvoiceStatus::Terlambat]],
        'lunas' => ['label' => 'Lunas', 'statuses' => [InvoiceStatus::Lunas]],
        'semua' => ['label' => 'Semua', 'statuses' => []],
    ];

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'aktif';
        $month = $this->parseMonth($request->query('bulan'));
        $statuses = self::FILTERS[$filter]['statuses'];

        $query = Invoice::query()
            ->when($statuses, fn ($query) => $query->whereIn('status', $statuses))
            ->when($month, fn ($query) => $query->whereBetween('period_start', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]));

        $counts = Invoice::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.invoices.index', [
            'invoices' => (clone $query)
                ->with(['contract.tenant', 'contract.room'])
                ->orderByRaw('case status when ? then 0 when ? then 1 when ? then 2 else 3 end', [
                    InvoiceStatus::MenungguVerifikasi->value, InvoiceStatus::Terlambat->value, InvoiceStatus::BelumBayar->value,
                ])
                ->orderBy('due_date')
                ->paginate(25)
                ->withQueryString(),
            'filters' => collect(self::FILTERS)->map(fn (array $item) => [
                'label' => $item['label'],
                'count' => $item['statuses'] ? collect($item['statuses'])->sum(fn (InvoiceStatus $status) => (int) ($counts[$status->value] ?? 0)) : null,
            ]),
            'filter' => $filter,
            'month' => $month,
            'totalShown' => (int) (clone $query)->sum('total'),
            'outstanding' => (int) Invoice::query()->overdue()->sum('total'),
        ]);
    }

    public function show(Invoice $invoice, InvoiceService $invoices, WhatsAppLinkBuilder $whatsApp, LateFeeCalculator $lateFees): View
    {
        $invoice->load(['contract.tenant', 'contract.room', 'items', 'payments.verifier', 'payments.submitter']);

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'pendingPayment' => $invoice->payments->firstWhere('status', PaymentStatus::Menunggu),
            'reminderUrl' => $invoice->isPaid() ? null : $whatsApp->link($invoice->contract->tenant->phone, $invoices->reminderMessage($invoice)),
            'lateFeeRule' => $lateFees->describe(),
        ]);
    }

    /**
     * Menjalankan pembuatan tagihan sekarang juga (sama seperti scheduler malam hari).
     */
    public function generate(InvoiceGenerator $generator, InvoiceService $invoices): RedirectResponse
    {
        $invoices->refreshOverdue();
        $created = $generator->generateDue();

        return back()->with('status', $created > 0
            ? "{$created} tagihan baru dibuat."
            : 'Tidak ada tagihan baru. Semua tagihan yang mendekati jatuh tempo sudah dibuat.');
    }

    private function parseMonth(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
    }
}
