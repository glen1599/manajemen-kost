<?php

namespace Tests\Feature\Admin;

use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContractService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_membuat_kontrak_mengisi_kamar_dan_menghitung_tanggal(): void
    {
        $tenant = Tenant::factory()->create();
        $room = Room::factory()->create(['monthly_price' => 800_000]);

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.store'), [
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'start_date' => '2026-01-31',
                'duration_months' => 1,
                'monthly_rent' => '800.000',
                'deposit' => '500.000',
            ])
            ->assertSessionHasNoErrors();

        $contract = Contract::sole();

        // 1 bulan dari 31 Januari berakhir 27 Februari (Februari tidak punya tanggal 31).
        $this->assertSame('2026-02-27', $contract->end_date->toDateString());
        $this->assertSame(28, $contract->due_day);
        $this->assertSame(500_000, $contract->deposit);
        $this->assertSame(RoomStatus::Terisi, $room->fresh()->status);
    }

    public function test_kamar_yang_masih_terisi_tidak_bisa_dikontrak_lagi(): void
    {
        $existing = $this->createContract();

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.store'), [
                'tenant_id' => Tenant::factory()->create()->id,
                'room_id' => $existing->room_id,
                'start_date' => '2026-11-01',
                'duration_months' => 12,
                'monthly_rent' => '800000',
            ])
            ->assertSessionHasErrors('room_id');

        $this->assertSame(1, Contract::count());
    }

    public function test_penyewa_dengan_kontrak_aktif_tidak_bisa_menyewa_kamar_kedua(): void
    {
        $existing = $this->createContract();

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.store'), [
                'tenant_id' => $existing->tenant_id,
                'room_id' => Room::factory()->create()->id,
                'start_date' => '2026-11-01',
                'duration_months' => 12,
                'monthly_rent' => '800000',
            ])
            ->assertSessionHasErrors('tenant_id');
    }

    public function test_perpanjangan_membuat_kontrak_baru_setelah_kontrak_lama(): void
    {
        $contract = $this->createContract(start: '2026-01-10', months: 6);

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.perpanjang', $contract), [
                'duration_months' => 12,
                'monthly_rent' => '850.000',
            ])
            ->assertSessionHasNoErrors();

        $renewal = $contract->fresh()->renewal;

        $this->assertSame(ContractStatus::Diperpanjang, $contract->fresh()->status);
        $this->assertSame(ContractStatus::Aktif, $renewal->status);
        $this->assertSame('2026-07-10', $renewal->start_date->toDateString());
        $this->assertSame('2027-07-09', $renewal->end_date->toDateString());
        $this->assertSame(850_000, $renewal->monthly_rent);
        $this->assertSame(RoomStatus::Terisi, $contract->room->fresh()->status);
    }

    public function test_mengakhiri_kontrak_membuat_kamar_tersedia_kembali(): void
    {
        $contract = $this->createContract(start: '2026-01-10');

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.akhiri', $contract), ['ended_at' => '2026-11-15'])
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame(ContractStatus::Selesai, $contract->status);
        $this->assertSame('2026-11-15', $contract->ended_at->toDateString());
        $this->assertSame(RoomStatus::Tersedia, $contract->room->fresh()->status);
    }

    public function test_tanggal_keluar_tidak_boleh_sebelum_kontrak_mulai(): void
    {
        $contract = $this->createContract(start: '2026-06-01');

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.akhiri', $contract), ['ended_at' => '2026-05-01'])
            ->assertSessionHasErrors('ended_at');

        $this->assertTrue($contract->fresh()->isActive());
    }

    public function test_kontrak_yang_sudah_selesai_tidak_bisa_diperpanjang(): void
    {
        $contract = $this->createContract();
        app(ContractService::class)->end($contract, today());

        $this->actingAs($this->admin)
            ->post(route('admin.kontrak.perpanjang', $contract), ['duration_months' => 6, 'monthly_rent' => '800000'])
            ->assertSessionHasErrors('contract');

        $this->assertNull($contract->fresh()->renewal);
    }

    public function test_nomor_kontrak_berurutan(): void
    {
        $first = $this->createContract();
        $second = $this->createContract();

        $prefix = 'KTR-'.now()->format('Ym').'-';
        $this->assertSame($prefix.'0001', $first->number);
        $this->assertSame($prefix.'0002', $second->number);
    }

    private function createContract(string $start = '2026-01-10', int $months = 12): Contract
    {
        return app(ContractService::class)->create(
            Tenant::factory()->create(),
            Room::factory()->create(),
            ['start_date' => $start, 'duration_months' => $months, 'monthly_rent' => 800_000],
        );
    }
}
