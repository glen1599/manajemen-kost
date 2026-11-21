<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseRequest;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $expenses) {}

    public function index(Request $request): View
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01')
            : today()->startOfMonth();
        $category = $request->enum('kategori', ExpenseCategory::class);

        $query = Expense::query()
            ->between($month->copy()->startOfMonth(), $month->copy()->endOfMonth())
            ->when($category, fn ($query) => $query->where('category', $category));

        return view('admin.expenses.index', [
            'expenses' => (clone $query)->latest('spent_on')->latest('id')->get(),
            'byCategory' => Expense::query()
                ->between($month->copy()->startOfMonth(), $month->copy()->endOfMonth())
                ->selectRaw('category, sum(amount) as total')
                ->groupBy('category')
                ->pluck('total', 'category'),
            'total' => (int) (clone $query)->sum('amount'),
            'month' => $month,
            'category' => $category,
        ]);
    }

    public function create(): View
    {
        return view('admin.expenses.create', ['expense' => new Expense(['spent_on' => today()])]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $expense = $this->expenses->create($request->expenseData(), $request->user(), $request->file('receipt'));

        return redirect()->route('admin.pengeluaran.index', ['bulan' => $expense->spent_on->format('Y-m')])
            ->with('status', 'Pengeluaran sudah dicatat.');
    }

    public function edit(Expense $expense): View
    {
        return view('admin.expenses.edit', ['expense' => $expense]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->expenses->update($expense, $request->expenseData(), $request->file('receipt'));

        return redirect()->route('admin.pengeluaran.index', ['bulan' => $expense->spent_on->format('Y-m')])
            ->with('status', 'Perubahan pengeluaran sudah disimpan.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $month = $expense->spent_on->format('Y-m');
        $this->expenses->delete($expense);

        return redirect()->route('admin.pengeluaran.index', ['bulan' => $month])->with('status', 'Pengeluaran sudah dihapus.');
    }

    /**
     * Foto nota dari disk privat. Route ini hanya ada di area admin.
     */
    public function receipt(Expense $expense): StreamedResponse
    {
        $disk = Storage::disk(ExpenseService::RECEIPT_DISK);
        abort_unless($expense->hasReceipt() && $disk->exists($expense->receipt_path), 404);

        return $disk->response($expense->receipt_path, null, ['Cache-Control' => 'private, no-store']);
    }
}
