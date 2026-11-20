<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function bookingForm(Room $room, array $overrides = []): array
    {
        return [
            'room_id' => $room->id,
            'name' => 'Rina Marlina',
            'phone' => '0812-3456-7890',
            'planned_move_in' => today()->addWeek()->toDateString(),
            'duration_months' => 12,
            'agreement' => '1',
            ...$overrides,
        ];
    }

    public function test_calon_penyewa_mengirim_booking_dan_diarahkan_ke_halaman_status(): void
    {
        $room = Room::factory()->create();

        $response = $this->post(route('booking.store'), $this->bookingForm($room));

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Baru, $booking->status);
        $this->assertMatchesRegularExpression('/^BK-\d{4}-0001$/', $booking->code);

        $response->assertRedirectContains('/booking/status/'.$booking->code);
        $this->followRedirects($response)->assertOk()->assertSee($booking->code);

        // Booking baru belum menahan kamar.
        $this->assertSame(RoomStatus::Tersedia, $room->fresh()->status);
    }

    public function test_kamar_yang_terisi_tidak_bisa_dibooking(): void
    {
        $room = Room::factory()->occupied()->create();

        $this->post(route('booking.store'), $this->bookingForm($room))
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_ditolak_tanpa_persetujuan_atau_dengan_tanggal_lampau(): void
    {
        $room = Room::factory()->create();

        $this->post(route('booking.store'), $this->bookingForm($room, [
            'agreement' => null,
            'planned_move_in' => today()->subDay()->toDateString(),
        ]))->assertSessionHasErrors(['agreement', 'planned_move_in']);
    }

    public function test_kolom_jebakan_bot_menolak_pengiriman(): void
    {
        $room = Room::factory()->create();

        $this->post(route('booking.store'), $this->bookingForm($room, ['website' => 'https://spam.test']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_pengiriman_booking_dibatasi_per_ip(): void
    {
        $room = Room::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post(route('booking.store'), $this->bookingForm($room));
        }

        $this->post(route('booking.store'), $this->bookingForm($room))->assertTooManyRequests();
    }

    public function test_halaman_status_tanpa_tanda_tangan_ditolak(): void
    {
        $booking = Booking::factory()->create();

        $this->get(route('booking.status', $booking))->assertForbidden();
        $this->get(URL::signedRoute('booking.status', $booking))->assertOk();
    }

    public function test_cek_status_butuh_kode_dan_nomor_yang_cocok(): void
    {
        $booking = Booking::factory()->create(['phone' => '081234567890']);

        $this->post(route('booking.cek.store'), ['code' => $booking->code, 'phone' => '089999999999'])
            ->assertSessionHasErrors('code');

        $this->post(route('booking.cek.store'), ['code' => strtolower($booking->code), 'phone' => '+62 812-3456-7890'])
            ->assertRedirectContains('/booking/status/'.$booking->code);
    }

    public function test_admin_menerima_booking_dan_kamar_menjadi_dipesan(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.booking.terima', $booking), [
                'dp_amount' => '300.000',
                'dp_deadline' => today()->addDays(3)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Diterima, $booking->status);
        $this->assertSame(300_000, $booking->dp_amount);
        $this->assertTrue($booking->handler->is($admin));
        $this->assertSame(RoomStatus::Dipesan, $booking->room->fresh()->status);
    }

    public function test_booking_kedua_untuk_kamar_yang_sudah_dipesan_tidak_bisa_diterima(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();
        $first = Booking::factory()->for($room)->create();
        $second = Booking::factory()->for($room)->create();

        app(BookingService::class)->accept($first, $admin);

        $this->actingAs($admin)
            ->post(route('admin.booking.terima', $second))
            ->assertSessionHasErrors('booking');

        $this->assertSame(BookingStatus::Baru, $second->fresh()->status);
    }

    public function test_membatalkan_booking_diterima_mengembalikan_kamar_tersedia(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();
        app(BookingService::class)->accept($booking, $admin);

        $this->actingAs($admin)
            ->post(route('admin.booking.batal', $booking), ['reason' => 'DP tidak dibayar.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Batal, $booking->fresh()->status);
        $this->assertSame(RoomStatus::Tersedia, $booking->room->fresh()->status);
    }

    public function test_menolak_booking_wajib_dengan_alasan(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();

        $this->actingAs($admin)->post(route('admin.booking.tolak', $booking), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(BookingStatus::Baru, $booking->fresh()->status);
    }

    public function test_konversi_booking_membuat_penyewa_dan_kontrak(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create(['name' => 'Rina Marlina', 'phone' => '081234567890']);
        $service = app(BookingService::class);
        $service->accept($booking, $admin, 300_000, today()->addDays(3));
        $service->recordDownPayment($booking, 300_000, today());

        $this->actingAs($admin)
            ->post(route('admin.booking.konversi.store', $booking), [
                'start_date' => '2026-12-01',
                'duration_months' => 12,
                'monthly_rent' => '800.000',
                'deposit' => '500.000',
            ])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $contract = $booking->contract;

        $this->assertSame(BookingStatus::Dikonversi, $booking->status);
        $this->assertSame(ContractStatus::Aktif, $contract->status);
        $this->assertSame('Rina Marlina', $contract->tenant->full_name);
        $this->assertSame('081234567890', $contract->tenant->phone);
        $this->assertStringContainsString($booking->code, $contract->notes);
        $this->assertSame(RoomStatus::Terisi, $booking->room->fresh()->status);
    }

    public function test_booking_baru_belum_bisa_dikonversi(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.booking.konversi.store', $booking), [
                'start_date' => '2026-12-01', 'duration_months' => 12, 'monthly_rent' => '800000',
            ])
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('contracts', 0);
    }

    public function test_penyewa_tidak_bisa_mengelola_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(User::factory()->penyewa()->create())
            ->post(route('admin.booking.terima', $booking))
            ->assertForbidden();
    }
}
