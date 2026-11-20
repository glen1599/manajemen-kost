<?php

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('tagihan:tandai-terlambat {--tanggal= : Anggap hari ini tanggal tertentu (YYYY-MM-DD)}')]
#[Description('Menandai tagihan yang lewat jatuh tempo sebagai terlambat dan menghitung dendanya')]
class RefreshOverdueInvoices extends Command
{
    public function handle(InvoiceService $invoices): int
    {
        $today = $this->option('tanggal') ? Carbon::parse($this->option('tanggal')) : today();

        $updated = $invoices->refreshOverdue($today);

        $this->info("{$updated} tagihan diperbarui.");

        return self::SUCCESS;
    }
}
