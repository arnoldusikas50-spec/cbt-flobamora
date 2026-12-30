<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithDefaultStyles;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Style;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NationalReportExport implements FromArray, WithDefaultStyles, WithHeadings, WithStyles, WithTitle
{
    protected array $rows;
    protected array $headings;
    protected string $title;

    public function __construct(array $rows, array $headings, string $title = 'Laporan')
    {
        $this->rows = $rows;
        $this->headings = $headings;
        $this->title = $title;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function defaultStyles(Style $defaultStyle): array
    {
        return ['font' => ['name' => 'Bookman Old Style', 'size' => 10]];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
