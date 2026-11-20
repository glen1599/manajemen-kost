<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Contract;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'full_name' => 'Siti Rahmah',
            'nik' => '6206 0123 4567 8901',
            'phone' => '081234567890',
            ...$overrides,
        ];
    }

    public function test_ktp_disimpan_di_disk_privat_dan_nik_terenkripsi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.penyewa.store'), $this->validData([
                'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            ]))
            ->assertSessionHasNoErrors();

        $tenant = Tenant::sole();

        Storage::disk('local')->assertExists($tenant->ktp_path);
        Storage::disk('public')->assertMissing($tenant->ktp_path);

        $this->assertSame('6206012345678901', $tenant->nik);
        $this->assertNotSame('6206012345678901', DB::table('tenants')->value('nik'));
    }

    public function test_hanya_admin_yang_bisa_membuka_ktp(): void
    {
        $tenant = Tenant::factory()->create();
        $tenant->forceFill(['ktp_path' => UploadedFile::fake()->image('ktp.jpg')->store('ktp', 'local')])->save();

        $this->actingAs($this->admin)->get(route('admin.penyewa.ktp', $tenant))->assertOk();

        $penyewa = User::factory()->penyewa()->create();
        $this->actingAs($penyewa)->get(route('admin.penyewa.ktp', $tenant))->assertForbidden();
    }

    public function test_ktp_ditolak_bila_bukan_gambar_atau_pdf(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.penyewa.store'), $this->validData([
                'ktp' => UploadedFile::fake()->create('ktp.exe', 100, 'application/octet-stream'),
            ]))
            ->assertSessionHasErrors('ktp');

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_nomor_hp_harus_nomor_indonesia(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.penyewa.store'), $this->validData(['phone' => '12345']))
            ->assertSessionHasErrors('phone');
    }

    public function test_admin_membuat_akun_portal_untuk_penyewa(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.penyewa.akun.store', $tenant), ['email' => 'siti@contoh.test', 'password' => 'rahasia123'])
            ->assertSessionHas('new_account');

        $user = $tenant->fresh()->user;
        $this->assertSame(UserRole::Penyewa, $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_penyewa_dengan_riwayat_kontrak_tidak_bisa_dihapus(): void
    {
        $contract = Contract::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.penyewa.destroy', $contract->tenant))
            ->assertSessionHas('error');

        $this->assertModelExists($contract->tenant);
    }

    public function test_menghapus_penyewa_ikut_menghapus_ktp_dan_akun(): void
    {
        $user = User::factory()->penyewa()->create();
        $tenant = Tenant::factory()->for($user)->create();
        $path = UploadedFile::fake()->image('ktp.jpg')->store('ktp', 'local');
        $tenant->forceFill(['ktp_path' => $path])->save();

        $this->actingAs($this->admin)
            ->delete(route('admin.penyewa.destroy', $tenant))
            ->assertRedirect(route('admin.penyewa.index'));

        $this->assertModelMissing($tenant);
        $this->assertModelMissing($user);
        Storage::disk('local')->assertMissing($path);
    }
}
