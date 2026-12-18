<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Kurikulum\AlurKurikulumService;
use App\Services\Kurikulum\KurikulumStudioService;
use App\Services\Kurikulum\PaketPerangkatExportService;
use App\Services\Kurikulum\TujuanScopeService;
use App\Services\PenugasanGuruService;
use App\Support\TingkatKelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alur kurikulum & Studio Perangkat Ajar Terpadu:
 * CP -> TP & ATP (kuota 80% JP) -> KKTP Rubrik 4 Level -> Pengalaman Belajar PM ->
 * Sebaran Materi -> Modul Ajar AI -> Ekspor Excel 8-sheet.
 */
class KurikulumPipelineController extends Controller
{
    public function __construct(
        private AlurKurikulumService $alur,
        private PenugasanGuruService $penugasan,
        private KurikulumStudioService $studio,
        private PaketPerangkatExportService $exporter,
        private TujuanScopeService $tpScope,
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
        $studioData = null;
        if ($guru !== null && $mapelId > 0) {
            $scope = [
                'tingkat' => $tingkat,
                'fase' => $fase,
                'tahun_id' => $tahunId,
                'semester_id' => $semesterId,
            ];
            $data = $this->alur->untuk($guru, $mapelId, $scope);
            $subjectAktif = $subjects->firstWhere('id', $mapelId) ?? Subject::find($mapelId);
            if ($subjectAktif) {
                $studioData = $this->studio->muatWorkspace($guru, $subjectAktif, $scope);
            }
        }

        return view('guru.kurikulum_pipeline.index', [
            'data' => $data,
            'studio' => $studioData,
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
            'opsiFaseAktif' => CapaianPembelajaran::opsiFaseAktif(),
            'faseKelasMap' => CapaianPembelajaran::petaFaseKelas(),
            'periode' => $periode,
        ]);
    }

