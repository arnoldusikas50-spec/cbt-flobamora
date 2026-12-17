<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Kurikulum\AlurKurikulumService;
use App\Services\PenugasanGuruService;
use App\Support\TingkatKelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Alur kurikulum per scope: CP → TP → ATP → Sebaran Materi.
 *
 * Satu layar pantau untuk menjawab "tahap mana yang belum jalan" pada
 * kombinasi mapel + kelas/fase + tahun ajaran + semester. Tidak ada data
 * baru di sini — semua metrik dihitung AlurKurikulumService dari tabel
 * yang sama dengan modul TP, ATP, dan Sebaran.
 */
class KurikulumPipelineController extends Controller
{
    public function __construct(
        private AlurKurikulumService $alur,
        private PenugasanGuruService $penugasan,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403, 'Harus login.');

        $bebas = $this->penugasan->bebas($user);
        $idGuru = (int) $request->input('id_guru', 0);

        if ($bebas) {
            $guru = $idGuru > 0 ? Teacher::query()->find($idGuru) : null;
            abort_if($idGuru > 0 && $guru === null, 404, 'Guru yang dipilih tidak ditemukan.');
        } else {
            // Guru selalu scope ke barisnya sendiri; id_guru dari klien diabaikan.
            $guru = Teacher::query()->where('user_id', $user->id)->first();
        }

        $subjects = Subject::query()->orderBy('name')->get();
        if ($guru !== null) {
            $subjects = $subjects->whereIn('id', $guru->mapelDiampuIds())->values();
        }

        $mapelId = (int) $request->input('mapel_id', 0);
        $tingkat = trim((string) $request->input('tingkat', ''));
        $fase = strtoupper(trim((string) $request->input('fase', '')));
        $tahunId = (int) $request->input('tahun_id', 0);
        $semesterId = (int) $request->input('semester_id', 0);

        $periode = AcademicSemester::periodeAktif();
        $tahunId = $tahunId > 0 ? $tahunId : (int) $periode['tahun'];
        $semesterId = $semesterId > 0 ? $semesterId : (int) $periode['semester'];

        $data = null;
        if ($guru !== null && $mapelId > 0) {
            $data = $this->alur->untuk($guru, $mapelId, [
                'tingkat' => $tingkat,
                'fase' => $fase,
                'tahun_id' => $tahunId,
                'semester_id' => $semesterId,
            ]);
        }

        return view('guru.kurikulum_pipeline.index', [
            'data' => $data,
            'subjects' => $subjects,
            'gurus' => $bebas ? Teacher::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'bebas' => $bebas,
            'perluPilihGuru' => $bebas && $guru === null,
            'perluPilihMapel' => $guru !== null && $mapelId <= 0,
            'mapelSelected' => $mapelId,
            'tingkatSelected' => $tingkat,
            'faseSelected' => $fase,
            'tahunSelected' => $tahunId,
            'semesterSelected' => $semesterId,
            'tahunList' => AcademicYear::query()->orderByDesc('id')->get(['id', 'year', 'name', 'is_active']),
            'semesterList' => AcademicSemester::query()->with('academicYear:id,year')->orderByDesc('id')->get(),
            'tingkatList' => TingkatKelas::daftar(),
            'periode' => $periode,
        ]);
    }
}
