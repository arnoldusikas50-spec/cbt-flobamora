<?php

namespace App\Services\Document;

use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan Excel (.xlsx) Rekapitulasi Nilai per Mata Pelajaran × Kelas.
 * Gaya visual diselaraskan dengan LaporanNilaiExcelService (kop sekolah,
 * header 2 baris berwarna, baris total/rata-rata, highlight ketuntasan,
 * dan tata letak cetak Landscape A4).
 */
class LaporanRekapExcelService
{
    /**
     * @param  Collection<int, object>  $rows
     * @param  array{mapel?: int|string|null, kelas?: int|string|null}  $filter
     */
    public function unduh(Collection $rows, ?User $user, array $filter = []): StreamedResponse
    {
        $setting = AppSetting::instance();
        $tahun = $setting->academicYear?->name ?? '-';
        $semester = $setting->academicSemester?->semester ?? '-';

        $mapelLabel = ! empty($filter['mapel'])
            ? (Subject::find((int) $filter['mapel'])?->name ?? 'Mapel Terpilih')
            : 'Semua Mata Pelajaran';
        $kelasLabel = ! empty($filter['kelas'])
            ? (Classroom::find((int) $filter['kelas'])?->name ?? 'Kelas Terpilih')
            : 'Semua Kelas';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Bookman Old Style')->setSize(10);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Mapel & Kelas');