    public function studioGenerateTp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'cp_ids' => ['nullable', 'array'],
            'cp_ids.*' => ['integer'],
            'cp_text' => ['nullable', 'string', 'max:15000'],
            'jp_per_minggu' => ['nullable', 'integer', 'min:1', 'max:16'],
            'minggu_efektif' => ['nullable', 'integer', 'min:1', 'max:30'],
            'jumlah' => ['nullable', 'integer', 'min:0', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        [, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        @set_time_limit(180);

        try {
            $hasil = $this->studio->generateTpDariCp($request->user(), $subject, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Studio generateTp gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menghubungi Gemini AI. Silakan coba lagi.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil menyusun '.count($hasil['items']).' draf TP + alokasi JP ATP (maks 80% JP tersedia).',
            'data' => $hasil,
        ]);
    }

    public function studioSimpanTp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'replace_unused' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.cp_id' => ['nullable', 'integer'],
            'items.*.kode_cp' => ['nullable', 'string', 'max:30'],
            'items.*.kode' => ['nullable', 'string', 'max:20'],
            'items.*.elemen_cp' => ['nullable', 'string', 'max:100'],
            'items.*.materi_pokok' => ['nullable', 'string', 'max:255'],
            'items.*.deskripsi' => ['required', 'string'],
            'items.*.level_kognitif' => ['nullable', 'string', 'max:5'],
            'items.*.dimensi_profil' => ['nullable'],
            'items.*.jp' => ['nullable', 'integer', 'min:1', 'max:50'],
            'items.*.urutan' => ['nullable', 'integer', 'min:1'],
            'items.*.atp_semester_id' => ['nullable', 'integer'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        $hasil = $this->studio->simpanTpAtp(
            $guru,
            $subject,
            $request->user(),
            $validated['items'],
            [
                'tingkat' => $validated['tingkat'] ?? '',
                'fase' => $validated['fase'] ?? '',
                'tahun_id' => $validated['tahun_id'] ?? 0,
                'semester_id' => $validated['semester_id'] ?? 0,
            ],
            (bool) ($validated['replace_unused'] ?? false)
        );

        return response()->json([
            'success' => true,
            'message' => "Tersimpan {$hasil['saved']} TP baru, {$hasil['updated']} TP diperbarui.",
            'data' => $hasil,
        ]);
    }

    public function studioSusunAtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'jp_per_minggu' => ['nullable', 'integer', 'min:1', 'max:16'],
            'minggu_efektif' => ['nullable', 'integer', 'min:1', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        @set_time_limit(180);

        try {
            $hasil = $this->studio->susunAtpAi($request->user(), $guru, $subject, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Studio susunAtp gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyusun ATP dengan AI. Silakan coba lagi.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "ATP berhasil disusun ulang ({$hasil['total_jp']} JP dari {$hasil['jp_tersedia']} JP tersedia).",
            'data' => $hasil,
        ]);
    }

    public function studioGenerateKktp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5'],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'tp_ids' => ['nullable', 'array'],
            'tp_ids.*' => ['integer'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        @set_time_limit(180);

        try {
            $rows = $this->studio->generateDanSimpanKktp(
                $request->user(),
                $guru,
                $subject,
                $validated,
                array_map('intval', (array) ($validated['tp_ids'] ?? []))
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Studio generateKktp gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyusun KKTP Rubrik 4 Level dengan AI.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'KKTP Rubrik 4 Level (Belum Layak – Mahir) berhasil disusun & disimpan.',
            'data' => ['rows' => $rows],
        ]);
    }

    public function studioSimpanKktp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tp_id' => ['required', 'integer'],
            'items.*.belum_layak' => ['nullable', 'string'],
            'items.*.layak' => ['nullable', 'string'],
            'items.*.cakap' => ['nullable', 'string'],
            'items.*.mahir' => ['nullable', 'string'],
            'items.*.teknik_asesmen' => ['nullable', 'string'],
        ]);

        [$guru] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        $updated = $this->studio->simpanKktp($guru, $validated['items']);

        return response()->json([
            'success' => true,
            'message' => "Rubrik KKTP untuk {$updated} TP berhasil disimpan.",
            'data' => ['updated' => $updated],
        ]);
    }

    public function studioGeneratePengalaman(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5'],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'tp_ids' => ['nullable', 'array'],
            'tp_ids.*' => ['integer'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        @set_time_limit(180);

        try {
            $pbRows = $this->studio->generateDanSimpanPengalaman(
                $request->user(),
                $guru,
                $subject,
                $validated,
                array_map('intval', (array) ($validated['tp_ids'] ?? []))
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Studio generatePengalaman gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyusun Pengalaman Belajar PM dengan AI.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengalaman Belajar Pembelajaran Mendalam ('.count($pbRows).' topik) berhasil disusun & disimpan.',
            'data' => ['pb_rows' => $pbRows],
        ]);
    }

    public function studioSimpanPengalaman(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5'],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.topik' => ['nullable', 'string', 'max:255'],
            'items.*.tp_ids' => ['required', 'array', 'min:1'],
            'items.*.tp_ids.*' => ['integer'],
            'items.*.memahami' => ['nullable', 'string'],
            'items.*.mengaplikasikan' => ['nullable', 'string'],
            'items.*.merefleksikan' => ['nullable', 'string'],
            'items.*.kemitraan' => ['nullable', 'string'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        $updated = $this->studio->simpanPengalaman($guru, $subject, $validated, $validated['items']);

        return response()->json([
            'success' => true,
            'message' => "Pengalaman belajar PM untuk {$updated} TP berhasil disimpan & disinkronkan.",
            'data' => ['updated' => $updated],
        ]);
    }

    public function studioGenerateSebaran(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'nama_dokumen' => ['nullable', 'string', 'max:255'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5'],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'jp_per_minggu' => ['nullable', 'integer', 'min:1', 'max:16'],
            'total_minggu_semester' => ['nullable', 'integer', 'min:10', 'max:26'],
            'minggu_tidak_efektif' => ['nullable', 'integer', 'min:0', 'max:10'],
            'fokus_materi' => ['nullable', 'string', 'max:1000'],
            'use_ai' => ['nullable', 'boolean'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        @set_time_limit(180);

        try {
            $sebaran = $this->studio->generateSebaran($request->user(), $guru, $subject, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Studio generateSebaran gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal membuat dokumen Sebaran Materi.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Dokumen Sebaran {$sebaran->kode_sebaran} berhasil dibuat.",
            'data' => [
                'sebaran' => $sebaran,
                'show_url' => route('cbt.guru.sebaran.show', $sebaran),
            ],
        ], 201);
    }

    public function studioGenerateModul(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'sebaran_id' => ['nullable', 'integer', 'exists:sebaran_materi,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'model_pembelajaran_id' => ['nullable', 'integer', 'exists:model_pembelajaran,id'],
            'modul_template_id' => ['nullable', 'integer', 'exists:modul_template,id'],
            'judul' => ['nullable', 'string', 'max:255'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5'],
            'academic_year_id' => ['nullable', 'integer'],
            'academic_semester_id' => ['nullable', 'integer'],
            'jumlah_pertemuan' => ['nullable', 'integer', 'min:1', 'max:6'],
            'konteks_tambahan' => ['nullable', 'string', 'max:2000'],
            'tp_ids' => ['required', 'array', 'min:1'],
            'tp_ids.*' => ['integer'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        @set_time_limit(240);

        try {
            $modul = $this->studio->buatDanGenerateModul($request->user(), $guru, $subject, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Studio generateModul gagal: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyusun Modul Ajar AI: '.$e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Modul Ajar \"{$modul->judul}\" selesai disusun AI dan siap ditinjau.",
            'data' => [
                'modul' => $modul,
                'show_url' => route('cbt.guru.modul_ajar.show', $modul),
                'docx_url' => route('cbt.guru.modul_ajar.export_docx', $modul),
                'pdf_url' => route('cbt.guru.modul_ajar.export_pdf', $modul),
            ],
        ], 201);
    }

    public function studioExportExcel(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'fase' => ['nullable', 'string', 'max:5'],
            'tahun_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'jp_per_minggu' => ['nullable', 'integer', 'min:1', 'max:16'],
            'minggu_efektif' => ['nullable', 'integer', 'min:1', 'max:30'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'student_names' => ['nullable', 'string', 'max:20000'],
            'level_minimal' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        [$guru, $subject] = $this->resolveGuruDanMapel($request, (int) $validated['mapel_id'], $validated['teacher_id'] ?? null);

        $tingkat = trim((string) ($validated['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($validated['fase'] ?? '')));
        if ($fase === '' && $tingkat !== '' && ctype_digit($tingkat)) {
            $fase = CapaianPembelajaran::faseDariTingkat($tingkat) ?? '';
        }

        $cpList = CapaianPembelajaran::query()
            ->master()
            ->where('is_active', true)
            ->where('mapel_id', $subject->id)
            ->when($fase !== '', fn ($q) => $q->untukFase($fase))
            ->when($tingkat !== '' && ctype_digit($tingkat), fn ($q) => $q->untukKelas($tingkat))
            ->orderBy('kode')
            ->get();

        $tpList = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $tingkat,
            'fase' => $fase,
            'tahun_id' => (int) ($validated['tahun_id'] ?? 0),
            'semester_id' => (int) ($validated['semester_id'] ?? 0),
            'hanya_aktif' => false,
        ])->with(['atpSemester:id,semester', 'academicSemester:id,semester'])->get();

        $mingguEfektif = (int) ($validated['minggu_efektif'] ?? 18);
        $tahunId = (int) ($validated['tahun_id'] ?? 0) ?: (int) (AcademicSemester::periodeAktif()['tahun'] ?? 0);
        $semesterRencana = AcademicSemester::query()
            ->when($tahunId > 0, fn ($q) => $q->where('academic_year_id', $tahunId))
            ->orderBy('id')
            ->get(['semester'])
            ->map(fn ($s) => ['label' => ucfirst(strtolower(trim((string) $s->semester))), 'minggu' => $mingguEfektif])
            ->values()
            ->all();

        $studentNames = [];
        if (! empty($validated['classroom_id'])) {
            $classroom = Classroom::with(['students' => fn ($q) => $q->orderBy('name')])->find((int) $validated['classroom_id']);
            if ($classroom) {
                $studentNames = $classroom->students->pluck('name')->filter()->values()->all();
            }
        }
        if ($studentNames === [] && ! empty($validated['student_names'])) {
            $studentNames = collect(preg_split('/\r\n|\r|\n/', (string) $validated['student_names']) ?: [])
                ->map(fn ($n) => trim((string) $n))
                ->filter()
                ->values()
                ->all();
        }

        return $this->exporter->download(
            $subject,
            $fase,
            $tingkat,
            $cpList,
            $tpList,
            (int) ($validated['jp_per_minggu'] ?? 3),
            $semesterRencana,
            $studentNames,
            (int) ($validated['level_minimal'] ?? 2)
        );
    }

    /**
     * @return array{0: Teacher, 1: Subject}
     */
    private function resolveGuruDanMapel(Request $request, int $mapelId, ?int $teacherIdInput = null): array
    {
        $user = $request->user();
        abort_if($user === null, 403, 'Harus login.');

        $bebas = $this->penugasan->bebas($user);
        if ($bebas) {
            $guru = $teacherIdInput ? Teacher::query()->find($teacherIdInput) : Teacher::query()->where('user_id', $user->id)->first();
            abort_if($guru === null, 422, 'Pilih guru pengampu terlebih dahulu.');
        } else {
            $guru = Teacher::query()->where('user_id', $user->id)->first();
            abort_if($guru === null, 403, 'Akun Anda belum terhubung ke data guru.');
            abort_unless(in_array($mapelId, $guru->mapelDiampuIds(), true), 403, 'Mata pelajaran ini tidak termasuk penugasan Anda.');
        }

        $subject = Subject::query()->findOrFail($mapelId);

        return [$guru, $subject];
    }
}
