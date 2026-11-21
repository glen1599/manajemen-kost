<?php

namespace Tests\Feature\Finance;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_mencatat_pengeluaran_dengan_foto_nota_privat(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pengeluaran.store'), [
                'category' => 'perbaikan',
                'amount' => 'Rp175.000',
                'spent_on' => today()->toDateString(),
                'description' => 'Ganti kran kamar mandi',
                'receipt' => UploadedFile::fake()->image('nota.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $expense = Expense::sole();
        $this->assertSame(ExpenseCategory::Perbaikan, $expense->category);
        $this->assertSame(175_000, $expense->amount);
        $this->assertTrue($expense->creator->is($this->admin));
        Storage::disk('local')->assertExists($expense->receipt_path);

        $this->get(route('admin.pengeluaran.nota', $expense))->assertOk();
    }

    public function test_kategori_harus_valid_dan_tanggal_tidak_di_masa_depan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pengeluaran.store'), [
                'category' => 'liburan',
                'amount' => '100000',
                'spent_on' => today()->addDay()->toDateString(),
                'description' => 'Tes',
            ])
            ->assertSessionHasErrors(['category', 'spent_on']);
    }

    public function test_penyewa_tidak_bisa_melihat_nota_pengeluaran(): void
    {
        $expense = Expense::factory()->create();

        $this->actingAs(User::factory()->penyewa()->create())
            ->get(route('admin.pengeluaran.nota', $expense))
            ->assertForbidden();
    }

    public function test_menghapus_pengeluaran_ikut_menghapus_nota(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pengeluaran.store'), [
            'category' => 'air', 'amount' => '150000', 'spent_on' => today()->toDateString(), 'description' => 'PDAM',
            'receipt' => UploadedFile::fake()->image('nota.jpg'),
        ]);
        $expense = Expense::sole();

        $this->delete(route('admin.pengeluaran.destroy', $expense))->assertRedirect();

        $this->assertModelMissing($expense);
        Storage::disk('local')->assertMissing($expense->receipt_path);
    }
}
