<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBookingRequest;
use App\Http\Resources\Api\V1\BookingResource;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Booking dari aplikasi (publik, dibatasi rate limit).
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->bookings->submit($request->bookingData());

        return ApiResponse::success(
            new BookingResource($booking->load('room')),
            'Booking terkirim. Simpan kode booking untuk mengecek status.',
            201,
        );
    }

    /**
     * Cek status: kode booking harus disertai nomor WhatsApp yang sama dengan saat booking.
     */
    public function show(Request $request, string $code): JsonResponse
    {
        $request->validate(['nomor_hp' => ['required', 'string', 'max:20']], [], ['nomor_hp' => 'nomor WhatsApp']);

        $booking = $this->bookings->findForApplicant($code, $request->query('nomor_hp'));

        if (! $booking) {
            return ApiResponse::error('Kode booking dan nomor WhatsApp tidak cocok.', 404);
        }

        return ApiResponse::success(new BookingResource($booking->load('room')), 'Status booking berhasil diambil.');
    }
}
