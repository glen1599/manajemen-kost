<?php

namespace Database\Seeders;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceGenerator;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Riwayat tagihan CONTOH sejak kontrak dimulai:
 * - sebagian besar lunas (transfer/tunai) dengan kuitansi
 * - Budi (akun demo penyewa): tagihan bulan ini terlambat, kena denda
 * - Sari: bukti transfer menunggu verifikasi
 * - Rudi: tagihan terakhir belum dibayar
 */
class InvoiceSeeder extends Seeder
{
    public function run(InvoiceGenerator $generator, InvoiceService $invoices, PaymentService $payments): void
    {
        if (Invoice::query()->exists()) {
            return;
        }

        $admin = User::where('email', 'admin@kost.test')->firstOrFail();
        $today = today();

        Contract::query()->active()->with(['room', 'tenant.user'])->each(function (Contract $contract) use ($generator, $today) {
            $generator->generateForContract($contract, $today->copy()->addDays(7));
        });

        Invoice::query()->with(['contract.tenant.user', 'contract.room'])->orderBy('due_date')->each(
            function (Invoice $invoice) use ($invoices, $payments, $admin, $today) {
                $tenant = $invoice->contract->tenant;
                $room = $invoice->contract->room;

                // Kamar ber-AC ditagih listrik terpisah (contoh komponen tambahan).
                if (in_array($room->code, ['K07', 'K08'], true)) {
                    $kwh = 90 + ($invoice->id * 7) % 50;
                    $invoices->addItem($invoice, InvoiceItemType::Listrik, "Listrik {$invoice->periodLabel()} ({$kwh} kWh)", $kwh * 1_500);
                }

                $isLatest = $invoice->is($invoice->contract->invoices()->reorder('period_start', 'desc')->first());

                // Tagihan terbaru dibiarkan belum lunas untuk beberapa penyewa demo.
                if ($isLatest && in_array($tenant->full_name, ['Budi Santoso', 'Rudi Hartono', 'Dewi Anggraini'], true)) {
                    return;
                }

                if ($invoice->due_date->gt($today)) {
                    return;
                }

                if ($isLatest && $tenant->full_name === 'Sari Wulandari') {
                    $payments->submitProof($invoice, $tenant->user ?? $admin, $this->sampleProof(), $invoice->total, $invoice->due_date->copy()->subDay(), 'Transfer dari BRI.');

                    return;
                }

                $paidOn = $invoice->due_date->copy()->subDays($invoice->id % 3);
                $payment = $payments->recordCash($invoice, $admin, $invoice->total, $paidOn);

                // Riwayat: sebagian dibayar lewat transfer, dan waktu verifikasi mengikuti tanggal bayar.
                $payment->forceFill([
                    'method' => $invoice->id % 2 === 0 ? 'transfer' : 'tunai',
                    'verified_at' => $paidOn->copy()->setTime(19, 0),
                    'created_at' => $paidOn->copy()->setTime(18, 30),
                ])->save();
            },
        );

        $invoices->refreshOverdue($today);

        // Pastikan status akhir konsisten bila ada tagihan lewat tempo yang belum diproses.
        Invoice::query()->where('status', InvoiceStatus::BelumBayar)->whereDate('due_date', '<', $today)->update(['status' => InvoiceStatus::Terlambat]);
    }

    /**
     * Gambar sederhana sebagai contoh bukti transfer.
     */
    private function sampleProof(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'bukti').'.png';
        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 244, 246, 245));
        $ink = imagecolorallocate($image, 24, 32, 28);
        $green = imagecolorallocate($image, 11, 122, 69);
        imagefilledrectangle($image, 0, 0, 600, 90, $green);
        imagestring($image, 5, 30, 35, 'CONTOH BUKTI TRANSFER', imagecolorallocate($image, 255, 255, 255));
        imagestring($image, 4, 30, 140, 'Status   : BERHASIL', $ink);
        imagestring($image, 4, 30, 180, 'Tujuan   : Bank Contoh 0000000000', $ink);
        imagestring($image, 4, 30, 220, 'Catatan  : Data fiktif untuk demo', $ink);
        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, 'bukti-transfer.png', 'image/png', null, true);
    }
}
