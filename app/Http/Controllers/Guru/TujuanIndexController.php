<?php

namespace App\Http\Controllers\Guru;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Kurikulum\AlurKurikulumService;
use App\Services\PenugasanGuruService;
use App\Services\TujuanGuruService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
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
class TujuanIndexController extends TujuanControllerBase
{
    public function index(Request $request): View
    {
        [$guru, $bebas, $idGuruDiabaikan] = $this->guruTerpilih($request);

        $filter = $this->filter($request);

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();

        $subjects = Subject::query()->orderBy('name')->get();

        // Dropdown mapel hanya memuat mapel yang diampukan guru terpilih —
        // baik guru sendiri (non-bebas) maupun admin/panitia yang sudah
        // memilih id_guru. Admin tanpa guru terpilih tetap melihat semua mapel.
        // Catatan: sumber penugasan modul TP adalah tabel `assignments`, bukan
        // question_banks/kartu_soal seperti PenugasanGuruService (yang dipakai
        // modul Nilai). TP adalah perencanaan mengajar, jai assignments lebih tepat.
        if ($guru !== null) {
            $subjects = $subjects->whereIn('id', $guru->mapelDiampuIds())->values();
        }

        // Seluruh filter (semester/mapel/tingkat/status/pencarian) dijalankan di
        // query oleh TujuanGuruService::daftar() — aturan filter hanya punya satu
        // sumber, tidak lagi ditulis ulang di koleksi.
        // Pencarian langsung (live search), pengurutan, dan paginasi tetap di
        // sisi klien; paginasi server 25/halaman dahulu membuat baris ke-26 dst.
        // tidak pernah tampil sekaligus dan bertabrakan dengan paginasi klien.
        $tujuanList = $guru === null
            ? collect()
            : $this->tujuan->daftar($guru, $filter)->get()
                // Diurutkan per kelas (tingkat) lalu mapel lalu fase lalu kode
                // supaya tabel bisa dikelompokkan per kelas; TP tanpa tingkat
                // selalu di akhir. sortBy stabil — kriteria prioritas terendah
                // ditulis dulu.
                ->sortBy(fn ($tp) => (string) ($tp->kode ?? ''))
                ->sortBy(fn ($tp) => (string) ($tp->fase ?? ''))
                ->sortBy(fn ($tp) => (string) ($tp->subject?->name ?? ''))
                ->sortBy(fn ($tp) => ($tp->tingkat !== null && $tp->tingkat !== '') ? (int) $tp->tingkat : 999)
                ->values();

        // Statistik per mapel dihitung dengan satu query agregat ringan dalam
        // scope semester yang sama dengan daftar — jadi angka chip "Ringkasan"
        // konsisten dengan apa yang sedang dilihat. Filter lain (mapel/tingkat/
        // status/pencarian) sengaja tidak ikut: strip ini navigator antar-mapel.
        $stats = [];
        if ($guru !== null) {
            $semester = (string) ($filter['semester'] ?? '');
            $counts = CapaianPembelajaran::query()
                ->where('teacher_id', $guru->id)
                ->when($semester !== '' && $semester !== 'all',
                    fn ($q) => $q->whereRaw('COALESCE(NULLIF(atp_semester_id, 0), academic_semester_id) = ?', [(int) $semester]))
                ->groupBy('mapel_id')
                ->selectRaw('mapel_id, COUNT(*) AS total')
                ->pluck('total', 'mapel_id');
            $namaMapel = $subjects->mapWithKeys(fn ($s) => [$s->id => $s->name]);
            foreach ($counts as $mid => $total) {
                $mid = (int) $mid;
                $stats[$mid] = ['nama' => $namaMapel[$mid] ?? 'Umum', 'count' => (int) $total];
            }
            ksort($stats);
        }

        // Ketercakupan CP hanya bermakna saat satu mapel dipilih; fase mengikuti
        // filter kelas bila ada. Dihitung di server, bukan dari kutipan AI.
        $cakupanCp = null;
        if ($guru !== null && (int) ($filter['mapel'] ?? 0) > 0) {
            $fase = ! empty($filter['tingkat']) ? CapaianPembelajaran::faseDariTingkat((int) $filter['tingkat']) : null;
            $cakupanCp = $this->cakupan->untuk($guru, (int) $filter['mapel'], $fase);
        }

        // Indikator alur CP→TP→ATP→Sebaran hanya bermakna pada scope konkret:
        // mapel + satu semester akademik. Filter "Semua Semester" tidak punya
        // padanan di pipeline, jadi strip disembunyikan.
        $alur = null;
        $semesterIdFilter = (int) ($filter['semester'] ?? 0);
        if ($guru !== null && (int) ($filter['mapel'] ?? 0) > 0 && $semesterIdFilter > 0) {
            $alur = app(AlurKurikulumService::class)->untuk($guru, (int) $filter['mapel'], [
                'tingkat' => (string) ($filter['tingkat'] ?? ''),
                'semester_id' => $semesterIdFilter,
            ]);
        }

        return view('guru.tujuan.index', [
            'tujuanList' => $tujuanList,
            'stats' => $stats,
            'cakupanCp' => $cakupanCp,
            'alur' => $alur,
            'subjects' => $subjects,
            'semesters' => AcademicSemester::query()->orderByDesc('id')->get(),
            'gurus' => $bebas ? Teacher::query()->orderBy('name')->get() : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'isAdmin' => $request->user()?->role === 'admin',
            'isPanitia' => $request->user()?->role === 'panitia',
            'peringatanGuru' => $idGuruDiabaikan
                ? 'Parameter id_guru diabaikan — Anda hanya dapat mengelola Tujuan Pembelajaran milik sendiri.'
                : null,
            'periode' => $this->tujuan->periode(),
            'activeYear' => $activeYear,
            'activeSemester' => $activeSemester,
            'tingkatList' => $this->tingkatList(),
            'faseKelasMap' => CapaianPembelajaran::petaFaseKelas(),
            'levels' => CapaianPembelajaran::LEVEL_KOGNITIF,
            'judul' => 'Tujuan Pembelajaran',
        ]);
    }

    public function nextKode(Request $request): JsonResponse
    {
        if (! $request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }

        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'tingkat' => ['nullable', 'integer', 'between:1,99'],
            'semester_id' => ['nullable', 'integer'],
        ]);

        try {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'status' => false, 'kode' => '', 'message' => $e->getMessage()], 422);
        }

        $semester = (int) ($input['semester_id'] ?? 0) ?: $this->tujuan->periode()['semester'];

        return response()->json([
            'success' => true,
            'status' => true,
            'kode' => $this->tujuan->kodeBerikut($guru, (int) $input['mapel_id'], $semester, (int) ($input['tingkat'] ?? 0)),
        ]);
    }

    public function cpOpsi(Request $request): JsonResponse
    {
        $input = $request->validate([
            'mapel_id' => ['nullable', 'integer'],
            'fase' => ['nullable', 'string', 'max:5'],
            'tingkat' => ['nullable', 'string', 'max:5'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->tujuan->opsiCp(
                isset($input['mapel_id']) ? (int) $input['mapel_id'] : null,
                $input['fase'] ?? null,
                $input['tingkat'] ?? null
            )->get(['id', 'kode', 'deskripsi', 'tingkat', 'fase', 'elemen_cp']),
        ]);
    }
}
