<?php

namespace App\Http\Controllers;

use App\Http\Requests\Praktik\StorePraktikRequest;
use App\Http\Requests\Praktik\UpdatePraktikRequest;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PraktikController extends Controller
{
    /* ------------------------------------------------------------------
     | Otorisasi owner
     ------------------------------------------------------------------ */

    /**
     * Cek apakah user dapat mengelola ujian praktik ini.
     * Aturannya hidup di model supaya layar penilaian, ekspor, dan cetak memakai gerbang
     * yang sama persis — dua salinan aturan adalah cara cepat untuk membuat salah satunya
     * usang.
     */
    protected function canManagePraktik(Praktik $praktik): bool
    {
        return $praktik->bolehDikelola(auth()->user());
    }

    /* ------------------------------------------------------------------
     | Header CRUD (FR-PR-01)
     ------------------------------------------------------------------ */

    public function index(Request $request): JsonResponse|\Illuminate\Contracts\View\View
    {
        $query = Praktik::with(['mapel', 'kelas', 'creator', 'updater'])
            ->when($request->filled('search'), fn ($q) => $q->where('judul', 'like', "%{$request->input('search')}%"))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('mapel_id'), fn ($q) => $q->where('mapel_id', $request->input('mapel_id')))
            ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', $request->input('kelas_id')))
            ->latest();

        if ($request->wantsJson()) {
            $praktiks = $query->paginate($request->input('per_page', 15))->withQueryString();

            return response()->json([
                'success' => true,
                'data' => $praktiks,
            ]);
        }

        $praktiks = $query->paginate(15)->withQueryString();
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();

        return view('cbt.praktik.index', compact('praktiks', 'subjects', 'classrooms'));
    }

    public function store(StorePraktikRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;
        $data['status'] = 'draft';

        $praktik = Praktik::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Ujian praktik berhasil dibuat.',
            'data' => $praktik->load(['mapel', 'kelas', 'creator']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $praktik = Praktik::with([
            'mapel', 'kelas', 'academicYear', 'academicSemester',
            'creator', 'updater',
            'rubriks.levels',
            'hasil.siswa',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $praktik,
        ]);
    }

    public function update(UpdatePraktikRequest $request, int $id): JsonResponse
    {
        $praktik = Praktik::findOrFail($id);

        if (! $this->canManagePraktik($praktik)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola ujian praktik ini.',
            ], 403);
        }

        if ($praktik->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya ujian praktik dengan status draft yang dapat diubah.',
            ], 422);
        }

        $praktik->update(array_merge($request->validated(), [
            'updated_by' => $request->user()->id,
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Ujian praktik berhasil diperbarui.',
            'data' => $praktik->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $praktik = Praktik::findOrFail($id);

        if (! $this->canManagePraktik($praktik)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola ujian praktik ini.',
            ], 403);
        }

        if ($praktik->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya ujian praktik dengan status draft yang dapat dihapus.',
            ], 422);
        }

        $praktik->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ujian praktik berhasil dihapus.',
        ]);
    }

    public function activate(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:aktif,sedang_berlangsung,selesai,arsip'],
        ]);

        $praktik = Praktik::findOrFail($id);

        if (! $this->canManagePraktik($praktik)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola ujian praktik ini.',
            ], 403);
        }

        if ($praktik->status === 'draft' && ! in_array($request->input('status'), ['aktif'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Ujian praktik draft hanya dapat diaktifkan.',
            ], 422);
        }

        $praktik->update([
            'status' => $request->input('status'),
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Status ujian praktik diubah menjadi {$request->input('status')}.",
            'data' => $praktik->fresh(),
        ]);
    }

    /* ------------------------------------------------------------------
     | Referensi data untuk form (mapel, kelas, tahun, semester)
     ------------------------------------------------------------------ */

    public function references(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'mapel' => Subject::where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'kelas' => Classroom::where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'tahun' => AcademicYear::orderBy('name')->get(['id', 'name']),
                'semester' => AcademicSemester::orderBy('name')->get(['id', 'name']),
                'guru' => User::where('role', 'guru')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username']),
            ],
        ]);
    }

    /**
     * Live Monitoring Ujian Praktik (FR-PR-01)
     */
    public function monitor(int $id, Request $request): View|JsonResponse
    {
        $praktik = Praktik::with(['mapel', 'kelas', 'academicYear', 'academicSemester'])
            ->findOrFail($id);

        $idKelasSelected = $request->query('kelas');

        $kelasQuery = Classroom::query();
        if ($praktik->kelas_id) {
            $kelasQuery->where('id', $praktik->kelas_id);
        }
        $listKelas = $kelasQuery->orderBy('name')->get();

        $siswaQuery = Student::with('classroom');
        if ($idKelasSelected) {
            $siswaQuery->where('classroom_id', $idKelasSelected);
        } elseif ($praktik->kelas_id) {
            $siswaQuery->where('classroom_id', $praktik->kelas_id);
        }
        $siswaList = $siswaQuery->orderBy('name')->get();

        $hasils = PraktikHasil::where('praktik_id', $id)
            ->whereIn('siswa_id', $siswaList->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        $totalSiswa = $siswaList->count();
        $totalSelesai = $hasils->where('status_pengerjaan', 'selesai')->count();
        $totalKerja = $hasils->where('status_pengerjaan', 'sedang_mengerjakan')->count();
        $totalBelum = $totalSiswa - ($totalSelesai + $totalKerja);
        $avgNilai = (float) ($hasils->whereNotNull('nilai_akhir')->avg('nilai_akhir') ?? 0);

        $statistics = (object) [
            'total_peserta' => $totalSiswa,
            'total_selesai' => $totalSelesai,
            'total_sedang_mengerjakan' => $totalKerja,
            'total_belum_mulai' => $totalBelum,
            'rata_nilai' => $avgNilai,
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'praktik' => $praktik,
                    'siswa' => $siswaList,
                    'progress' => $hasils,
                    'statistics' => $statistics,
                ],
            ]);
        }

        return view('cbt.praktik.monitor', [
            'praktik' => $praktik,
            'siswa' => $siswaList,
            'listKelas' => $listKelas,
            'id_kelas_selected' => $idKelasSelected,
            'progress' => $hasils,
            'statistics' => $statistics,
        ]);
    }

    /**
     * AJAX fetch data monitoring real-time
     */
    public function getMonitorData(int $id, Request $request): JsonResponse
    {
        $praktik = Praktik::findOrFail($id);
        $idKelasSelected = $request->query('kelas');

        $siswaQuery = Student::query();
        if ($idKelasSelected) {
            $siswaQuery->where('classroom_id', $idKelasSelected);
        } elseif ($praktik->kelas_id) {
            $siswaQuery->where('classroom_id', $praktik->kelas_id);
        }
        $siswaIds = $siswaQuery->pluck('id');

        $hasils = PraktikHasil::where('praktik_id', $id)
            ->whereIn('siswa_id', $siswaIds)
            ->get();

        $progress = [];
        foreach ($hasils as $h) {
            $progress[$h->siswa_id] = [
                'id' => $h->id,
                'status_pengerjaan' => $h->status_pengerjaan,
                'waktu_mulai' => $h->waktu_mulai ? date('H:i:s', strtotime($h->waktu_mulai)) : null,
                'nilai_akhir' => $h->nilai_akhir !== null ? (float) $h->nilai_akhir : null,
            ];
        }

        $totalSiswa = $siswaIds->count();
        $totalSelesai = $hasils->where('status_pengerjaan', 'selesai')->count();
        $totalKerja = $hasils->where('status_pengerjaan', 'sedang_mengerjakan')->count();
        $avgNilai = (float) ($hasils->whereNotNull('nilai_akhir')->avg('nilai_akhir') ?? 0);

        return response()->json([
            'status' => true,
            'progress' => $progress,
            'statistics' => [
                'total_peserta' => $totalSiswa,
                'total_selesai' => $totalSelesai,
                'total_sedang_mengerjakan' => $totalKerja,
                'rata_nilai' => number_format($avgNilai, 1),
            ],
            'violations' => [],
        ]);
    }
}
