<?php

namespace Tests\Feature\Api;

use App\Enums\InvoiceStatus;
use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContractService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::factory()->penyewa()->create();
        $tenant = Tenant::factory()->for($this->user)->create();
        $contract = app(ContractService::class)->create($tenant, Room::factory()->create(), [
            'start_date' => today()->subMonth(), 'duration_months' => 12, 'monthly_rent' => 800_000,
        ]);
        $this->invoice = Invoice::factory()->for($contract)->create();

        Sanctum::actingAs($this->user, ['penyewa']);
    }

    public function test_daftar_tagihan_hanya_milik_sendiri_dengan_paginasi(): void
    {
        Invoice::factory()->create(); // milik penyewa lain

        $this->getJson('/api/v1/tagihan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomor', $this->invoice->number)
            ->assertJsonPath('data.0.rincian.0.jenis', 'sewa')
            ->assertJsonPath('meta.halaman', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.total_belum_lunas', 800_000);
    }

    public function test_tagihan_penyewa_lain_ditolak(): void
    {
        $other = Invoice::factory()->create();

        $this->getJson("/api/v1/tagihan/{$other->number}")
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_unggah_bukti_transfer_lewat_api(): void
    {
        $this->post("/api/v1/tagihan/{$this->invoice->number}/pembayaran", [
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            'jumlah' => 800_000,
            'tanggal_bayar' => today()->toDateString(),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.ada_bukti', true)
            ->assertJsonMissingPath('data.proof_path');

        $this->assertSame(InvoiceStatus::MenungguVerifikasi, $this->invoice->fresh()->status);
    }

    public function test_bukti_transfer_tidak_valid(): void
    {
        $this->post("/api/v1/tagihan/{$this->invoice->number}/pembayaran", [
            'bukti' => UploadedFile::fake()->create('bukti.exe', 10),
            'jumlah' => 100,
            'tanggal_bayar' => today()->addDay()->toDateString(),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bukti', 'tanggal_bayar']);
    }

    public function test_kuitansi_pdf_tersedia_setelah_lunas(): void
    {
        $this->getJson("/api/v1/tagihan/{$this->invoice->number}/kuitansi")->assertForbidden();

        app(PaymentService::class)->recordCash($this->invoice, User::factory()->admin()->create(), 800_000, today());

        $this->getJson("/api/v1/tagihan/{$this->invoice->number}")
            ->assertJsonPath('data.status', 'lunas')
            ->assertJsonPath('data.kuitansi_url', route('api.v1.tagihan.kuitansi', $this->invoice));

        $this->get("/api/v1/tagihan/{$this->invoice->number}/kuitansi")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->getJson('/api/v1/pembayaran')->assertOk()->assertJsonPath('data.0.metode', 'tunai');
    }

    public function test_mengajukan_dan_melihat_keluhan(): void
    {
        $this->post('/api/v1/keluhan', [
            'judul' => 'Kran kamar mandi bocor',
            'penjelasan' => 'Menetes sejak kemarin.',
            'foto' => UploadedFile::fake()->image('kran.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.ada_foto', true);

        $complaint = Complaint::sole();
        $this->getJson('/api/v1/keluhan')->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/keluhan/{$complaint->id}")->assertOk()->assertJsonPath('data.judul', 'Kran kamar mandi bocor');

        $others = Complaint::factory()->create();
        $this->getJson("/api/v1/keluhan/{$others->id}")->assertForbidden();
    }

    public function test_pengumuman_hanya_yang_terbit(): void
    {
        Announcement::factory()->create(['title' => 'Kerja bakti']);
        Announcement::factory()->draft()->create();

        $this->getJson('/api/v1/pengumuman')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.judul', 'Kerja bakti');
    }

    public function test_token_admin_tidak_bisa_memakai_endpoint_penyewa(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create(), ['admin']);

        $this->getJson('/api/v1/tagihan')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
    }

    public function test_me_menyertakan_kontrak_aktif_penyewa(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.peran', 'penyewa')
            ->assertJsonPath('data.kontrak_aktif.sewa_per_bulan', 800_000);

        $this->assertInstanceOf(Contract::class, $this->user->tenant->activeContract);
    }
}
