<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Satu sheet laporan: judul kolom tebal, kolom uang diformat rupiah.
 */
class ReportSheet implements Export, FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    private const RUPIAH_FORMAT = '"Rp"#,##0;-"Rp"#,##0';

    /**
     * @param  list<string>  $headings
     * @param  list<list<mixed>>  $rows
     * @param  list<string>  $moneyColumns
     */
    public function __construct(
        private string $title,
        private array $headings,
        private array $rows,
        private array $moneyColumns = [],
    ) {}

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return collect($this->moneyColumns)->mapWithKeys(fn (string $column) => [$column => self::RUPIAH_FORMAT])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
