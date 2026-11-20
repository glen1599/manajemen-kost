<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function create(Request $request): View
    {
        $rooms = Room::query()->available()->ordered()->get(['id', 'code', 'name', 'size', 'monthly_price']);
        $selected = $rooms->firstWhere('code', strtoupper((string) $request->query('kamar')));

        return view('public.booking.create', [
            'rooms' => $rooms,
            'selectedRoom' => $selected,
            'durations' => StoreBookingRequest::DURATIONS,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $booking = $this->bookings->submit($request->bookingData());

        return redirect()->to($this->statusUrl($booking));
    }

    /**
     * Halaman status booking. Dilindungi tanda tangan URL agar kode booking
     * tidak bisa ditebak untuk melihat data orang lain.
     */
    public function status(Booking $booking, WhatsAppLinkBuilder $whatsApp): View
    {
        $booking->load('room');

        return view('public.booking.status', [
            'booking' => $booking,
            'whatsAppUrl' => $whatsApp->toOwner("Halo, saya {$booking->name}. Saya sudah booking {$booking->room->name} dengan kode {$booking->code}."),
        ]);
    }

    public function checkForm(): View
    {
        return view('public.booking.check');
    }

    public function check(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
        ], [], ['code' => 'kode booking', 'phone' => 'nomor WhatsApp']);

        $booking = $this->bookings->findForApplicant($data['code'], $data['phone']);

        if (! $booking) {
            return back()->withInput()->withErrors([
                'code' => 'Kode booking dan nomor WhatsApp tidak cocok. Periksa kembali keduanya.',
            ]);
        }

        return redirect()->to($this->statusUrl($booking));
    }

    private function statusUrl(Booking $booking): string
    {
        return URL::temporarySignedRoute('booking.status', now()->addDays(30), ['booking' => $booking]);
    }
}
