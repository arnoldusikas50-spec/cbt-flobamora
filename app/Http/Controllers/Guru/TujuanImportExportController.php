<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\ImporTujuanCsvAction;
use App\Http\Controllers\Guru\Concerns\AtpAlurHelpers;
use App\Http\Requests\Kurikulum\ImporTujuanRequest;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Services\Document\OfficeExportService;
use App\Services\DocumentPdfService;
use App\Services\TabularFileParser;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Tujuan Pembelajaran per guru — port CI4 Controllers/Guru/Tujuan.php.
 *
 * Versi awal port ini memperlakukan `capaian_pembelajaran` sebagai daftar global: setiap
 * guru melihat (dan lewat `destroy` dapat menghapus) TP guru lain, hanya ada store/destroy,
 * dan field Kurikulum Merdeka (kode CP, elemen, tiga ranah, level kognitif, KKTP, status
 * aktif) tidak pernah dibaca. Kini satu guru bekerja di lingkup barisnya sendiri dan
 * seluruh aksi CI4 punya padanannya.
 */
class TujuanImportExportController extends TujuanControllerBase
{
    use AtpAlurHelpers;

    public function template(): Response|StreamedResponse
    {
        $baris = [
            ['Kode TP', 'Rumusan TP (diawali KKO + materi jelas)*', 'Tingkat Kelas (10-12)'],
            ['10.1', 'Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok', '10'],
        ];

        return app(OfficeExportService::class)->xlsx(
            $baris[0],
            array_slice($baris, 1),
            'Template_Import_Tujuan_Pembelajaran.xlsx',
            'Template Import Tujuan Pembelajaran'
        );
    }

    public function imporBerkas(ImporTujuanRequest $request): JsonResponse
    {
        $input = $request->validated();

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
            $file = $input['file_csv'];
            $ext = strtolower($file->getClientOriginalExtension());

            if (in_array($ext, ['xlsx', 'xls'], true)) {
                $rows = app(TabularFileParser::class)->rows($file);
                $handle = fopen('php://temp', 'r+');
                foreach ($rows as $row) {
                    fputcsv($handle, $row);
                }
                rewind($handle);
                $isi = (string) stream_get_contents($handle);
                fclose($handle);
            } else {
                $isi = (string) file_get_contents($file->getRealPath());
            }

            $statusImpor = $this->penugasan->bebas($request->user()) ? null : 'draft';

            return app(ImporTujuanCsvAction::class)->execute($guru, (int) $input['mapel_id'], $isi, $statusImpor);
        });
    }

    public function ekspor(Request $request): Response|View|StreamedResponse
    {
        if ($request->input('format') === 'pdf') {
            return $this->exportPdf($request);
        }

        [$guru] = $this->guruTerpilih($request);

        if ($guru === null) {
            abort(404, 'Guru belum dipilih');
        }

        $baris = [['No', 'Mata Pelajaran', 'Kelas', 'Kode TP', 'Rumusan TP', 'Level', 'Kode CP', 'Status']];

        $includeDraft = $request->boolean('include_draft');
        $query = $this->tujuan->daftar($guru, $this->filter($request));
        if (! $includeDraft) {
            $query->where('status', 'approved')->where('is_active', true);
        }

        foreach ($query->get() as $idx => $tp) {
            $baris[] = [
                $idx + 1,
                $tp->subject?->name ?? '',
                $tp->tingkat ?: '-',
                $tp->kode ?? '',
                $tp->deskripsi,
                $tp->level_kognitif ?? '',
                $tp->kode_cp ?? '',
                $tp->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        $head = array_shift($baris);

        return app(OfficeExportService::class)
            ->xlsx($head, $baris, 'tujuan-pembelajaran.xlsx', 'Tujuan Pembelajaran');
    }

    public function exportPdf(Request $request): View|Response
    {
        [$guru] = $this->guruTerpilih($request);
        if ($guru === null) {
            abort(404, 'Guru belum dipilih');
        }

        $filter = $this->filter($request);
        $includeDraft = $request->boolean('include_draft');
        $query = $this->tujuan->daftar($guru, $filter);
        if (! $includeDraft) {
            $query->where('status', 'approved')->where('is_active', true);
        }
        $list = $query->with('subject')->get();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();

        $mapelId = $request->input('mapel_id') ?: $request->input('mapel');
        $mapelNama = 'Semua Mata Pelajaran';
        if ($mapelId) {
            $subj = Subject::find($mapelId);
            $mapelNama = $subj?->name ?? 'Mata Pelajaran';
        }

        $sekolah = AppSetting::instance();

        $view = view('guru.tujuan.export_pdf', [
            'list' => $list,
            'guru' => $guru,
            'mapel_nama' => $mapelNama,
            'tp' => $activeYear?->year ?? ($this->tujuan->periode()['tahun'] ?? '-'),
            'smt' => $activeSemester?->semester ?? ($this->tujuan->periode()['semester'] ?? '-'),
            'sekolah' => $sekolah,
        ]);

        if ($request->query('unduh') === 'pdf') {
            return app(DocumentPdfService::class)->download($view, 'tujuan-pembelajaran.pdf', 'landscape');
        }

        return $view;
    }

    public function alutExport(Request $request): View|Response
    {
        [$guru] = $this->guruTerpilih($request);
        abort_if($guru === null, 404, 'Guru belum dipilih');

        $mapelId = (int) $request->input('mapel_id');
        if (! $this->penugasan->bebas($request->user()) && $mapelId > 0) {
            try {
                $this->pastikanMapelDiampu($request, $guru, $mapelId);
            } catch (InvalidArgumentException $e) {
                abort(422, $e->getMessage());
            }
        }
        $mapelNama = 'Semua Mata Pelajaran';
        if ($mapelId > 0) {
            $subj = Subject::find($mapelId);
            $mapelNama = $subj?->name ?? 'Mata Pelajaran';
        }

        $tahunId = $this->tahunAjaranAktifId();
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $sekolah = AppSetting::instance();

        $list = CapaianPembelajaran::query()
            ->with(['subject', 'academicSemester', 'atpSemester'])
            ->where('teacher_id', $guru->id)
            ->when($mapelId > 0, fn ($q) => $q->where('mapel_id', $mapelId))
            ->where('status', 'approved')
            ->where('is_active', true)
            ->whereNotNull('urutan')
            ->when($tahunId > 0, fn ($q) => $this->batasiTahunAjaran($q, $tahunId))
            ->orderBy('mapel_id')
            ->orderBy('tingkat')
            ->orderBy('urutan')
            ->get();

        abort_if($list->isEmpty(), 404, 'Belum ada TP dengan alokasi ALUT. Susun ALUT lalu terapkan terlebih dahulu.');

        $view = view('guru.tujuan.alut_pdf', [
            'list' => $list,
            'guru' => $guru,
            'mapel_nama' => $mapelNama,
            'sekolah' => $sekolah,
            'tp' => $activeYear?->year ?? ($this->tujuan->periode()['tahun'] ?? '-'),
        ]);

        if ($request->query('unduh') === 'pdf') {
            return app(DocumentPdfService::class)->download($view, 'alut-tp.pdf', 'landscape');
        }

        return $view;
    }
}
