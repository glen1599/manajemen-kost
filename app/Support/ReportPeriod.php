<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Rentang waktu laporan: satu bulan atau satu tahun.
 */
final readonly class ReportPeriod
{
    private function __construct(
        public string $type,
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function month(int $year, int $month): self
    {
        $start = CarbonImmutable::create($year, $month, 1)->startOfDay();

        return new self('bulanan', $start, $start->endOfMonth());
    }

    public static function year(int $year): self
    {
        $start = CarbonImmutable::create($year, 1, 1)->startOfDay();

        return new self('tahunan', $start, $start->endOfYear());
    }

    /**
     * Dari query string: ?periode=bulanan&bulan=2026-11 atau ?periode=tahunan&tahun=2026.
     */
    public static function fromRequest(?string $type, ?string $month, ?string $year): self
    {
        $today = CarbonImmutable::today();

        if ($type === 'tahunan') {
            $year = is_numeric($year) && (int) $year >= 2000 && (int) $year <= 2100 ? (int) $year : $today->year;

            return self::year($year);
        }

        if (is_string($month) && preg_match('/^(\d{4})-(\d{2})$/', $month, $match) && (int) $match[2] >= 1 && (int) $match[2] <= 12) {
            return self::month((int) $match[1], (int) $match[2]);
        }

        return self::month($today->year, $today->month);
    }

    public function isYearly(): bool
    {
        return $this->type === 'tahunan';
    }

    /**
     * Contoh: "November 2026" atau "Tahun 2026".
     */
    public function label(): string
    {
        return $this->isYearly() ? 'Tahun '.$this->from->year : $this->from->translatedFormat('F Y');
    }

    /**
     * Untuk nama berkas ekspor, contoh: "2026-11" atau "2026".
     */
    public function slug(): string
    {
        return $this->isYearly() ? (string) $this->from->year : $this->from->format('Y-m');
    }

    /**
     * @return array<string, string>
     */
    public function query(): array
    {
        return $this->isYearly()
            ? ['periode' => 'tahunan', 'tahun' => (string) $this->from->year]
            : ['periode' => 'bulanan', 'bulan' => $this->from->format('Y-m')];
    }
}
