<?php

namespace App\Services\Kurikulum;

use App\Actions\Quality\GenerasiCpAiAction;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor Paket Perangkat Ajar Kurikulum Merdeka / Pembelajaran Mendalam
 * ke workbook Excel (.xlsx) 8-sheet lengkap dengan rumus dinamis:
 * 1. CP  2. TP  3. ATP  4. KKTP  5. Pengalaman Belajar PM
 * 6. Sebaran Dimensi  7. Rekap KKTP  8. Catatan
 */
class PaketPerangkatExportService
{
    /**
     * @param  Collection<int, CapaianPembelajaran>  $cpList
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @param  array<int, array{label: string, minggu: int}>  $semesterRencana
     * @param  array<int, string>  $studentNames
     */
    public function buildSpreadsheet(
        Subject $subject,
        string $fase,
        string $tingkat,
        Collection $cpList,
        Collection $tpList,
        int $jpPerMinggu = 3,
        array $semesterRencana = [],
        array $studentNames = [],
        int $levelMinimal = 2,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $setting = AppSetting::instance();
        $satuanPendidikan = trim((string) ($setting->school_name ?: config('app.name', 'Satuan Pendidikan')));
        $regulasi = GenerasiCpAiAction::regulasiUntuk($subject)['regulasi'];
        $sumberCp = $cpList->pluck('sumber_regulasi')->filter()->unique()->implode('; ');
        $acuanTeks = $sumberCp !== '' ? $sumberCp : $regulasi;

        if ($semesterRencana === []) {
            $semesterRencana = [
                ['label' => 'Ganjil', 'minggu' => 18],
                ['label' => 'Genap', 'minggu' => 18],
            ];
        }

        // 1. Sheet CP
        $this->sheetCp($spreadsheet, $subject, $fase, $tingkat, $satuanPendidikan, $acuanTeks, $cpList);

        // 2. Sheet TP
        $this->sheetTp($spreadsheet, $tpList);

        // 3. Sheet ATP
        $this->sheetAtp($spreadsheet, $tingkat, $jpPerMinggu, $semesterRencana, $tpList);

        // 4. Sheet KKTP
        $this->sheetKktp($spreadsheet, $tpList);

        // 5. Sheet Pengalaman Belajar PM
        $this->sheetPengalaman($spreadsheet, $tpList);

        // 6. Sheet Sebaran Dimensi
        $this->sheetSebaranDimensi($spreadsheet, $tpList->count());

        // 7. Sheet Rekap KKTP
        $this->sheetRekapKktp($spreadsheet, $tpList, $studentNames, max(1, min(4, $levelMinimal)));

        // 8. Sheet Catatan
        $this->sheetCatatan($spreadsheet, $acuanTeks);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @param  Collection<int, CapaianPembelajaran>  $cpList
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @param  array<int, array{label: string, minggu: int}>  $semesterRencana
     * @param  array<int, string>  $studentNames
     */
    public function download(
        Subject $subject,
        string $fase,
        string $tingkat,
        Collection $cpList,
        Collection $tpList,
        int $jpPerMinggu = 3,
        array $semesterRencana = [],
        array $studentNames = [],
        int $levelMinimal = 2,
    ): StreamedResponse {
        $spreadsheet = $this->buildSpreadsheet(
            $subject,
            $fase,
            $tingkat,
            $cpList,
            $tpList,
            $jpPerMinggu,
            $semesterRencana,
            $studentNames,
            $levelMinimal,
        );

        $slugMapel = preg_replace('/[^A-Za-z0-9]+/', '_', (string) $subject->name) ?: 'Mapel';
        $slugFase = $fase !== '' ? $fase : 'Semua';
        $filename = "Perangkat_Ajar_{$slugMapel}_Fase_{$slugFase}.xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function sheetCp(
        Spreadsheet $wb,
        Subject $subject,
        string $fase,
        string $tingkat,
        string $satuanPendidikan,
        string $acuanTeks,
        Collection $cpList,
    ): void {
        $rows = [
            ['Perangkat Ajar '.$subject->name.' - Fase '.($fase ?: '-').($tingkat !== '' ? " (Kelas {$tingkat})" : '')],
            [$satuanPendidikan],
            ['Acuan CP: '.$acuanTeks],
            [],
            ['Kode CP', 'Elemen CP', 'Deskripsi Capaian Pembelajaran', 'Sumber Regulasi'],
        ];

        if ($cpList->isEmpty()) {
            $rows[] = ['-', '-', 'Belum ada Master CP terdaftar pada scope ini.', $acuanTeks];
        } else {
            foreach ($cpList as $cp) {
                $rows[] = [
                    (string) $cp->kode,
                    (string) ($cp->elemen_cp ?? ''),
                    (string) $cp->deskripsi,
                    (string) ($cp->sumber_regulasi ?: $acuanTeks),
                ];
            }
        }

        $ws = $this->tambahSheet($wb, 'CP', $rows, [18, 28, 72, 36]);
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $ws->getStyle('A2:A3')->getFont()->setBold(true);
        $this->gayaHeader($ws, 5, 4);
        $this->gayaTabel($ws, 5, max(6, count($rows)), 4);
    }

    private function sheetTp(Spreadsheet $wb, Collection $tpList): void
    {
        $rows = [['Kode', 'Elemen', 'Lingkup Materi', 'Tujuan Pembelajaran', 'Dimensi Profil Lulusan']];

        foreach ($tpList as $tp) {
            $rows[] = [
                (string) $tp->kode,
                (string) ($tp->elemen_cp ?? ''),
                (string) ($tp->materi_pokok ?: ($tp->materi_esensial ?? '')),
                (string) $tp->deskripsi,
                implode('; ', $tp->dimensiProfilList()),
            ];
        }

        $ws = $this->tambahSheet($wb, 'TP', $rows, [14, 24, 30, 74, 38]);
        $this->gayaHeader($ws, 1, 5);
        $this->gayaTabel($ws, 1, max(2, count($rows)), 5);
    }

    /**
     * @param  array<int, array{label: string, minggu: int}>  $semesterRencana
     */
    private function sheetAtp(
        Spreadsheet $wb,
        string $tingkat,
        int $jpPerMinggu,
        array $semesterRencana,
        Collection $tpList,
    ): void {
        $startTpRow = 6 + count($semesterRencana) + 2;
        $endTpRow = $startTpRow + max(0, $tpList->count() - 1);

        $rows = [
            ['ATP dan Sebaran Materi'],
            [],
            ['JP per minggu (asumsi)', null, null, $jpPerMinggu],
            [],
            ['Semester', null, null, 'Minggu efektif', 'JP tersedia', 'JP terpakai', 'JP cadangan'],
        ];

        foreach ($semesterRencana as $i => $sem) {
            $r = 6 + $i;
            $formulaSum = $tpList->isNotEmpty()
                ? "=SUMIFS(\$H\${$startTpRow}:\$H\${$endTpRow},\$G\${$startTpRow}:\$G\${$endTpRow},A{$r})"
                : 0;

            $rows[] = [
                (string) $sem['label'],
                null,
                null,
                (int) $sem['minggu'],
                "=D{$r}*\$D\$3",
                $formulaSum,
                "=E{$r}-F{$r}",
            ];
        }

        $rows[] = [];
        $rows[] = ['Urutan', 'Kode', 'Elemen', 'Lingkup Materi', 'Tujuan Pembelajaran', 'Kelas', 'Semester', 'Alokasi JP', 'Dimensi'];

        foreach ($tpList->values() as $i => $tp) {
            $semLabel = $this->labelSemesterTp($tp);
            $rows[] = [
                $i + 1,
                (string) $tp->kode,
                (string) ($tp->elemen_cp ?? ''),
                (string) ($tp->materi_pokok ?: ($tp->materi_esensial ?? '')),
                (string) $tp->deskripsi,
                (string) ($tp->tingkat ?: $tingkat),
                $semLabel,
                (int) ($tp->jp ?? 0),
                implode('; ', $tp->dimensiProfilList()),
            ];
        }

        $ws = $this->tambahSheet($wb, 'ATP', $rows, [12, 14, 22, 28, 66, 10, 14, 12, 34]);
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $this->gayaHeader($ws, 5, 7);
        $this->gayaTabel($ws, 5, 5 + count($semesterRencana), 7);
        $headerTpRow = $startTpRow - 1;
        $this->gayaHeader($ws, $headerTpRow, 9);
        $this->gayaTabel($ws, $headerTpRow, max($headerTpRow + 1, count($rows)), 9);
    }

    private function sheetKktp(Spreadsheet $wb, Collection $tpList): void
    {
        $rows = [['Kode', 'Tujuan Pembelajaran', 'Belum Layak', 'Layak', 'Cakap', 'Mahir', 'Teknik Asesmen']];

        foreach ($tpList as $tp) {
            $r = $tp->kktpRubrikTerstruktur();
            $fallback = $r['belum_layak'] === '' && $r['layak'] === '' && $r['cakap'] === '' && $r['mahir'] === ''
                ? trim((string) ($tp->kriteria_ketercapaian ?? ''))
                : '';

            $rows[] = [
                (string) $tp->kode,
                (string) $tp->deskripsi,
                $r['belum_layak'],
                $r['layak'],
                $r['cakap'] !== '' ? $r['cakap'] : $fallback,
                $r['mahir'],
                $r['teknik_asesmen'],
            ];
        }

        $ws = $this->tambahSheet($wb, 'KKTP', $rows, [12, 48, 36, 36, 36, 36, 26]);
        $this->gayaHeader($ws, 1, 7);
        $this->gayaTabel($ws, 1, max(2, count($rows)), 7);
    }

    private function sheetPengalaman(Spreadsheet $wb, Collection $tpList): void
    {
        $rows = [['Kode TP', 'Lingkup Materi', 'Memahami', 'Mengaplikasikan', 'Merefleksikan', 'Kemitraan dan Lingkungan Belajar']];

        $kelompok = $tpList->groupBy(function (TujuanPembelajaran $tp): string {
            $topik = trim((string) ($tp->materi_pokok ?: ($tp->materi_esensial ?: $tp->elemen_cp)));

            return $topik !== '' ? $topik : ('Topik '.$tp->kode);
        });

        foreach ($kelompok as $topik => $tps) {
            $kodes = $tps->pluck('kode')->filter()->values();
            $kodeLabel = $kodes->count() > 1 ? $kodes->first().'–'.$kodes->last() : (string) ($kodes->first() ?? '');
            $pb = $tps->map(fn (TujuanPembelajaran $t) => $t->pengalamanBelajarTerstruktur())
                ->first(fn (array $p) => $p['memahami'] !== '' || $p['mengaplikasikan'] !== '' || $p['merefleksikan'] !== '')
                ?? ['memahami' => '', 'mengaplikasikan' => '', 'merefleksikan' => '', 'kemitraan' => ''];

            $rows[] = [
                $kodeLabel,
                $topik,
                $pb['memahami'],
                $pb['mengaplikasikan'],
                $pb['merefleksikan'],
                $pb['kemitraan'],
            ];
        }

        $ws = $this->tambahSheet($wb, 'Pengalaman Belajar PM', $rows, [14, 28, 44, 48, 44, 36]);
        $this->gayaHeader($ws, 1, 6);
        $this->gayaTabel($ws, 1, max(2, count($rows)), 6);
    }

    private function sheetSebaranDimensi(Spreadsheet $wb, int $tpCount): void
    {
        $rows = [['Dimensi Profil Lulusan', 'Kata Kunci', 'Jumlah TP']];
        $lastTpRow = max(2, $tpCount + 1);

        foreach (TujuanPembelajaran::DIMENSI_PROFIL_LULUSAN as $i => $dimensi) {
            $r = 2 + $i;
            $kataKunci = explode(' ', $dimensi)[0];
            $rows[] = [
                $dimensi,
                $kataKunci,
                $tpCount > 0 ? "=COUNTIF(TP!\$E\$2:\$E\${$lastTpRow},\"*\"&B{$r}&\"*\")" : 0,
            ];
        }

        $ws = $this->tambahSheet($wb, 'Sebaran Dimensi', $rows, [44, 18, 14]);
        $this->gayaHeader($ws, 1, 3);
        $this->gayaTabel($ws, 1, count($rows), 3);
    }

    /**
     * @param  array<int, string>  $studentNames
     */
    private function sheetRekapKktp(Spreadsheet $wb, Collection $tpList, array $studentNames, int $levelMinimal): void
    {
        $nt = max(1, $tpList->count());
        $nSiswa = max(count($studentNames), 15);
        $r0 = 5;
        $r1 = $r0 + $nSiswa - 1;
        $c0 = 3; // Kolom C (1-based: A=1, B=2, C=3)
        $c1 = 2 + $nt;
        $colTercapai = Coordinate::stringFromColumnIndex($c1 + 1);
        $colPersen = Coordinate::stringFromColumnIndex($c1 + 2);

        $tpHeaders = $tpList->isNotEmpty()
            ? $tpList->pluck('kode')->map(fn ($k) => (string) $k)->all()
            : ['TP-1'];

        $rows = [
            ['Rekap Ketercapaian TP (isi level: 1=Belum Layak, 2=Layak, 3=Cakap, 4=Mahir)'],
            ['Level minimal tercapai', null, $levelMinimal],
            [],
            array_merge(['No', 'Nama'], $tpHeaders, ['TP tercapai', '% tercapai']),
        ];

        for ($i = 0; $i < $nSiswa; $i++) {
            $r = $r0 + $i;
            $range = Coordinate::stringFromColumnIndex($c0).$r.':'.Coordinate::stringFromColumnIndex($c1).$r;
            $kosongTp = array_fill(0, $nt, null);
            $rows[] = array_merge(
                [$i + 1, $studentNames[$i] ?? ''],
                $kosongTp,
                [
                    "=COUNTIF({$range},\">=\"&\$C\$2)",
                    "=IF(COUNT({$range})=0,0,{$colTercapai}{$r}/COUNT({$range}))",
                ]
            );
        }

        $footerTp = [];
        for ($j = 0; $j < $nt; $j++) {
            $col = Coordinate::stringFromColumnIndex($c0 + $j);
            $range = "{$col}{$r0}:{$col}{$r1}";
            $footerTp[] = "=IF(COUNT({$range})=0,0,COUNTIF({$range},\">=\"&\$C\$2)/COUNT({$range}))";
        }
        $rows[] = array_merge(['', '% peserta didik tercapai'], $footerTp, ['', '']);

        $widths = array_merge([6, 28], array_fill(0, $nt, 10), [12, 12]);
        $ws = $this->tambahSheet($wb, 'Rekap KKTP', $rows, $widths);
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('A2:C2')->getFont()->setBold(true);
        $this->gayaHeader($ws, 4, 2 + $nt + 2);
        $this->gayaTabel($ws, 4, count($rows), 2 + $nt + 2);

        for ($r = $r0; $r <= $r1; $r++) {
            $ws->getStyle("{$colPersen}{$r}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
        }
        $footerRow = $r1 + 1;
        $ws->getStyle(Coordinate::stringFromColumnIndex($c0)."{$footerRow}:".Coordinate::stringFromColumnIndex($c1)."{$footerRow}")
            ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
    }

    private function sheetCatatan(Spreadsheet $wb, string $acuanTeks): void
    {
        $rows = [
            ['Catatan Perangkat Ajar'],
            ['1. Dokumen ini diekspor dari Alur Kurikulum terpadu; periksa kesesuaian dengan CP resmi ('.$acuanTeks.'), regulasi sekolah, dan kondisi kelas.'],
            ['2. JP per minggu, minggu efektif, dan alokasi JP (maks 80% untuk TP dan 20% cadangan asesmen) dapat disesuaikan.'],
            ['3. Level minimal ketercapaian KKTP (1=Belum Layak, 2=Layak, 3=Cakap, 4=Mahir) ditetapkan satuan pendidikan.'],
        ];

        $ws = $this->tambahSheet($wb, 'Catatan', $rows, [120]);
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, int|float>  $widths
     */
    private function tambahSheet(Spreadsheet $wb, string $judul, array $rows, array $widths): Worksheet
    {
        $ws = new Worksheet($wb, mb_substr($judul, 0, 31));
        $wb->addSheet($ws);
        $ws->fromArray($rows, null, 'A1', true);

        foreach ($widths as $i => $w) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $ws->getColumnDimension($col)->setWidth((float) $w);
        }

        $maxRow = max(1, count($rows));
        $maxCol = Coordinate::stringFromColumnIndex(max(1, count($widths)));
        $ws->getStyle("A1:{$maxCol}{$maxRow}")->getAlignment()
            ->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_TOP);

        return $ws;
    }

    private function gayaHeader(Worksheet $ws, int $row, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(max(1, $colCount));
        $range = "A{$row}:{$lastCol}{$row}";
        $ws->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws->getStyle($range)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('1F4E78');
    }

    private function gayaTabel(Worksheet $ws, int $startRow, int $endRow, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(max(1, $colCount));
        $ws->getStyle("A{$startRow}:{$lastCol}{$endRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('D4D2CB');
    }

    private function labelSemesterTp(TujuanPembelajaran $tp): string
    {
        $sem = $tp->atpSemester?->semester ?? $tp->academicSemester?->semester;

        return $sem !== null && trim((string) $sem) !== ''
            ? ucfirst(strtolower(trim((string) $sem)))
            : 'Ganjil';
    }
}
