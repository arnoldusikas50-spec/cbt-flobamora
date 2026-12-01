<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Parser berkas tabular untuk impor: .csv/.txt lewat fgetcsv,
 * .xlsx/.xls lewat PhpSpreadsheet. Mengembalikan array baris
 * (baris pertama adalah header), sama seperti parseCsv lama.
 */
class TabularFileParser
{
    /**
     * @return array<int, array<int, mixed>>
     */
    public function rows(UploadedFile $file): array
    {
        return match (strtolower($file->getClientOriginalExtension())) {
            'xlsx', 'xls' => $this->spreadsheet($file),
            default => $this->csv($file),
        };
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function csv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_values($row);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function spreadsheet(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = [];

        foreach ($spreadsheet->getActiveSheet()->toArray(null, true, true, false) as $row) {
            // Buang baris yang seluruh selnya kosong di ekor sheet.
            if ($row !== [] && count(array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_values($row);
        }

        return $rows;
    }
}
