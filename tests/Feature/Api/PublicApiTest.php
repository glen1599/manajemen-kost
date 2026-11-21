<?php

namespace Tests\Feature\Api;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_kamar_dengan_status_ketersediaan(): void
    {
        Room::factory()->create(['code' => 'K01', 'monthly_price' => 800_000]);
        Room::factory()->occupied()->create(['code' => 'K02']);

        $this->getJson('/api/v1/kamar')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.kode', 'K01')
            ->assertJsonPath('data.0.harga_per_bulan', 800_000)
            ->assertJsonPath('data.0.status', 'tersedia')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.tersedia', 1);

        $this->getJson('/api/v1/kamar?status=tersedia')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/kamar?status=ngawur')->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_detail_kamar_dan_404_bila_kode_tidak_ada(): void
    {
        Room::factory()->create(['code' => 'K03']);

        $this->getJson('/api/v1/kamar/K03')->assertOk()->assertJsonPath('data.kode', 'K03');
        $this->getJson('/api/v1/kamar/K99')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);
    }

    public function test_booking_lewat_api(): void
    {
        Room::factory()->create(['code' => 'K03']);

        $this->postJson('/api/v1/booking', [
            'kode_kamar' => 'k03',
            'nama' => 'Rina Marlina',
            'nomor_hp' => '081234567890',
            'rencana_masuk' => today()->addWeek()->toDateString(),
            'durasi_bulan' => 6,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'baru')
            ->assertJsonPath('data.kamar.kode', 'K03');

        $this->assertSame(BookingStatus::Baru, Booking::sole()->status);
    }

    public function test_validasi_booking_dengan_pesan_indonesia(): void
    {
        $this->postJson('/api/v1/booking', ['kode_kamar' => 'K99', 'durasi_bulan' => 2])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.kode_kamar.0', 'Kode kamar tidak ditemukan.')
            ->assertJsonValidationErrors(['nama', 'nomor_hp', 'rencana_masuk', 'durasi_bulan']);
    }

    public function test_cek_status_booking_butuh_nomor_yang_cocok(): void
    {
        $booking = Booking::factory()->create(['phone' => '081234567890']);

        $this->getJson("/api/v1/booking/{$booking->code}?nomor_hp=089999999999")->assertNotFound();
        $this->getJson("/api/v1/booking/{$booking->code}?nomor_hp=6281234567890")
            ->assertOk()
            ->assertJsonPath('data.kode', $booking->code);
    }
}
