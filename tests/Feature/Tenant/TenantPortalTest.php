<?php

namespace Tests\Feature\Tenant;

use App\Models\Announcement;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContractService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_penyewa_hanya_melihat_kontraknya_sendiri(): void
    {
        $user = User::factory()->penyewa()->create();
        $tenant = Tenant::factory()->for($user)->create();
        $contracts = app(ContractService::class);
        $contracts->create($tenant, Room::factory()->create(['name' => 'Kamar Saya']), ['start_date' => today(), 'duration_months' => 12, 'monthly_rent' => 800_000]);
        $contracts->create(Tenant::factory()->create(), Room::factory()->create(['name' => 'Kamar Orang Lain']), ['start_date' => today(), 'duration_months' => 12, 'monthly_rent' => 900_000]);

        $this->actingAs($user)
            ->get(route('penyewa.kontrak'))
            ->assertOk()
            ->assertSee('Kamar Saya')
            ->assertDontSee('Kamar Orang Lain');
    }

    public function test_pengumuman_draf_tidak_terlihat_oleh_penyewa(): void
    {
        Announcement::factory()->create(['title' => 'Kerja bakti Minggu']);
        Announcement::factory()->draft()->create(['title' => 'Rencana kenaikan harga']);

        $this->actingAs(User::factory()->penyewa()->create())
            ->get(route('penyewa.pengumuman'))
            ->assertOk()
            ->assertSee('Kerja bakti Minggu')
            ->assertDontSee('Rencana kenaikan harga');
    }

    public function test_admin_menerbitkan_pengumuman(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.pengumuman.store'), ['title' => 'Pemadaman air', 'body' => 'Sabtu pagi.', 'publish' => '1', 'is_pinned' => '1'])
            ->assertRedirect(route('admin.pengumuman.index'));

        $announcement = Announcement::sole();
        $this->assertTrue($announcement->isPublished());
        $this->assertTrue($announcement->is_pinned);
    }

    public function test_ganti_kata_sandi_butuh_kata_sandi_lama(): void
    {
        $user = User::factory()->penyewa()->create();

        $this->actingAs($user)
            ->put(route('akun.kata-sandi'), ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('current_password');

        $this->put(route('akun.kata-sandi'), ['current_password' => 'password', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_email_akun_harus_unik(): void
    {
        User::factory()->create(['email' => 'dipakai@contoh.test']);
        $user = User::factory()->penyewa()->create();

        $this->actingAs($user)
            ->put(route('akun.update'), ['name' => 'Budi', 'email' => 'dipakai@contoh.test'])
            ->assertSessionHasErrors('email');
    }

    public function test_halaman_akun_memakai_layout_sesuai_peran(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('akun.edit'))->assertOk()->assertSee('Menu admin', false);
        $this->actingAs(User::factory()->penyewa()->create())->get(route('akun.edit'))->assertOk()->assertSee('Menu penyewa', false);
    }
}
