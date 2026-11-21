<?php

namespace App\Console\Commands;

use App\Services\InvoiceGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('tagihan:buat {--tanggal= : Anggap hari ini tanggal tertentu (YYYY-MM-DD), untuk uji coba}')]
#[Description('Membuat tagihan bulanan untuk semua kontrak aktif yang mendekati jatuh tempo')]
class GenerateMonthlyInvoices extends Command
{
    public function handle(InvoiceGenerator $generator): int
    {
        $today = $this->option('tanggal') ? Carbon::parse($this->option('tanggal')) : today();

        $created = $generator->generateDue($today);

        $this->info("{$created} tagihan baru dibuat.");

        return self::SUCCESS;
    }
}
