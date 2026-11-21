<?php

namespace Tests\Feature\Finance;

use App\Models\Booking;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use App\Services\FinancialReportService;
use App\Services\PaymentService;
use App\Support\ReportPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-21 10:00'));
        $this->admin = User::factory()->admin()->create();
    }

    public function test_laba_bersih_dari_pembayaran_dp_dan_pengeluaran_bulan_itu(): void
    {
        $paid = Invoice::factory()->create(['due_date' => '2026-11-05']);
        app(PaymentService::class)->recordCash($paid, $this->admin, 800_000, Carbon::parse('2026-11-04'));

        // Pembayaran bulan lain tidak ikut dihitung.
        $october = Invoice::factory()->create(['due_date' => '2026-10-05']);
        app(PaymentService::class)->recordCash($october, $this->admin, 800_000, Carbon::parse('2026-10-03'));

        $booking = Booking::factory()->create();
        app(BookingService::class)->accept($booking, $this->admin, 300_000, today()->addDay());
        app(BookingService::class)->recordDownPayment($booking, 300_000, Carbon::parse('2026-11-10'));

        Expense::factory()->create(['amount' => 250_000, 'spent_on' => '2026-11-12', 'category' => 'listrik']);
        Expense::factory()->create(['amount' => 99_000, 'spent_on' => '2026-10-31']);

        $report = app(FinancialReportService::class)->build(ReportPeriod::month(2026, 11));

        $this->assertSame(1_100_000, $report['income']);
        $this->assertSame(250_000, $report['expenses']);
        $this->assertSame(850_000, $report['net']);
        $this->assertCount(2, $report['incomeRows']);
        $this->assertSame(250_000, $report['expensesByCategory']['listrik']);
        $this->assertSame(0, $report['expensesByCategory']['air']);
    }

    public function test_okupansi_menghitung_kamar_dengan_kontrak_di_bulan_itu(): void
    {
        $rooms = Room::factory()->count(4)->create();
        Contract::factory()->for($rooms[0])->create(['start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        Contract::factory()->for($rooms[1])->finished()->create(['start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'ended_at' => '2026-11-05']);
        Contract::factory()->for($rooms[2])->create(['start_date' => '2026-11-20', 'end_date' => '2027-11-19']);

        $service = app(FinancialReportService::class);

        $this->assertSame(50, $service->occupancyRate(Carbon::parse('2026-10-01')));  // kamar 1 dan 2
        $this->assertSame(75, $service->occupancyRate(Carbon::parse('2026-11-01')));  // kamar 1, 2 (keluar 5 Nov), dan 3 (masuk 20 Nov)
        $this->assertNull($service->occupancyRate(Carbon::parse('2027-01-01')));       // bulan depan belum ada data
    }

    public function test_tunggakan_hanya_tagihan_lewat_jatuh_tempo_yang_belum_dibayar(): void
    {
        Invoice::factory()->overdue(10)->create(['total' => 900_000]);
        Invoice::factory()->create(['due_date' => today()->addDays(3)]);
        Invoice::factory()->overdue(5)->create(['status' => 'menunggu_verifikasi']);

        $arrears = app(FinancialReportService::class)->arrears();

        $this->assertCount(1, $arrears);
        $this->assertSame(900_000, $arrears->sum('total'));
    }

    public function test_halaman_laporan_bulanan_dan_tahunan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['periode' => 'bulanan', 'bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('data-chart', false);

        $this->get(route('admin.laporan.index', ['periode' => 'tahunan', 'tahun' => '2026']))
            ->assertOk()
            ->assertSee('Tahun 2026');
    }

    public function test_ekspor_pdf_dan_excel(): void
    {
        Expense::factory()->create(['spent_on' => '2026-11-12']);

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.pdf', ['periode' => 'bulanan', 'bulan' => '2026-11']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('laporan-keuangan-2026-11.pdf');

        $this->get(route('admin.laporan.excel', ['periode' => 'tahunan', 'tahun' => '2026']))
            ->assertOk()
            ->assertDownload('laporan-keuangan-2026.xlsx');
    }

    public function test_penyewa_tidak_bisa_membuka_laporan(): void
    {
        $this->actingAs(User::factory()->penyewa()->create())
            ->get(route('admin.laporan.index'))
            ->assertForbidden();
    }

    public function test_dashboard_menampilkan_ringkasan(): void
    {
        Room::factory()->count(2)->create();
        Invoice::factory()->overdue(4)->create(['total' => 750_000]);
        Booking::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rp750.000')
            ->assertSee('Booking baru');
    }
}
