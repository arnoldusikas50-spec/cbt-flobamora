<?php

namespace App\Services\Document;

use App\Enums\QuestionType;
use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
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
 * Laporan Hasil Ujian Excel (.xlsx) lengkap dengan:
 *   1. Sheet "Laporan Hasil Ujian" — kop sekolah, metadata ujian, header 2 baris
 *      berwarna, jawaban tiap butir PG (hijau benar / merah-oranye salah),
 *      rekap B/S/Skor PG, skor per jenis soal, evaluasi Asli/Katrol/Foul/Status/Remed,
 *      serta baris Kunci, Jml Benar, % Benar, dan Tingkat Kesukaran di bawah tabel.
 *   2. Sheet "Analisis Butir Soal" — indeks kesukaran (P), daya pembeda (D),
 *      distribusi opsi A–E, dan rekomendasi perbaikan butir.
 */
class LaporanNilaiExcelService
{
    /**
     * @param  Collection<int, ExamResult>  $results
     * @param  array<int, array<string, float>>  $rincian  keyed by exam_attempt_id
     */
    public function unduh(
        ExamSchedule $schedule,
        Collection $results,
        array $rincian,
        ?int $kelasId = null,
    ): StreamedResponse {
        $schedule->loadMissing([
            'questionBank.subject',
            'questionBank.teacher',
            'examType',
            'academicYear',
            'academicSemester',
        ]);

        $setting = AppSetting::instance();
        $bank = $schedule->questionBank;
        $kkm = $schedule->kkmEfektif();

        // Kumpulkan semua butir tampil dari bank soal (urut berdasarkan nomor).
        $allQuestions = $bank
            ? $bank->questions()->ditampilkan()->orderBy('number')->get()
            : collect();

        $pgQuestions = $allQuestions
            ->filter(fn (Question $q) => $q->question_type === QuestionType::SINGLE_CHOICE)
            ->values();

        $hasPgk = $allQuestions->contains(fn (Question $q) => in_array($q->question_type, [QuestionType::MULTIPLE_CHOICE, QuestionType::TRUE_FALSE_MATRIX], true));
        $hasJodoh = $allQuestions->contains(fn (Question $q) => $q->question_type === QuestionType::MATCHING);

        // Preload attempt beserta sesi, ruang, dan seluruh jawabannya.
        $attemptIds = $results->pluck('exam_attempt_id')->filter()->unique()->values()->all();
        $attempts = $attemptIds === []
            ? collect()
            : ExamAttempt::with(['examSession', 'examRoom', 'answers'])
                ->whereIn('id', $attemptIds)
                ->get()
                ->keyBy('id');

        // Hitung nama kelas untuk header metadata.
        $kelasLabel = 'Semua Kelas';
        if ($kelasId !== null && $kelasId > 0) {
            $kelasLabel = Classroom::find($kelasId)?->name ?? 'Kelas Terpilih';
        } elseif ($results->isNotEmpty()) {
            $namaKelas = $results->map(fn (ExamResult $r) => $r->student?->classroom?->name)->filter()->unique()->values();
            if ($namaKelas->count() === 1) {
                $kelasLabel = $namaKelas->first();
            }
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Bookman Old Style')->setSize(10);

        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Laporan Hasil Ujian');

        $this->buildLaporanSheet(
            $sheet1,
            $setting,
            $schedule,
            $kelasLabel,
            $results,
            $attempts,
            $rincian,
            $pgQuestions,
            $hasPgk,
            $hasJodoh,
            $kkm
        );

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Analisis Butir Soal');

        $this->buildAnalisisSheet(
            $sheet2,
            $setting,
            $schedule,
            $kelasLabel,
            $results,
            $attempts,
            $allQuestions
        );

        $spreadsheet->setActiveSheetIndex(0);

        $kodeMapel = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($bank?->code ?? 'jadwal-'.$schedule->id));
        $filename = 'laporan-nilai-'.trim((string) $kodeMapel, '-').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  Collection<int, ExamResult>  $results
     * @param  Collection<int, ExamAttempt>  $attempts
     * @param  array<int, array<string, float>>  $rincian
     * @param  Collection<int, Question>  $pgQuestions
     */
    private function buildLaporanSheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        AppSetting $setting,
        ExamSchedule $schedule,
        string $kelasLabel,
        Collection $results,
        Collection $attempts,
        array $rincian,
        Collection $pgQuestions,
        bool $hasPgk,
        bool $hasJodoh,
        float $kkm,
    ): void {
        $bank = $schedule->questionBank;
        $pgCount = $pgQuestions->count();

        // Tentukan kolom dinamis:
        // A..E = No, Peserta, Sesi & Ruang, Waktu, Durasi
        // PG items = pgCount kolom (mulai col 6)
        // Rekap PG = B, S, Skor (3 kolom)
        // Skor per Jenis = [PGK?], [JDH?], IS, ES
        // Evaluasi Nilai = Asli, Katrol, Foul, Status (4 kolom)
        // Remed = 1 kolom
        $jenisCols = [];
        if ($hasPgk) {
            $jenisCols[] = ['key' => 'pgk_total', 'label' => 'PGK'];
        }
        if ($hasJodoh) {
            $jenisCols[] = ['key' => 'jodohkan', 'label' => 'JDH'];
        }
        $jenisCols[] = ['key' => 'short_answer_score', 'label' => 'IS'];
        $jenisCols[] = ['key' => 'essay_score', 'label' => 'ES'];

        $colPgStart = 6;
        $colPgEnd = $pgCount > 0 ? $colPgStart + $pgCount - 1 : $colPgStart - 1;
        $colPgRekapStart = $colPgEnd + 1;
        $colPgRekapEnd = $colPgRekapStart + 2; // B, S, Skor
        $colJenisStart = $colPgRekapEnd + 1;
        $colJenisEnd = $colJenisStart + count($jenisCols) - 1;
        $colEvalStart = $colJenisEnd + 1;
        $colEvalEnd = $colEvalStart + 3; // Asli, Katrol, Foul, Status
        $colRemed = $colEvalEnd + 1;
        $lastColIdx = $colRemed;
        $lastCol = Coordinate::stringFromColumnIndex($lastColIdx);

        // ── Kop Laporan ───────────────────────────────────────────────────────
        $jenisUjian = strtoupper((string) ($schedule->examType?->name ?? 'UJIAN'));
        $tahun = $schedule->academicYear?->name ?? $setting->academicYear?->name ?? '-';
        $semester = $schedule->academicSemester?->semester ?? $setting->academicSemester?->semester ?? '-';
        $mapel = $bank?->subject?->name ?? $bank?->name ?? $schedule->title;
        $guru = $bank?->teacher?->name ?? '-';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($setting->namaSekolah()));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "LAPORAN HASIL UJIAN ({$jenisUjian})");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(19);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', "Tahun Pelajaran: {$tahun} | Semester: {$semester}");
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(8);

        $meta = [
            5 => ['MATA PELAJARAN', ': '.$mapel],
            6 => ['KELAS', ': '.$kelasLabel],
            7 => ['GURU PENGAMPU', ': '.$guru],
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

        // ── Header Tabel 2 Baris (Row 10 & 11) ────────────────────────────────
        $indigoFill = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']];
        $indigoFont = ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']];
        $center = ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true];

        $mergedFixed = [
            'A' => 'No',
            'B' => 'Peserta / Identitas',
            'C' => 'Sesi & Ruang',
            'D' => 'Waktu',
            'E' => 'Durasi',
        ];
        foreach ($mergedFixed as $col => $title) {
            $sheet->mergeCells("{$col}10:{$col}11");
            $sheet->setCellValue("{$col}10", $title);
            $sheet->getStyle("{$col}10:{$col}11")->applyFromArray([
                'fill' => $indigoFill,
                'font' => $indigoFont,
                'alignment' => $center,
            ]);
        }

        // Nomor Soal PG
        if ($pgCount > 0) {
            $pgStartL = Coordinate::stringFromColumnIndex($colPgStart);
            $pgEndL = Coordinate::stringFromColumnIndex($colPgEnd);
            $sheet->mergeCells("{$pgStartL}10:{$pgEndL}10");
            $sheet->setCellValue("{$pgStartL}10", 'Nomor Soal PG');
            $sheet->getStyle("{$pgStartL}10:{$pgEndL}10")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0E7FF']],
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '1E1B4B']],
                'alignment' => $center,
            ]);

            foreach ($pgQuestions as $idx => $q) {
                $colL = Coordinate::stringFromColumnIndex($colPgStart + $idx);
                $sheet->setCellValue("{$colL}11", (int) $q->number);
                $sheet->getStyle("{$colL}11")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0F172A']],
                    'alignment' => $center,
                ]);
            }
        }

        // Pilihan Ganda (B, S, Skor)
        $rekapStartL = Coordinate::stringFromColumnIndex($colPgRekapStart);
        $rekapEndL = Coordinate::stringFromColumnIndex($colPgRekapEnd);
        $sheet->mergeCells("{$rekapStartL}10:{$rekapEndL}10");
        $sheet->setCellValue("{$rekapStartL}10", 'Pilihan Ganda');
        $sheet->getStyle("{$rekapStartL}10:{$rekapEndL}10")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C7D2FE']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '1E1B4B']],
            'alignment' => $center,
        ]);
        foreach (['B', 'S', 'Skor'] as $offset => $lbl) {
            $colL = Coordinate::stringFromColumnIndex($colPgRekapStart + $offset);
            $sheet->setCellValue("{$colL}11", $lbl);
            $sheet->getStyle("{$colL}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E293B']],
                'alignment' => $center,
            ]);
        }

        // Skor per Jenis Soal
        $jStartL = Coordinate::stringFromColumnIndex($colJenisStart);
        $jEndL = Coordinate::stringFromColumnIndex($colJenisEnd);
        $sheet->mergeCells("{$jStartL}10:{$jEndL}10");
        $sheet->setCellValue("{$jStartL}10", 'Skor per Jenis Soal');
        $sheet->getStyle("{$jStartL}10:{$jEndL}10")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'A5F3FC']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '164E63']],
            'alignment' => $center,
        ]);
        foreach ($jenisCols as $offset => $jc) {
            $colL = Coordinate::stringFromColumnIndex($colJenisStart + $offset);
            $sheet->setCellValue("{$colL}11", $jc['label']);
            $sheet->getStyle("{$colL}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0C4A6E']],
                'alignment' => $center,
            ]);
        }

        // Evaluasi Nilai
        $evStartL = Coordinate::stringFromColumnIndex($colEvalStart);
        $evEndL = Coordinate::stringFromColumnIndex($colEvalEnd);
        $sheet->mergeCells("{$evStartL}10:{$evEndL}10");
        $sheet->setCellValue("{$evStartL}10", 'Evaluasi Nilai');
        $sheet->getStyle("{$evStartL}10:{$evEndL}10")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'CBD5E1']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '0F172A']],
            'alignment' => $center,
        ]);
        foreach (['Asli', 'Katrol', 'Foul', 'Status'] as $offset => $lbl) {
            $colL = Coordinate::stringFromColumnIndex($colEvalStart + $offset);
            $sheet->setCellValue("{$colL}11", $lbl);
            $sheet->getStyle("{$colL}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E293B']],
                'alignment' => $center,
            ]);
        }

        // Remed
        $remedL = Coordinate::stringFromColumnIndex($colRemed);
        $sheet->mergeCells("{$remedL}10:{$remedL}11");
        $sheet->setCellValue("{$remedL}10", 'Remed');
        $sheet->getStyle("{$remedL}10:{$remedL}11")->applyFromArray([
            'fill' => $indigoFill,
            'font' => $indigoFont,
            'alignment' => $center,
        ]);

        $sheet->getRowDimension(10)->setRowHeight(20);
        $sheet->getRowDimension(11)->setRowHeight(18);

        // ── Baris Data Peserta ────────────────────────────────────────────────
        $pgCorrectCount = array_fill(0, $pgCount, 0);
        $pgAnsweredCount = array_fill(0, $pgCount, 0);
        $rowIdx = 12;

        $fillBenar = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00E676']];
        $fillSalah = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF7043']];
        $fillRemed = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0E7FF']];

        foreach ($results->values() as $i => $res) {
            /** @var ExamAttempt|null $attempt */
            $attempt = $attempts->get((int) $res->exam_attempt_id);
            $answersByQ = $attempt ? $attempt->answers->keyBy('question_id') : collect();
            $bentuk = $rincian[(int) $res->exam_attempt_id] ?? [];

            $nama = $res->student?->name ?? 'Peserta #'.$res->student_id;
            $sesi = $attempt?->examSession?->name ?? '-';
            $ruang = $attempt?->examRoom?->name ?? '-';
            $sesiRuang = ($sesi !== '-' || $ruang !== '-') ? "{$sesi}\n{$ruang}" : '-';
            $waktu = $attempt?->started_at ? $attempt->started_at->format('H:i') : '-';
            $durasi = '-';
            if ($attempt?->started_at && $attempt?->completed_at) {
                $secs = max(0, (int) $attempt->started_at->diffInSeconds($attempt->completed_at));
                $durasi = sprintf('%02d:%02d', intdiv($secs, 60), $secs % 60);
            }

            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowIdx}", $nama, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowIdx}", $sesiRuang, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowIdx}", $waktu, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowIdx}", $durasi, DataType::TYPE_STRING);

            $sheet->getStyle("A{$rowIdx}")->getAlignment()->applyFromArray($center);
            $sheet->getStyle("B{$rowIdx}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("C{$rowIdx}:E{$rowIdx}")->getAlignment()->applyFromArray($center);

            $pgB = 0;
            $pgS = 0;
            foreach ($pgQuestions as $idx => $q) {
                $ans = $answersByQ->get($q->id);
                $huruf = $this->ekstrakHuruf($ans?->answer);
                $colL = Coordinate::stringFromColumnIndex($colPgStart + $idx);

                if ($huruf !== '') {
                    $sheet->setCellValueExplicit("{$colL}{$rowIdx}", $huruf, DataType::TYPE_STRING);
                    $pgAnsweredCount[$idx]++;
                    if ((bool) $ans->is_correct) {
                        $pgB++;
                        $pgCorrectCount[$idx]++;
                        $sheet->getStyle("{$colL}{$rowIdx}")->getFill()->applyFromArray($fillBenar);
                        $sheet->getStyle("{$colL}{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('064E3B');
                    } else {
                        $pgS++;
                        $sheet->getStyle("{$colL}{$rowIdx}")->getFill()->applyFromArray($fillSalah);
                        $sheet->getStyle("{$colL}{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                    }
                }
                $sheet->getStyle("{$colL}{$rowIdx}")->getAlignment()->applyFromArray($center);
            }

            // Rekap PG
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colPgRekapStart).$rowIdx, $pgB);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colPgRekapStart + 1).$rowIdx, $pgS);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colPgRekapStart + 2).$rowIdx, round((float) ($bentuk['pg'] ?? 0), 2));
            $sheet->getStyle("{$rekapStartL}{$rowIdx}:{$rekapEndL}{$rowIdx}")->getAlignment()->applyFromArray($center);

            // Skor per Jenis Soal
            foreach ($jenisCols as $offset => $jc) {
                $val = match ($jc['key']) {
                    'pgk_total' => (float) ($bentuk['pgk'] ?? 0) + (float) ($bentuk['pgkk'] ?? 0),
                    default => (float) ($bentuk[$jc['key']] ?? 0),
                };
                $colL = Coordinate::stringFromColumnIndex($colJenisStart + $offset);
                $sheet->setCellValue("{$colL}{$rowIdx}", round($val, 2));
                $sheet->getStyle("{$colL}{$rowIdx}")->getAlignment()->applyFromArray($center);
            }

            // Evaluasi Nilai
            $finalScore = (float) $res->final_score;
            $statusLabel = $finalScore >= $kkm ? 'Lulus' : 'Remidi';
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colEvalStart).$rowIdx, round((float) $res->raw_score, 2));
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colEvalStart + 1).$rowIdx, round($finalScore, 2));
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colEvalStart + 2).$rowIdx, (int) ($attempt?->violations_count ?? 0));
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colEvalStart + 3).$rowIdx, $statusLabel, DataType::TYPE_STRING);
            $sheet->getStyle("{$evStartL}{$rowIdx}:{$evEndL}{$rowIdx}")->getAlignment()->applyFromArray($center);

            $statusColL = Coordinate::stringFromColumnIndex($colEvalStart + 3);
            $sheet->getStyle("{$statusColL}{$rowIdx}")->getFont()->setBold(true)->getColor()
                ->setRGB($finalScore >= $kkm ? '15803D' : 'B91C1C');

            // Remed
            $sheet->setCellValue("{$remedL}{$rowIdx}", (int) ($attempt?->remedial_attempts ?? 0));
            $sheet->getStyle("{$remedL}{$rowIdx}")->applyFromArray([
                'fill' => $fillRemed,
                'alignment' => $center,
                'font' => ['bold' => true, 'color' => ['rgb' => '312E81']],
            ]);

            $sheet->getRowDimension($rowIdx)->setRowHeight(24);
            $rowIdx++;
        }

        $lastDataRow = max(12, $rowIdx - 1);

        // ── Ringkasan Analisis PG di bawah tabel ──────────────────────────────
        if ($pgCount > 0 && $results->isNotEmpty()) {
            $summaryFill = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']];
            $totalPeserta = $results->count();

            $rowsSummary = [
                'Kunci Jawaban' => fn (int $idx, Question $q) => $this->ekstrakHuruf($q->answer_key),
                'Jml Benar' => fn (int $idx) => $pgCorrectCount[$idx],
                '% Benar' => fn (int $idx) => $totalPeserta > 0
                    ? round(($pgCorrectCount[$idx] / $totalPeserta) * 100, 1).'%'
                    : '0%',
                'Kesukaran' => function (int $idx) use ($totalPeserta, $pgCorrectCount) {
                    $p = $totalPeserta > 0 ? $pgCorrectCount[$idx] / $totalPeserta : 0;

                    return $p > 0.7 ? 'M' : ($p >= 0.3 ? 'Sd' : 'Sk');
                },
            ];

            foreach ($rowsSummary as $label => $fn) {
                $sheet->mergeCells("A{$rowIdx}:E{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", $label);
                $sheet->getStyle("A{$rowIdx}:E{$rowIdx}")->applyFromArray([
                    'fill' => $summaryFill,
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '334155']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                foreach ($pgQuestions as $idx => $q) {
                    $colL = Coordinate::stringFromColumnIndex($colPgStart + $idx);
                    $sheet->setCellValueExplicit("{$colL}{$rowIdx}", (string) $fn($idx, $q), DataType::TYPE_STRING);
                    $sheet->getStyle("{$colL}{$rowIdx}")->applyFromArray([
                        'fill' => $summaryFill,
                        'font' => ['bold' => $label === 'Kunci Jawaban', 'size' => 8, 'color' => ['rgb' => '0F172A']],
                        'alignment' => $center,
                    ]);
                }

                $sheet->getStyle("{$rekapStartL}{$rowIdx}:{$remedL}{$rowIdx}")->getFill()->applyFromArray($summaryFill);
                $sheet->getRowDimension($rowIdx)->setRowHeight(17);
                $rowIdx++;
            }

            $sheet->getRowDimension($rowIdx)->setRowHeight(6);
            $sheet->mergeCells("A{$rowIdx}:{$lastCol}{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'Keterangan Kesukaran: M = Mudah (>70%) · Sd = Sedang (30–70%) · Sk = Sukar (<30%) · Hijau = Benar · Oranye = Salah · Kosong = Tidak Dijawab');
            $sheet->getStyle("A{$rowIdx}")->getFont()->setItalic(true)->setSize(8)->getColor()->setRGB('64748B');
            $lastTableRow = $rowIdx - 1;
        } else {
            $lastTableRow = $lastDataRow;
        }

        // Border seluruh tabel
        $sheet->getStyle("A10:{$lastCol}{$lastTableRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Lebar kolom rapi
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(14);
        $sheet->getColumnDimension('D')->setWidth(8);
        $sheet->getColumnDimension('E')->setWidth(8);
        for ($c = $colPgStart; $c <= $colPgEnd; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(4.2);
        }
        for ($c = $colPgRekapStart; $c <= $colEvalEnd; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(7.5);
        }
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($colEvalEnd))->setWidth(9.5); // Status
        $sheet->getColumnDimension($remedL)->setWidth(7);

        // Freeze pane agar No & Nama tetap terlihat saat scroll ke kanan/bawah
        $sheet->freezePane('C12');

        // Pengaturan cetak Landscape fit-to-width
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
    }

    /**
     * Sheet 2: Analisis Butir Soal Klasik (P, D, Distribusi Opsi, Rekomendasi).
     *
     * @param  Collection<int, ExamResult>  $results
     * @param  Collection<int, ExamAttempt>  $attempts
     * @param  Collection<int, Question>  $allQuestions
     */
    private function buildAnalisisSheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        AppSetting $setting,
        ExamSchedule $schedule,
        string $kelasLabel,
        Collection $results,
        Collection $attempts,
        Collection $allQuestions,
    ): void {
        $bank = $schedule->questionBank;
        $mapel = $bank?->subject?->name ?? $bank?->name ?? $schedule->title;
        $lastCol = 'Q';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($setting->namaSekolah()));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "ANALISIS BUTIR SOAL — {$mapel} ({$kelasLabel})");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(8);

        $headers = [
            'No', 'Jenis', 'Kunci', 'Peserta', 'Benar', 'Salah', 'Kosong',
            'Indeks (P)', 'Tingkat Kesukaran', 'Daya Beda (D)', 'Kategori D',
            'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Rekomendasi',
        ];
        foreach ($headers as $c => $title) {
            $colL = Coordinate::stringFromColumnIndex($c + 1);
            $sheet->setCellValue("{$colL}4", $title);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        // Kelompok atas 27% & bawah 27% berdasarkan raw_score untuk daya pembeda (D)
        $sortedResults = $results->sortByDesc('raw_score')->values();
        $total = $sortedResults->count();
        $groupSize = $total >= 4 ? max(1, (int) round($total * 0.27)) : 0;
        $upperIds = $groupSize > 0 ? $sortedResults->take($groupSize)->pluck('exam_attempt_id')->all() : [];
        $lowerIds = $groupSize > 0 ? $sortedResults->take(-$groupSize)->pluck('exam_attempt_id')->all() : [];

        $rowIdx = 5;
        foreach ($allQuestions as $q) {
            $benar = 0;
            $salah = 0;
            $kosong = 0;
            $upperBenar = 0;
            $lowerBenar = 0;
            $opsiDist = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0];
            $isPg = $q->question_type === QuestionType::SINGLE_CHOICE;

            foreach ($sortedResults as $res) {
                $aid = (int) $res->exam_attempt_id;
                $ans = $attempts->get($aid)?->answers->firstWhere('question_id', $q->id);
                if (! $ans || $ans->answer === null || $ans->answer === '' || $ans->answer === []) {
                    $kosong++;

                    continue;
                }
                if ((bool) $ans->is_correct) {
                    $benar++;
                    if (in_array($aid, $upperIds, true)) {
                        $upperBenar++;
                    }
                    if (in_array($aid, $lowerIds, true)) {
                        $lowerBenar++;
                    }
                } else {
                    $salah++;
                }

                if ($isPg) {
                    $h = $this->ekstrakHuruf($ans->answer);
                    if (isset($opsiDist[$h])) {
                        $opsiDist[$h]++;
                    }
                }
            }

            $p = $total > 0 ? round($benar / $total, 2) : 0.0;
            $katP = $p > 0.7 ? 'Mudah' : ($p >= 0.3 ? 'Sedang' : 'Sukar');

            $d = $groupSize > 0 ? round(($upperBenar - $lowerBenar) / $groupSize, 2) : 0.0;
            $katD = $groupSize === 0
                ? 'Data kurang'
                : ($d >= 0.4 ? 'Baik Sekali' : ($d >= 0.3 ? 'Baik' : ($d >= 0.2 ? 'Cukup' : 'Jelek')));

            $rekom = $groupSize === 0
                ? 'Data < 4'
                : ($d >= 0.3 && $p >= 0.2 && $p <= 0.85
                    ? 'Pertahankan'
                    : ($d < 0.2 ? 'Revisi / Buang' : 'Revisi Redaksi'));

            $kunci = $isPg ? $this->ekstrakHuruf($q->answer_key) : '-';
            $jenisLabel = strtoupper((string) ($q->question_type?->value ?? $q->question_type));

            $vals = [
                (int) $q->number, $jenisLabel, $kunci, $total, $benar, $salah, $kosong,
                $p, $katP, $d, $katD,
                $isPg ? $opsiDist['A'] : '-', $isPg ? $opsiDist['B'] : '-', $isPg ? $opsiDist['C'] : '-',
                $isPg ? $opsiDist['D'] : '-', $isPg ? $opsiDist['E'] : '-', $rekom,
            ];
            foreach ($vals as $c => $v) {
                $colL = Coordinate::stringFromColumnIndex($c + 1);
                $sheet->setCellValue("{$colL}{$rowIdx}", $v);
            }

            $sheet->getStyle("A{$rowIdx}:{$lastCol}{$rowIdx}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $rekomColor = match ($rekom) {
                'Pertahankan' => 'DCFCE7',
                'Revisi / Buang' => 'FEE2E2',
                default => 'FEF9C3',
            };
            if ($groupSize > 0) {
                $sheet->getStyle("Q{$rowIdx}")->getFill()->applyFromArray([
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $rekomColor],
                ]);
            }

            $sheet->getRowDimension($rowIdx)->setRowHeight(19);
            $rowIdx++;
        }

        $lastRow = max(5, $rowIdx - 1);
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        foreach (range(1, 17) as $c) {
            $colL = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colL)->setWidth(match ($c) {
                1 => 6,
                2, 3, 4, 5, 6, 7 => 8,
                8, 10 => 10,
                9, 11 => 15,
                17 => 16,
                default => 7,
            });
        }
        $sheet->freezePane('A5');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
    }

    private function ekstrakHuruf(mixed $raw): string
    {
        if (is_array($raw)) {
            $raw = reset($raw);
        } elseif (is_string($raw)) {
            $trim = trim($raw);
            if ($trim !== '' && str_starts_with($trim, '[')) {
                $decoded = json_decode($trim, true);
                if (is_array($decoded)) {
                    $raw = reset($decoded);
                }
            }
        }

        $val = strtoupper(trim((string) ($raw ?? '')));

        return in_array($val, ['A', 'B', 'C', 'D', 'E'], true) ? $val : '';
    }
}