        $lastCol = 'K';
        $center = ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true];
        $indigoFill = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']];
        $indigoFont = ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']];

        // ── Kop Laporan ───────────────────────────────────────────────────────
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($setting->namaSekolah()));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'REKAPITULASI NILAI PER MATA PELAJARAN & KELAS');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11.5, 'color' => ['rgb' => '334155']],
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', "Tahun Pelajaran: {$tahun} | Semester: {$semester}");
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '475569']],
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(3)->setRowHeight(17);
        $sheet->getRowDimension(4)->setRowHeight(8);

        $meta = [
            5 => ['MATA PELAJARAN', ': '.$mapelLabel],
            6 => ['KELAS', ': '.$kelasLabel],
            7 => ['DICETAK OLEH', ': '.($user?->name ?? '-')],
            8 => ['TANGGAL CETAK', ': '.now()->format('d/m/Y, H.i.s')],
        ];
        foreach ($meta as $r => [$lbl, $val]) {
            $sheet->mergeCells("A{$r}:B{$r}");
            $sheet->mergeCells("C{$r}:{$lastCol}{$r}");
            $sheet->setCellValue("A{$r}", $lbl);
            $sheet->setCellValue("C{$r}", $val);
            $sheet->getStyle("A{$r}:B{$r}")->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle("C{$r}")->getFont()->setSize(9);
            $sheet->getRowDimension($r)->setRowHeight(16);
        }
        $sheet->getRowDimension(9)->setRowHeight(8);

        // ── Header 2 Baris ────────────────────────────────────────────────────
        foreach (['A' => 'No', 'B' => 'Mata Pelajaran', 'C' => 'Kelas'] as $col => $title) {
            $sheet->mergeCells("{$col}10:{$col}11");
            $sheet->setCellValue("{$col}10", $title);
            $sheet->getStyle("{$col}10:{$col}11")->applyFromArray([
                'fill' => $indigoFill,
                'font' => $indigoFont,
                'alignment' => $center,
            ]);
        }

        // Cakupan (D..E)
        $sheet->mergeCells('D10:E10');
        $sheet->setCellValue('D10', 'Cakupan');
        $sheet->getStyle('D10:E10')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C7D2FE']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '1E1B4B']],
            'alignment' => $center,
        ]);
        foreach (['D' => 'Jadwal', 'E' => 'Peserta'] as $col => $lbl) {
            $sheet->setCellValue("{$col}11", $lbl);
            $sheet->getStyle("{$col}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E293B']],
                'alignment' => $center,
            ]);
        }

        // Statistik Nilai (F..H)
        $sheet->mergeCells('F10:H10');
        $sheet->setCellValue('F10', 'Statistik Nilai');
        $sheet->getStyle('F10:H10')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'A5F3FC']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '164E63']],
            'alignment' => $center,
        ]);
        foreach (['F' => 'Rata-Rata', 'G' => 'Tertinggi', 'H' => 'Terendah'] as $col => $lbl) {
            $sheet->setCellValue("{$col}11", $lbl);
            $sheet->getStyle("{$col}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0C4A6E']],
                'alignment' => $center,
            ]);
        }

        // Ketuntasan (I..K)
        $sheet->mergeCells('I10:K10');
        $sheet->setCellValue('I10', 'Ketuntasan');
        $sheet->getStyle('I10:K10')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'CBD5E1']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '0F172A']],
            'alignment' => $center,
        ]);
        foreach (['I' => 'Tuntas', 'J' => 'Belum', 'K' => '% Tuntas'] as $col => $lbl) {
            $sheet->setCellValue("{$col}11", $lbl);
            $sheet->getStyle("{$col}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E293B']],
                'alignment' => $center,
            ]);
        }

        $sheet->getRowDimension(10)->setRowHeight(21);
        $sheet->getRowDimension(11)->setRowHeight(19);

        // ── Baris Data ────────────────────────────────────────────────────────
        $rowIdx = 12;
        $totalJadwal = 0;
        $totalPeserta = 0;
        $totalTuntas = 0;
        $totalBelum = 0;
        $sumRata = 0.0;
        $maxAll = null;
        $minAll = null;

        foreach ($rows->values() as $i => $r) {
            $jadwal = (int) $r->jadwal;
            $peserta = (int) $r->peserta;
            $tuntas = (int) $r->tuntas;
            $belum = (int) $r->belum;
            $rata = (float) $r->rata;
            $tertinggi = (float) $r->tertinggi;
            $terendah = (float) $r->terendah;
            $persen = (int) $r->persen_tuntas;

            $totalJadwal += $jadwal;
            $totalPeserta += $peserta;
            $totalTuntas += $tuntas;
            $totalBelum += $belum;
            $sumRata += $rata;
            $maxAll = $maxAll === null ? $tertinggi : max($maxAll, $tertinggi);
            $minAll = $minAll === null ? $terendah : min($minAll, $terendah);

            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowIdx}", (string) $r->mapel, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowIdx}", (string) $r->kelas, DataType::TYPE_STRING);
            $sheet->setCellValue("D{$rowIdx}", $jadwal);
            $sheet->setCellValue("E{$rowIdx}", $peserta);
            $sheet->setCellValue("F{$rowIdx}", round($rata, 1));
            $sheet->setCellValue("G{$rowIdx}", round($tertinggi, 1));
            $sheet->setCellValue("H{$rowIdx}", round($terendah, 1));
            $sheet->setCellValue("I{$rowIdx}", $tuntas);
            $sheet->setCellValue("J{$rowIdx}", $belum);
            $sheet->setCellValue("K{$rowIdx}", $persen / 100);
            $sheet->getStyle("K{$rowIdx}")->getNumberFormat()->setFormatCode('0%');

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$rowIdx}:J{$rowIdx}")->getFill()->applyFromArray([
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F8FAFC'],
                ]);
            }

            $sheet->getStyle("A{$rowIdx}")->getAlignment()->applyFromArray($center);
            $sheet->getStyle("B{$rowIdx}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("B{$rowIdx}")->getFont()->setBold(true);
            $sheet->getStyle("C{$rowIdx}:K{$rowIdx}")->getAlignment()->applyFromArray($center);

            $sheet->getStyle("F{$rowIdx}")->getFont()->setBold(true);
            $sheet->getStyle("G{$rowIdx}")->getFont()->getColor()->setRGB('15803D');
            $sheet->getStyle("H{$rowIdx}")->getFont()->getColor()->setRGB('B91C1C');

            $isGood = $persen >= 75;
            $sheet->getStyle("K{$rowIdx}")->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $isGood ? 'DCFCE7' : 'FEF9C3'],
                ],
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => $isGood ? '15803D' : 'A16207'],
                ],
            ]);

            $sheet->getRowDimension($rowIdx)->setRowHeight(20);
            $rowIdx++;
        }

        // ── Baris Total / Rata-Rata Keseluruhan ───────────────────────────────
        $countRows = $rows->count();
        if ($countRows > 0) {
            $totalHasil = $totalTuntas + $totalBelum;
            $persenAll = $totalHasil > 0 ? $totalTuntas / $totalHasil : 0.0;
            $rataAll = round($sumRata / $countRows, 1);

            $sheet->mergeCells("A{$rowIdx}:C{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'TOTAL / RATA-RATA KESELURUHAN');
            $sheet->setCellValue("D{$rowIdx}", $totalJadwal);
            $sheet->setCellValue("E{$rowIdx}", $totalPeserta);
            $sheet->setCellValue("F{$rowIdx}", $rataAll);
            $sheet->setCellValue("G{$rowIdx}", round((float) ($maxAll ?? 0), 1));
            $sheet->setCellValue("H{$rowIdx}", round((float) ($minAll ?? 0), 1));
            $sheet->setCellValue("I{$rowIdx}", $totalTuntas);
            $sheet->setCellValue("J{$rowIdx}", $totalBelum);
            $sheet->setCellValue("K{$rowIdx}", $persenAll);
            $sheet->getStyle("K{$rowIdx}")->getNumberFormat()->setFormatCode('0%');

            $sheet->getStyle("A{$rowIdx}:{$lastCol}{$rowIdx}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => '0F172A']],
                'alignment' => $center,
            ]);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getRowDimension($rowIdx)->setRowHeight(22);
            $lastTableRow = $rowIdx;
            $rowIdx += 2;

            $sheet->mergeCells("A{$rowIdx}:{$lastCol}{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'Keterangan: Warna hijau pada % Tuntas menandakan ketuntasan klasikal ≥ 75%; warna kuning menandakan < 75% (perlu evaluasi / remedial).');
            $sheet->getStyle("A{$rowIdx}")->getFont()->setItalic(true)->setSize(8.5)->getColor()->setRGB('64748B');
        } else {
            $sheet->mergeCells("A{$rowIdx}:{$lastCol}{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'Belum ada hasil ujian yang dapat direkap untuk filter ini.');
            $sheet->getStyle("A{$rowIdx}")->applyFromArray([
                'alignment' => $center,
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
            ]);
            $sheet->getRowDimension($rowIdx)->setRowHeight(26);
            $lastTableRow = $rowIdx;
        }

        // Border seluruh tabel
        $sheet->getStyle("A10:{$lastCol}{$lastTableRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Lebar kolom proporsional
        $widths = [
            'A' => 6,
            'B' => 30,
            'C' => 14,
            'D' => 9,
            'E' => 9,
            'F' => 11,
            'G' => 11,
            'H' => 11,
            'I' => 9,
            'J' => 9,
            'K' => 12,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $sheet->freezePane('A12');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, 'rekap-nilai-per-mapel-kelas.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
