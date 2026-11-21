<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Room;
use App\Services\FinancialReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(FinancialReportService $reports): View
    {
        $rooms = Room::query()->ordered()->with('activeContract.tenant')->get();
        $occupied = $rooms->where('status', RoomStatus::Terisi)->count();
        $monthStart = today()->startOfMonth();

        // Tagihan yang perlu ditindaklanjuti: bukti menunggu verifikasi, terlambat, atau jatuh tempo 7 hari ke depan.
        $actionInvoices = Invoice::query()
            ->unpaid()
            ->where(fn ($query) => $query
                ->where('status', InvoiceStatus::MenungguVerifikasi)
                ->orWhereDate('due_date', '<=', today()->addDays(7)))
            ->with(['contract.tenant', 'contract.room'])
            ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', [InvoiceStatus::MenungguVerifikasi->value, InvoiceStatus::Terlambat->value])
            ->orderBy('due_date')
            ->get();

        return view('admin.dashboard', [
            'rooms' => $rooms,
            'occupied' => $occupied,
            'available' => $rooms->where('status', RoomStatus::Tersedia)->count(),
            'booked' => $rooms->where('status', RoomStatus::Dipesan)->count(),
            'occupancy' => $rooms->isEmpty() ? 0 : (int) round($occupied / $rooms->count() * 100),
            'incomeThisMonth' => $reports->totalIncome($monthStart, today()->endOfMonth()),
            'expensesThisMonth' => $reports->totalExpenses($monthStart, today()->endOfMonth()),
            'arrearsTotal' => (int) Invoice::query()->overdue()->sum('total'),
            'arrearsCount' => Invoice::query()->overdue()->count(),
            'newBookings' => Booking::query()->where('status', BookingStatus::Baru)->count(),
            'openComplaints' => Complaint::query()->open()->count(),
            'actionInvoices' => $actionInvoices,
            'endingSoon' => Contract::query()
                ->active()
                ->where('end_date', '<=', today()->addDays(30))
                ->with(['tenant', 'room'])
                ->orderBy('end_date')
                ->get(),
            'series' => $reports->monthlySeries($monthStart->copy()->subMonths(5), 6),
        ]);
    }
}
