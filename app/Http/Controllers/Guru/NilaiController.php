<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Nilai\ImporNilaiCbtAction;
use App\Actions\Nilai\SimpanNilaiAkhirAction;
use App\Actions\Nilai\SimpanNilaiProsesAction;
use App\Actions\Nilai\SimpanNilaiSumatifAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\DocumentPdfService;
use App\Services\NilaiGuruService;
use App\Services\PenugasanGuruService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buku nilai guru — port CI4 Controllers/Guru/Nilai.php.
 *
 * Versi awal port ini hanya merender kerangka: tiga endpoint simpan membalas
 * `success: true` tanpa menulis apa pun, dan tabel siswa diisi angka 80/85 tetap.
 * Seluruh angka kini datang dari (dan ditulis ke) ledger `nilai_guru`, dan tulisan
 * dibatasi pada mapel × kelas yang benar-benar diampu guru.
 */
class NilaiController extends Controller
{
    public function __construct(
        private PenugasanGuruService $penugasan,
        private NilaiGuruService $nilai,
        private SimpanNilaiProsesAction $simpanProses,
        private SimpanNilaiSumatifAction $simpanSumatif,
        private SimpanNilaiAkhirAction $simpanAkhir,
        private ImporNilaiCbtAction $imporCbt
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null, 403, 'Harus login untuk membuka buku nilai.');

        $bebas = $this->penugasan->bebas($user);
        $guru = $bebas ? $this->guruTerpilih($request, $user) : $this->guruTarget($request)[1];

        if ($guru === null) {
            // Admin/panitia yang akunnya belum tertaut data guru dan belum memilih dari
            // dropdown: tampilkan halaman kosong dengan pemilih guru, bukan 403.
            $mapelKelas = collect();
            $periode = ['tahun' => 0, 'semester' => 0];
        } else {
            [$mapelKelas, $periode] = $this->daftarPenugasan($guru);
        }

