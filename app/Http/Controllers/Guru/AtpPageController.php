<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Guru\Concerns\AtpAlurHelpers;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AtpVersi;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Kurikulum\AlurKurikulumService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman khusus Alur Tujuan Pembelajaran (ATP):
 * pemetaan TP disetujui ke Semester Ganjil & Genap, urutan, alokasi JP (kuota 80% JP / 20% Asesmen),
 * penyusunan ATP AI & manual, riwayat versi ATP, serta ekspor PDF/Excel 8-sheet.
 */
class AtpPageController extends TujuanControllerBase
{
    use AtpAlurHelpers;

    public function index(Request $request): View
    {
        [$guru, $bebas, $idGuruDiabaikan] = $this->guruTerpilih($request);

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();
        $periode = $this->tujuan->periode();

        $tahunId = (int) $request->input('tahun_id', 0) ?: (int) ($periode['tahun'] ?? 0);
        $mapelId = (int) $request->input('mapel_id', $request->input('mapel', 0));
        $tingkat = trim((string) $request->input('tingkat', ''));
        $fase = strtoupper(trim((string) $request->input('fase', '')));

        if ($fase === '' && $tingkat !== '' && ctype_digit($tingkat)) {
            $fase = CapaianPembelajaran::faseDariTingkat((int) $tingkat) ?? '';
        }

        $subjects = Subject::query()->orderBy('name')->get();
        if ($guru !== null) {
            $subjects = $subjects->whereIn('id', $guru->mapelDiampuIds())->values();
        }

        if ($guru !== null && $mapelId === 0 && $subjects->count() === 1) {
            $mapelId = (int) $subjects->first()->id;
        }

        $approvedTps = collect();
        $draftCount = 0;
        $riwayatAtp = collect();
        $alur = null;

        if ($guru !== null && $mapelId > 0) {
            $baseQuery = TujuanPembelajaran::query()
                ->tp()
                ->where('teacher_id', $guru->id)
                ->where('mapel_id', $mapelId)
                ->where('is_active', true)
                ->when($tahunId > 0, fn ($q) => $this->batasiTahunAjaran($q, $tahunId))
                ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
                ->when($tingkat === '' && $fase !== '', fn ($q) => $q->where('fase', $fase));

            $draftCount = (clone $baseQuery)
                ->whereIn('status', ['draft', 'rejected'])
                ->count();

            $approvedTps = (clone $baseQuery)
                ->where('status', 'approved')
                ->with(['subject:id,name,code', 'academicSemester:id,semester', 'atpSemester:id,semester'])
                ->orderByRaw('CASE WHEN urutan IS NULL THEN 1 ELSE 0 END')
                ->orderBy('urutan')
                ->orderBy('kode')
                ->get();

            $riwayatAtp = AtpVersi::query()
                ->with('user:id,name')
                ->where('teacher_id', $guru->id)
                ->where('subject_id', $mapelId)
                ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
                ->latest('id')
                ->limit(10)
                ->get();

            $semesterForAlur = (int) ($request->input('semester_id') ?: ($activeSemester?->id ?? ($periode['semester'] ?? 0)));
            if ($semesterForAlur > 0) {
                $alur = app(AlurKurikulumService::class)->untuk($guru, $mapelId, [
                    'tingkat' => $tingkat,
                    'fase' => $fase,
                    'tahun_id' => $tahunId,
                    'semester_id' => $semesterForAlur,
                ]);
            }
        }

        // Kelompokkan TP disetujui ke Semester Ganjil, Genap, atau Belum Teralokasi
        $klasifikasi = static function (TujuanPembelajaran $tp): string {
            $atpSem = strtolower(trim((string) ($tp->atpSemester?->semester ?? '')));
            if ($atpSem === 'ganjil' || $atpSem === 'genap') {
                return $atpSem;
            }
            if (($tp->urutan !== null && (int) $tp->urutan > 0) || ((int) ($tp->jp ?? 0) > 0)) {
                $asalSem = strtolower(trim((string) ($tp->academicSemester?->semester ?? '')));

                return $asalSem === 'genap' ? 'genap' : 'ganjil';
            }

            return 'belum';
        };

        $tpGanjil = $approvedTps->filter(fn (TujuanPembelajaran $tp) => $klasifikasi($tp) === 'ganjil')->values();
        $tpGenap = $approvedTps->filter(fn (TujuanPembelajaran $tp) => $klasifikasi($tp) === 'genap')->values();
        $tpBelum = $approvedTps->filter(fn (TujuanPembelajaran $tp) => $klasifikasi($tp) === 'belum')->values();

        $jpGanjil = (int) $tpGanjil->sum(fn (TujuanPembelajaran $tp) => (int) ($tp->jp ?? 0));
        $jpGenap = (int) $tpGenap->sum(fn (TujuanPembelajaran $tp) => (int) ($tp->jp ?? 0));
        $totalApproved = $approvedTps->count();
        $totalTeralokasi = $tpGanjil->count() + $tpGenap->count();

        return view('guru.atp.index', [
            'subjects' => $subjects,
            'gurus' => $bebas ? Teacher::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'isAdmin' => $request->user()?->role === 'admin',
            'isPanitia' => $request->user()?->role === 'panitia',
            'bebas' => $bebas,
            'peringatanGuru' => $idGuruDiabaikan
                ? 'Parameter id_guru diabaikan — Anda hanya dapat mengelola ATP milik sendiri.'
                : null,
            'guru' => $guru,
            'mapelSelected' => $mapelId,
            'tingkatSelected' => $tingkat,
            'faseSelected' => $fase,
            'tahunSelected' => $tahunId,
            'tahunList' => AcademicYear::query()->orderByDesc('id')->get(['id', 'year', 'name', 'is_active']),
            'activeYear' => $activeYear,
            'activeSemester' => $activeSemester,
            'periode' => $periode,
            'tingkatList' => $this->tingkatList(),
            'faseKelasMap' => CapaianPembelajaran::petaFaseKelas(),
            'approvedTps' => $approvedTps,
            'tpGanjil' => $tpGanjil,
            'tpGenap' => $tpGenap,
            'tpBelum' => $tpBelum,
            'jpGanjil' => $jpGanjil,
            'jpGenap' => $jpGenap,
            'totalApproved' => $totalApproved,
            'totalTeralokasi' => $totalTeralokasi,
            'draftCount' => $draftCount,
            'riwayatAtp' => $riwayatAtp,
            'alur' => $alur,
        ]);
    }
}
