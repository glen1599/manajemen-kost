<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('penyewa.beranda'))->assertRedirect(route('login'));
    }

    public function test_admin_bisa_membuka_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_penyewa_tidak_bisa_membuka_area_admin(): void
    {
        $this->actingAs(User::factory()->penyewa()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_penyewa_bisa_membuka_portal(): void
    {
        $this->actingAs(User::factory()->penyewa()->create())
            ->get(route('penyewa.beranda'))
            ->assertOk();
    }

    public function test_admin_tidak_bisa_membuka_portal_penyewa(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('penyewa.beranda'))
            ->assertForbidden();
    }

    public function test_beranda_publik_bisa_dibuka_tanpa_login(): void
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('<meta property="og:title"', false);
    }
}
