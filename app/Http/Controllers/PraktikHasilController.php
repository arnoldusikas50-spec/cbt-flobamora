<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\PraktikMultiAssessor;
use App\Models\PraktikNilaiAudit;
use App\Services\DocumentPdfService;
use App\Services\PraktikAutoGradeService;
use App\Services\PraktikReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PraktikHasilController extends Controller
{
    /* ------------------------------------------------------------------
     | Hasil / Penilaian (FR-PR-02)
     ------------------------------------------------------------------ */

    /**
     * Satu query untuk daftar penilaian, ekspor CSV, dan dokumen cetak.
     *
     * Ketiga titik masuk memakai cakupan yang sama — praktik + penyaring status yang
     * sedang aktif di layar — supaya berkas yang diunduh tidak pernah berisi baris yang
     * tidak ditampilkan di layar.
     */
    protected function hasilQuery(int $praktikId, Request $request): Builder
    {
        return PraktikHasil::with(['siswa', 'kelas', 'multiAssessors.assessor', 'files', 'portofolio'])
            ->where('praktik_id', $praktikId)
            ->when($request->filled('status_pengerjaan'), fn ($q) => $q->where('status_pengerjaan', $request->input('status_pengerjaan')))
            ->when($request->filled('status_penilaian'), fn ($q) => $q->where('status_penilaian', $request->input('status_penilaian')))
            ->latest();
    }

    /**
     * Gerbang tulis untuk endpoint JSON murni. Bentuk balasannya sengaja sama dengan
     * PraktikController (`success: false` + pesan) karena layar penilaian membacanya
     * lewat `xhr.responseJSON.message`; jalur baca memakai abort_unless karena ia juga
     * melayani tampilan HTML.
     */
    protected function gerbangTulis(?Praktik $praktik, Request $request): ?JsonResponse
    {
        if ($praktik?->bolehDikelola($request->user())) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak diizinkan mengelola ujian praktik ini.',
        ], 403);
    }

    public function hasilIndex(int $praktikId, Request $request): JsonResponse|View
    {
        $praktik = Praktik::findOrFail($praktikId);
        abort_unless(
            $praktik->bolehDikelola($request->user()),
            403,
            'Anda tidak diizinkan mengelola ujian praktik ini.'
        );

        $paginator = $this->hasilQuery($praktikId, $request)
            ->paginate($request->input('per_page', 15))->withQueryString();

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            return view('cbt.praktik.penilaian', compact('praktik', 'paginator'));
        }

        $array = $paginator->toArray();

        return response()->json([
            'success' => true,
            'data' => $array['data'],
            'meta' => [
                'current_page' => $array['current_page'],
                'last_page' => $array['last_page'],
                'per_page' => $array['per_page'],
                'total' => $array['total'],
                'from' => $array['from'],
                'to' => $array['to'],
            ],
            'links' => $array['links'],
        ]);
    }

    /**
     * Unduh hasil penilaian sebagai CSV (CI4 PraktikReportGenerator::exportCSV).
     */
    public function eksporCsv(int $praktikId, Request $request, PraktikReportService $laporan): Response|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $praktik = Praktik::with(['mapel', 'kelas', 'creator'])->findOrFail($praktikId);
        abort_unless(
            $praktik->bolehDikelola($request->user()),
            403,
            'Anda tidak diizinkan mengelola ujian praktik ini.'
        );

        $laporanData = $laporan->build(
            $praktik,
            $this->hasilQuery($praktikId, $request)->get(),
            $request->only(['status_pengerjaan', 'status_penilaian'])
        );

        // Unduhan selalu Excel (.xlsx): baris laporan CSV diurai ulang apa
        // adanya (semua kolom dipertahankan).
        $baris = array_values(array_filter(explode("\n", str_replace("\r", '', $laporan->csv($laporanData))), fn ($l) => $l !== ''));
        $rows = array_map(fn ($line) => str_getcsv($line), $baris);
        // Baris pertama laporan adalah judul — jadikan nama sheet.
        $judul = $rows[0][0] ?? 'Laporan Hasil Ujian Praktik';

        return app(\App\Services\Document\OfficeExportService::class)
            ->xlsx(['Laporan'], $rows, $laporan->namaBerkas($praktik, 'xlsx'), mb_substr($judul, 0, 31));
    }

    /**
     * Dokumen cetak A4 hasil penilaian, dengan kop dari Pengaturan Aplikasi.
     */
    public function cetak(int $praktikId, Request $request, PraktikReportService $laporan, DocumentPdfService $pdf): View|Response
    {
        $praktik = Praktik::with(['mapel', 'kelas', 'creator'])->findOrFail($praktikId);
        abort_unless(
            $praktik->bolehDikelola($request->user()),
            403,
            'Anda tidak diizinkan mengelola ujian praktik ini.'
        );

        $view = view('documents.hasil_praktik', $laporan->build(
            $praktik,
            $this->hasilQuery($praktikId, $request)->get(),
            $request->only(['status_pengerjaan', 'status_penilaian'])
        ) + ['app' => AppSetting::instance()]);

        if ($request->query('format') === 'pdf') {
            return $pdf->download($view, 'hasil-praktik-'.$praktikId.'.pdf', 'landscape');
        }

        return $view;
    }

    public function showHasil(Request $request, int $hasilId): JsonResponse|View
    {
        $hasil = PraktikHasil::with([
            'praktik.mapel',
            'siswa.classroom',
            'multiAssessors.assessor',
            'nilaiAudits.assessor',
            'files',
            'portofolio',
        ])->findOrFail($hasilId);

        // Detail terbuka lewat tautan langsung: tanpa gerbang ini, guru lain cukup
        // menebak id hasil untuk membaca jawaban dan nilai siswa praktik orang lain.
        abort_unless(
            $hasil->praktik?->bolehDikelola($request->user()) ?? false,
            403,
            'Anda tidak diizinkan mengelola ujian praktik ini.'
        );

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html' || request('view') === 'html') {
            return view('cbt.praktik.hasil_siswa', compact('hasil'));
        }

        return response()->json([
            'success' => true,
            'data' => $hasil,
        ]);
    }

    public function nilai(Request $request, int $hasilId): JsonResponse
    {
        $request->validate([
            'nilai_manual' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback_guru' => ['sometimes', 'string', 'max:1000'],
            'rincian_nilai_rubrik' => ['sometimes', 'array'],
        ]);

        $hasil = PraktikHasil::with('praktik')->findOrFail($hasilId);
        $praktik = $hasil->praktik;

        if ($tolak = $this->gerbangTulis($praktik, $request)) {
            return $tolak;
        }

        $nilaiLama = $hasil->nilai_akhir;
        $nilaiBaru = (float) $request->input('nilai_manual');
        // `$nilai >= $praktik->kkm` tanpa fallback: kkm 0 (kolom default 70 tapi boleh
        // diisi 0) membuat setiap nilai dianggap tuntas. tuntas() memakai kkm ?: 70,
        // ambang yang sama dengan penilaian otomatis.
        $isPassed = PraktikAutoGradeService::tuntas($praktik, $nilaiBaru);

        PraktikHasil::where('id', $hasilId)->update([
            'nilai_manual' => $nilaiBaru,
            'nilai_akhir' => $nilaiBaru,
            'status_penilaian' => 'sudah_dinilai',
            'feedback_guru' => $request->input('feedback_guru'),
            'rincian_nilai_rubrik' => $request->input('rincian_nilai_rubrik') ?? $hasil->rincian_nilai_rubrik,
        ]);

        // Audit trail
        PraktikNilaiAudit::create([
            'praktik_id' => $hasil->praktik_id,
            'hasil_id' => $hasilId,
            'siswa_id' => $hasil->siswa_id,
            'assessor_id' => $request->user()->id,
            'tipe_aksi' => 'update',
            'field_yang_diubah' => 'nilai_akhir',
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan_perubahan' => 'Penilaian manual oleh guru',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $hasil->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Nilai praktik berhasil disimpan.',
            'data' => [
                'hasil_id' => $hasil->id,
                'nilai_akhir' => $hasil->nilai_akhir,
                'is_passed' => $isPassed,
                'status_penilaian' => $hasil->status_penilaian,
            ],
        ]);
    }

    public function assessor(Request $request, int $hasilId): JsonResponse
    {
        $request->validate([
            'assessor_id' => ['required', 'integer', 'exists:users,id'],
            'nilai_manual' => ['required', 'numeric', 'min:0', 'max:100'],
            'rincian_nilai_rubrik' => ['sometimes', 'array'],
            'feedback' => ['sometimes', 'string', 'max:1000'],
            'bobot_penilai' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'status_penilaian' => ['sometimes', 'in:draft,submitted,verified,rejected'],
        ]);

        $hasil = PraktikHasil::with('praktik')->findOrFail($hasilId);

        if ($tolak = $this->gerbangTulis($hasil->praktik, $request)) {
            return $tolak;
        }

        // Multi-assessor: satu assessor hanya boleh satu penilaian per hasil
        $existing = PraktikMultiAssessor::where('hasil_id', $hasilId)
            ->where('assessor_id', $request->input('assessor_id'))
            ->first();

        if ($existing) {
            $existing->update([
                'nilai_manual' => (float) $request->input('nilai_manual'),
                'rincian_nilai_rubrik' => $request->input('rincian_nilai_rubrik'),
                'feedback' => $request->input('feedback'),
                'bobot_penilai' => (float) ($request->input('bobot_penilai') ?? 100.00),
                'status_penilaian' => $request->input('status_penilaian', 'submitted'),
                'waktu_penilaian' => now(),
            ]);

            $assessorRecord = $existing->fresh();
        } else {
            $assessorRecord = PraktikMultiAssessor::create([
                'hasil_id' => $hasilId,
                'praktik_id' => $hasil->praktik_id,
                'siswa_id' => $hasil->siswa_id,
                'assessor_id' => $request->input('assessor_id'),
                'nilai_manual' => (float) $request->input('nilai_manual'),
                'rincian_nilai_rubrik' => $request->input('rincian_nilai_rubrik'),
                'feedback' => $request->input('feedback'),
                'bobot_penilai' => (float) ($request->input('bobot_penilai') ?? 100.00),
                'status_penilaian' => $request->input('status_penilaian', 'submitted'),
                'waktu_penilaian' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Penilaian assessor berhasil disimpan.',
            'data' => $assessorRecord->load('assessor'),
        ]);
    }
}
