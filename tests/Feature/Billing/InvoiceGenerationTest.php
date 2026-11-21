<?php

namespace Tests\Feature\Billing;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BookingService;
use App\Services\ContractService;
use App\Services\InvoiceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvoiceGenerationTest extends TestCase
{
    use RefreshDatabase;

    private function contract(string $start, int $months = 12, int $rent = 800_000): Contract
    {
        return app(ContractService::class)->create(
            Tenant::factory()->create(),
            Room::factory()->create(),
            ['start_date' => $start, 'duration_months' => $months, 'monthly_rent' => $rent],
        );
    }

    public function test_tagihan_dibuat_seminggu_sebelum_jatuh_tempo(): void
    {
        $contract = $this->contract('2026-10-10');
        $generator = app(InvoiceGenerator::class);

        // 2 Des: tagihan Okt & Nov sudah lewat, Des (jatuh tempo 10 Des) masuk jendela 7 hari.
        $this->assertSame(3, $generator->generateDue(Carbon::parse('2026-12-03')));

        $latest = $contract->invoices()->reorder('period_start', 'desc')->first();
        $this->assertSame('2026-12-10', $latest->due_date->toDateString());
        $this->assertSame('2027-01-09', $latest->period_end->toDateString());
        $this->assertSame(800_000, $latest->total);
        $this->assertSame(InvoiceItemType::Sewa, $latest->items->sole()->type);
    }

    public function test_generator_aman_dijalankan_berulang(): void
    {
        $this->contract('2026-10-10');
        $generator = app(InvoiceGenerator::class);

        $generator->generateDue(Carbon::parse('2026-12-03'));
        $this->assertSame(0, $generator->generateDue(Carbon::parse('2026-12-03')));
        $this->assertSame(3, Invoice::count());
    }

    public function test_tidak_ada_tagihan_melewati_masa_kontrak(): void
    {
        $contract = $this->contract('2026-01-15', months: 3);

        app(InvoiceGenerator::class)->generateDue(Carbon::parse('2027-06-01'));

        $this->assertSame(3, $contract->invoices()->count());
        $this->assertSame('2026-04-14', $contract->invoices()->reorder('period_start', 'desc')->first()->period_end->toDateString());
    }

    public function test_jatuh_tempo_menyesuaikan_akhir_bulan(): void
    {
        $contract = $this->contract('2026-01-31', months: 2);
        $contract->update(['due_day' => 28]);

        $periods = app(InvoiceGenerator::class)->periods($contract->fresh());

        // Tagihan pertama tidak boleh jatuh tempo sebelum kontrak dimulai.
        $this->assertSame('2026-01-31', $periods[0]['due_date']->toDateString());
        $this->assertSame('2026-02-28', $periods[1]['due_date']->toDateString());
    }

    public function test_kontrak_yang_sudah_selesai_tidak_ditagih_lagi(): void
    {
        $contract = $this->contract('2026-10-10');
        app(ContractService::class)->end($contract, '2026-11-01');

        $this->assertSame(0, app(InvoiceGenerator::class)->generateDue(Carbon::parse('2026-12-03')));
    }

    public function test_dp_booking_memotong_tagihan_pertama(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();
        $bookings = app(BookingService::class);
        $bookings->accept($booking, $admin, 300_000, today()->addDay());
        $bookings->recordDownPayment($booking, 300_000, today());
        $contract = $bookings->convert($booking, ['start_date' => '2026-12-01', 'duration_months' => 6, 'monthly_rent' => 800_000]);

        app(InvoiceGenerator::class)->generateDue(Carbon::parse('2026-12-01'));

        $first = $contract->invoices()->first();
        $this->assertSame(500_000, $first->total);
        $this->assertSame(-300_000, $first->items->firstWhere('type', InvoiceItemType::Potongan)->amount);
    }

    public function test_perintah_artisan_membuat_tagihan(): void
    {
        $this->contract('2026-10-10');

        $this->artisan('tagihan:buat', ['--tanggal' => '2026-10-10'])
            ->expectsOutputToContain('1 tagihan baru dibuat')
            ->assertSuccessful();
    }

    public function test_admin_menambah_komponen_listrik_dan_total_berubah(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = Invoice::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.tagihan.komponen.store', $invoice), [
                'type' => 'listrik',
                'description' => 'Listrik November',
                'amount' => '135.000',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(935_000, $invoice->fresh()->total);
    }

    public function test_tagihan_lunas_tidak_bisa_diubah(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = Invoice::factory()->create(['status' => InvoiceStatus::Lunas]);

        $this->actingAs($admin)
            ->post(route('admin.tagihan.komponen.store', $invoice), ['type' => 'air', 'description' => 'Air', 'amount' => '20000'])
            ->assertForbidden();
    }
}
