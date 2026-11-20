<?php

namespace Tests\Feature\Admin;

use App\Models\Contract;
use App\Models\Facility;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_menambah_kamar_dengan_harga_berformat_rupiah(): void
    {
        $facility = Facility::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.store'), [
                'code' => 'k09',
                'name' => 'Kamar 9',
                'floor' => 2,
                'size' => '3 × 4 m',
                'monthly_price' => 'Rp850.000',
                'facilities' => [$facility->id],
            ])
            ->assertRedirect(route('admin.kamar.show', 'K09'));

        $room = Room::where('code', 'K09')->firstOrFail();
        $this->assertSame(850_000, $room->monthly_price);
        $this->assertTrue($room->facilities->contains($facility));
    }

    public function test_kode_kamar_harus_unik(): void
    {
        Room::factory()->create(['code' => 'K01']);

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.store'), [
                'code' => 'K01', 'name' => 'Kamar 1', 'floor' => 1, 'size' => '3 × 3 m', 'monthly_price' => '700000',
            ])
            ->assertSessionHasErrors(['code' => 'Kode kamar sudah digunakan.']);
    }

    public function test_kamar_dengan_riwayat_kontrak_tidak_bisa_dihapus(): void
    {
        $contract = Contract::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.kamar.destroy', $contract->room))
            ->assertSessionHas('error');

        $this->assertModelExists($contract->room);
    }

    public function test_kamar_tanpa_kontrak_bisa_dihapus(): void
    {
        $room = Room::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.kamar.destroy', $room))
            ->assertRedirect(route('admin.kamar.index'));

        $this->assertModelMissing($room);
    }

    public function test_foto_kamar_disimpan_di_disk_publik(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.foto.store', $room), [
                'photos' => [UploadedFile::fake()->image('kamar.jpg', 1200, 900)],
            ])
            ->assertSessionHasNoErrors();

        $photo = $room->photos()->sole();
        Storage::disk('public')->assertExists($photo->path);
    }

    public function test_unggahan_foto_selain_gambar_ditolak(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.foto.store', $room), [
                'photos' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')],
            ])
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, $room->photos()->count());
    }

    public function test_foto_kamar_lain_tidak_bisa_dihapus_lewat_url_kamar_ini(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create();
        $otherPhoto = Room::factory()->create()->photos()->create(['path' => 'kamar/lain.jpg']);

        $this->actingAs($this->admin)
            ->delete(route('admin.kamar.foto.destroy', [$room, $otherPhoto]))
            ->assertNotFound();

        $this->assertModelExists($otherPhoto);
    }
}