        return view('guru.nilai.index', [
            'mapelKelas' => $mapelKelas,
            'judul' => 'Pengelolaan Nilai',
            'subjudul' => 'Penilaian Kurikulum Merdeka',
            'gurus' => $bebas ? Teacher::query()->orderBy('name')->get() : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'isAdmin' => $user->role === 'admin',
            'isPanitia' => $user->role === 'panitia',
            'guru' => $guru,
            'periode' => $periode,
            'tahunAjaran' => $periode['tahun'] > 0
                ? (trim((string) preg_replace('/^Tahun Pelajaran\s*/i', '', (string) AcademicYear::query()->whereKey($periode['tahun'])->value('name'))) ?: null)
                : null,
            'semesterNama' => $periode['semester'] > 0
                ? (ucfirst(strtolower(trim((string) AcademicSemester::query()->whereKey($periode['semester'])->value('semester')))) ?: null)
                : null,
        ]);
    }

    /**
     * Daftar penugasan guru beserta progres pengisian ledger (1 kueri agregat, tanpa N+1).
     *
     * @return array{0: Collection<int, object>, 1: array{tahun: int, semester: int}}
     */
    private function daftarPenugasan(Teacher $guru): array
    {
        $periode = $this->nilai->periode();

        $subjek = Subject::query()->get()->keyBy('id');
        $pasangan = $this->penugasan->pasangan($guru, $periode);
        $idsKelas = $pasangan->pluck('classroom_id')->unique();
        $idsMapel = $pasangan->pluck('subject_id')->unique();
        $kelas = Classroom::query()->whereIn('id', $idsKelas)->orderBy('name')->get()->keyBy('id');
        $jumlahSiswa = Classroom::query()
            ->whereIn('id', $idsKelas)
            ->withCount('students')
            ->get()
            ->keyBy('id')
            ->map(fn (Classroom $c) => (int) $c->students_count);

        // TP milik guru ini atau master sekolah pada mapel & periode aktif yang cocok tingkat kelas.
        $tpSemua = CapaianPembelajaran::query()
            ->dipakaiOleh($guru->id)
            ->berlakuPada($periode['tahun'], $periode['semester'])
            ->where('is_active', true)
            ->whereIn('mapel_id', $idsMapel)
            ->get(['id', 'mapel_id', 'tingkat', 'fase']);

        // Satu kueri agregat untuk seluruh pasangan mapel × kelas × jenis (hilangkan N+1).
        $agregat = ($idsKelas->isEmpty() || $idsMapel->isEmpty())
            ? collect()
            : DB::table('nilai_guru')
                ->where('academic_year_id', $periode['tahun'])
                ->where('academic_semester_id', $periode['semester'])
                ->whereIn('subject_id', $idsMapel)
                ->whereIn('classroom_id', $idsKelas)
                ->selectRaw('subject_id, classroom_id, jenis, COUNT(DISTINCT student_id) AS jml_siswa, COUNT(*) AS jml_sel')
                ->groupBy('subject_id', 'classroom_id', 'jenis')
                ->get()
                ->keyBy(fn ($r) => "{$r->subject_id}_{$r->classroom_id}_{$r->jenis}");

        $mapelKelas = collect();

        foreach ($pasangan as $p) {
            $subjectId = (int) $p['subject_id'];
            $classroomId = (int) $p['classroom_id'];
            $total = (int) ($jumlahSiswa[$classroomId] ?? 0);
            $levelKelas = (string) ($kelas[$classroomId]?->level ?? '');
            $jumlahTp = $tpSemua
                ->filter(fn (CapaianPembelajaran $tp) => (int) $tp->mapel_id === $subjectId)
                ->filter(fn (CapaianPembelajaran $tp) => CapaianPembelajaran::cocokUntukKelas($tp->tingkat, $tp->fase, $levelKelas))
                ->count();

            $rowProses = $agregat->get("{$subjectId}_{$classroomId}_proses");
            $rowSts = $agregat->get("{$subjectId}_{$classroomId}_sts");
            $rowSas = $agregat->get("{$subjectId}_{$classroomId}_sas");
            $rowAkhir = $agregat->get("{$subjectId}_{$classroomId}_akhir");

            $targetSelProses = $total * $jumlahTp;
            $selProses = min((int) ($rowProses->jml_sel ?? 0), $targetSelProses);
            $siswaProses = min((int) ($rowProses->jml_siswa ?? 0), $total);
            $persenProses = $targetSelProses > 0
                ? (int) round(($selProses / $targetSelProses) * 100)
                : 0;

            $siswaSts = min((int) ($rowSts->jml_siswa ?? 0), $total);
            $siswaSas = min((int) ($rowSas->jml_siswa ?? 0), $total);
            $siswaAkhir = min((int) ($rowAkhir->jml_siswa ?? 0), $total);

            $persenDariSiswa = fn (int $n): int => $total > 0 ? (int) round(($n / $total) * 100) : 0;

            $mapelKelas->push((object) [
                'id_mapel' => $subjectId,
                'id_kelas' => $classroomId,
                'nama_mapel' => (string) ($subjek[$subjectId]?->name ?? '—'),
                'kode_mapel' => (string) ($subjek[$subjectId]?->code ?? '-'),
                'nama_kelas' => (string) ($kelas[$classroomId]?->name ?? '—'),
                'level' => $levelKelas,
                'progress' => [
                    'persen' => $persenProses,
                    'sudah_proses' => $siswaProses,
                    'sel_proses' => $selProses,
                    'target_sel_proses' => $targetSelProses,
                    'total_siswa' => $total,
                    'total_tp' => (int) $jumlahTp,
                    'sudah_sts' => $siswaSts,
                    'persen_sts' => $persenDariSiswa($siswaSts),
                    'sudah_sas' => $siswaSas,
                    'persen_sas' => $persenDariSiswa($siswaSas),
                    'sudah_akhir' => $siswaAkhir,
                    'persen_akhir' => $persenDariSiswa($siswaAkhir),
                ],
            ]);
        }

        return [$mapelKelas, $periode];
    }

    public function inputProses(Request $request): View
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();

        return view('guru.nilai.input_proses', $konteks + [
            'judul' => 'Input Nilai Formatif (Harian)',
            'listTp' => $this->tpUntuk($konteks['subject_id'], $guru->id, (string) $konteks['kelas']->level, $periode),
            'terisi' => $this->nilai->proses($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']),
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
        ]);
    }

    /**
     * Unduh Excel (.xlsx) Nilai Formatif (Proses) lengkap dengan baris
     * Rata-rata / Tertinggi / Terendah serta sheet Daftar Tujuan Pembelajaran.
     */
    public function prosesExcel(Request $request): StreamedResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $listTp = $this->tpUntuk($konteks['subject_id'], $guru->id, (string) $konteks['kelas']->level, $periode)->values();
        $terisi = $this->nilai->proses($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']);
        $siswa = $konteks['siswa']->values();
        $kkm = $this->kkm($konteks['subject_id']);

        $setting = AppSetting::instance();
        $tahun = AcademicYear::query()->whereKey($periode['tahun'])->value('name')
            ?? $setting->academicYear?->name
            ?? '-';
        $semester = AcademicSemester::query()->whereKey($periode['semester'])->value('semester')
            ?? $setting->academicSemester?->semester
            ?? '-';

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai Formatif');

        $tpCount = $listTp->count();
        $colTpStart = 4; // D
        $colTpEnd = $tpCount > 0 ? $colTpStart + $tpCount - 1 : $colTpStart - 1;
        $colRerata = max(4, $colTpEnd + 1);
        $lastCol = Coordinate::stringFromColumnIndex($colRerata);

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
        $sheet->setCellValue('A2', 'DAFTAR NILAI FORMATIF (PROSES)');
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
            5 => ['MATA PELAJARAN', ': '.$konteks['namaMapel']],
            6 => ['KELAS', ': '.$konteks['namaKelas']],
            7 => ['GURU PENGAMPU', ': '.$guru->name],
            8 => ['KKM / TANGGAL', ': '.$kkm.'  |  '.now()->format('d/m/Y, H.i.s')],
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
        foreach (['A' => 'No', 'B' => 'NISN', 'C' => 'Nama Siswa'] as $col => $title) {
            $sheet->mergeCells("{$col}10:{$col}11");
            $sheet->setCellValue("{$col}10", $title);
            $sheet->getStyle("{$col}10:{$col}11")->applyFromArray([
                'fill' => $indigoFill,
                'font' => $indigoFont,
                'alignment' => $center,
            ]);
        }

        if ($tpCount > 0) {
            $tpStartL = Coordinate::stringFromColumnIndex($colTpStart);
            $tpEndL = Coordinate::stringFromColumnIndex($colTpEnd);
            $sheet->mergeCells("{$tpStartL}10:{$tpEndL}10");
            $sheet->setCellValue("{$tpStartL}10", 'Tujuan Pembelajaran (TP)');
            $sheet->getStyle("{$tpStartL}10:{$tpEndL}10")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C7D2FE']],
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '1E1B4B']],
                'alignment' => $center,
            ]);

            foreach ($listTp as $idx => $tp) {
                $colL = Coordinate::stringFromColumnIndex($colTpStart + $idx);
                $sheet->setCellValueExplicit("{$colL}11", (string) $tp->kode, DataType::TYPE_STRING);
                $sheet->getStyle("{$colL}11")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E293B']],
                    'alignment' => $center,
                ]);
            }
        }

        $rerataL = Coordinate::stringFromColumnIndex($colRerata);
        $sheet->mergeCells("{$rerataL}10:{$rerataL}11");
        $sheet->setCellValue("{$rerataL}10", 'Rerata');
        $sheet->getStyle("{$rerataL}10:{$rerataL}11")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '10B981']],
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => $center,
        ]);

        $sheet->getRowDimension(10)->setRowHeight(21);
        $sheet->getRowDimension(11)->setRowHeight(20);

        // ── Baris Data Siswa ──────────────────────────────────────────────────
        $rowIdx = 12;
        foreach ($siswa as $i => $s) {
            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowIdx}", (string) ($s->nisn ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowIdx}", (string) $s->name, DataType::TYPE_STRING);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$rowIdx}:C{$rowIdx}")->getFill()->applyFromArray([
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F8FAFC'],
                ]);
            }

            $sheet->getStyle("A{$rowIdx}:B{$rowIdx}")->getAlignment()->applyFromArray($center);
            $sheet->getStyle("C{$rowIdx}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("C{$rowIdx}")->getFont()->setBold(true);

            foreach ($listTp as $idx => $tp) {
                $colL = Coordinate::stringFromColumnIndex($colTpStart + $idx);
                $row = $terisi->get($s->id.'_'.$tp->id);
                if ($row !== null) {
                    $val = round((float) $row->nilai, 2);
                    $sheet->setCellValue("{$colL}{$rowIdx}", $val);
                    $sheet->getStyle("{$colL}{$rowIdx}")->getNumberFormat()->setFormatCode('0.##');
                    if ($val < $kkm) {
                        $sheet->getStyle("{$colL}{$rowIdx}")->getFill()->applyFromArray([
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'FEE2E2'],
                        ]);
                        $sheet->getStyle("{$colL}{$rowIdx}")->getFont()->getColor()->setRGB('B91C1C');
                    }
                }
                $sheet->getStyle("{$colL}{$rowIdx}")->getAlignment()->applyFromArray($center);
            }

            if ($tpCount > 0) {
                $tpStartL = Coordinate::stringFromColumnIndex($colTpStart);
                $tpEndL = Coordinate::stringFromColumnIndex($colTpEnd);
                $sheet->setCellValue("{$rerataL}{$rowIdx}", "=IF(COUNT({$tpStartL}{$rowIdx}:{$tpEndL}{$rowIdx})>0,AVERAGE({$tpStartL}{$rowIdx}:{$tpEndL}{$rowIdx}),\"\")");
                $sheet->getStyle("{$rerataL}{$rowIdx}")->getNumberFormat()->setFormatCode('0.00');
            }
            $sheet->getStyle("{$rerataL}{$rowIdx}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
                'font' => ['bold' => true, 'color' => ['rgb' => '047857']],
                'alignment' => $center,
            ]);

            $sheet->getRowDimension($rowIdx)->setRowHeight(20);
            $rowIdx++;
        }

        $lastDataRow = max(12, $rowIdx - 1);

        // ── Ringkasan Kelas (Rata-rata / Tertinggi / Terendah) ────────────────
        if ($siswa->isNotEmpty() && $tpCount > 0) {
            $summaryDefs = [
                'RATA-RATA KELAS' => 'AVERAGE',
                'NILAI TERTINGGI' => 'MAX',
                'NILAI TERENDAH' => 'MIN',
            ];
            foreach ($summaryDefs as $label => $fn) {
                $sheet->mergeCells("A{$rowIdx}:C{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", $label);
                $sheet->getStyle("A{$rowIdx}:C{$rowIdx}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                for ($c = $colTpStart; $c <= $colRerata; $c++) {
                    $colL = Coordinate::stringFromColumnIndex($c);
                    $sheet->setCellValue("{$colL}{$rowIdx}", "=IF(COUNT({$colL}12:{$colL}{$lastDataRow})>0,{$fn}({$colL}12:{$colL}{$lastDataRow}),\"\")");
                    $sheet->getStyle("{$colL}{$rowIdx}")->getNumberFormat()->setFormatCode('0.00');
                    $sheet->getStyle("{$colL}{$rowIdx}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                        'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0F172A']],
                        'alignment' => $center,
                    ]);
                }
                $sheet->getRowDimension($rowIdx)->setRowHeight(19);
                $rowIdx++;
            }
            $lastTableRow = $rowIdx - 1;
        } else {
            $lastTableRow = $lastDataRow;
        }

        $sheet->getStyle("A10:{$lastCol}{$lastTableRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(14);
        $sheet->getColumnDimension('C')->setWidth(28);
        for ($c = $colTpStart; $c <= $colTpEnd; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(10);
        }
        $sheet->getColumnDimension($rerataL)->setWidth(11);

        $sheet->freezePane('D12');
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        // ── Sheet 2: Daftar Keterangan Tujuan Pembelajaran ────────────────────
        $sheetTp = $spreadsheet->createSheet();
        $sheetTp->setTitle('Daftar TP');
        $sheetTp->mergeCells('A1:C1');
        $sheetTp->setCellValue('A1', "DAFTAR TUJUAN PEMBELAJARAN — {$konteks['namaMapel']} ({$konteks['namaKelas']})");
        $sheetTp->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0F172A']],
            'alignment' => $center,
        ]);
        $sheetTp->getRowDimension(1)->setRowHeight(22);

        foreach (['A' => 'No', 'B' => 'Kode TP', 'C' => 'Deskripsi Tujuan Pembelajaran'] as $col => $title) {
            $sheetTp->setCellValue("{$col}3", $title);
        }
        $sheetTp->getStyle('A3:C3')->applyFromArray([
            'fill' => $indigoFill,
            'font' => $indigoFont,
            'alignment' => $center,
        ]);
        $sheetTp->getRowDimension(3)->setRowHeight(20);

        $rTp = 4;
        foreach ($listTp as $idx => $tp) {
            $sheetTp->setCellValue("A{$rTp}", $idx + 1);
            $sheetTp->setCellValueExplicit("B{$rTp}", (string) $tp->kode, DataType::TYPE_STRING);
            $sheetTp->setCellValueExplicit("C{$rTp}", (string) $tp->deskripsi, DataType::TYPE_STRING);
            $sheetTp->getStyle("A{$rTp}:B{$rTp}")->getAlignment()->applyFromArray($center);
            $sheetTp->getStyle("C{$rTp}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheetTp->getRowDimension($rTp)->setRowHeight(22);
            $rTp++;
        }
        if ($rTp > 4) {
            $sheetTp->getStyle('A3:C'.($rTp - 1))->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
        }
        $sheetTp->getColumnDimension('A')->setWidth(6);
        $sheetTp->getColumnDimension('B')->setWidth(16);
        $sheetTp->getColumnDimension('C')->setWidth(75);
        $sheetTp->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $spreadsheet->setActiveSheetIndex(0);

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $konteks['namaMapel'].'-'.$konteks['namaKelas']);
        $filename = 'nilai-formatif-'.trim((string) $slug, '-').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function inputSts(Request $request): View
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $jadwal = $this->kandidatJadwal($guru, $konteks, 'sts');
        $sumberNilai = $request->query('sumber_nilai') === ImporNilaiCbtAction::SUMBER_ASLI
            ? ImporNilaiCbtAction::SUMBER_ASLI
            : ImporNilaiCbtAction::SUMBER_KATROL;

        return view('guru.nilai.input_sts', $konteks + [
            'judul' => 'Input Nilai Sumatif Tengah Semester (STS)',
            'terisi' => $this->nilai->sumatif('sts', $konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']),
            'cbt' => $this->imporCbt->pratinjau($jadwal, $konteks['classroom_id'], $sumberNilai),
            'jadwal' => $jadwal,
            'sumberNilai' => $sumberNilai,
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
        ]);
    }

    public function inputAkhir(Request $request): View
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $jadwal = $this->kandidatJadwal($guru, $konteks, 'sas');
        $bobot = $this->bobotTerpilih($konteks, $periode);
        $sumberNilai = $request->query('sumber_nilai') === ImporNilaiCbtAction::SUMBER_ASLI
            ? ImporNilaiCbtAction::SUMBER_ASLI
            : ImporNilaiCbtAction::SUMBER_KATROL;

        return view('guru.nilai.input_akhir', $konteks + [
            'judul' => 'Rekap Nilai & Rapor Akhir Semester',
            'rekap' => $this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester'], $bobot),
            'bobot' => $bobot,
            'jadwal' => $jadwal,
            'sumberNilai' => $sumberNilai,
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
        ]);
    }

    /**
     * Unduh template Excel (.xlsx) siap input/paste ke e-Rapor Kemendikbud:
     *   - Sheet 1 "Import e-Rapor"     : No, NISN, Nama Siswa, Nilai Akhir (bulat 0–100),
     *                                    Capaian Kompetensi Tertinggi (≤300 char),
     *                                    Perlu Peningkatan (≤300 char).
     *   - Sheet 2 "Rincian Komponen"   : Sumatif LM (TP), STS, SAS, Praktik, Nilai Asli (desimal),
     *                                    Nilai Rapor (bulat), beserta metadata bobot & KKTP.
     */
    public function akhirEraporExcel(Request $request): StreamedResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $bobot = $this->bobotTerpilih($konteks, $periode);
        $kktp = (float) $this->kkm($konteks['subject_id']);
        $rekap = $this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester'], $bobot);
        $siswa = $konteks['siswa']->values();

        $setting = AppSetting::instance();
        $tahun = AcademicYear::query()->whereKey($periode['tahun'])->value('name')
            ?? $setting->academicYear?->name
            ?? '-';
        $semester = AcademicSemester::query()->whereKey($periode['semester'])->value('semester')
            ?? $setting->academicSemester?->semester
            ?? '-';

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $center = ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true];
        $indigoFill = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']];
        $indigoFont = ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']];

        // ── Sheet 1: Import e-Rapor ───────────────────────────────────────────
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import e-Rapor');
        $lastCol = 'F';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($setting->namaSekolah()));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'FORMAT NILAI AKHIR SIAP INPUT e-RAPOR KEMENDIKBUD (KURIKULUM MERDEKA)');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '334155']],
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', "Mapel: {$konteks['namaMapel']}  |  Kelas: {$konteks['namaKelas']}  |  Tahun: {$tahun} ({$semester})  |  KKTP: {$kktp}");
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '475569']],
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(3)->setRowHeight(17);
        $sheet->getRowDimension(4)->setRowHeight(8);

        $headers = [
            'A' => 'No',
            'B' => 'NISN',
            'C' => 'Nama Siswa',
            'D' => 'Nilai Akhir (Bulat)',
            'E' => 'Capaian Kompetensi Tertinggi (≤300 char)',
            'F' => 'Perlu Peningkatan (≤300 char)',
        ];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}5", $title);
        }
        $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
            'fill' => $indigoFill,
            'font' => $indigoFont,
            'alignment' => $center,
        ]);
        $sheet->getRowDimension(5)->setRowHeight(28);

        $rowIdx = 6;
        foreach ($siswa as $i => $s) {
            $r = $rekap->get($s->id);
            $naRaw = $r['nilai_akhir'] ?? null;
            $naBulat = $naRaw === null ? null : (int) round((float) $naRaw, 0);
            $desk = \App\Models\NilaiGuru::deskripsiTerpisah(
                $r['tertinggi'] ?? null,
                $r['terendah'] ?? null,
                $r['nilai_tertinggi'] ?? null,
                $r['nilai_terendah'] ?? null,
                $kktp,
                300,
            );

            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowIdx}", (string) ($s->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowIdx}", (string) $s->name, DataType::TYPE_STRING);
            if ($naBulat !== null) {
                $sheet->setCellValue("D{$rowIdx}", $naBulat);
                $sheet->getStyle("D{$rowIdx}")->getNumberFormat()->setFormatCode('0');
            }
            $sheet->setCellValueExplicit("E{$rowIdx}", $desk['tinggi'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$rowIdx}", $desk['rendah'], DataType::TYPE_STRING);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$rowIdx}:F{$rowIdx}")->getFill()->applyFromArray([
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F8FAFC'],
                ]);
            }

            $sheet->getStyle("A{$rowIdx}:B{$rowIdx}")->getAlignment()->applyFromArray($center);
            $sheet->getStyle("C{$rowIdx}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("C{$rowIdx}")->getFont()->setBold(true);
            $sheet->getStyle("D{$rowIdx}")->applyFromArray([
                'alignment' => $center,
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => ($naBulat !== null && $naBulat < $kktp) ? 'B91C1C' : '047857'],
                ],
            ]);
            $sheet->getStyle("E{$rowIdx}:F{$rowIdx}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("E{$rowIdx}:F{$rowIdx}")->getFont()->setSize(9);

            $sheet->getRowDimension($rowIdx)->setRowHeight(32);
            $rowIdx++;
        }

        $lastRow = max(6, $rowIdx - 1);
        $sheet->getStyle("A5:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        foreach (['A' => 5, 'B' => 15, 'C' => 28, 'D' => 14, 'E' => 46, 'F' => 46] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('D6');
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        // ── Sheet 2: Rincian Komponen ─────────────────────────────────────────
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rincian Komponen');
        $lastCol2 = 'I';

        $sheet2->mergeCells("A1:{$lastCol2}1");
        $sheet2->setCellValue('A1', "RINCIAN KOMPONEN NILAI AKHIR — {$konteks['namaMapel']} ({$konteks['namaKelas']})");
        $sheet2->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0F172A']],
            'alignment' => $center,
        ]);
        $sheet2->getRowDimension(1)->setRowHeight(22);

        $sheet2->mergeCells("A2:{$lastCol2}2");
        $sheet2->setCellValue('A2', "Bobot: Sumatif LM (TP) {$bobot['proses']}%  |  STS {$bobot['sts']}%  |  SAS {$bobot['sas']}%  |  Praktik {$bobot['praktik']}%  |  KKTP {$kktp}");
        $sheet2->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '475569']],
            'alignment' => $center,
        ]);
        $sheet2->getRowDimension(2)->setRowHeight(17);

        $headers2 = [
            'A' => 'No',
            'B' => 'NISN',
            'C' => 'Nama Siswa',
            'D' => 'Sumatif LM (TP)',
            'E' => 'STS',
            'F' => 'SAS',
            'G' => 'Praktik',
            'H' => 'Nilai Asli (Desimal)',
            'I' => 'Nilai Rapor (Bulat)',
        ];
        foreach ($headers2 as $col => $title) {
            $sheet2->setCellValue("{$col}4", $title);
        }
        $sheet2->getStyle("A4:{$lastCol2}4")->applyFromArray([
            'fill' => $indigoFill,
            'font' => $indigoFont,
            'alignment' => $center,
        ]);
        $sheet2->getRowDimension(4)->setRowHeight(24);

        $r2 = 5;
        foreach ($siswa as $i => $s) {
            $r = $rekap->get($s->id);
            $komp = $r['komponen'] ?? [];
            $naRaw = $r['nilai_akhir'] ?? null;
            $naBulat = $naRaw === null ? null : (int) round((float) $naRaw, 0);

            $sheet2->setCellValue("A{$r2}", $i + 1);
            $sheet2->setCellValueExplicit("B{$r2}", (string) ($s->nisn ?? ''), DataType::TYPE_STRING);
            $sheet2->setCellValueExplicit("C{$r2}", (string) $s->name, DataType::TYPE_STRING);
            foreach (['D' => 'proses', 'E' => 'sts', 'F' => 'sas', 'G' => 'praktik'] as $col => $k) {
                if (isset($komp[$k]) && $komp[$k] !== null) {
                    $sheet2->setCellValue("{$col}{$r2}", round((float) $komp[$k], 2));
                    $sheet2->getStyle("{$col}{$r2}")->getNumberFormat()->setFormatCode('0.##');
                }
            }
            if ($naRaw !== null) {
                $sheet2->setCellValue("H{$r2}", round((float) $naRaw, 2));
                $sheet2->getStyle("H{$r2}")->getNumberFormat()->setFormatCode('0.00');
                $sheet2->setCellValue("I{$r2}", $naBulat);
                $sheet2->getStyle("I{$r2}")->getNumberFormat()->setFormatCode('0');
            }

            $sheet2->getStyle("A{$r2}:B{$r2}")->getAlignment()->applyFromArray($center);
            $sheet2->getStyle("C{$r2}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet2->getStyle("D{$r2}:I{$r2}")->getAlignment()->applyFromArray($center);
            $sheet2->getStyle("I{$r2}")->getFont()->setBold(true)->getColor()
                ->setRGB(($naBulat !== null && $naBulat < $kktp) ? 'B91C1C' : '047857');
            $sheet2->getRowDimension($r2)->setRowHeight(19);
            $r2++;
        }

        $lastRow2 = max(5, $r2 - 1);
        $sheet2->getStyle("A4:{$lastCol2}{$lastRow2}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
        foreach (['A' => 5, 'B' => 15, 'C' => 28, 'D' => 14, 'E' => 10, 'F' => 10, 'G' => 10, 'H' => 16, 'I' => 16] as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('D5');
        $sheet2->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $spreadsheet->setActiveSheetIndex(0);

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $konteks['namaMapel'].'-'.$konteks['namaKelas']);
        $filename = 'erapor-'.trim((string) $slug, '-').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function rekap(Request $request): View|Response
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $bobot = $this->bobotTerpilih($konteks, $periode);
        $rekap = $this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester'], $bobot);

        $data = $konteks + [
            'judul' => 'Rekap Nilai '.$konteks['namaMapel'].' — '.$konteks['namaKelas'],
            'rekap' => $rekap,
            'bobot' => $bobot,
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
            'setting' => AppSetting::instance(),
            'tahunAjaran' => AcademicYear::query()->whereKey($periode['tahun'])->value('name'),
            'semesterNama' => AcademicSemester::query()->whereKey($periode['semester'])->value('semester'),
        ];

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $konteks['namaMapel'].'-'.$konteks['namaKelas']);
        $filename = 'rekap-nilai-'.trim((string) $slug, '-');

        if ($request->query('format') === 'pdf') {
            return app(DocumentPdfService::class)->download(view('guru.nilai.rekap_pdf', $data), $filename, 'landscape');
        }

        if ($request->query('format') === 'stream') {
            return app(DocumentPdfService::class)->stream(view('guru.nilai.rekap_pdf', $data), $filename, 'landscape');
        }

        return view('guru.nilai.rekap', $data);
    }

    public function rekapCsv(Request $request): StreamedResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $bobot = $this->bobotTerpilih($konteks, $periode);
        $adaPraktik = (int) ($bobot['praktik'] ?? 0) > 0;

        $headers = ['No', 'Nama Siswa', 'NISN', 'Rerata Sumatif (LM)', 'Nilai STS', 'Nilai SAS'];
        if ($adaPraktik) {
            $headers[] = 'Nilai Praktik';
        }
        $headers = array_merge($headers, ['Nilai Rapor', 'Pred', 'Capaian Tertinggi', 'Perlu Bimbingan']);

        $rows = [];
        $no = 0;
        foreach ($this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']) as $r) {
            $no++;
            $na = $r['nilai_akhir'];
            $baris = [
                $no,
                $r['siswa']->name,
                (string) ($r['siswa']->nisn ?? ''),
                $r['komponen']['proses'] ?? null,
                $r['komponen']['sts'] ?? null,
                $r['komponen']['sas'] ?? null,
            ];
            if ($adaPraktik) {
                $baris[] = $r['komponen']['praktik'] ?? null;
            }
            $baris[] = $na;
            $baris[] = $r['predikat']['huruf'] ?? '';
            $baris[] = $r['tertinggi'] ?? '';
            $baris[] = $r['terendah'] ?? '';
            $rows[] = $baris;
        }

        $tahunAjaran = AcademicYear::query()->whereKey($periode['tahun'])->value('name');
        $tahunAjaran = $tahunAjaran !== null ? (string) preg_replace('/^Tahun Pelajaran\s*/i', '', $tahunAjaran) : '-';
        $semester = strtolower((string) AcademicSemester::query()->whereKey($periode['semester'])->value('semester'));
        $semesterLabel = match ($semester) {
            'ganjil' => 'I (satu)',
            'genap' => 'II (dua)',
            default => $semester !== '' ? $semester : '-',
        };
        $info = [
            ['Mata Pelajaran', $konteks['namaMapel']],
            ['Kelas', $konteks['namaKelas']],
            ['Tahun Pelajaran', $tahunAjaran],
            ['Semester', $semesterLabel],
            ['Bobot Penilaian', "Sumatif ({$bobot['proses']}%), STS ({$bobot['sts']}%), SAS ({$bobot['sas']}%), Praktik ({$bobot['praktik']}%)"],
        ];

        $nama = strtolower(str_replace(' ', '_', (string) $konteks['namaMapel'].'_'.$konteks['namaKelas']));

        return $this->xlsxRekapNilai(
            'REKAPITULASI NILAI AKHIR SEMESTER',
            $info,
            $headers,
            $rows,
            'rekap_'.$nama.'.xlsx',
            'Rekap Nilai'
        );
    }

    /**
     * Lembar "Rekap Nilai Akhir Semester" berformat laporan: judul, blok info
     * (mapel/kelas/tahun pelajaran/semester/bobot), lalu tabel data dengan
     * kepala hijau, baris zebra, dan kolom nilai rapor yang disorot — mengikuti
     * berkas contoh ekspor lama. Sel angka ditulis numerik supaya tetap bisa
     * dijumlahkan di Excel; NISN dipaksa teks agar nol di depan tidak hilang.
     *
     * @param  array<int, array{0: string, 1: mixed}>  $info
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function xlsxRekapNilai(string $title, array $info, array $headers, array $rows, string $filename, string $sheetTitle): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        $lastCol = count($headers);
        $lastColLetter = Coordinate::stringFromColumnIndex($lastCol);
        $numericHeaders = ['No', 'Rerata Sumatif (LM)', 'Nilai STS', 'Nilai SAS', 'Nilai Praktik', 'Nilai Rapor'];
        $raporIndex = array_search('Nilai Rapor', $headers, true);

        // Judul
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '00695C']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Blok info
        $row = 3;
        foreach ($info as [$label, $value]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->mergeCells("B{$row}:{$lastColLetter}{$row}");
            $sheet->setCellValue("B{$row}", (string) $value);
            $row++;
        }

        // Kepala tabel
        $headRow = $row + 1;
        foreach ($headers as $c => $header) {
            $sheet->setCellValue([$c + 1, $headRow], $header);
        }
        $sheet->getStyle("A{$headRow}:{$lastColLetter}{$headRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00695C']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '004D40']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        // Baris data
        $dataRow = $headRow + 1;
        foreach ($rows as $r => $data) {
            $excelRow = $dataRow + $r;
            $zebra = $r % 2 === 1 ? 'F9F9F9' : 'FFFFFF';

            foreach ($headers as $c => $header) {
                $col = $c + 1;
                $value = $data[$c] ?? null;
                $coord = Coordinate::stringFromColumnIndex($col).$excelRow;

                if ($header === 'NISN') {
                    $sheet->setCellValueExplicit($coord, (string) $value, DataType::TYPE_STRING);
                } elseif (in_array($header, $numericHeaders, true)) {
                    $sheet->setCellValue($coord, $value === null || $value === '' ? null : (float) $value);
                } else {
                    $sheet->setCellValue($coord, (string) ($value ?? ''));
                }

                $isRapor = $c === $raporIndex;
                $isDesc = in_array($header, ['Capaian Tertinggi', 'Perlu Bimbingan'], true);
                $isNumeric = in_array($header, $numericHeaders, true) || in_array($header, ['NISN', 'Pred'], true);
                $sheet->getStyle($coord)->applyFromArray([
                    'font' => [
                        'size' => $isDesc ? 8 : 10,
                        'bold' => $isRapor || $header === 'Pred',
                        'color' => $isRapor ? ['rgb' => '00695C'] : ['rgb' => '000000'],
                    ],
                    'fill' => $isRapor
                        ? ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2F1']]
                        : ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $zebra]],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
                    'alignment' => [
                        'horizontal' => $isNumeric ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => $isDesc,
                    ],
                ]);
            }
        }

        // Lebar kolom
        $widths = [8, 38, 15, 16, 12, 12, 12, 12, 10, 55, 55];
        foreach ($headers as $c => $header) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c + 1))
                ->setWidth($widths[$c] ?? 14);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function jadwalCbt(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $jenis = $request->query('jenis');
        $jenis = in_array($jenis, ['sts', 'sas'], true) ? $jenis : null;

        return response()->json([
            'success' => true,
            'jadwal' => $this->kandidatJadwal($guru, $konteks, $jenis),
        ]);
    }

    public function imporCbt(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);

        $input = $request->validate([
            'mapel' => ['required', 'integer'],
            'kelas' => ['required', 'integer'],
            'jenis' => ['required', 'in:sts,sas'],
            'jadwal' => ['required', 'integer'],
            'timpa' => ['nullable', 'boolean'],
            'sumber_nilai' => ['nullable', 'in:asli,katrol'],
        ]);

        $sumberNilai = (string) ($input['sumber_nilai'] ?? ImporNilaiCbtAction::SUMBER_KATROL);

        return $this->jalankan(function () use ($guru, $input, $user, $sumberNilai) {
            $hasil = $this->imporCbt->execute(
                $guru,
                $input['jenis'],
                (int) $input['jadwal'],
                (int) $input['mapel'],
                (int) $input['kelas'],
                (bool) ($input['timpa'] ?? false),
                $sumberNilai
            );

            $labelSumber = $sumberNilai === ImporNilaiCbtAction::SUMBER_ASLI ? 'nilai asli' : 'nilai katrol';
            $pesan = $hasil['diambil'].' nilai CBT ('.$labelSumber.') tersimpan';

            if ($hasil['belum_koreksi'] > 0) {
                $pesan .= ', '.$hasil['belum_koreksi'].' hasil belum selesai dikoreksi dilewati';
            }

            if ($hasil['dilewati'] > 0) {
                $pesan .= ', '.$hasil['dilewati'].' nilai isian guru dilewati';
            }

            if ($hasil['tanpa_hasil'] > 0) {
                $pesan .= ', '.$hasil['tanpa_hasil'].' siswa belum punya hasil ujian';
            }

            return ['success' => true, 'pesan' => $pesan.'.', 'hasil' => $hasil, 'bebas' => $this->penugasan->bebas($user)];
        });
    }

    /**
     * Impor Nilai Formatif (Proses) dari file Excel hasil unduhan prosesExcel().
     * Mencocokkan kolom berdasarkan Kode TP (baris 11) dan siswa berdasarkan
     * NISN (kolom B) atau fallback nama (kolom C). Sel kosong dilewati agar
     * impor parsial tidak menghapus nilai yang sudah tersimpan.
     */
    public function importProsesExcel(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx/.xls) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx atau .xls hasil unduhan Excel.',
        ]);

        return $this->jalankan(function () use ($request, $guru, $konteks) {
            $periode = $this->nilai->periode();
            $kelas = Classroom::query()->findOrFail($konteks['classroom_id']);
            $listTp = $this->tpUntuk($konteks['subject_id'], $guru->id, (string) $kelas->level, $periode);
            $siswaList = $kelas->students()->orderBy('name')->get(['id', 'nisn', 'name']);

            $tpByKode = [];
            foreach ($listTp as $tp) {
                $tpByKode[mb_strtoupper(trim((string) $tp->kode))] = (int) $tp->id;
            }

            $siswaByNisn = [];
            $siswaByNama = [];
            foreach ($siswaList as $s) {
                $nisn = trim((string) ($s->nisn ?? ''));
                if ($nisn !== '' && $nisn !== '-') {
                    $siswaByNisn[$nisn] = (int) $s->id;
                }
                $siswaByNama[mb_strtolower(trim((string) $s->name))] = (int) $s->id;
            }

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getSheetByName('Nilai Formatif') ?? $spreadsheet->getActiveSheet();

            // Peta kolom Kode TP dari baris header 11 (mulai kolom D = 4).
            $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestColumn());
            $tpCols = [];
            $tpTidakDikenal = [];
            for ($c = 4; $c <= $highestColIdx; $c++) {
                $header = trim((string) $sheet->getCell([$c, 11])->getCalculatedValue());
                if ($header === '' || mb_strtoupper($header) === 'RERATA') {
                    continue;
                }
                $key = mb_strtoupper($header);
                if (isset($tpByKode[$key])) {
                    $tpCols[$c] = $tpByKode[$key];
                } else {
                    $tpTidakDikenal[] = $header;
                }
            }

            if ($tpCols === []) {
                throw new InvalidArgumentException('Kolom Tujuan Pembelajaran (TP) pada baris 11 tidak ditemukan atau tidak cocok dengan mapel/kelas ini.');
            }

            $highestRow = $sheet->getHighestRow();
            $matriks = [];
            $barisCocok = 0;
            $siswaDilewati = [];
            $nilaiTidakValid = 0;

            for ($r = 12; $r <= $highestRow; $r++) {
                $marker = mb_strtoupper(trim((string) $sheet->getCell([1, $r])->getCalculatedValue()));
                if (str_starts_with($marker, 'RATA-RATA') || str_starts_with($marker, 'NILAI ')) {
                    break;
                }

                $nisnRaw = trim((string) $sheet->getCell([2, $r])->getFormattedValue());
                $namaRaw = trim((string) $sheet->getCell([3, $r])->getCalculatedValue());

                if (($nisnRaw === '' || $nisnRaw === '-') && $namaRaw === '') {
                    continue;
                }

                $studentId = null;
                if ($nisnRaw !== '' && $nisnRaw !== '-' && isset($siswaByNisn[$nisnRaw])) {
                    $studentId = $siswaByNisn[$nisnRaw];
                } elseif ($namaRaw !== '' && isset($siswaByNama[mb_strtolower($namaRaw)])) {
                    $studentId = $siswaByNama[mb_strtolower($namaRaw)];
                }

                if ($studentId === null) {
                    $siswaDilewati[] = $namaRaw !== '' ? $namaRaw : $nisnRaw;

                    continue;
                }

                $barisPunyaNilai = false;
                foreach ($tpCols as $c => $tpId) {
                    $raw = $sheet->getCell([$c, $r])->getCalculatedValue();
                    if ($raw === null || trim((string) $raw) === '') {
                        continue;
                    }
                    $str = str_replace(',', '.', trim((string) $raw));
                    if (! is_numeric($str)) {
                        $nilaiTidakValid++;

                        continue;
                    }
                    $val = round((float) $str, 2);
                    if ($val < 0.0 || $val > 100.0) {
                        $nilaiTidakValid++;

                        continue;
                    }
                    $matriks[$studentId][$tpId] = $val;
                    $barisPunyaNilai = true;
                }

                if ($barisPunyaNilai) {
                    $barisCocok++;
                }
            }

            if ($matriks === []) {
                throw new InvalidArgumentException('Tidak ada nilai valid (0–100) yang dapat diimpor dari file tersebut.');
            }

            $tersimpan = $this->simpanProses->execute($guru, $konteks + ['nilai' => $matriks]);

            $pesan = "Impor berhasil: {$tersimpan} nilai dari {$barisCocok} siswa tersimpan.";
            if ($siswaDilewati !== []) {
                $pesan .= ' '.count($siswaDilewati).' siswa tidak dikenali di kelas ini.';
            }
            if ($tpTidakDikenal !== []) {
                $pesan .= ' Kolom TP dilewati: '.implode(', ', array_unique($tpTidakDikenal)).'.';
            }
            if ($nilaiTidakValid > 0) {
                $pesan .= " {$nilaiTidakValid} sel tidak valid (bukan 0–100) dilewati.";
            }

            return [
                'success' => true,
                'message' => $pesan,
                'tersimpan' => $tersimpan,
                'baris_cocok' => $barisCocok,
                'siswa_dilewati' => $siswaDilewati,
                'tp_tidak_dikenal' => array_values(array_unique($tpTidakDikenal)),
                'nilai_tidak_valid' => $nilaiTidakValid,
            ];
        });
    }

    public function saveProses(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $user, $request, $konteks) {
            $tersimpan = $this->simpanProses->execute($guru, $konteks + ['nilai' => (array) $request->input('nilai', [])]);

            return $this->sukses('Buku nilai formatif', $tersimpan, $user);
        });
    }

    /**
     * Unduh Excel (.xlsx) Nilai STS lengkap dengan nilai referensi CBT,
     * formula Status ketuntasan, dan ringkasan Rata-rata / Tertinggi / Terendah.
     */
    public function stsExcel(Request $request): StreamedResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $jadwal = $this->kandidatJadwal($guru, $konteks);
        $cbt = $this->imporCbt->pratinjau($jadwal, $konteks['classroom_id']);
        $terisi = $this->nilai->sumatif('sts', $konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']);
        $siswa = $konteks['siswa']->values();
        $kkm = $this->kkm($konteks['subject_id']);

        $setting = AppSetting::instance();
        $tahun = AcademicYear::query()->whereKey($periode['tahun'])->value('name')
            ?? $setting->academicYear?->name
            ?? '-';
        $semester = AcademicSemester::query()->whereKey($periode['semester'])->value('semester')
            ?? $setting->academicSemester?->semester
            ?? '-';

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai STS');

        $lastCol = 'G';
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
        $sheet->setCellValue('A2', 'DAFTAR NILAI SUMATIF TENGAH SEMESTER (STS)');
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
            5 => ['MATA PELAJARAN', ': '.$konteks['namaMapel']],
            6 => ['KELAS', ': '.$konteks['namaKelas']],
            7 => ['GURU PENGAMPU', ': '.$guru->name],
            8 => ['KKM / TANGGAL', ': '.$kkm.'  |  '.now()->format('d/m/Y, H.i.s')],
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
        foreach (['A' => 'No', 'B' => 'NISN', 'C' => 'Nama Siswa'] as $col => $title) {
            $sheet->mergeCells("{$col}10:{$col}11");
            $sheet->setCellValue("{$col}10", $title);
            $sheet->getStyle("{$col}10:{$col}11")->applyFromArray([
                'fill' => $indigoFill,
                'font' => $indigoFont,
                'alignment' => $center,
            ]);
        }

        $sheet->mergeCells('D10:F10');
        $sheet->setCellValue('D10', 'Penilaian STS');
        $sheet->getStyle('D10:F10')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C7D2FE']],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '1E1B4B']],
            'alignment' => $center,
        ]);
        foreach (['D' => 'Nilai CBT', 'E' => 'Nilai STS', 'F' => 'Sumber'] as $col => $lbl) {
            $sheet->setCellValue("{$col}11", $lbl);
            $sheet->getStyle("{$col}11")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E293B']],
                'alignment' => $center,
            ]);
        }

        $sheet->mergeCells('G10:G11');
        $sheet->setCellValue('G10', 'Status');
        $sheet->getStyle('G10:G11')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '10B981']],
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => $center,
        ]);

        $sheet->getRowDimension(10)->setRowHeight(21);
        $sheet->getRowDimension(11)->setRowHeight(20);

        // ── Baris Data Siswa ──────────────────────────────────────────────────
        $rowIdx = 12;
        foreach ($siswa as $i => $s) {
            $row = $terisi->get($s->id);
            $darCbt = $cbt->get($s->id);

            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowIdx}", (string) ($s->nisn ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowIdx}", (string) $s->name, DataType::TYPE_STRING);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$rowIdx}:C{$rowIdx}")->getFill()->applyFromArray([
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F8FAFC'],
                ]);
            }

            if ($darCbt !== null) {
                $sheet->setCellValue("D{$rowIdx}", round((float) $darCbt['nilai'], 2));
                $sheet->getStyle("D{$rowIdx}")->getNumberFormat()->setFormatCode('0.##');
            }

            if ($row !== null) {
                $val = round((float) $row->nilai, 2);
                $sheet->setCellValue("E{$rowIdx}", $val);
                $sheet->getStyle("E{$rowIdx}")->getNumberFormat()->setFormatCode('0.##');
                $sheet->setCellValueExplicit("F{$rowIdx}", $row->sumber === 'cbt' ? 'CBT' : 'Manual', DataType::TYPE_STRING);
                if ($val < $kkm) {
                    $sheet->getStyle("E{$rowIdx}")->getFill()->applyFromArray([
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEE2E2'],
                    ]);
                    $sheet->getStyle("E{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
                } else {
                    $sheet->getStyle("E{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('047857');
                }
            }

            $sheet->setCellValue("G{$rowIdx}", "=IF(E{$rowIdx}=\"\",\"Belum diisi\",IF(E{$rowIdx}>={$kkm},\"Tuntas\",\"Belum Tuntas\"))");
            $sheet->getStyle("A{$rowIdx}:B{$rowIdx}")->getAlignment()->applyFromArray($center);
            $sheet->getStyle("C{$rowIdx}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("C{$rowIdx}")->getFont()->setBold(true);
            $sheet->getStyle("D{$rowIdx}:G{$rowIdx}")->getAlignment()->applyFromArray($center);

            $sheet->getRowDimension($rowIdx)->setRowHeight(20);
            $rowIdx++;
        }

        $lastDataRow = max(12, $rowIdx - 1);

        // ── Ringkasan Kelas ───────────────────────────────────────────────────
        if ($siswa->isNotEmpty()) {
            $summaryDefs = [
                'RATA-RATA KELAS' => 'AVERAGE',
                'NILAI TERTINGGI' => 'MAX',
                'NILAI TERENDAH' => 'MIN',
            ];
            foreach ($summaryDefs as $label => $fn) {
                $sheet->mergeCells("A{$rowIdx}:C{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", $label);
                $sheet->getStyle("A{$rowIdx}:C{$rowIdx}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                foreach (['D', 'E'] as $colL) {
                    $sheet->setCellValue("{$colL}{$rowIdx}", "=IF(COUNT({$colL}12:{$colL}{$lastDataRow})>0,{$fn}({$colL}12:{$colL}{$lastDataRow}),\"\")");
                    $sheet->getStyle("{$colL}{$rowIdx}")->getNumberFormat()->setFormatCode('0.00');
                }
                $sheet->getStyle("D{$rowIdx}:G{$rowIdx}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0F172A']],
                    'alignment' => $center,
                ]);
                $sheet->getRowDimension($rowIdx)->setRowHeight(19);
                $rowIdx++;
            }
            $lastTableRow = $rowIdx - 1;
        } else {
            $lastTableRow = $lastDataRow;
        }

        $sheet->getStyle("A10:{$lastCol}{$lastTableRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        foreach (['A' => 5, 'B' => 15, 'C' => 30, 'D' => 12, 'E' => 12, 'F' => 11, 'G' => 16] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('D12');
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $konteks['namaMapel'].'-'.$konteks['namaKelas']);
        $filename = 'nilai-sts-'.trim((string) $slug, '-').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Impor Nilai STS dari file Excel hasil unduhan stsExcel().
     * Mencocokkan siswa berdasarkan NISN (kolom B) atau fallback nama (kolom C),
     * dan membaca kolom Nilai STS (kolom E). Sel kosong dilewati.
     */
    public function importStsExcel(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx/.xls) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx atau .xls hasil unduhan Excel.',
        ]);

        return $this->jalankan(function () use ($request, $guru, $konteks) {
            $kelas = Classroom::query()->findOrFail($konteks['classroom_id']);
            $siswaList = $kelas->students()->orderBy('name')->get(['id', 'nisn', 'name']);

            $siswaByNisn = [];
            $siswaByNama = [];
            foreach ($siswaList as $s) {
                $nisn = trim((string) ($s->nisn ?? ''));
                if ($nisn !== '' && $nisn !== '-') {
                    $siswaByNisn[$nisn] = (int) $s->id;
                }
                $siswaByNama[mb_strtolower(trim((string) $s->name))] = (int) $s->id;
            }

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getSheetByName('Nilai STS') ?? $spreadsheet->getActiveSheet();

            $highestRow = $sheet->getHighestRow();
            $nilaiMap = [];
            $siswaDilewati = [];
            $nilaiTidakValid = 0;

            for ($r = 12; $r <= $highestRow; $r++) {
                $marker = mb_strtoupper(trim((string) $sheet->getCell([1, $r])->getCalculatedValue()));
                if (str_starts_with($marker, 'RATA-RATA') || str_starts_with($marker, 'NILAI ')) {
                    break;
                }

                $nisnRaw = trim((string) $sheet->getCell([2, $r])->getFormattedValue());
                $namaRaw = trim((string) $sheet->getCell([3, $r])->getCalculatedValue());
                if (($nisnRaw === '' || $nisnRaw === '-') && $namaRaw === '') {
                    continue;
                }

                $studentId = null;
                if ($nisnRaw !== '' && $nisnRaw !== '-' && isset($siswaByNisn[$nisnRaw])) {
                    $studentId = $siswaByNisn[$nisnRaw];
                } elseif ($namaRaw !== '' && isset($siswaByNama[mb_strtolower($namaRaw)])) {
                    $studentId = $siswaByNama[mb_strtolower($namaRaw)];
                }

                if ($studentId === null) {
                    $siswaDilewati[] = $namaRaw !== '' ? $namaRaw : $nisnRaw;

                    continue;
                }

                $raw = $sheet->getCell([5, $r])->getCalculatedValue(); // Kolom E = Nilai STS
                if ($raw === null || trim((string) $raw) === '') {
                    continue;
                }
                $str = str_replace(',', '.', trim((string) $raw));
                if (! is_numeric($str)) {
                    $nilaiTidakValid++;

                    continue;
                }
                $val = round((float) $str, 2);
                if ($val < 0.0 || $val > 100.0) {
                    $nilaiTidakValid++;

                    continue;
                }
                $nilaiMap[$studentId] = $val;
            }

            if ($nilaiMap === []) {
                throw new InvalidArgumentException('Tidak ada nilai STS valid (0–100) yang dapat diimpor dari kolom E.');
            }

            $tersimpan = $this->simpanSumatif->execute($guru, 'sts', $konteks + ['nilai' => $nilaiMap]);

            $pesan = "Impor STS berhasil: {$tersimpan} nilai siswa tersimpan.";
            if ($siswaDilewati !== []) {
                $pesan .= ' '.count($siswaDilewati).' siswa tidak dikenali di kelas ini.';
            }
            if ($nilaiTidakValid > 0) {
                $pesan .= " {$nilaiTidakValid} sel tidak valid (bukan 0–100) dilewati.";
            }

            return [
                'success' => true,
                'message' => $pesan,
                'tersimpan' => $tersimpan,
                'siswa_dilewati' => $siswaDilewati,
                'nilai_tidak_valid' => $nilaiTidakValid,
            ];
        });
    }

    public function saveSts(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $user, $request, $konteks) {
            $tersimpan = $this->simpanSumatif->execute($guru, 'sts', $konteks + [
                'nilai' => (array) ($request->input('nilai_sts') ?? $request->input('nilai', [])),
            ]);

            return $this->sukses('Nilai STS', $tersimpan, $user);
        });
    }

    /**
     * Impor Nilai SAS dari file Excel hasil unduhan rekapCsv() (deteksi dinamis
     * baris header & kolom Nilai SAS agar kompatibel dengan/tanpa kolom Praktik).
     * Sel kosong dilewati agar impor parsial tidak menghapus nilai SAS lama.
     */
    public function importAkhirExcel(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx/.xls) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx atau .xls hasil unduhan Excel.',
        ]);

        return $this->jalankan(function () use ($request, $guru, $konteks) {
            $periode = $this->nilai->periode();
            $kelas = Classroom::query()->findOrFail($konteks['classroom_id']);
            $siswaList = $kelas->students()->orderBy('name')->get(['id', 'nisn', 'name']);

            $siswaByNisn = [];
            $siswaByNama = [];
            foreach ($siswaList as $s) {
                $nisn = trim((string) ($s->nisn ?? ''));
                if ($nisn !== '' && $nisn !== '-') {
                    $siswaByNisn[$nisn] = (int) $s->id;
                }
                $siswaByNama[mb_strtolower(trim((string) $s->name))] = (int) $s->id;
            }

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestColumn());

            // Deteksi baris header & indeks kolom NISN, Nama Siswa, Nilai SAS
            $headerRow = null;
            $colNisn = null;
            $colNama = null;
            $colSas = null;

            for ($r = 1; $r <= min(20, $highestRow); $r++) {
                $foundSas = null;
                $foundNama = null;
                $foundNisn = null;
                for ($c = 1; $c <= $highestColIdx; $c++) {
                    $txt = mb_strtolower(trim((string) $sheet->getCell([$c, $r])->getCalculatedValue()));
                    if (str_contains($txt, 'nilai sas') || $txt === 'sas') {
                        $foundSas = $c;
                    }
                    if (str_contains($txt, 'nama siswa') || $txt === 'nama') {
                        $foundNama = $c;
                    }
                    if ($txt === 'nisn' || $txt === 'nis') {
                        $foundNisn = $c;
                    }
                }
                if ($foundSas !== null && ($foundNama !== null || $foundNisn !== null)) {
                    $headerRow = $r;
                    $colSas = $foundSas;
                    $colNama = $foundNama;
                    $colNisn = $foundNisn;
                    break;
                }
            }

            if ($headerRow === null || $colSas === null) {
                throw new InvalidArgumentException('Kolom "Nilai SAS" tidak ditemukan pada file Excel. Gunakan file hasil tombol Unduh Excel.');
            }

            $nilaiMap = [];
            $siswaDilewati = [];
            $nilaiTidakValid = 0;

            for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
                $nisnRaw = $colNisn ? trim((string) $sheet->getCell([$colNisn, $r])->getFormattedValue()) : '';
                $namaRaw = $colNama ? trim((string) $sheet->getCell([$colNama, $r])->getCalculatedValue()) : '';
                if (($nisnRaw === '' || $nisnRaw === '-') && $namaRaw === '') {
                    continue;
                }

                $studentId = null;
                if ($nisnRaw !== '' && $nisnRaw !== '-' && isset($siswaByNisn[$nisnRaw])) {
                    $studentId = $siswaByNisn[$nisnRaw];
                } elseif ($namaRaw !== '' && isset($siswaByNama[mb_strtolower($namaRaw)])) {
                    $studentId = $siswaByNama[mb_strtolower($namaRaw)];
                }

                if ($studentId === null) {
                    $siswaDilewati[] = $namaRaw !== '' ? $namaRaw : $nisnRaw;

                    continue;
                }

                $raw = $sheet->getCell([$colSas, $r])->getCalculatedValue();
                if ($raw === null || trim((string) $raw) === '') {
                    continue;
                }
                $str = str_replace(',', '.', trim((string) $raw));
                if (! is_numeric($str)) {
                    $nilaiTidakValid++;

                    continue;
                }
                $val = round((float) $str, 2);
                if ($val < 0.0 || $val > 100.0) {
                    $nilaiTidakValid++;

                    continue;
                }
                $nilaiMap[$studentId] = $val;
            }

            if ($nilaiMap === []) {
                throw new InvalidArgumentException('Tidak ada nilai SAS valid (0–100) yang dapat diimpor dari file tersebut.');
            }

            $bobot = $this->bobotTerpilih($konteks, $periode);
            $this->simpanAkhir->execute($guru, $konteks + [
                'bobot' => $bobot,
                'nilai_sas' => $nilaiMap,
            ]);

            $tersimpan = count($nilaiMap);
            $pesan = "Impor SAS berhasil: {$tersimpan} nilai siswa tersimpan dan nilai akhir diperbarui.";
            if ($siswaDilewati !== []) {
                $pesan .= ' '.count($siswaDilewati).' siswa tidak dikenali di kelas ini.';
            }
            if ($nilaiTidakValid > 0) {
                $pesan .= " {$nilaiTidakValid} sel tidak valid (bukan 0–100) dilewati.";
            }

            return [
                'success' => true,
                'message' => $pesan,
                'tersimpan' => $tersimpan,
                'siswa_dilewati' => $siswaDilewati,
                'nilai_tidak_valid' => $nilaiTidakValid,
            ];
        });
    }

    /**
     * Simpan pembobotan nilai akhir sebagai dasar perhitungan mapel × kelas × periode.
     * Bekerja baik sebelum maupun sesudah siswa memiliki nilai; bila sudah ada baris
     * nilai akhir tersimpan, nilai rapor langsung dihitung ulang dengan bobot baru.
     */
    public function saveBobot(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $request, $konteks) {
            $raw = (array) $request->input('bobot', []);
            $bobot = [
                'proses' => max(0, min(100, (int) ($raw['proses'] ?? 0))),
                'sts' => max(0, min(100, (int) ($raw['sts'] ?? 0))),
                'sas' => max(0, min(100, (int) ($raw['sas'] ?? 0))),
                'praktik' => max(0, min(100, (int) ($raw['praktik'] ?? 0))),
            ];

            $total = array_sum($bobot);
            if ($total !== 100) {
                throw new InvalidArgumentException("Total pembobotan harus 100% (saat ini {$total}%).");
            }

            $periode = $this->nilai->periode();

            if (\Illuminate\Support\Facades\Schema::hasTable('nilai_bobot')) {
                DB::table('nilai_bobot')->updateOrInsert(
                    [
                        'subject_id' => $konteks['subject_id'],
                        'classroom_id' => $konteks['classroom_id'],
                        'academic_year_id' => $periode['tahun'],
                        'academic_semester_id' => $periode['semester'],
                    ],
                    [
                        'teacher_id' => $guru->id,
                        'bobot_proses' => $bobot['proses'],
                        'bobot_sts' => $bobot['sts'],
                        'bobot_sas' => $bobot['sas'],
                        'bobot_praktik' => $bobot['praktik'],
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            $tersimpan = $this->simpanAkhir->execute($guru, $konteks + [
                'bobot' => $bobot,
                'nilai_sas' => [],
            ]);

            return [
                'success' => true,
                'message' => "Pembobotan tersimpan ({$bobot['proses']}% / {$bobot['sts']}% / {$bobot['sas']}% / {$bobot['praktik']}%)."
                    .($tersimpan > 0 ? " {$tersimpan} nilai akhir dihitung ulang." : ''),
                'bobot' => $bobot,
                'tersimpan' => $tersimpan,
            ];
        });
    }

    public function saveAkhir(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $user, $request, $konteks) {
            $tersimpan = $this->simpanAkhir->execute($guru, $konteks + [
                'bobot' => (array) $request->input('bobot', []),
                'nilai_sas' => (array) ($request->input('nilai_sas') ?? $request->input('nilai', [])),
            ]);

            return $this->sukses('Nilai akhir rapor', $tersimpan, $user);
        });
    }

    /**
     * Guru yang dinilai. Admin/panitia boleh memindahkan view lewat id_guru (seperti CI4),
     * guru selalu barisnya sendiri — id_guru dari POST diabaikan supaya tidak bisa menumpang.
     *
     * @return array{0: User, 1: Teacher}
     */
    private function guruTarget(Request $request): array
    {
        $user = $request->user();
        abort_unless($user !== null, 403, 'Harus login untuk membuka buku nilai.');

        if ($this->penugasan->bebas($user)) {
            $guru = $this->guruTerpilih($request, $user);

            abort_if($request->filled('id_guru') && $guru === null, 404, 'Guru yang dipilih tidak ditemukan.');
            abort_unless($guru !== null, 403, 'Akun Anda belum tertaut data guru — pilih guru lewat daftar.');

            return [$user, $guru];
        }

        abort_unless($user->role === 'guru', 403, 'Hanya guru yang dapat membuka buku nilai.');

        return [$user, Teacher::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name, 'email' => $user->email]
        )];
    }

    /**
     * Guru yang sedang dibuka: pilihan admin/panitia lewat id_guru, atau baris guru milik
     * akun itu sendiri bila parameter tidak dikirim.
     */
    private function guruTerpilih(Request $request, User $user): ?Teacher
    {
        $idGuru = $request->input('id_guru')
            ?: Teacher::query()->where('user_id', $user->id)->value('id');

        return $idGuru === null ? null : Teacher::query()->find((int) $idGuru);
    }

    /**
     * @return array<string, mixed>
     */
    private function konteks(Request $request, User $user, Teacher $guru): array
    {
        $subjectId = (int) $request->input('mapel');
        $classroomId = (int) $request->input('kelas');

        $mapel = $subjectId > 0 ? Subject::query()->find($subjectId) : null;
        $kelas = $classroomId > 0 ? Classroom::query()->find($classroomId) : null;

        abort_unless($mapel !== null && $kelas !== null, 404, 'Pilih mata pelajaran dan kelas terlebih dahulu.');

        if (! $this->penugasan->bebas($user)
            && ! $this->penugasan->boleh($guru, $subjectId, $classroomId, $this->nilai->periode())) {
            abort(403, 'Anda tidak memegang mapel ini pada kelas tersebut.');
        }

        return [
            'mapel' => $mapel,
            'kelas' => $kelas,
            'guru' => $guru,
            'subject_id' => $subjectId,
            'classroom_id' => $classroomId,
            'namaMapel' => (string) $mapel->name,
            'namaKelas' => (string) $kelas->name,
            'mapelId' => $subjectId,
            'kelasId' => $classroomId,
            'idGuruSelected' => (int) $guru->id,
            'siswa' => $this->nilai->siswa($classroomId),
            'bebas' => $this->penugasan->bebas($user),
        ];
    }

    /**
     * @return array{subject_id: int, classroom_id: int}
     */
    private function validasi(Request $request): array
    {
        $input = $request->validate([
            'mapel' => ['required', 'integer'],
            'kelas' => ['required', 'integer'],
        ]);

        return ['subject_id' => (int) $input['mapel'], 'classroom_id' => (int) $input['kelas']];
    }

    /**
     * @return array<string, int>
     */
    private function bobotTerpilih(array $konteks, array $periode): array
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('nilai_bobot')) {
            $pref = DB::table('nilai_bobot')
                ->where('subject_id', $konteks['subject_id'])
                ->where('classroom_id', $konteks['classroom_id'])
                ->where('academic_year_id', $periode['tahun'])
                ->where('academic_semester_id', $periode['semester'])
                ->first();

            if ($pref !== null) {
                return [
                    'proses' => (int) $pref->bobot_proses,
                    'sts' => (int) $pref->bobot_sts,
                    'sas' => (int) $pref->bobot_sas,
                    'praktik' => (int) $pref->bobot_praktik,
                ];
            }
        }

        $tersimpan = $this->nilai->sumatif('akhir', $konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester'])->first();

        return $tersimpan === null
            ? NilaiGuruService::BOBOT_DEFAULT
            : $this->nilai->bobot((int) $tersimpan->student_id, collect([$tersimpan->student_id => $tersimpan]));
    }

    /**
     * Kolom nilai formatif: TP milik guru ini atau master sekolah (baris tanpa
     * teacher_id) yang mapel_id-nya persis mapel ini — baris ber-mapel NULL tidak
     * ikut karena isinya mapel lain yang kehilangan rujukan mapel, dan mencampurnya
     * ke semua buku nilai. TP juga dibatasi periode aktif, masih aktif, dan cocok
     * tingkat kelasnya. Aturan yang sama dipakai SimpanNilaiProsesAction saat
     * memvalidasi kiriman, jadi kolom yang tampil dan TP yang boleh dinilai tidak
     * pernah berbeda.
     *
     * @param  array{tahun: int, semester: int}  $periode
     * @return Collection<int, CapaianPembelajaran>
     */
    private function tpUntuk(int $subjectId, int $teacherId, string $levelKelas, array $periode): Collection
    {
        return CapaianPembelajaran::query()
            ->dipakaiOleh($teacherId)
            ->berlakuPada($periode['tahun'], $periode['semester'])
            ->where('is_active', true)
            ->where('mapel_id', $subjectId)
            ->orderBy('kode')
            ->get()
            ->filter(fn (CapaianPembelajaran $tp) => CapaianPembelajaran::cocokUntukKelas($tp->tingkat, $tp->fase, $levelKelas))
            ->values();
    }

    private function kkm(int $subjectId): int
    {
        $bank = QuestionBank::query()->where('subject_id', $subjectId)->where('kkm', '>', 0)->max('kkm');

        return (int) ($bank ?: config('cbt.nilai.kkm', 75));
    }

    /**
     * @param  array{subject_id: int, classroom_id: int}  $konteks
     * @return array<int, array<string, mixed>>
     */
    private function kandidatJadwal(Teacher $guru, array $konteks, ?string $jenis = null): array
    {
        try {
            return $this->imporCbt->kandidat($guru, $konteks['subject_id'], $konteks['classroom_id'], $jenis)->all();
        } catch (InvalidArgumentException) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sukses(string $label, int $tersimpan, User $user): array
    {
        return [
            'success' => true,
            'pesan' => $tersimpan > 0
                ? $label.' tersimpan ('.$tersimpan.' baris).'
                : $label.' tidak ada yang berubah.',
            'tersimpan' => $tersimpan,
            'bebas' => $this->penugasan->bebas($user),
        ];
    }

    /**
     * Satu kanal error untuk semua aksi AJAX: pesan manusiawi dengan kode 422.
     * Tulisan berjalan dalam transaksi supaya penolakan di tengah matriks tidak
     * meninggalkan separuh nilai yang sudah tersimpan.
     *
     * @param  callable():array<string, mixed>  $aksi
     */
    private function jalankan(callable $aksi): JsonResponse
    {
        try {
            return response()->json(DB::transaction($aksi));
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris
     */
    private function csv(array $baris): string
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($baris as $sel) {
            fputcsv($handle, $sel);
        }

        rewind($handle);
        $isi = (string) stream_get_contents($handle);
        fclose($handle);

        return $isi;
    }
}
