<?php

namespace Tests\Feature\Billing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\LateFeeCalculator;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LateFeeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{array<string, string>, string, int}>
     */
    public static function rules(): array
    {
        $daily = ['denda_aktif' => '1', 'denda_tipe' => 'harian', 'denda_nominal' => '10000', 'denda_toleransi' => '3', 'denda_maks' => '50000'];

        return [
            'masih dalam toleransi' => [$daily, '2026-11-08', 0],
            'harian setelah toleransi' => [$daily, '2026-11-10', 20_000],
            'harian dibatasi maksimal' => [$daily, '2026-12-30', 50_000],
            'tetap' => [['denda_tipe' => 'tetap', 'denda_nominal' => '25000'] + $daily, '2026-11-20', 25_000],
            'denda dimatikan' => [['denda_aktif' => '0'] + $daily, '2026-12-30', 0],
        ];
    }

    /**
     * @param  array<string, string>  $settings
     */
    #[DataProvider('rules')]
    public function test_menghitung_denda_sesuai_pengaturan(array $settings, string $on, int $expected): void
    {
        app(SettingService::class)->update($settings);
        $invoice = Invoice::factory()->create(['due_date' => '2026-11-05']);

        $this->assertSame($expected, app(LateFeeCalculator::class)->calculate($invoice, Carbon::parse($on)));
    }

    public function test_tagihan_lewat_jatuh_tempo_ditandai_terlambat_dengan_denda(): void
    {
        app(SettingService::class)->update(['denda_aktif' => '1', 'denda_tipe' => 'tetap', 'denda_nominal' => '25000', 'denda_toleransi' => '0']);
        $invoice = Invoice::factory()->create(['due_date' => '2026-11-05']);
        $waiting = Invoice::factory()->create(['due_date' => '2026-11-05', 'status' => InvoiceStatus::MenungguVerifikasi]);

        $this->assertSame(1, app(InvoiceService::class)->refreshOverdue(Carbon::parse('2026-11-07')));

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Terlambat, $invoice->status);
        $this->assertSame(25_000, $invoice->late_fee);
        $this->assertSame(825_000, $invoice->total);

        // Tagihan yang buktinya sedang diverifikasi tidak dikenai perubahan.
        $this->assertSame(InvoiceStatus::MenungguVerifikasi, $waiting->fresh()->status);
    }
}
