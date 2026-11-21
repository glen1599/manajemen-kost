<?php

namespace Tests\Feature\Tenant;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContractService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $tenantUser;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->tenantUser = User::factory()->penyewa()->create();
        $tenant = Tenant::factory()->for($this->tenantUser)->create();
        $this->room = Room::factory()->create();
        app(ContractService::class)->create($tenant, $this->room, ['start_date' => today()->subMonth(), 'duration_months' => 12, 'monthly_rent' => 800_000]);
    }

    public function test_penyewa_mengajukan_keluhan_dengan_foto_privat(): void
    {
        $this->actingAs($this->tenantUser)
            ->post(route('penyewa.keluhan.store'), [
                'title' => 'Kran kamar mandi bocor',
                'description' => 'Menetes terus sejak kemarin.',
                'photo' => UploadedFile::fake()->image('kran.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $complaint = Complaint::sole();
        $this->assertSame(ComplaintStatus::Diajukan, $complaint->status);
        $this->assertTrue($complaint->room->is($this->room));
        Storage::disk('local')->assertExists($complaint->photo_path);

        $this->get(route('dokumen.foto-keluhan', $complaint))->assertOk();
    }

    public function test_foto_hanya_berupa_gambar(): void
    {
        $this->actingAs($this->tenantUser)
            ->post(route('penyewa.keluhan.store'), [
                'title' => 'Lampu mati',
                'description' => 'Lampu kamar mati.',
                'photo' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('photo');
    }

    public function test_penyewa_tanpa_kontrak_aktif_tidak_bisa_mengajukan(): void
    {
        $formerTenant = User::factory()->penyewa()->create();
        Tenant::factory()->for($formerTenant)->create();

        $this->actingAs($formerTenant)
            ->post(route('penyewa.keluhan.store'), ['title' => 'Lampu mati', 'description' => 'Tes'])
            ->assertForbidden();
    }

    public function test_penyewa_lain_tidak_bisa_melihat_keluhan_dan_fotonya(): void
    {
        $this->actingAs($this->tenantUser)->post(route('penyewa.keluhan.store'), [
            'title' => 'Kran bocor', 'description' => 'Tes', 'photo' => UploadedFile::fake()->image('kran.jpg'),
        ]);
        $complaint = Complaint::sole();

        $other = User::factory()->penyewa()->create();
        Tenant::factory()->for($other)->create();

        $this->actingAs($other)->get(route('penyewa.keluhan.show', $complaint))->assertForbidden();
        $this->actingAs($other)->get(route('dokumen.foto-keluhan', $complaint))->assertForbidden();
    }

    public function test_admin_memproses_lalu_menyelesaikan_keluhan(): void
    {
        $complaint = Complaint::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.keluhan.update', $complaint), ['status' => 'diproses', 'admin_note' => 'Tukang datang Sabtu.'])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Diproses, $complaint->status);
        $this->assertNotNull($complaint->processed_at);
        $this->assertNull($complaint->resolved_at);

        $this->patch(route('admin.keluhan.update', $complaint), ['status' => 'selesai']);

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Selesai, $complaint->status);
        $this->assertNotNull($complaint->resolved_at);
        $this->assertSame('Tukang datang Sabtu.', $complaint->admin_note);
    }

    public function test_penyewa_tidak_bisa_mengubah_status_keluhan(): void
    {
        $complaint = Complaint::factory()->create();

        $this->actingAs($this->tenantUser)
            ->patch(route('admin.keluhan.update', $complaint), ['status' => 'selesai'])
            ->assertForbidden();
    }
}
