<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_menampilkan_kamar_status_dan_meta_seo(): void
    {
        Room::factory()->create(['code' => 'K01', 'name' => 'Kamar 1', 'monthly_price' => 750_000]);
        Room::factory()->occupied()->create(['code' => 'K02', 'name' => 'Kamar 2']);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('1 dari 2 kamar tersedia')
            ->assertSee('Rp750.000')
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta name="description"', false);
    }

    public function test_detail_kamar_memakai_kode_di_url(): void
    {
        $room = Room::factory()->create(['code' => 'K07', 'name' => 'Kamar 7']);

        $this->get('/kamar/K07')->assertOk()->assertSee('Kamar 7')->assertSee(route('booking.create', ['kamar' => 'K07']), false);
        $this->get('/kamar/K99')->assertNotFound();
    }

    public function test_kamar_terisi_tidak_menampilkan_tombol_booking(): void
    {
        Room::factory()->occupied()->create(['code' => 'K02']);

        $this->get('/kamar/K02')->assertOk()->assertDontSee(route('booking.create', ['kamar' => 'K02']), false);
    }

    public function test_sitemap_berisi_halaman_kamar(): void
    {
        Room::factory()->create(['code' => 'K01']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee(route('kamar.show', 'K01'), false);
    }

    public function test_admin_mengubah_pengaturan_dan_tampil_di_halaman_publik(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama' => 'Kost Melati',
                'tagline' => 'Kamar nyaman dekat kampus',
                'alamat' => 'Jl. Melati No. 5',
                'whatsapp' => '081234567890',
                'tipe' => 'putri',
                'maps_embed' => '<iframe src="https://www.google.com/maps/embed?pb=abc" width="600"></iframe>',
                'tagihan_hari_sebelum' => 7,
                'denda_tipe' => 'harian',
                'denda_nominal' => '10.000',
                'denda_toleransi' => 3,
            ])
            ->assertSessionHasNoErrors();

        $settings = app(SettingService::class);
        $this->assertSame('https://www.google.com/maps/embed?pb=abc', $settings->get('maps_embed'));
        $this->assertFalse($settings->bool('data_contoh'));

        $this->get(route('beranda'))
            ->assertSee('Kost Melati')
            ->assertSee('Kost putri')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertDontSee('data contoh');
    }

    public function test_embed_peta_tanpa_api_key_diterima(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.pengaturan.update'), [
                'nama' => 'Kost', 'tagline' => 'Tagline', 'alamat' => 'Alamat', 'whatsapp' => '081234567890', 'tipe' => 'campur',
                'maps_embed' => 'https://maps.google.com/maps?q=Jl.%20Badak%20XVII&output=embed',
                'tagihan_hari_sebelum' => 7, 'denda_tipe' => 'harian', 'denda_nominal' => '10.000', 'denda_toleransi' => 3,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_embed_peta_hanya_dari_google_maps(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.pengaturan.update'), [
                'nama' => 'Kost', 'tagline' => 'Tagline', 'alamat' => 'Alamat', 'whatsapp' => '081234567890', 'tipe' => 'campur',
                'maps_embed' => 'https://situs-jahat.test/embed',
                'tagihan_hari_sebelum' => 7,
                'denda_tipe' => 'harian',
                'denda_nominal' => '10.000',
                'denda_toleransi' => 3,
            ])
            ->assertSessionHasErrors('maps_embed');
    }
}
