<?php

namespace Tests\Feature\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $tenantUser;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->tenantUser = User::factory()->penyewa()->create();
        $tenant = Tenant::factory()->for($this->tenantUser)->create();
        $this->invoice = Invoice::factory()->for(Contract::factory()->for($tenant))->create();
    }

    private function upload(?User $user = null, array $overrides = []): TestResponse
    {
        return $this->actingAs($user ?? $this->tenantUser)->post(route('penyewa.tagihan.bayar', $this->invoice), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
            'amount' => '800.000',
            'paid_on' => today()->toDateString(),
            ...$overrides,
        ]);
    }

    public function test_penyewa_mengunggah_bukti_dan_status_menunggu_verifikasi(): void
    {
        $this->upload()->assertSessionHasNoErrors()->assertRedirect(route('penyewa.tagihan.show', $this->invoice));

        $payment = Payment::sole();
        $this->assertSame(PaymentStatus::Menunggu, $payment->status);
        $this->assertSame(InvoiceStatus::MenungguVerifikasi, $this->invoice->fresh()->status);
        Storage::disk('local')->assertExists($payment->proof_path);
    }

    public function test_bukti_bayar_harus_gambar_atau_pdf_maksimal_4mb(): void
    {
        $this->upload(overrides: ['proof' => UploadedFile::fake()->create('bukti.zip', 100, 'application/zip')])
            ->assertSessionHasErrors('proof');
        $this->upload(overrides: ['proof' => UploadedFile::fake()->image('besar.jpg')->size(5000)])
            ->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_jumlah_transfer_tidak_boleh_kurang_dari_total(): void
    {
        $this->upload(overrides: ['amount' => '500.000'])->assertSessionHasErrors('amount');
        $this->assertSame(InvoiceStatus::BelumBayar, $this->invoice->fresh()->status);
    }

    public function test_penyewa_lain_tidak_bisa_membayar_atau_melihat_tagihan_ini(): void
    {
        $other = User::factory()->penyewa()->create();
        Tenant::factory()->for($other)->create();

        $this->upload($other)->assertForbidden();
        $this->actingAs($other)->get(route('penyewa.tagihan.show', $this->invoice))->assertForbidden();
    }

    public function test_admin_memverifikasi_dan_kuitansi_terbit(): void
    {
        $this->upload();
        $payment = Payment::sole();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.tagihan.pembayaran.terima', [$this->invoice, $payment]))
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Diterima, $payment->status);
        $this->assertMatchesRegularExpression('/^KWT-\d{6}-0001$/', $payment->receipt_number);
        $this->assertSame(InvoiceStatus::Lunas, $this->invoice->fresh()->status);

        // Penyewa bisa mengunduh kuitansi PDF.
        $this->actingAs($this->tenantUser)
            ->get(route('dokumen.kuitansi', $this->invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_bukti_ditolak_mengembalikan_status_agar_bisa_unggah_ulang(): void
    {
        $this->invoice->update(['due_date' => today()->subDays(2)]);
        $this->upload();
        $payment = Payment::sole();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.tagihan.pembayaran.tolak', [$this->invoice, $payment]), ['reason' => 'Nominal tidak terbaca'])
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Ditolak, $payment->fresh()->status);
        $this->assertSame(InvoiceStatus::Terlambat, $this->invoice->fresh()->status);
        $this->upload()->assertSessionHasNoErrors();
    }

    public function test_admin_mencatat_pembayaran_tunai(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.tagihan.tunai', $this->invoice), ['amount' => '800.000', 'paid_on' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        $payment = Payment::sole();
        $this->assertSame(PaymentMethod::Tunai, $payment->method);
        $this->assertNotNull($payment->receipt_number);
        $this->assertTrue($this->invoice->fresh()->isPaid());
    }

    public function test_tagihan_lunas_tidak_menerima_bukti_baru(): void
    {
        app(PaymentService::class)->recordCash($this->invoice, User::factory()->admin()->create(), 800_000, today());

        $this->upload()->assertSessionHasErrors('proof');
    }

    public function test_bukti_bayar_privat_hanya_untuk_admin_dan_pengunggah(): void
    {
        $this->upload();
        $payment = Payment::sole();

        $this->actingAs($this->tenantUser)->get(route('dokumen.bukti', $payment))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('dokumen.bukti', $payment))->assertOk();
        $this->actingAs(User::factory()->penyewa()->create())->get(route('dokumen.bukti', $payment))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('dokumen.bukti', $payment))->assertRedirect(route('login'));
    }

    public function test_kuitansi_belum_tersedia_sebelum_lunas(): void
    {
        $this->actingAs($this->tenantUser)->get(route('dokumen.kuitansi', $this->invoice))->assertForbidden();
    }

    public function test_pengingat_whatsapp_berisi_rincian_tagihan(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.tagihan.show', $this->invoice));

        $response->assertOk()->assertSee('https://wa.me/62', false)->assertSee(rawurlencode($this->invoice->number), false);
    }
}
