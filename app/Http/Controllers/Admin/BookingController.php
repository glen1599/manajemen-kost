<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcceptBookingRequest;
use App\Http\Requests\Admin\CloseBookingRequest;
use App\Http\Requests\Admin\ConvertBookingRequest;
use App\Http\Requests\Admin\DownPaymentRequest;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\ContractService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Tab penyaring di halaman daftar booking.
     *
     * @var array<string, array{label: string, statuses: list<BookingStatus>}>
     */
    private const FILTERS = [
        'baru' => ['label' => 'Baru', 'statuses' => [BookingStatus::Baru]],
        'diterima' => ['label' => 'Diterima', 'statuses' => [BookingStatus::Diterima]],
        'selesai' => ['label' => 'Jadi kontrak', 'statuses' => [BookingStatus::Dikonversi]],
        'ditutup' => ['label' => 'Ditolak/batal', 'statuses' => [BookingStatus::Ditolak, BookingStatus::Batal]],
    ];

    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'baru';

        $counts = Booking::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.bookings.index', [
            'bookings' => Booking::query()
                ->withStatus(...self::FILTERS[$filter]['statuses'])
                ->with('room')
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => collect(self::FILTERS)->map(fn (array $item) => [
                'label' => $item['label'],
                'count' => collect($item['statuses'])->sum(fn (BookingStatus $status) => (int) ($counts[$status->value] ?? 0)),
            ]),
            'filter' => $filter,
        ]);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['room', 'contract.tenant', 'handler']);

        return view('admin.bookings.show', ['booking' => $booking]);
    }

    public function accept(AcceptBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->bookings->accept(
            $booking,
            $request->user(),
            $request->validated('dp_amount'),
            $request->date('dp_deadline'),
            $request->validated('admin_note'),
        );

        return back()->with('status', "Booking diterima. {$booking->room->name} kini berstatus dipesan.");
    }

    public function downPayment(DownPaymentRequest $request, Booking $booking): RedirectResponse
    {
        $this->bookings->recordDownPayment($booking, $request->integer('dp_amount'), $request->date('dp_paid_at'));

        return back()->with('status', 'Pembayaran DP sudah dicatat.');
    }

    public function reject(CloseBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->bookings->reject($booking, $request->user(), $request->validated('reason'));

        return back()->with('status', 'Booking ditolak.');
    }

    public function cancel(CloseBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->bookings->cancel($booking, $request->user(), $request->validated('reason'));

        return back()->with('status', "Booking dibatalkan. {$booking->room->name} kembali tersedia.");
    }

    public function convertForm(Booking $booking): View|RedirectResponse
    {
        if ($booking->status !== BookingStatus::Diterima) {
            return redirect()->route('admin.booking.show', $booking)->with('error', 'Hanya booking yang sudah diterima yang bisa dijadikan kontrak.');
        }

        $booking->load('room');
        $start = $booking->planned_move_in->isPast() ? today() : $booking->planned_move_in;

        return view('admin.bookings.convert', [
            'booking' => $booking,
            'defaults' => [
                'start_date' => $start->toDateString(),
                'duration_months' => $booking->duration_months,
                'monthly_rent' => $booking->room->monthly_price,
                'due_day' => min($start->day, ContractService::MAX_DUE_DAY),
            ],
            'maxDueDay' => ContractService::MAX_DUE_DAY,
        ]);
    }

    public function convert(ConvertBookingRequest $request, Booking $booking): RedirectResponse
    {
        $contract = $this->bookings->convert($booking, $request->validated());

        return redirect()->route('admin.kontrak.show', $contract)
            ->with('status', "{$booking->name} kini tercatat sebagai penyewa {$booking->room->name}. Lengkapi data identitasnya di halaman penyewa.");
    }
}
