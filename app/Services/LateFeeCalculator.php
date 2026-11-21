<?php

namespace App\Services;

use App\Models\Invoice;
use App\Support\Rupiah;
use Carbon\CarbonInterface;

/**
 * Menghitung denda keterlambatan sesuai pengaturan kost:
 * - tetap: satu nominal sekali setelah masa toleransi lewat
 * - harian: nominal × jumlah hari terlambat (setelah toleransi), dibatasi denda maksimal
 */
class LateFeeCalculator
{
    public function __construct(private SettingService $settings) {}

    public function isEnabled(): bool
    {
        return $this->settings->bool('denda_aktif') && $this->settings->int('denda_nominal') > 0;
    }

    /**
     * Jumlah hari keterlambatan yang dikenai denda (sudah dikurangi toleransi).
     */
    public function chargeableDays(Invoice $invoice, CarbonInterface $on): int
    {
        $daysLate = (int) $invoice->due_date->copy()->startOfDay()->diffInDays($on->copy()->startOfDay(), false);

        return max(0, $daysLate - $this->settings->int('denda_toleransi'));
    }

    public function calculate(Invoice $invoice, CarbonInterface $on): int
    {
        if (! $this->isEnabled()) {
            return 0;
        }

        $days = $this->chargeableDays($invoice, $on);

        if ($days === 0) {
            return 0;
        }

        $nominal = $this->settings->int('denda_nominal');

        if ($this->settings->get('denda_tipe') !== 'harian') {
            return $nominal;
        }

        $fee = $nominal * $days;
        $cap = $this->settings->int('denda_maks');

        return $cap > 0 ? min($fee, $cap) : $fee;
    }

    /**
     * Penjelasan aturan denda untuk ditampilkan ke penyewa.
     */
    public function describe(): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $nominal = Rupiah::format($this->settings->int('denda_nominal'));
        $grace = $this->settings->int('denda_toleransi');
        $graceText = $grace > 0 ? "lebih dari {$grace} hari setelah jatuh tempo" : 'setelah jatuh tempo';

        if ($this->settings->get('denda_tipe') === 'harian') {
            $cap = $this->settings->int('denda_maks');

            return "Denda {$nominal} per hari bila terlambat {$graceText}"
                .($cap > 0 ? ', maksimal '.Rupiah::format($cap).'.' : '.');
        }

        return "Denda {$nominal} bila terlambat {$graceText}.";
    }
}
