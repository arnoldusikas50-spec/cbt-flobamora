<?php

namespace App\Services\Document;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduhan tabular Excel (.xlsx) dan Word (.docx) langsung via PhpOffice —
 * tanpa lewat Laravel Excel, untuk endpoint yang datanya sudah berupa
 * baris array sederhana (hasil nilai, rekap, daftar peserta, dst.).
 */
class OfficeExportService
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function xlsx(array $headers, array $rows, string $filename, ?string $sheetTitle = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Bookman Old Style')->setSize(10);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle !== null && $sheetTitle !== '' ? mb_substr($sheetTitle, 0, 31) : 'Data');

        foreach ($headers as $col => $header) {
            $sheet->setCellValue([$col + 1, 1], (string) $header);
        }

        foreach ($rows as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                // Tulis eksplisit sebagai string: nilai seperti '86.00' atau
                // leading zero ('0081') tidak boleh kehilangan format aslinya.
                $sheet->setCellValueExplicit(
                    [$c + 1, $r + 2],
                    $value === null ? '' : (string) $value,
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }
        }

        // Lebar kolom otomatis + bold pada kepala
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($headers)));
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        foreach (range(1, count($headers)) as $c) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c))
                ->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $this->ensureExt($filename, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function docx(string $title, array $headers, array $rows, string $filename, ?string $subtitle = null): StreamedResponse
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Bookman Old Style');
        $phpWord->setDefaultFontSize(10);

        $section = $phpWord->addSection([
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 900,
            'marginRight' => 900,
        ]);

        $section->addText($title, ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        if ($subtitle) {
            $section->addText($subtitle, ['size' => 10], ['alignment' => Jc::CENTER]);
        }
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50]);
        $headerRow = $table->addRow();
        foreach ($headers as $header) {
            $headerRow->addCell(null, ['bgColor' => 'E8E8E8'])->addText((string) $header, ['bold' => true, 'size' => 9]);
        }

        foreach ($rows as $row) {
            $r = $table->addRow();
            foreach (array_values($row) as $value) {
                $r->addCell(null)->addText((string) ($value ?? ''), ['size' => 9]);
            }
        }

        $writer = IOFactory::createWriter($phpWord, 'Word2007');

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $this->ensureExt($filename, 'docx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    protected function ensureExt(string $filename, string $ext): string
    {
        return str_ends_with(strtolower($filename), '.'.$ext) ? $filename : $filename.'.'.$ext;
    }
}
