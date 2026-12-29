<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Http\Controllers\Concerns\MenjagaBankSoal;
use App\Http\Requests\QuestionBank\KartusoalActionRequest;
use App\Http\Requests\QuestionBank\StoreKartusoalItemRequest;
use App\Http\Requests\QuestionBank\StoreKartusoalRequest;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalAudit;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\DocumentPdfService;
use App\Services\KartusoalExportService;
use App\Services\KartusoalValidasiService;
use App\Services\KartusoalWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KartusoalController extends Controller
{
    use MenjagaBankSoal;

    /* ------------------------------------------------------------------
     | Otorisasi owner
     ------------------------------------------------------------------ */

    /**
     * Cek apakah user dapat mengelola kartu soal ini.
     * Admin & panitia boleh semua; guru hanya kartu miliknya sendiri (created_by)
     * atau kartu yang ia ampu sebagai guru pengampu (teacher_id). Tanpa jalur
     * kedua ini, kartu buatan admin/panitia untuk seorang guru pengampu tidak
     * pernah bisa dikelola guru tersebut padahal TP butir dihitung terhadap
     * teacher_id kartu — dua identitas kepemilikan yang berbeda (F10).
     */
    protected function canManageKartu(Kartusoal $kartu): bool
    {
        return KartusoalWorkflowService::dapatMengelola(auth()->user(), $kartu);
    }

    /**
     * Bank soal dan butir yang dipasang pada kartu harus terlihat oleh user yang login.
     *
     * CI4 menyodorkan daftar bank yang sudah disaring id_guru, jadi menyuntik id bank atau
     * id soal guru lain lewat addItem/updateItem bukan jalur yang sah — lewat jalur itu
     * isi butir guru lain ikut terbaca di respons kartu soal.
     */
    protected function canUseBankMaterial(?QuestionBank $bank, ?Question $soal): bool
    {
        $bankId = $bank?->id ?? $soal?->question_bank_id;

        if ($bankId === null) {
            return true;
        }

        return QuestionBank::dapatDilihat(auth()->user())->whereKey((int) $bankId)->exists();
    }

    /**
     * Kartu hanya boleh diubah/dihapus saat Draft atau Perlu Revisi.
     * Kembalikan respons 422 bila terkunci, atau null bila boleh lanjut.
     */
    private function tolakBilaTerkunci(Kartusoal $kartu): ?JsonResponse
    {
        if (KartusoalWorkflowService::dapatDiubah($kartu)) {
            return null;
        }

        $status = $kartu->status ?: 'draft';

        return response()->json([
            'success' => false,
            'message' => "Kartu soal berstatus '{$status}' tidak dapat diubah. Hanya status Draft, Perlu Revisi, atau Ditolak yang dapat diubah; batalkan pengajuan/persetujuan terlebih dahulu.",
        ], 422);
    }

    /* ------------------------------------------------------------------
     | Header CRUD
     ------------------------------------------------------------------ */

    public function index(Request $request): JsonResponse|View
    {
        // ── Filter params (paritas CI4 Cbtkartusoal::index) ──────────────────
        $q           = trim((string) ($request->input('q') ?: $request->input('search', '')));
        $mapelFilter = (int) $request->input('mapel_id', 0);
        $jenisFilter = (int) $request->input('id_jenis', 0);
        // `tp_id` adalah nama lama CI4 untuk tahun ajaran; alias barunya `academic_year_id`.
        $tpFilter    = (int) ($request->input('academic_year_id') ?: $request->input('tp_id', 0));
        $smtFilter   = (int) $request->input('smt_id', 0);
        $statusFilter = strtolower(trim((string) $request->input('status', '')));
        // Enum DB memakai 'revision'; 'revisi' hanya alias dari tautan lama.
        if ($statusFilter === 'revisi') {
            $statusFilter = 'revision';
        }
        $perPage     = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [10, 15, 20, 25, 50, 100], true)) {
            $perPage = 15;
        }

        // ── Pengurutan tabel (server-side, hanya kolom dalam daftar putih) ───
        $sort = strtolower(trim((string) $request->input('sort', '')));
        $dir  = strtolower(trim((string) $request->input('dir', ''))) === 'asc' ? 'asc' : 'desc';
        if (! in_array($sort, ['judul', 'mapel', 'penyusun', 'butir', 'status', 'terbaru'], true)) {
            $sort = '';
        }

        $user     = $request->user();
        $setting  = \App\Models\AppSetting::instance();
        $tpActive  = \App\Models\AcademicYear::where('is_active', true)->first();
        $smtActive = \App\Models\AcademicSemester::where('is_active', true)->first();

        $isGuru = $user && $user->hasRole('guru') && ! $user->hasRole(['admin', 'panitia']);

        $query = Kartusoal::with([
                'creator',
                'subject',
                'academicYear',
                'academicSemester',
                'examType',
                'teacher',
            ])
            ->withCount([
                'items as total_item',
                'questionBanks as total_bank_dipakai',
            ])
            // Guru melihat kartu buatannya sendiri DAN kartu yang ditugaskan kepadanya
            // sebagai guru pengampu (teacher_id) — dua jalur yang sama dengan canManageKartu().
            ->when($isGuru, function ($q) use ($user) {
                $teacherId = $user->teacher?->id;

                $q->where(function ($sub) use ($user, $teacherId) {
                    $sub->where('created_by', $user->id);
                    if ($teacherId) {
                        $sub->orWhere('teacher_id', $teacherId);
                    }
                });
            })
            ->when($q !== '', fn ($bq) => $bq->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%");
            }))
            ->when($mapelFilter > 0, fn ($bq) => $bq->where('subject_id', $mapelFilter))
            ->when($jenisFilter > 0, fn ($bq) => $bq->where('exam_type_id', $jenisFilter))
            ->when($tpFilter > 0, fn ($bq) => $bq->where('academic_year_id', $tpFilter))
            ->when($smtFilter > 0, fn ($bq) => $bq->where('academic_semester_id', $smtFilter))
            ->when($statusFilter !== '', function ($bq) use ($statusFilter) {
                if ($statusFilter === 'draft') {
                    $bq->where(function ($sub) {
                        $sub->where('status', 'draft')->orWhereNull('status');
                    });
                } else {
                    $bq->where('status', $statusFilter);
                }
            })
            // Urutan bawaan: terbaru diperbarui.
            ->when($sort === '', fn ($bq) => $bq->orderByDesc('updated_at'))
            ->when($sort === 'judul', fn ($bq) => $bq->orderBy('judul', $dir))
            ->when($sort === 'status', fn ($bq) => $bq->orderBy('status', $dir))
            ->when($sort === 'terbaru', fn ($bq) => $bq->orderBy('updated_at', $dir))
            ->when($sort === 'mapel', fn ($bq) => $bq->orderBy(
                Subject::select('name')->whereColumn('subjects.id', 'cbt_kartu_soal.subject_id'),
                $dir
            ))
            ->when($sort === 'penyusun', fn ($bq) => $bq->orderBy(
                \App\Models\User::select('name')->whereColumn('users.id', 'cbt_kartu_soal.created_by'),
                $dir
            ))
            ->when($sort === 'butir', fn ($bq) => $bq->orderBy(
                KartusoalItem::selectRaw('count(*)')->whereColumn('cbt_kartu_soal_item.kartu_soal_id', 'cbt_kartu_soal.id'),
                $dir
            ));

        if ($request->wantsJson()) {
            $kartus = $query->paginate($perPage)->withQueryString();
            return response()->json(['success' => true, 'data' => $kartus]);
        }

        $cards   = $query->paginate($perPage)->withQueryString();
        $kartus  = $cards; // compat alias

        // ── Sidebar / filter dropdowns ────────────────────────────────────────
        $mapels     = $this->mapelsDropdown();
        $jenisUjian = ExamType::ordered(false);
        $tpOptions  = \App\Models\AcademicYear::orderByDesc('year')->get();
        $smtOptions = \App\Models\AcademicSemester::orderBy('id')->get();

        $canManage = $user && $user->hasRole(['admin', 'panitia', 'guru']);

        return view('cbt.kartusoal.index', [
            'kartus'          => $kartus,
            'cards'           => $cards,
            'mapels'          => $mapels,
            'jenis_ujian'     => $jenisUjian,
            'tp_options'      => $tpOptions,
            'smt_options'     => $smtOptions,
            'tp_active'       => $tpActive,
            'smt_active'      => $smtActive,
            'can_manage'      => $canManage,
            'per_page'        => $perPage,
            'q'               => $q,
            'filter_mapel_id' => $mapelFilter,
            'filter_jenis_id' => $jenisFilter,
            'filter_tp_id'    => $tpFilter,
            'filter_smt_id'   => $smtFilter,
            'filter_status'   => $statusFilter,
            'sort'            => $sort,
            'dir'             => $dir,
        ]);
    }

    public function store(StoreKartusoalRequest $request): JsonResponse
    {
        $user = $request->user();

        // Guru tidak boleh menitipkan kartu ke guru lain; admin/panitia bebas memilih.
        $guruTanpaProfil = $user
            && ! $user->hasRole(['admin', 'panitia'])
            && ! $user->teacher?->id;

        if ($guruTanpaProfil) {
            return response()->json([
                'success' => false,
                'message' => 'Akun guru Anda belum terhubung ke data guru. Lengkapi profil guru terlebih dahulu sebelum membuat kartu soal.',
            ], 422);
        }

        $teacherId = $user?->hasRole(['admin', 'panitia'])
            ? ($request->integer('teacher_id') ?: $user->teacher?->id)
            : $user?->teacher?->id;

        $data = $request->validated();

        $kartu = Kartusoal::create([
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'subject_id' => ! empty($data['subject_id']) ? (int) $data['subject_id'] : null,
            'teacher_id' => $teacherId,
            'level' => $data['level'] ?? null,
            // Nilai kosong eksplisit dihormati; kunci yang tidak dikirim sudah diisi
            // dari AppSetting oleh prepareForValidation().
            'academic_year_id' => ! empty($data['academic_year_id']) ? (int) $data['academic_year_id'] : null,
            'academic_semester_id' => ! empty($data['academic_semester_id']) ? (int) $data['academic_semester_id'] : null,
            'exam_type_id' => ! empty($data['exam_type_id']) ? (int) $data['exam_type_id'] : null,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
            'status' => 'draft',
        ]);

        $this->catatAudit($kartu->id, 'CREATE', "Membuat kartu soal '{$kartu->judul}'");

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal berhasil dibuat.',
            'data' => $kartu->load('creator'),
        ], 201);
    }

    public function create(): View
    {
        $kartu = new Kartusoal;
        $mapels = $this->mapelsDropdown();
        $levels = $this->tingkatTersedia();
        $teachers = $this->guruOptions();
        $examTypes = ExamType::ordered(true);
        $periodeLabel = $this->periodeSingkat($kartu);

        return view('cbt.kartusoal.form', compact('kartu', 'mapels', 'levels', 'teachers', 'examTypes', 'periodeLabel'));
    }

    public function edit(int $id): View
    {
        $kartu = Kartusoal::with(['items', 'creator.teacher'])->findOrFail($id);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $mapels = $this->mapelsDropdown();
        $levels = $this->tingkatTersedia();
        $teachers = $this->guruOptions($kartu);
        $examTypes = ExamType::ordered(true);
        $periodeLabel = $this->periodeSingkat($kartu);

        return view('cbt.kartusoal.form', compact('kartu', 'mapels', 'levels', 'teachers', 'examTypes', 'periodeLabel'));
    }

    /**
     * Label periode pendek untuk judul otomatis, mis. "Ganjil 26/27".
     * Diambil dari kartu (edit) atau pengaturan aktif (buat); kosong bila
     * kedua sumber tidak punya data.
     */
    private function periodeSingkat(?Kartusoal $kartu): string
    {
        $setting = AppSetting::instance();
        $semesterId = $kartu?->academic_semester_id ?: $setting->academic_semester_id;
        $yearId = $kartu?->academic_year_id ?: $setting->academic_year_id;

        $semester = $semesterId ? AcademicSemester::with('academicYear')->find($semesterId) : null;
        $year = $semester?->academicYear ?? ($yearId ? AcademicYear::find($yearId) : null);

        $namaSemester = trim((string) ($semester?->semester ?? ''));
        $namaSemester = $namaSemester !== '' ? ucfirst(strtolower($namaSemester)) : '';

        // "2026/2027" → "26/27"; format lain dipotong 2 digit terakhir.
        $yearPendek = '';
        $yearStr = trim((string) ($year?->year ?? $year?->name ?? ''));
        if ($yearStr !== '') {
            $parts = preg_split('/[^0-9]+/', $yearStr, -1, PREG_SPLIT_NO_EMPTY);
            $yearPendek = count($parts) >= 2
                ? substr($parts[0], -2).'/'.substr(end($parts), -2)
                : substr($yearStr, -2);
        }

        return trim($namaSemester.' '.$yearPendek);
    }

    /**
     * Daftar mapel untuk dropdown filter/form: guru hanya melihat mapel yang
     * diampukan (assignments.mapel_kelas); admin/panitia tetap melihat semua.
     *
     * @return \Illuminate\Support\Collection<int, Subject>
     */
    private function mapelsDropdown(): \Illuminate\Support\Collection
    {
        $mapels = Subject::orderBy('name')->get();
        $user = auth()->user();

        if ($user?->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            $mapels = $mapels->whereIn('id', $user->teacher?->mapelDiampuIds() ?? [])->values();
        }

        return $mapels;
    }

    /**
     * Daftar guru aktif untuk pilihan "Guru Pengampu" pada form kartu soal.
     * Hanya admin/panitia yang boleh menugaskan kartu ke guru lain; guru
     * mengelola kartunya sendiri sehingga field ini tidak ditawarkan.
     * Guru yang sedang menempel pada kartu (atau pada pembuat kartu) tetap
     * disertakan walau nonaktif, supaya nilai tersimpan tidak hilang dari opsi.
     *
     * @return \Illuminate\Support\Collection<int, Teacher>
     */
    private function guruOptions(?Kartusoal $kartu = null): \Illuminate\Support\Collection
    {
        $user = auth()->user();

        if (! $user?->hasRole(['admin', 'panitia'])) {
            return collect();
        }

        $paksa = collect([
            $kartu?->teacher_id,
            $kartu?->creator?->teacher?->id,
            $user->teacher?->id,
        ])->filter()->all();

        return Teacher::orderBy('name')
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $paksa))
            ->get(['id', 'name']);
    }

    /** Tingkat yang benar-benar punya rombel, sama dengan sumber pilihan di form bank soal. */
    private function tingkatTersedia(): array
    {
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();

        return $levels ?: ['10', '11', '12'];
    }

    public function show(int $id, Request $request): JsonResponse|View
    {
        $kartu = Kartusoal::with(['items.bank', 'items.soal.tujuanPembelajaran', 'items.tujuanPembelajaran', 'creator', 'updater', 'audits.user', 'subject', 'academicYear', 'academicSemester'])
            ->findOrFail($id);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            $banks = QuestionBank::dapatDilihat($request->user())->orderBy('code')->get();
            $tahunAjaran = AcademicYear::orderByDesc('year')->get();
            $semester = AcademicSemester::with('academicYear')->orderBy('academic_year_id')->orderBy('semester')->get();

            // Hanya TP yang boleh dipasang pada kartu ini — memakai definisi yang sama
            // dengan penyebut cakupan dan generate item AI, supaya UI tidak menawarkan
            // TP di luar himpunan yang dihitung.
            // Satu kode TP hanya ditawarkan sekali, sama dengan penyebut cakupan.
            $daftarTujuan = KartusoalValidasiService::tujuanUntukKartu($kartu);

            $validasi = KartusoalValidasiService::analisis($kartu);
            $paketBanks = $kartu->paketBanks();
            // Peta penyusunan per TP: bahan panel kurikulum (cakupan per TP +
            // jumlah butir tertaut) di halaman detail.
            $rincianTp = KartusoalValidasiService::perincianTp($kartu);

            return view('cbt.kartusoal.detail', compact(
                'kartu', 'banks', 'tahunAjaran', 'semester', 'daftarTujuan', 'validasi', 'paketBanks', 'rincianTp'
            ));
        }

        return response()->json([
            'success' => true,
            'data' => $kartu,
        ]);
    }

    public function update(StoreKartusoalRequest $request, int $id): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($id);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        // Semua peran (termasuk admin) hanya boleh mengubah kartu Draft/Revisi.
        // Untuk mengoreksi kartu approved, batalkan persetujuan terlebih dahulu.
        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        // Mapel/periode/guru pengampu adalah konteks TP butir. Mengubahnya tanpa
        // merekonsiliasi butir akan meninggalkan TP yang tidak lagi cocok (dan ikut
        // tersalin ke bank). Aturannya sama dengan gerbang tulis butir: TP harus
        // cocok mapel/periode, dipakai guru pemilik kartu (atau master CP), dan
        // setingkat kartu.
        // Field nullable: kunci yang dikirim eksplisit dengan nilai kosong berarti
        // "kosongkan" (mis. kartu kembali Umum tanpa mapel), bukan "pertahankan".
        $data = $request->validated();

        $subjectBaru = array_key_exists('subject_id', $data) ? ($data['subject_id'] ?: null) : $kartu->subject_id;
        $tahunBaru = array_key_exists('academic_year_id', $data) ? ($data['academic_year_id'] ?: null) : $kartu->academic_year_id;
        $semesterBaru = array_key_exists('academic_semester_id', $data) ? ($data['academic_semester_id'] ?: null) : $kartu->academic_semester_id;
        $examTypeBaru = array_key_exists('exam_type_id', $data) ? ($data['exam_type_id'] ?: null) : $kartu->exam_type_id;
        $levelBaru = array_key_exists('level', $data) ? ($data['level'] ?? null) : $kartu->level;
        $user = $request->user();

        // Guru yang mengelola kartu selalu memakai teacher_id-nya sendiri (F10:
        // created_by dan teacher_id tidak boleh menunjuk orang berbeda). Admin/
        // panitia bebas memilih guru pengampu.
        $teacherId = $user?->hasRole(['admin', 'panitia'])
            ? ($request->integer('teacher_id') ?: ($kartu->teacher_id ?: $user->teacher?->id))
            : ($user->teacher?->id ?? $kartu->teacher_id);

        // Perubahan penanggung jawab (teacher_id) sengaja tidak memicu rekonsiliasi:
        // admin memang boleh menugaskan kartu ke guru lain, dan TP butir divalidasi
        // ulang terhadap pemilik BANK saat butir disalin — bukan terhadap kartu.
        $konteksBerubah = (int) $subjectBaru !== (int) $kartu->subject_id
            || (int) $tahunBaru !== (int) $kartu->academic_year_id
            || (int) $semesterBaru !== (int) $kartu->academic_semester_id
            || (string) $levelBaru !== (string) $kartu->level;

        $guruBerubah = (int) $teacherId !== (int) $kartu->teacher_id;

        if ($konteksBerubah) {
            $kartu->loadMissing('items.soal');

            $tujuanIds = $kartu->items
                ->map(fn (KartusoalItem $item) => $item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id)
                ->filter()
                ->unique()
                ->values();

            if ($tujuanIds->isNotEmpty()) {
                // Probe kartu dengan konteks BARU: tujuanQuery() menerapkan
                // aktif+approved, mapel/periode, kepemilikan guru, dan tingkat —
                // aturan yang sama dengan tujuanUntukKartu() pada jalur tulis butir.
                $probe = new Kartusoal;
                $probe->subject_id = $subjectBaru ?: null;
                $probe->academic_year_id = $tahunBaru ?: null;
                $probe->academic_semester_id = $semesterBaru ?: null;
                $probe->level = $levelBaru;
                $probe->teacher_id = $teacherId ?: null;

                $sah = KartusoalValidasiService::tujuanQuery($probe)
                    ->whereIn('id', $tujuanIds->all())
                    ->count();

                if ($sah !== $tujuanIds->count()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Mapel/periode/guru/tingkat kartu tidak dapat diubah karena ada butir yang memakai Tujuan Pembelajaran di luar konteks baru (Tidak aktif, belum disetujui, bukan milik guru pengampu, atau tingkatnya tidak cocok). Perbarui atau lepaskan TP butir tersebut terlebih dahulu.',
                    ], 422);
                }
            }
        } elseif ($guruBerubah) {
            // Guru pengampu berganti: TP butir milik guru lama tidak lagi sah untuk
            // kartu ini. Lepaskan TP butir tersebut (bukan blokir) agar kartu tetap
            // dapat dialihkan, dan catat jumlahnya di audit.
            $kartu->loadMissing('items');
            $probe = new Kartusoal;
            $probe->subject_id = $subjectBaru ?: null;
            $probe->academic_year_id = $tahunBaru ?: null;
            $probe->academic_semester_id = $semesterBaru ?: null;
            $probe->level = $levelBaru;
            $probe->teacher_id = $teacherId ?: null;

            $sahIds = KartusoalValidasiService::tujuanQuery($probe)
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();

            $tpDilepas = 0;
            foreach ($kartu->items as $item) {
                $tpButir = (int) ($item->tujuan_pembelajaran_id ?? 0);
                if ($tpButir > 0 && ! in_array($tpButir, $sahIds, true)) {
                    $item->tujuan_pembelajaran_id = null;
                    $item->save();
                    $tpDilepas++;
                }
            }
        }

        $kolomMaster = ['judul', 'deskripsi', 'subject_id', 'teacher_id', 'level', 'academic_year_id', 'academic_semester_id', 'exam_type_id'];
        $sebelum = $kartu->only($kolomMaster);

        $kartu->update([
            'judul' => $request->input('judul', $kartu->judul),
            'deskripsi' => array_key_exists('deskripsi', $data) ? $data['deskripsi'] : $kartu->deskripsi,
            'subject_id' => $subjectBaru,
            'teacher_id' => $teacherId,
            'level' => $levelBaru,
            'academic_year_id' => $tahunBaru,
            'academic_semester_id' => $semesterBaru,
            'exam_type_id' => $examTypeBaru,
            'updated_by' => $request->user()?->id,
        ]);

        $sesudah = $kartu->fresh()->only($kolomMaster);
        $perubahan = [];
        foreach ($kolomMaster as $kolom) {
            if ($this->nilaiJejak($sebelum[$kolom] ?? null) !== $this->nilaiJejak($sesudah[$kolom] ?? null)) {
                $perubahan[] = $kolom.': '
                    .Str::limit($this->nilaiJejak($sebelum[$kolom] ?? null), 40)
                    .' → '.Str::limit($this->nilaiJejak($sesudah[$kolom] ?? null), 40);
            }
        }

        $this->catatAudit(
            $kartu->id,
            'UPDATE',
            'Mengubah data master kartu soal'
                .($perubahan !== [] ? ' ('.implode('; ', $perubahan).')' : ' (tidak ada perubahan)')
                .(isset($tpDilepas) && $tpDilepas > 0 ? "; {$tpDilepas} TP butir dilepas karena guru pengampu berubah" : '')
        );

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal berhasil diperbarui.',
            'data' => $kartu->fresh(),
        ]);
    }

    public function destroy(Request $request, ?int $id = null): JsonResponse
    {
        // Dukung id dari: route param, request body (uuid/id), seperti CI4
        $idResolved = (int) ($id ?: ($request->input('id') ?: 0));
        $uuidInput  = (string) ($request->input('uuid', ''));

        if ($idResolved > 0) {
            $kartu = Kartusoal::findOrFail($idResolved);
        } elseif ($uuidInput !== '') {
            // Data migrasi ETL bisa punya sync_uuid NULL; frontend lama mengirim
            // id numerik sebagai fallback — dukung keduanya (uuid tidak pernah numerik).
            $kartu = ctype_digit($uuidInput)
                ? Kartusoal::findOrFail((int) $uuidInput)
                : Kartusoal::where('sync_uuid', $uuidInput)->firstOrFail();
        } else {
            return response()->json(['success' => false, 'status' => false, 'message' => 'ID atau UUID kartu tidak diberikan.'], 422);
        }

        if (! $this->canManageKartu($kartu)) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Anda tidak diizinkan mengelola kartu soal ini.'], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $force = (bool) $request->input('force', false);

        // Cek apakah kartu masih dipakai bank soal aktif
        $bankCount = $kartu->questionBanks()->count();
        if ($bankCount > 0 && ! $force) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'message' => "Kartu soal ini dipakai oleh {$bankCount} paket bank soal aktif.",
                'data'    => ['can_force' => true, 'bank_count' => $bankCount],
            ], 422);
        }

        if ($bankCount > 0 && $force) {
            // Hapus paksa tidak boleh memutus bank yang sedang dipakai jadwal ujian aktif.
            $policy = app(\App\Policies\QuestionBankPolicy::class);
            $bankTerkunci = $kartu->questionBanks()->get()->first(fn (QuestionBank $bank) => $policy->terkunci($bank));

            if ($bankTerkunci) {
                return response()->json([
                    'success' => false,
                    'status'  => false,
                    'message' => "Kartu tidak dapat dihapus paksa karena Bank Soal '{$bankTerkunci->code}' sedang dipakai jadwal ujian aktif.",
                    'data'    => [
                        'locked_bank_id' => $bankTerkunci->id,
                        'locked_bank_code' => $bankTerkunci->code,
                    ],
                ], 422);
            }
        }

        DB::transaction(function () use ($kartu, $bankCount, $force) {
            if ($bankCount > 0 && $force) {
                // Hapus paksa: putus relasi bank ke kartu ini
                $kartu->questionBanks()->update(['kartu_soal_id' => null]);
            }

            $this->catatAudit($kartu->id, 'DELETE', "Menghapus kartu soal '{$kartu->judul}'");
            $kartu->delete();
        });

        return response()->json(['success' => true, 'status' => true, 'message' => 'Kartu soal berhasil dihapus.']);
    }

    /**
     * Bulk delete kartu soal (paritas CI4 Cbtkartusoal::bulkDelete / cbtkartusoal/bulk-delete).
     * Mendukung `force=1` untuk memutus relasi bank soal aktif.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $uuids = (array) $request->input('uuids', []);
        if (empty($uuids)) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Tidak ada kartu yang dipilih.'], 422);
        }

        $user  = $request->user();
        $force = (bool) $request->input('force', false);

        // Entri numerik adalah fallback id untuk kartu bersync_uuid NULL (data ETL);
        // sisanya dicocokkan ke sync_uuid seperti biasa.
        $numericIds = array_values(array_unique(array_map('intval', array_filter($uuids, fn ($u) => ctype_digit((string) $u)))));
        $uuidValues = array_values(array_filter($uuids, fn ($u) => ! ctype_digit((string) $u)));

        $kartus = Kartusoal::query()
            ->where(function ($q) use ($numericIds, $uuidValues) {
                $q->whereIn('sync_uuid', $uuidValues);
                if ($numericIds !== []) {
                    $q->orWhereIn('id', $numericIds);
                }
            })
            ->with('questionBanks')
            ->get();

        $deleted         = 0;
        $skippedLocked   = [];
        $skippedForbid   = [];
        $policy = app(\App\Policies\QuestionBankPolicy::class);

        foreach ($kartus as $kartu) {
            if (! $this->canManageKartu($kartu)) {
                $skippedForbid[] = $kartu->sync_uuid;
                continue;
            }
            if (! KartusoalWorkflowService::dapatDiubah($kartu)) {
                $skippedForbid[] = $kartu->sync_uuid;
                continue;
            }

            $bankCount = $kartu->questionBanks->count();

            if ($bankCount > 0 && ! $force) {
                $skippedLocked[] = $kartu->sync_uuid;
                continue;
            }

            if ($bankCount > 0 && $force && $kartu->questionBanks->contains(fn (QuestionBank $bank) => $policy->terkunci($bank))) {
                // Bank yang dipakai jadwal aktif tidak boleh diputus paksa.
                $skippedLocked[] = $kartu->sync_uuid;
                continue;
            }

            DB::transaction(function () use ($kartu, $bankCount, $force) {
                if ($bankCount > 0 && $force) {
                    $kartu->questionBanks()->update(['kartu_soal_id' => null]);
                }

                $this->catatAudit($kartu->id, 'DELETE', "Bulk delete kartu soal '{$kartu->judul}'");
                $kartu->delete();
            });
            $deleted++;
        }

        $berhasil = $deleted > 0;

        return response()->json([
            'success' => $berhasil,
            'status'  => $berhasil,
            'message' => $berhasil
                ? "{$deleted} kartu soal berhasil dihapus."
                : 'Tidak ada kartu soal yang dapat dihapus.',
            'data'    => [
                'deleted'          => $deleted,
                'skipped_locked'   => $skippedLocked,
                'skipped_forbidden' => $skippedForbid,
            ],
        ], $berhasil ? 200 : 422);
    }

    /* ------------------------------------------------------------------
     | Item CRUD
     ------------------------------------------------------------------ */

    /**
     * Aturan Tujuan Pembelajaran untuk satu butir kisi-kisi (paritas CI4: gate pada
     * Cbtkartusoal::addItem yang menolak TP di luar mapel/semester guru).
     *
     * `$dipilih`  = TP yang baru dikirim pengguna; hanya jalur ini yang diuji terhadap
     *              mapel + periode kartu, is_active, dan kepemilikan guru. TP warisan dari
     *              soal bank sudah divalidasi saat butir bank itu disimpan.
     * `$efektif`  = TP yang akan tersimpan di butir — dipakai untuk memastikan butir dan
     *              soal tautannya tidak membawa tujuan berbeda (RelasiBankSoal: satu FK,
     *              nilainya harus sama), karena asQuestion() membuat TP butir menang.
     */
    private function validasiTujuanButir(Kartusoal $kartu, ?int $dipilih, ?int $efektif, ?Question $soal): ?string
    {
        if ($dipilih !== null && $dipilih > 0) {
            $tujuan = CapaianPembelajaran::find($dipilih);

            if (! $tujuan) {
                return 'Tujuan Pembelajaran tidak ditemukan.';
            }

            if (! $tujuan->bolehUntuk($kartu->subject_id ?: null, $kartu->academic_year_id ?: null, $kartu->academic_semester_id ?: null)) {
                return 'Tujuan Pembelajaran tidak valid untuk mapel dan periode kartu soal ini.';
            }

            // Himpunan TP yang sama dengan penyebut cakupan, daftar pilihan detail, dan
            // generate item: milik guru pemilik kartu atau master, dengan tingkat cocok.
            // Admin/panitia tidak dikecualikan, supaya TP yang tidak dihitung tidak bisa
            // ditulis ke butir.
            if (! KartusoalValidasiService::tujuanUntukKartu($kartu)->contains(fn ($tp) => (int) $tp->id === (int) $dipilih)) {
                return 'Tujuan Pembelajaran bukan milik guru pemilik kartu, bukan master CP sekolah, atau tingkatnya tidak cocok dengan kartu.';
            }
        }

        $tpSoal = $soal?->tujuan_pembelajaran_id;

        if ($efektif && $tpSoal && (int) $efektif !== (int) $tpSoal) {
            return 'Tujuan Pembelajaran butir berbeda dari tujuan pada soal bank yang ditaut. Pilih tujuan yang sama.';
        }

        // TP efektif yang diwarisi dari soal bank (atau sudah tersimpan di butir)
        // juga harus sah untuk konteks kartu — bukan hanya TP yang dipilih manual.
        if ($efektif && $efektif > 0 && (int) $efektif !== (int) $dipilih) {
            $tujuanEfektif = CapaianPembelajaran::find($efektif);

            if (! $tujuanEfektif) {
                return 'Tujuan Pembelajaran tidak ditemukan.';
            }

            if (! $tujuanEfektif->bolehUntuk($kartu->subject_id ?: null, $kartu->academic_year_id ?: null, $kartu->academic_semester_id ?: null)) {
                return 'Tujuan Pembelajaran tidak valid untuk mapel dan periode kartu soal ini.';
            }

            if (! KartusoalValidasiService::tujuanUntukKartu($kartu)->contains(fn ($tp) => (int) $tp->id === (int) $efektif)) {
                return 'Tujuan Pembelajaran bukan milik guru pemilik kartu, bukan master CP sekolah, atau tingkatnya tidak cocok dengan kartu.';
            }
        }

        return null;
    }

    public function addItem(StoreKartusoalItemRequest $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $bankId = $request->integer('bank_id') ?: null;
        $soalId = $request->integer('soal_id') ?: null;

        $bank = $bankId ? QuestionBank::find($bankId) : null;
        $soal = $soalId ? Question::find($soalId) : null;

        // Validasi soal milik bank yang dipilih
        if ($soal && $bank && (int) $soal->question_bank_id !== (int) $bank->id) {
            return response()->json([
                'success' => false,
                'message' => 'Soal tidak termasuk dalam bank soal yang dipilih.',
            ], 422);
        }

        if ($soal && ! $bank) {
            $bank = $soal->questionBank;
            if (! $bank) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bank soal untuk butir yang ditaut sudah dihapus atau tidak tersedia.',
                ], 422);
            }
            $bankId = $bank->id;
        }

        if ($bankId && ! $bank) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal yang dipilih sudah dihapus atau tidak tersedia.',
            ], 422);
        }

        if (! $this->canUseBankMaterial($bank, $soal)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal atau butir yang dipilih bukan milik Anda.',
            ], 403);
        }

        if ($soal && $bank && $this->tautanSoalTerpakai((int) $kartu->id, (int) $bank->id, (int) $soal->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Butir dari bank & soal yang sama sudah ada di kartu ini.',
            ], 409);
        }

        $dipilih = $request->filled('tujuan_pembelajaran_id') ? $request->integer('tujuan_pembelajaran_id') : null;
        $efektif = $dipilih ?: ($soal?->tujuan_pembelajaran_id ?: null);

        if ($error = $this->validasiTujuanButir($kartu, $dipilih, $efektif, $soal)) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        try {
            // Nomor dihitung di dalam transaksi + lock kartu agar dua permintaan
            // bersamaan tidak mendapat nomor yang sama.
            $item = DB::transaction(function () use ($kartu, $request, $bankId, $soal, $efektif) {
                Kartusoal::whereKey($kartu->id)->lockForUpdate()->first();

                $nomor = (int) ($request->input('nomor') ?? ((int) KartusoalItem::where('kartu_soal_id', $kartu->id)->max('nomor') + 1));

                if ($nomor < 1 || $this->nomorTerpakai((int) $kartu->id, $nomor)) {
                    abort(response()->json([
                        'success' => false,
                        'message' => "Nomor butir {$nomor} sudah dipakai pada kartu ini. Gunakan nomor lain atau urutkan ulang butir.",
                    ], 409));
                }

                return KartusoalItem::create([
                    'kartu_soal_id' => $kartu->id,
                    'bank_id' => $bankId,
                    'soal_id' => $soal?->id,
                    'question_type' => $request->input('question_type', $soal?->question_type?->value),
                    'tujuan_pembelajaran_id' => $efektif,
                    'nomor' => $nomor,
                    'materi' => $request->input('materi'),
                    'indikator_soal' => $request->input('indikator_soal'),
                    'level_kognitif' => $request->input('level_kognitif', $soal?->bloom_level),
                    'tingkat_kesulitan' => $request->integer('tingkat_kesulitan') ?: $soal?->difficulty,
                    'estimated_minutes' => $request->integer('estimated_minutes') ?: null,
                    'catatan' => $request->input('catatan'),
                    'butir_soal' => $request->input('butir_soal'),
                    'opsi_json' => $this->decodeJsonField($request->input('opsi_json')),
                    'jawaban_benar_json' => $this->decodeAnswerField($request->input('jawaban_benar_json')),
                    'pembahasan' => $request->input('pembahasan'),
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpResponseException $e) {
            return $e->getResponse();
        } catch (QueryException $e) {
            if ($this->galatDuplikat($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Butir dari bank & soal yang sama sudah ada di kartu ini.',
                ], 409);
            }
            throw $e;
        }

        $nomor = $item->nomor;
        $detail = $soal
            ? "Menambahkan soal #{$soal->id} dari bank #{$bankId} sebagai nomor {$nomor}"
            : (trim(strip_tags((string) $request->input('butir_soal'))) !== ''
                ? "Menambahkan butir blueprint sebagai nomor {$nomor}"
                : "Menambahkan indikator kisi-kisi sebagai nomor {$nomor}");

        $this->catatAudit($kartu->id, 'ADD_ITEM', $detail);

        $pesan = $soal
            ? 'Item berhasil ditambahkan ke kartu soal.'
            : (trim(strip_tags((string) $request->input('butir_soal'))) !== ''
                ? 'Butir blueprint berhasil ditambahkan ke kartu soal.'
                : 'Indikator kisi-kisi berhasil ditambahkan ke kartu soal.');

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'data' => $item->load(['bank', 'soal']),
        ], 201);
    }

    /**
     * Cek bentrok tautan (kartu, bank, soal) — unique index DB melindungi,
     * tetapi pengguna perlu pesan 409 yang jelas sebelum QueryException.
     */
    private function tautanSoalTerpakai(int $kartuId, int $bankId, int $soalId, ?int $abaikanItemId = null): bool
    {
        return KartusoalItem::query()
            ->where('kartu_soal_id', $kartuId)
            ->where('bank_id', $bankId)
            ->where('soal_id', $soalId)
            ->when($abaikanItemId, fn ($q) => $q->whereKeyNot($abaikanItemId))
            ->exists();
    }

    /**
     * True bila QueryException berasal dari pelanggaran unique constraint
     * (SQLite/MySQL/PostgreSQL).
     */
    private function galatDuplikat(QueryException $e): bool
    {
        $sqlstate = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return in_array($sqlstate, ['23000', '23505'], true)
            || in_array($driverCode, [19, 1062], true)
            || str_contains(strtolower($e->getMessage()), 'unique');
    }

    /**
     * opsi_json kiriman client bisa berupa array atau string JSON.
     */
    private function decodeJsonField(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Nomor butir harus tunggal dalam satu kartu: unique index tabel memakai
     * (kartu, bank, soal) yang tidak menyentuh baris blueprint murni (NULL ≠ NULL),
     * jadi duplikasi nomor dicegah di sini.
     */
    private function nomorTerpakai(int $kartuId, int $nomor, ?int $abaikanId = null): bool
    {
        return KartusoalItem::query()
            ->where('kartu_soal_id', $kartuId)
            ->where('nomor', $nomor)
            ->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))
            ->exists();
    }

    /**
     * jawaban_benar_json menerima array, string JSON, atau kunci polos seperti "B".
     */
    private function decodeAnswerField(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $text = trim((string) $value);
        $decoded = json_decode($text, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            return is_array($decoded) ? $decoded : [$decoded];
        }

        return [$text];
    }

    public function updateItem(Request $request, int $kartuId, int $itemId): JsonResponse
    {
        $item = KartusoalItem::where('kartu_soal_id', $kartuId)->findOrFail($itemId);
        $kartu = $item->kartuSoal;

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $kolomJejak = [
            'bank_id', 'soal_id', 'question_type', 'tujuan_pembelajaran_id', 'nomor',
            'materi', 'indikator_soal', 'level_kognitif', 'tingkat_kesulitan',
            'estimated_minutes', 'catatan', 'butir_soal', 'pembahasan',
            'opsi_json', 'jawaban_benar_json',
        ];
        $sebelum = $item->only($kolomJejak);

        $validated = $request->validate([
            'bank_id' => ['sometimes', 'nullable', 'integer', 'exists:question_banks,id'],
            'soal_id' => ['sometimes', 'nullable', 'integer', 'exists:questions,id'],
            'question_type' => ['sometimes', 'nullable', 'string', 'in:pg,pgk,pgkk,jodohkan,isian,esai'],
            'tujuan_pembelajaran_id' => ['sometimes', 'nullable', 'integer', 'exists:v_cakupan_pembelajaran,id'],
            'nomor' => ['sometimes', 'integer', 'min:1'],
            'materi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'indikator_soal' => ['sometimes', 'nullable', 'string'],
            'level_kognitif' => ['sometimes', 'nullable', 'string', 'max:20'],
            'tingkat_kesulitan' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:3'],
            'estimated_minutes' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'catatan' => ['sometimes', 'nullable', 'string'],
            'butir_soal' => ['sometimes', 'nullable', 'string'],
            'opsi_json' => ['sometimes', 'nullable'],
            'jawaban_benar_json' => ['sometimes', 'nullable'],
            'pembahasan' => ['sometimes', 'nullable', 'string'],
        ]);

        $soalTaut = $item->soal;

        if ($request->has('bank_id') || $request->has('soal_id')) {
            $bankId = array_key_exists('bank_id', $validated) ? ($validated['bank_id'] ?: null) : $item->bank_id;
            $soalId = array_key_exists('soal_id', $validated) ? ($validated['soal_id'] ?: null) : $item->soal_id;

            $bank = $bankId ? QuestionBank::find($bankId) : null;
            $soal = $soalId ? Question::find($soalId) : null;

            if ($soal && $bank && (int) $soal->question_bank_id !== (int) $bank->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Soal tidak termasuk dalam bank soal yang dipilih.',
                ], 422);
            }

            if ($soal && ! $bank) {
                $bank = $soal->questionBank;
                if (! $bank) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Bank soal untuk butir yang ditaut sudah dihapus atau tidak tersedia.',
                    ], 422);
                }
                $bankId = $bank->id;
            }

            if ($bankId && ! $bank) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bank soal yang dipilih sudah dihapus atau tidak tersedia.',
                ], 422);
            }

            if (! $this->canUseBankMaterial($bank, $soal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bank soal atau butir yang dipilih bukan milik Anda.',
                ], 403);
            }

            if ($soal && $bank && $this->tautanSoalTerpakai((int) $kartu->id, (int) $bank->id, (int) $soal->id, (int) $item->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Butir dari bank & soal yang sama sudah ada di kartu ini. Gunakan butir yang sudah ada atau lepas tautannya terlebih dahulu.',
                ], 409);
            }

            $item->bank_id = $bankId;
            $item->soal_id = $soal?->id;
            $soalTaut = $soal;
        }

        // Invariant minimal konten berlaku untuk SEMUA update, bukan hanya saat
        // tautan bank/soal ikut dikirim — item blueprint murni pun tidak boleh kosong total.
        $butirFinal = array_key_exists('butir_soal', $validated) ? $validated['butir_soal'] : $item->butir_soal;
        $indikatorFinal = array_key_exists('indikator_soal', $validated) ? $validated['indikator_soal'] : $item->indikator_soal;
        $hasButir = trim(strip_tags((string) $butirFinal)) !== '';
        $hasIndikator = trim(strip_tags((string) $indikatorFinal)) !== '';

        if (! $soalTaut && ! $hasButir && ! $hasIndikator) {
            return response()->json([
                'success' => false,
                'message' => 'Item harus memiliki indikator soal pada kisi-kisi, isi butir, atau tautan soal bank.',
            ], 422);
        }

        $adaTujuan = $request->has('tujuan_pembelajaran_id');
        $dipilih = $adaTujuan ? (int) ($validated['tujuan_pembelajaran_id'] ?? 0) : null;

        // Nilai kosong pada field yang dikirim berarti "kosongkan", bukan "pertahankan".
        $efektif = $adaTujuan
            ? ($dipilih > 0 ? $dipilih : null)
            : ($item->tujuan_pembelajaran_id ?: ($soalTaut?->tujuan_pembelajaran_id ?: null));

        // Butir dan soal tautan berbagi satu kolom TP (asQuestion() memakai TP butir).
        // Mengosongkan butir sementara soalnya ber-TP akan memisahkan keduanya.
        if ($adaTujuan && $efektif === null && $soalTaut?->tujuan_pembelajaran_id) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran butir tidak dapat dikosongkan karena soal bank yang ditaut memiliki tujuan. Lepas tautan soal atau pilih tujuan yang sama.',
            ], 422);
        }

        if ($error = $this->validasiTujuanButir($kartu, $dipilih, $efektif, $soalTaut)) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        // Butir yang baru ditaut ke soal ber-tujuan ikut mewarisi tujuan soal itu,
        // sama seperti jalur tambah butir.
        if (! $adaTujuan && ! $item->tujuan_pembelajaran_id && $soalTaut?->tujuan_pembelajaran_id) {
            $item->tujuan_pembelajaran_id = $soalTaut->tujuan_pembelajaran_id;
        }

        if ($request->has('nomor')) {
            $nomorBaru = (int) $validated['nomor'];

            if ($nomorBaru < 1 || $this->nomorTerpakai((int) $kartu->id, $nomorBaru, (int) $item->id)) {
                return response()->json([
                    'success' => false,
                    'message' => "Nomor butir {$nomorBaru} sudah dipakai butir lain pada kartu ini. Gunakan nomor lain atau urutkan ulang butir.",
                ], 409);
            }

            $item->nomor = $nomorBaru;
        }

        foreach (['question_type', 'tujuan_pembelajaran_id', 'materi', 'indikator_soal', 'level_kognitif', 'tingkat_kesulitan', 'estimated_minutes', 'catatan', 'butir_soal', 'pembahasan'] as $field) {
            if ($request->has($field)) {
                $item->{$field} = $validated[$field] ?? null;
            }
        }

        if ($request->has('opsi_json')) {
            $item->opsi_json = $this->decodeJsonField($request->input('opsi_json'));
        }

        if ($request->has('jawaban_benar_json')) {
            $item->jawaban_benar_json = $this->decodeAnswerField($request->input('jawaban_benar_json'));
        }

        try {
            DB::transaction(function () use ($item, $kartu) {
                Kartusoal::whereKey($kartu->id)->lockForUpdate()->first();
                $item->save();
            });
        } catch (QueryException $e) {
            if ($this->galatDuplikat($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Butir dari bank & soal yang sama sudah ada di kartu ini.',
                ], 409);
            }
            throw $e;
        }

        $sesudah = $item->fresh()->only($kolomJejak);
        $perubahan = [];
        foreach ($kolomJejak as $kolom) {
            if ($this->nilaiJejak($sebelum[$kolom] ?? null) !== $this->nilaiJejak($sesudah[$kolom] ?? null)) {
                $perubahan[] = $kolom.': '
                    .Str::limit($this->nilaiJejak($sebelum[$kolom] ?? null), 40)
                    .' → '.Str::limit($this->nilaiJejak($sesudah[$kolom] ?? null), 40);
            }
        }

        if ($perubahan !== []) {
            $this->catatAudit($kartu->id, 'UPDATE_ITEM', "Mengubah item #{$item->id} (".implode('; ', $perubahan).')');
        }

        return response()->json([
            'success' => true,
            'message' => 'Item berhasil diperbarui.',
            'data' => $item->fresh()->load(['bank', 'soal']),
        ]);
    }

    /** Representasi ringkas nilai kolom untuk jejak audit diff. */
    private function nilaiJejak(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return 'kosong';
        }

        if (is_array($nilai)) {
            $nilai = json_encode($nilai, JSON_UNESCAPED_UNICODE);
        } elseif (is_bool($nilai)) {
            $nilai = $nilai ? '1' : '0';
        }

        return trim(preg_replace('/\s+/', ' ', strip_tags((string) $nilai)));
    }

    public function removeItem(int $kartuId, int $itemId): JsonResponse
    {
        $item = KartusoalItem::where('kartu_soal_id', $kartuId)->findOrFail($itemId);
        $kartu = $item->kartuSoal;

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $this->catatAudit(
            $kartu->id,
            'REMOVE_ITEM',
            "Menghapus item #{$itemId} (nomor {$item->nomor}, soal #" . ($item->soal_id ?? 'kosong') . ')'
        );

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item berhasil dihapus dari kartu soal.',
        ]);
    }

    public function bulkRemoveItems(Request $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);
        if (! $this->canManageKartu($kartu)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak diizinkan mengelola kartu soal ini.'], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada butir yang dipilih.'], 400);
        }

        $terhapus = KartusoalItem::where('kartu_soal_id', $kartuId)
            ->whereIn('id', (array) $ids)
            ->orderBy('nomor')
            ->get(['id', 'nomor']);
        $deleted = KartusoalItem::where('kartu_soal_id', $kartuId)->whereIn('id', (array) $ids)->delete();
        $rincian = $terhapus
            ->map(fn (KartusoalItem $item) => "#{$item->id} (nomor {$item->nomor})")
            ->implode(', ');
        $this->catatAudit(
            $kartu->id,
            'BULK_REMOVE',
            "Menghapus {$deleted} butir soal sekaligus" . ($rincian !== '' ? ": {$rincian}" : '.')
        );

        return response()->json([
            'success' => true,
            'message' => "Berhasil menghapus {$deleted} butir soal terpilih.",
        ]);
    }

    public function reorder(Request $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.nomor' => ['required', 'integer', 'min:1'],
        ]);

        $daftar = collect($request->input('items'))
            ->map(fn ($baris) => ['id' => (int) $baris['id'], 'nomor' => (int) $baris['nomor']])
            ->values();

        if ($daftar->pluck('id')->duplicates()->isNotEmpty() || $daftar->pluck('nomor')->duplicates()->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar urutan berisi butir atau nomor ganda.',
            ], 422);
        }

        $hasil = DB::transaction(function () use ($kartu, $daftar) {
            Kartusoal::whereKey($kartu->id)->lockForUpdate()->first();

            $itemsKartu = KartusoalItem::where('kartu_soal_id', $kartu->id)->orderBy('id')->get(['id', 'nomor']);
            $idsKartu = $itemsKartu->pluck('id')->map(fn ($v) => (int) $v)->sort()->values()->all();
            $idsKirim = $daftar->pluck('id')->sort()->values()->all();

            // Daftar harus persis himpunan butir kartu ini: butir kartu lain ditolak,
            // butir yang tidak disebutkan tidak boleh tertinggal dengan nomor lama.
            if ($idsKirim !== $idsKartu) {
                return [
                    'error' => 'Daftar urutan harus mencakup seluruh butir kartu ini dan tidak boleh memuat butir kartu lain.',
                    'status' => 422,
                ];
            }

            $nomorKirim = $daftar->pluck('nomor')->sort()->values()->all();
            if ($nomorKirim !== range(1, count($idsKartu))) {
                return [
                    'error' => 'Nomor urut harus berurutan 1 sampai '.count($idsKartu).' tanpa celah atau duplikat.',
                    'status' => 422,
                ];
            }

            $urutanLama = $itemsKartu->mapWithKeys(fn ($i) => [(int) $i->id => (int) $i->nomor])->all();
            $urutanBaru = $daftar->pluck('nomor', 'id')->map(fn ($v) => (int) $v)->all();

            if ($urutanLama !== $urutanBaru) {
                // Dua fase: pindahkan dulu ke nomor sementara yang unik agar pertukaran
                // nomor tidak menabrak unique index (kartu_soal_id, nomor) bila ada.
                $offset = max(0, max($urutanLama)) + count($idsKartu) + 1;
                foreach ($idsKartu as $id) {
                    KartusoalItem::whereKey($id)->update(['nomor' => $offset + $id]);
                }
                foreach ($urutanBaru as $id => $nomor) {
                    KartusoalItem::whereKey($id)->update(['nomor' => $nomor]);
                }
            }

            return ['lama' => $urutanLama, 'baru' => $urutanBaru, 'error' => null, 'status' => 200];
        });

        if (! empty($hasil['error'])) {
            return response()->json([
                'success' => false,
                'message' => $hasil['error'],
            ], $hasil['status']);
        }

        $perubahan = [];
        foreach ($hasil['baru'] as $id => $nomor) {
            $lama = $hasil['lama'][$id] ?? null;
            if ($lama !== $nomor) {
                $perubahan[] = "#{$id}: {$lama} → {$nomor}";
            }
        }

        $this->catatAudit(
            $kartu->id,
            'REORDER',
            'Mengurutkan ulang item kartu soal'
                .($perubahan !== [] ? ' ('.implode('; ', $perubahan).')' : ' (urutan tidak berubah)')
        );

        return response()->json([
            'success' => true,
            'message' => 'Urutan item berhasil diperbarui.',
        ]);
    }

    /* ------------------------------------------------------------------
     | Duplikasi, kloning butir, dan penomoran ulang (Cbtkartusoal)
     ------------------------------------------------------------------ */

    /**
     * Duplikasi kartu soal ke periode lain (port CI4 Cbtkartusoal::duplicate).
     *
     * Butir disalin sebagai blueprint — `bank_id`/`soal_id` dikosongkan seperti CI4 —
     * supaya salinan tidak memakai soal bank lama. TP yang tidak berlaku di periode
     * tujuan ikut dikosongkan, bukan dibiarkan menunjuk TP periode asal.
     */
    public function duplicate(Request $request, int $id): JsonResponse
    {
        $kartu = Kartusoal::with('items.soal')->findOrFail($id);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['required', 'integer', 'exists:academic_semesters,id'],
            'judul' => ['sometimes', 'nullable', 'string', 'max:150'],
        ]);

        if (! AcademicSemester::selarasDenganTahun($validated['academic_year_id'], $validated['academic_semester_id'])) {
            return response()->json([
                'success' => false,
                'message' => AcademicSemester::PESAN_TIDAK_SELARAS,
            ], 422);
        }

        // Guru yang menduplikasi selalu memakai teacher_id-nya sendiri (F10);
        // admin/panitia mempertahankan guru pengampu sumber agar TP salinan tetap sah.
        $userDuplikat = $request->user();
        $teacherDuplikat = ($userDuplikat?->hasRole(['admin', 'panitia']))
            ? $kartu->teacher_id
            : ($userDuplikat?->teacher?->id ?? $kartu->teacher_id);

        $salinan = DB::transaction(function () use ($kartu, $validated, $request, $teacherDuplikat) {
            $baru = Kartusoal::create([
                'judul' => trim((string) ($validated['judul'] ?? '')) ?: $kartu->judul,
                'deskripsi' => $kartu->deskripsi,
                'subject_id' => $kartu->subject_id,
                'teacher_id' => $teacherDuplikat,
                'level' => $kartu->level,
                'academic_year_id' => $validated['academic_year_id'],
                'academic_semester_id' => $validated['academic_semester_id'],
                'exam_type_id' => $kartu->exam_type_id,
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
                'status' => 'draft',
                'sync_uuid' => (string) Str::uuid(),
            ]);

            // TP efektif tiap butir = kolom butir, fallback TP soal bank tautan —
            // sama seperti asQuestion()/analisis(), jadi butir yang TP-nya hanya
            // ada di soal tautan tidak kehilangan TP saat disalin sebagai blueprint.
            // Himpunan yang sah dihitung terhadap kartu BARU (periode tujuan,
            // guru pengampu, tingkat) lewat tujuanUntukKartu — satu definisi dengan
            // gerbang tulis butir.
            $tujuanSah = KartusoalValidasiService::tujuanUntukKartu($baru)
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();

            foreach ($kartu->items as $item) {
                $tujuanId = $item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id;

                KartusoalItem::create([
                    'kartu_soal_id' => $baru->id,
                    'bank_id' => null,
                    'soal_id' => null,
                    'question_type' => $item->question_type,
                    'tujuan_pembelajaran_id' => in_array((int) $tujuanId, $tujuanSah, true) ? $tujuanId : null,
                    'nomor' => $item->nomor,
                    'materi' => $item->materi,
                    'indikator_soal' => $item->indikator_soal,
                    'level_kognitif' => $item->level_kognitif,
                    'tingkat_kesulitan' => $item->tingkat_kesulitan,
                    'estimated_minutes' => $item->estimated_minutes,
                    'catatan' => $item->catatan,
                    'butir_soal' => $item->butir_soal,
                    'opsi_json' => $item->opsi_json,
                    'jawaban_benar_json' => $item->jawaban_benar_json,
                    'pembahasan' => $item->pembahasan,
                ]);
            }

            return $baru;
        });

        $this->catatAudit(
            $salinan->id,
            'DUPLICATE',
            "Menyalin {$kartu->items->count()} butir dari kartu soal #{$kartu->id} '{$kartu->judul}'"
        );

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal berhasil diduplikasi ke periode tujuan.',
            'data' => [
                'id' => $salinan->id,
                'item_count' => $salinan->items()->count(),
            ],
            'redirect' => route('cbt.kartu_soal.detail', $salinan->id),
        ], 201);
    }

    /**
     * Duplikasi satu butir di kartu yang sama (port CI4 Cbtkartusoal::cloneItem).
     *
     * `as_template=1` mengosongkan tautan bank/soal. Tanpa itu, butir ber-soal tidak
     * bisa disalin apa adanya karena unique (kartu, bank, soal) sudah ditempati sumbernya.
     */
    public function cloneItem(Request $request, int $kartuId, int $itemId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $item = KartusoalItem::where('kartu_soal_id', $kartuId)->findOrFail($itemId);
        $sebagaiTemplate = $request->boolean('as_template');

        $bankId = $sebagaiTemplate ? null : $item->bank_id;
        $soalId = $sebagaiTemplate ? null : $item->soal_id;

        try {
            // Cek bentrok + nomor berikutnya + insert di dalam satu transaksi ber-lock
            // agar dua permintaan kloning bersamaan tidak mendapat nomor yang sama.
            $salinan = DB::transaction(function () use ($kartu, $itemId, $item, $bankId, $soalId) {
                Kartusoal::whereKey($kartu->id)->lockForUpdate()->first();

                $bentrok = $bankId && $soalId && $this->tautanSoalTerpakai((int) $kartu->id, (int) $bankId, (int) $soalId);

                if ($bentrok) {
                    abort(response()->json([
                        'success' => false,
                        'message' => 'Butir dengan bank & soal yang sama sudah ada di kartu ini. Gunakan mode template untuk menyalinnya sebagai blueprint.',
                    ], 422));
                }

                return KartusoalItem::create([
                    'kartu_soal_id' => $kartu->id,
                    'bank_id' => $bankId,
                    'soal_id' => $soalId,
                    'question_type' => $item->question_type,
                    'tujuan_pembelajaran_id' => $item->tujuan_pembelajaran_id,
                    'nomor' => (int) (KartusoalItem::where('kartu_soal_id', $kartu->id)->max('nomor') ?? 0) + 1,
                    'materi' => $item->materi,
                    'indikator_soal' => $item->indikator_soal,
                    'level_kognitif' => $item->level_kognitif,
                    'tingkat_kesulitan' => $item->tingkat_kesulitan,
                    'estimated_minutes' => $item->estimated_minutes,
                    'catatan' => $item->catatan,
                    'butir_soal' => $item->butir_soal,
                    'opsi_json' => $item->opsi_json,
                    'jawaban_benar_json' => $item->jawaban_benar_json,
                    'pembahasan' => $item->pembahasan,
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpResponseException $e) {
            return $e->getResponse();
        } catch (QueryException $e) {
            if ($this->galatDuplikat($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Butir dengan bank & soal yang sama sudah ada di kartu ini. Gunakan mode template untuk menyalinnya sebagai blueprint.',
                ], 422);
            }
            throw $e;
        }

        $this->catatAudit(
            $kartu->id,
            'CLONE_ITEM',
            "Menduplikasi item #{$itemId} menjadi #{$salinan->id}".($sebagaiTemplate ? ' (sebagai blueprint)' : '')
        );

        return response()->json([
            'success' => true,
            'message' => 'Butir berhasil diduplikasi.',
            'data' => $salinan->load(['bank', 'soal']),
        ], 201);
    }

    /**
     * Nomori ulang seluruh butir dengan mengelompokkan jenis soal (port CI4 autoReorder).
     *
     * CI4 mengurutkan kolom `jenis_soal` numerik; di Laravel jenis soal berupa string,
     * jadi urutan kelompok mengikuti urutan kuota resmi (pg → pgk → pgkk → jodohkan →
     * isian → esai) dan jenis tak dikenal ditaruh paling akhir.
     */
    public function autoReorder(int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $urutanJenis = ['pg' => 1, 'pgk' => 2, 'pgkk' => 3, 'jodohkan' => 4, 'isian' => 5, 'esai' => 6];

        $ringkasan = [];
        $totalItems = 0;

        // Baca urutan + tulis nomor di dalam satu transaksi ber-lock agar dua
        // permintaan penomoran ulang bersamaan tidak saling menimpa.
        DB::transaction(function () use ($kartu, $urutanJenis, &$ringkasan, &$totalItems) {
            Kartusoal::whereKey($kartu->id)->lockForUpdate()->first();

            $items = KartusoalItem::where('kartu_soal_id', $kartu->id)->with('soal')->get()
                ->sortBy(fn (KartusoalItem $item) => sprintf(
                    '%02d-%09d-%09d',
                    $urutanJenis[$item->resolved_question_type] ?? 99,
                    (int) ($item->nomor ?? 0),
                    (int) $item->id
                ))
                ->values();

            $totalItems = $items->count();

            $perluUbah = $items->contains(fn (KartusoalItem $item, int $index) => (int) $item->nomor !== $index + 1);

            if ($perluUbah) {
                // Dua fase agar nomor baru tidak menabrak nomor lama yang belum dipindah.
                $offset = max(0, (int) ($items->max('nomor') ?? 0)) + $totalItems + 1;
                foreach ($items as $item) {
                    KartusoalItem::whereKey($item->id)->update(['nomor' => $offset + (int) $item->id]);
                }
                foreach ($items as $index => $item) {
                    KartusoalItem::whereKey($item->id)->update(['nomor' => $index + 1]);
                }
            }

            foreach ($items as $item) {
                $jenis = $item->resolved_question_type;
                $ringkasan[$jenis] = ($ringkasan[$jenis] ?? 0) + 1;
            }
        });

        $rincian = collect($ringkasan)->map(fn ($jumlah, $jenis) => "{$jenis}: {$jumlah}")->implode(', ');

        $this->catatAudit(
            $kartu->id,
            'AUTO_REORDER',
            'Menomori ulang '.$totalItems.' butir'.($rincian !== '' ? " ({$rincian})" : '')
        );

        return response()->json([
            'success' => true,
            'message' => "Urutan {$totalItems} butir diperbarui.",
            'data' => [
                'total' => $totalItems,
                'per_jenis' => $ringkasan,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Workflow persetujuan (port CI4 submitForApproval/approve/cancelApproval/returnForRevision)
     ------------------------------------------------------------------ */

    public function submitForApproval(KartusoalActionRequest $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);

        if (! KartusoalWorkflowService::dapatDiajukan($request->user(), $kartu)) {
            if (! $this->canManageKartu($kartu)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
                ], 403);
            }

            return response()->json([
                'success' => false,
                'message' => 'Hanya kartu berstatus draft, revision, atau rejected yang dapat diajukan approval.',
            ], 422);
        }

        if ($kartu->items()->count() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kartu soal harus memiliki minimal satu item sebelum diajukan.',
            ], 422);
        }

        $analisis = KartusoalValidasiService::analisis($kartu);

        // Kartu "Umum" (tanpa mapel) memang tidak punya TP. Kartu bermapel yang belum
        // punya TP aktif+approved tidak boleh lolos sebagai 0% cakupan.
        if ($kartu->subject_id && $analisis['tp_total'] === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Mapel kartu ini belum memiliki Tujuan Pembelajaran aktif yang disetujui untuk periode tersebut. Lengkapi TP terlebih dahulu, atau kosongkan mapel bila kartu memang bersifat umum.',
            ], 422);
        }

        // Standar asesmen Kurikulum Merdeka: cakupan TP >= 70% sebelum diajukan.
        // Tanpa gerbang ini, kartu dengan 0% TP bisa langsung disetujui.
        if ($analisis['tp_total'] > 0 && $analisis['pct_tp_cover'] < KartusoalValidasiService::AMBANG_CAKUPAN_TP) {
            return response()->json([
                'success' => false,
                'message' => 'Cakupan Tujuan Pembelajaran hanya '
                    . $analisis['pct_tp_cover'] . '% (' . $analisis['tp_tercover']
                    . ' dari ' . $analisis['tp_total'] . ' TP aktif). '
                    . 'Standar minimal pengajuan adalah ' . (int) KartusoalValidasiService::AMBANG_CAKUPAN_TP
                    . '%. Tambahkan butir untuk TP yang belum tercakup.',
            ], 422);
        }

        $kartu->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'approved_at' => null,
            'approval_note' => null,
            'updated_by' => $request->user()?->id,
        ]);

        $this->catatAudit($kartu->id, 'SUBMIT', 'Mengajukan kartu soal untuk persetujuan', $request->input('catatan'));

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal diajukan untuk persetujuan.',
            'data' => $kartu->fresh(),
        ]);
    }

    public function approve(KartusoalActionRequest $request, int $kartuId): JsonResponse
    {
        $user = $request->user();

        // Hanya peninjau (admin/panitia) yang boleh menyetujui.
        if (! KartusoalWorkflowService::peninjau($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin atau panitia yang dapat menyetujui kartu soal.',
            ], 403);
        }

        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if (! KartusoalWorkflowService::dapatApprove($user, $kartu)) {
            if ($kartu->status !== 'submitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya kartu dengan status submitted yang dapat disetujui.',
                ], 422);
            }

            // Pemisahan tugas: penyusun atau guru pengampu tidak boleh menyetujui
            // kartunya sendiri.
            return response()->json([
                'success' => false,
                'message' => 'Penyusun atau guru pengampu kartu tidak dapat menyetujui kartu soalnya sendiri.',
            ], 403);
        }

        if ($kartu->items()->count() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kartu soal tidak memiliki item; kembalikan ke revisi agar item dilengkapi.',
            ], 422);
        }

        // Persetujuan mengunci dokumen: pastikan cakupan TP masih memenuhi standar
        // sebelum status berubah menjadi approved (tidak bisa diubah lagi).
        $analisis = KartusoalValidasiService::analisis($kartu);

        if ($kartu->subject_id && $analisis['tp_total'] === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Mapel kartu ini belum memiliki Tujuan Pembelajaran aktif yang disetujui untuk periode tersebut. Kembalikan ke revisi agar guru melengkapi TP.',
            ], 422);
        }

        if ($analisis['tp_total'] > 0 && $analisis['pct_tp_cover'] < KartusoalValidasiService::AMBANG_CAKUPAN_TP) {
            return response()->json([
                'success' => false,
                'message' => 'Cakupan Tujuan Pembelajaran hanya '
                    . $analisis['pct_tp_cover'] . '% (' . $analisis['tp_tercover']
                    . ' dari ' . $analisis['tp_total'] . ' TP aktif). '
                    . 'Standar minimal persetujuan adalah ' . (int) KartusoalValidasiService::AMBANG_CAKUPAN_TP
                    . '%. Kembalikan ke revisi agar guru menambah butir.',
            ], 422);
        }

        $catatan = trim((string) $request->input('catatan'));

        $kartu->update([
            'status' => 'approved',
            'approved_at' => now(),
            'submitted_at' => null,
            'approval_note' => $catatan !== '' ? $catatan : null,
            'updated_by' => $request->user()?->id,
        ]);

        $this->catatAudit($kartu->id, 'APPROVE', 'Menyetujui kartu soal', $request->input('catatan'));

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal disetujui.',
            'data' => $kartu->fresh(),
        ]);
    }

    public function cancelApproval(KartusoalActionRequest $request, int $kartuId): JsonResponse
    {
        // Membatalkan persetujuan membuka kunci dokumen, jadi hanya peninjau yang boleh.
        if (! KartusoalWorkflowService::peninjau($request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin atau panitia yang dapat membatalkan persetujuan kartu soal.',
            ], 403);
        }

        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if (! KartusoalWorkflowService::dapatBatalkanPersetujuan($request->user(), $kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kartu dengan status submitted atau approved yang dapat dibatalkan persetujuannya.',
            ], 422);
        }

        $kartu->update([
            'status' => 'draft',
            'submitted_at' => null,
            'approved_at' => null,
            'approval_note' => null,
            'updated_by' => $request->user()?->id,
        ]);

        $this->catatAudit($kartu->id, 'CANCEL_APPROVAL', 'Membatalkan persetujuan kartu soal', $request->input('catatan'));

        return response()->json([
            'success' => true,
            'message' => 'Persetujuan kartu soal dibatalkan.',
            'data' => $kartu->fresh(),
        ]);
    }

    public function returnForRevision(KartusoalActionRequest $request, int $kartuId): JsonResponse
    {
        $user = $request->user();

        // Revisi adalah aksi peninjau; guru penyusun tidak boleh mengembalikan
        // kartunya sendiri ke revisi (gunakan pembatalan pengajuan bila perlu).
        if (! KartusoalWorkflowService::peninjau($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin atau panitia yang dapat mengembalikan kartu soal untuk revisi.',
            ], 403);
        }

        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if (! KartusoalWorkflowService::dapatRevisi($user, $kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kartu dengan status submitted yang dapat dikembalikan untuk revisi.',
            ], 422);
        }

        $catatan = trim((string) $request->input('catatan'));
        if ($catatan === '') {
            return response()->json([
                'success' => false,
                'message' => 'Catatan revisi wajib diisi.',
            ], 422);
        }

        $kartu->update([
            'status' => 'revision',
            'submitted_at' => null,
            'approved_at' => null,
            'approval_note' => $catatan,
            'updated_by' => $user?->id,
        ]);

        $this->catatAudit($kartu->id, 'REVISION', 'Mengembalikan kartu soal untuk revisi', $catatan);

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal dikembalikan untuk revisi.',
            'data' => $kartu->fresh(),
        ]);
    }

    /**
     * Tolak pengajuan kartu soal (status akhir: rejected). Berbeda dari revisi,
     * penolakan menandai kartu tidak layak dan menjadi catatan permanen di riwayat;
     * kartu rejected tetap dapat diperbaiki dan diajukan ulang.
     */
    public function reject(KartusoalActionRequest $request, int $kartuId): JsonResponse
    {
        $user = $request->user();

        if (! KartusoalWorkflowService::peninjau($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin atau panitia yang dapat menolak kartu soal.',
            ], 403);
        }

        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        if (! KartusoalWorkflowService::dapatTolak($user, $kartu)) {
            if ($kartu->status !== 'submitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya kartu dengan status submitted yang dapat ditolak.',
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => 'Penyusun atau guru pengampu kartu tidak dapat menolak kartu soalnya sendiri.',
            ], 403);
        }

        $catatan = trim((string) $request->input('catatan'));
        if ($catatan === '') {
            return response()->json([
                'success' => false,
                'message' => 'Catatan penolakan wajib diisi.',
            ], 422);
        }

        $kartu->update([
            'status' => 'rejected',
            'submitted_at' => null,
            'approved_at' => null,
            'approval_note' => $catatan,
            'updated_by' => $user?->id,
        ]);

        $this->catatAudit($kartu->id, 'REJECT', 'Menolak kartu soal', $catatan);

        return response()->json([
            'success' => true,
            'message' => 'Kartu soal ditolak. Penyusun dapat memperbaiki lalu mengajukan ulang.',
            'data' => $kartu->fresh(),
        ]);
    }

    public function workflowCheck(int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::with('items')->findOrFail($kartuId);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $validasi = KartusoalValidasiService::analisis($kartu);
        $user = auth()->user();
        $dapatDiubah = KartusoalWorkflowService::dapatDiubah($kartu);
        $gerbangSubmitTerpenuhi = $kartu->items->count() > 0
            && (! $kartu->subject_id
                || ($validasi['tp_total'] > 0
                    && $validasi['pct_tp_cover'] >= KartusoalValidasiService::AMBANG_CAKUPAN_TP));

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $kartu->id,
                'judul' => $kartu->judul,
                'status' => $kartu->status,
                'item_count' => $kartu->items->count(),
                // Jumlah butir yang punya TP efektif (butir atau soal tautan), bukan jumlah
                // TP unik. Jumlah TP unik tertaut sama dengan tp_tercover.
                'linked_item_count' => $validasi['linked_item_count'],
                'tp_tercover' => $validasi['tp_tercover'],
                'tp_total' => $validasi['tp_total'],
                'pct_tp_cover' => $validasi['pct_tp_cover'],
                'per_materi' => $validasi['per_materi'],
                'per_jenis' => $validasi['per_jenis'],
                'warnings' => $validasi['warnings'],
                'valid' => $validasi['valid'],
                'can_submit' => $gerbangSubmitTerpenuhi && KartusoalWorkflowService::dapatDiajukan($user, $kartu),
                'can_approve' => KartusoalWorkflowService::dapatApprove($user, $kartu),
                'can_revise' => KartusoalWorkflowService::dapatRevisi($user, $kartu),
                'can_reject' => KartusoalWorkflowService::dapatTolak($user, $kartu),
                'can_edit' => KartusoalWorkflowService::dapatUbah($user, $kartu),
                'submitted_at' => $kartu->submitted_at?->toIso8601String(),
                'approved_at' => $kartu->approved_at?->toIso8601String(),
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | Cetak PDF & Generate Bank Soal
     ------------------------------------------------------------------ */

    public function printPdf(Request $request, int $kartuId): JsonResponse|View|Response
    {
        $kartu = Kartusoal::with($this->printEagerLoads())->findOrFail($kartuId);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $setting = AppSetting::instance();
        $items = $kartu->items;

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'kartu' => $kartu,
                    'items' => $kartu->items->map(function ($item) {
                        $soal = $item->asQuestion();

                        return [
                            'nomor' => $item->nomor,
                            'bank' => $item->bank?->name,
                            'soal' => $soal?->content,
                            'type' => $soal?->question_type?->value ?? $item->resolved_question_type,
                            'options' => $soal?->options,
                        ];
                    }),
                ],
            ]);
        }

        $data = compact('kartu', 'setting', 'items');
        $slug = Str::slug($kartu->judul ?: 'kartu-soal');
        $filename = 'Kartu_Soal_'.$slug.'.pdf';

        if ($request->query('format') === 'pdf') {
            $this->catatAudit($kartu->id, 'DOWNLOAD_PDF', 'Mengunduh kartu soal sebagai PDF');

            return app(DocumentPdfService::class)->download(view('cbt.kartusoal.print_pdf_dompdf', $data), $filename, 'portrait');
        }

        if ($request->query('format') === 'stream') {
            $this->catatAudit($kartu->id, 'DOWNLOAD_PDF', 'Menampilkan aliran PDF kartu soal');

            return app(DocumentPdfService::class)->stream(view('cbt.kartusoal.print_pdf_dompdf', $data), $filename, 'portrait');
        }

        $this->catatAudit($kartu->id, 'PRINT', 'Membuka tampilan cetak kartu soal');

        return view('cbt.kartusoal.print_pdf', $data);
    }

    public function printPdfPaket(int $kartuId, int $bankId): JsonResponse|View
    {
        $kartu = Kartusoal::with($this->printEagerLoads())->findOrFail($kartuId);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $bank = collect($kartu->paketBanks())->first(fn (array $b) => $b['id'] === $bankId);

        if (! $bank) {
            abort(404, 'Paket Soal tidak ditemukan atau bukan bagian dari kartu ini.');
        }

        if (request()->wantsJson()) {
            return $this->printPdf($kartuId);
        }

        $setting = AppSetting::instance();
        $items = $kartu->paketRows($bank['id']);
        $paket_letter = $bank['letter'];
        $paket_label = $bank['label'];

        $this->catatAudit(
            $kartu->id,
            'PRINT_PAKET',
            "Membuka tampilan cetak paket {$bank['letter']} ({$bank['code']})"
        );

        return view('cbt.kartusoal.print_pdf_paket', compact(
            'kartu', 'setting', 'items', 'bank', 'paket_letter', 'paket_label'
        ));
    }

    public function downloadPdf(int $kartuId, KartusoalExportService $exporter): Response
    {
        $kartu = Kartusoal::with($this->printEagerLoads())->findOrFail($kartuId);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $this->catatAudit($kartu->id, 'DOWNLOAD_PDF', 'Mengunduh kartu soal sebagai PDF');

        return $exporter->downloadPdf($kartu, AppSetting::instance(), $kartu->items);
    }

    public function downloadPdfPaket(int $kartuId, int $bankId, KartusoalExportService $exporter): Response
    {
        $kartu = Kartusoal::with($this->printEagerLoads())->findOrFail($kartuId);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $bank = collect($kartu->paketBanks())->first(fn (array $b) => $b['id'] === $bankId);

        if (! $bank) {
            abort(404, 'Paket Soal tidak ditemukan atau bukan bagian dari kartu ini.');
        }

        $this->catatAudit(
            $kartu->id,
            'DOWNLOAD_PDF_PAKET',
            "Mengunduh paket {$bank['letter']} ({$bank['code']}) sebagai PDF"
        );

        return $exporter->downloadPdfPaket(
            $kartu,
            AppSetting::instance(),
            $kartu->paketRows($bank['id']),
            $bank,
            $bank['letter'],
            $bank['label']
        );
    }

    public function downloadWord(int $kartuId, KartusoalExportService $exporter): StreamedResponse
    {
        $kartu = Kartusoal::with($this->printEagerLoads())->findOrFail($kartuId);

        abort_unless($this->canManageKartu($kartu), 403, 'Anda tidak diizinkan mengakses kartu soal ini.');

        $this->catatAudit($kartu->id, 'DOWNLOAD_WORD', 'Mengunduh kartu soal sebagai Word');

        return $exporter->downloadWord($kartu, AppSetting::instance(), $kartu->items);
    }

    /**
     * Relasi yang dibutuhkan kedua view cetak kartu soal.
     */
    private function printEagerLoads(): array
    {
        return [
            'items.soal',
            'items.bank',
            'items.tujuanPembelajaran',
            'creator',
            'teacher',
            'subject',
            'examType',
            'academicYear',
            'academicSemester',
            'questionBanks',
        ];
    }

    /**
     * Generate Bank Soal Baru langsung dari Kisi-kisi Kartu Soal (CI4 parity: generateBankFromKartu)
     */
    public function generateBank(Request $request, int $id): JsonResponse
    {
        $kartu = Kartusoal::with(['items.soal', 'creator'])->findOrFail($id);

        if (! $this->canManageKartu($kartu)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengelola kartu soal ini.',
            ], 403);
        }

        // Semua peran (termasuk admin/panitia) wajib memakai kartu berstatus approved.
        if ($kartu->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Kartu Soal harus berstatus Disetujui (approved) sebelum dapat di-generate menjadi Bank Soal.',
                'status_kartu' => $kartu->status,
            ], 422);
        }

        if ($kartu->items->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada butir soal pada Kartu Soal.',
            ], 422);
        }

        $validated = $request->validate([
            'bank_kode' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'bank_nama' => ['nullable', 'string', 'max:150'],
            'subtes_code' => ['nullable', 'string', 'max:50'],
        ]);

        $code = trim((string) ($validated['bank_kode'] ?? ''));
        if ($code === '') {
            $code = 'BANK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
        }
        $name = trim((string) ($validated['bank_nama'] ?? '')) ?: $kartu->judul;
        $subtes = trim((string) ($validated['subtes_code'] ?? '')) ?: 'GENERAL';

        if (QuestionBank::withTrashed()->where('code', $code)->exists()) {
            return response()->json([
                'success' => false,
                'message' => "Kode Bank Soal '{$code}' sudah digunakan. Gunakan kode lain.",
            ], 409);
        }

        DB::beginTransaction();
        try {
            // Guru selalu memiliki bank hasil generate-nya sendiri (sama dengan
            // QuestionBankController::store). teacher_id kartu bisa menunjuk guru lain
            // pada data lama/impor, dan bank itu tidak akan terlihat oleh pembuatnya.
            $user = auth()->user();
            $bankTeacherId = $user?->hasRole(['admin', 'panitia'])
                ? ($kartu->teacher_id ?: $kartu->creator?->teacher?->id)
                : $user?->teacher?->id;

            if (! $bankTeacherId && ! $user?->hasRole(['admin', 'panitia'])) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Kartu soal ini tidak terhubung ke guru manapun, sehingga bank hasilnya tidak akan terlihat di daftar bank Anda. Lengkapi data guru pada kartu soal dulu.',
                ], 422);
            }

            $bank = QuestionBank::create([
                'code' => $code,
                'name' => $name,
                'subject_id' => $kartu->subject_id,
                'teacher_id' => $bankTeacherId,
                'academic_year_id' => $kartu->academic_year_id,
                'academic_semester_id' => $kartu->academic_semester_id,
                'exam_type_id' => $kartu->exam_type_id,
                'level' => $kartu->level,
                'kartu_soal_id' => $kartu->id,
                'subtes_code' => $subtes,
                'status_soal' => 1,
            ]);

            $counts = ['pg' => 0, 'pgk' => 0, 'jodohkan' => 0, 'isian' => 0, 'esai' => 0];
            $usedNumbers = [];
            $seenContent = [];
            $numbering = app(\App\Services\QuestionNumberingService::class);
            $cloned = 0;
            $kisiOnly = 0;
            $skipped = 0;
            $authored = 0;
            $tpDilepas = 0;

            foreach ($kartu->items as $idx => $item) {
                // Item yang masih menaut ke butir sumber yang sudah dihapus dilewati:
                // ia bukan kisi-kisi murni, dan butir sumbernya sudah tidak ada.
                if ($item->soal_id && ! $item->soal) {
                    $skipped++;

                    continue;
                }

                $source = $item->asQuestion();
                $punyaIsi = $source && trim(strip_tags((string) $source->content)) !== '';

                if (! $punyaIsi) {
                    $punyaKisi = trim(strip_tags((string) $item->indikator_soal)) !== ''
                        || trim(strip_tags((string) $item->materi)) !== '';

                    if ($punyaKisi) {
                        // Item kisi-kisi murni (tanpa butir soal): dicatat dalam kuota
                        // bank agar butir soal dapat diisi kemudian di halaman Bank Soal
                        // (manual maupun Generate AI dari kisi-kisi).
                        $counts[Kartusoal::quotaKey($item->resolved_question_type)]++;
                        $kisiOnly++;
                    } else {
                        $skipped++;
                    }

                    continue;
                }

                // Hindari kloning ganda dalam satu generasi bila dua item kisi-kisi
                // berisi konten & jenis yang sama persis.
                $bucketKey = Kartusoal::quotaKey($source->question_type?->value ?? 'pg');
                $contentHash = $bucketKey.'|'.$numbering->normalizeContent((string) $source->content);
                if (isset($seenContent[$contentHash])) {
                    $skipped++;

                    continue;
                }
                $seenContent[$contentHash] = true;

                // TP disalin hanya bila masih sah untuk bank baru (mapel/periode/
                // pemilik bank). Kartu dan bank bisa saja menunjuk guru berbeda
                // (created_by vs teacher_id), jadi TP tidak disalin mentah.
                $tpId = $source->tujuan_pembelajaran_id;
                if ($tpId && ! $this->tujuanValidForBank($bank, (int) $tpId)) {
                    $tpId = null;
                    $tpDilepas++;
                }

                $number = (int) ($item->nomor ?: $idx + 1);
                while (isset($usedNumbers[$number])) {
                    $number++;
                }
                $usedNumbers[$number] = true;

                $type = $source->question_type;

                $question = Question::create([
                    'question_bank_id' => $bank->id,
                    'number' => $number,
                    'question_type' => $type,
                    'content' => $source->content,
                    'audio_file' => $source->audio_file,
                    'options' => $source->options,
                    'answer_key' => $source->answer_key,
                    'weight' => $source->weight ?? 1.00,
                    'difficulty' => (int) ($source->difficulty ?? 2),
                    'bloom_level' => $source->bloom_level,
                    'competency_target' => $source->competency_target
                        ? mb_substr((string) $source->competency_target, 0, 255)
                        : null,
                    'tujuan_pembelajaran_id' => $tpId,
                ]);

                // Butir blueprint menjadi soal sungguhan di bank baru, jadi tautkan kembali ke item.
                if (! $item->soal_id) {
                    $item->update(['bank_id' => $bank->id, 'soal_id' => $question->id]);
                    $authored++;
                }

                $counts[Kartusoal::quotaKey($type?->value ?? 'pg')]++;
                $cloned++;
            }

            $totalRencana = $cloned + $kisiOnly;

            if ($totalRencana === 0) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada indikator kisi-kisi atau butir soal yang dapat digunakan untuk membuat bank soal.',
                ], 422);
            }

            // Counter & status diturunkan dari isi aktual + rencana tampil kartu,
            // bukan ditulis manual — satu definisi "selesai" dengan jalur lain.
            // total_displayed tetap ditulis di sini karena itu nilai RENCANA
            // (fallback kuota getPlannedQuotas), bukan counter aktual.
            $bank->update([
                'total_displayed' => $totalRencana,
                'quota_config' => Kartusoal::quotaConfigFromCounts($counts),
            ]);
            $bank->segarkanStatus();

            if ($cloned > 0 && $kisiOnly > 0) {
                $detail = "Membuat Bank Soal {$bank->code} dengan {$cloned} butir tersalin dan {$kisiOnly} indikator kisi-kisi siap diisi.";
                $pesan = "Berhasil membuat Bank Soal ({$bank->code}): {$cloned} butir tersalin dan {$kisiOnly} indikator kisi-kisi siap diisi di Bank Soal.";
            } elseif ($kisiOnly > 0) {
                $detail = "Membuat Bank Soal {$bank->code} dari {$kisiOnly} indikator kisi-kisi (butir soal akan diisi di Bank Soal).";
                $pesan = "Berhasil membuat Bank Soal ({$bank->code}) dari {$kisiOnly} indikator kisi-kisi. Silakan isi butir soal di halaman Bank Soal.";
            } else {
                $detail = "Membuat Bank Soal {$bank->code} dengan {$cloned} butir soal.";
                $pesan = "Berhasil membuat Bank Soal ({$bank->code}) dengan {$cloned} butir soal.";
            }

            if ($authored > 0) {
                $detail .= " ({$authored} butir ditulis dari kisi-kisi)";
            }

            if ($tpDilepas > 0) {
                $detail .= " ({$tpDilepas} butir kehilangan Tujuan Pembelajaran karena tidak lagi sah untuk bank)";
            }

            if ($skipped > 0) {
                $detail .= " ({$skipped} item dilewati)";
            }

            $this->catatAudit($kartu->id, 'GENERATE_BANK', $detail);

            DB::commit();

            return response()->json([
                'success' => true,
                'status'  => true,
                'message' => $pesan,
                'bank_id' => $bank->id,
                'data'    => [
                    'url_detail' => route('cbt.question_banks.detail', $bank->id),
                    'cloned' => $cloned,
                    'kisi_only' => $kisiOnly,
                    'total_rencana' => $totalRencana,
                ],
                'redirect' => route('cbt.question_banks.detail', $bank->id),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();

            $pesanDb = $e->getMessage();
            if (str_contains($pesanDb, 'Duplicate') || str_contains($pesanDb, 'UNIQUE')
                || str_contains($pesanDb, '1062') || str_contains($pesanDb, '23505')) {
                return response()->json([
                    'success' => false,
                    'message' => "Kode Bank Soal '{$code}' sudah digunakan. Gunakan kode lain.",
                ], 409);
            }

            Log::error('generateBank gagal', ['kartu_id' => $kartu->id, 'exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat bank soal. Silakan coba lagi atau hubungi admin.',
            ], 500);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('generateBank gagal', ['kartu_id' => $kartu->id, 'exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat bank soal. Silakan coba lagi atau hubungi admin.',
            ], 500);
        }
    }

    /* ------------------------------------------------------------------
     | Helper audit
     ------------------------------------------------------------------ */

    /**
     * CI4 alias: POST /cbtkartusoal/generateBankFromKartu
     * Mengambil kartu_id dari request body (bukan route param).
     */
    public function generateBankFromKartu(Request $request): JsonResponse
    {
        $idKartu = (int) $request->input('kartu_id', 0);
        if ($idKartu <= 0) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'kartu_id wajib diisi.'], 422);
        }

        return $this->generateBank($request, $idKartu);
    }

    /**
     * Generate item kisi-kisi (KartusoalItem) dari Tujuan Pembelajaran terpilih via AI.
     * Integrasi AI Tahap 2 (Kartu Soal): gap terbesar sebelumnya.
     */
    public function generateItemsFromTp(Request $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak diizinkan mengelola kartu soal ini.'], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $validated = $request->validate([
            'tp_ids' => ['required', 'array', 'min:1'],
            'tp_ids.*' => ['integer', 'exists:v_cakupan_pembelajaran,id'],
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:20'],
            // Mode penyusunan per TP: tiap TP terpilih mendapat jatah indikator
            // sendiri, bukan satu kuota total yang dibagi bergilir.
            'jumlah_per_tp' => ['nullable', 'integer', 'min:1', 'max:10'],
            // Jenis soal yang dipilih user; null / 'campuran' berarti AI memilih proporsional.
            'question_type' => ['nullable', 'string', 'in:pg,pgk,pgkk,jodohkan,isian,esai,campuran'],
        ]);

        $jumlahPerTp = (int) ($validated['jumlah_per_tp'] ?? 0);
        $jumlah = (int) ($validated['jumlah'] ?? 3);
        $requestedType = strtolower(trim((string) ($validated['question_type'] ?? '')));
        $fixedType = ($requestedType !== '' && $requestedType !== 'campuran') ? $requestedType : null;

        // TP harus lolos gerbang yang sama dengan penyebut cakupan dan daftar pilihan
        // di halaman detail (tujuanQuery), agar TP yang tidak dihitung tidak bisa dipilih.
        $user = $request->user();
        $tps = KartusoalValidasiService::tujuanUntukKartu($kartu)
            ->whereIn('id', array_map('intval', $validated['tp_ids']));

        if ($tps->count() !== count(array_unique($validated['tp_ids']))) {
            return response()->json([
                'success' => false,
                'message' => 'Ada Tujuan Pembelajaran yang tidak valid untuk mapel/periode/tingkat kartu soal ini atau bukan milik Anda.',
            ], 422);
        }

        if ($tps->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'TP tidak ditemukan.'], 422);
        }

        // Target butir: mode per-TP mengalikan jatah tiap TP (dibatasi 60 agar
        // respons JSON AI tidak melebar), mode lama tetap satu kuota total.
        // Jangan memotong diam-diam: bila permintaan melebihi batas, tolak dengan jelas.
        if ($jumlahPerTp > 0) {
            $targetTotal = $jumlahPerTp * $tps->count();
            if ($targetTotal > 60) {
                return response()->json([
                    'success' => false,
                    'message' => "Jumlah yang diminta ({$targetTotal} butir) melebihi batas 60 butir per generate. Kurangi jumlah per TP atau pilih TP lebih sedikit.",
                ], 422);
            }
        } else {
            $targetTotal = $jumlah;
        }
        $targetLabel = $jumlahPerTp > 0
            ? "{$jumlahPerTp} butir untuk setiap TP ({$targetTotal} butir total)"
            : "tepat {$jumlah} item kisi-kisi";

        $mapelNama = $kartu->subject?->name ?? 'Umum';
        $tingkat = $kartu->level !== null ? (string) $kartu->level : '';
        $fase = CapaianPembelajaran::faseDariTingkat($tingkat) ?? '';
        // CP hanya konteks: TP terpilih sudah diturunkan dari CP, jadi butir wajib
        // tetap di dalam TP itu, bukan melebar ke seluruh CP.
        $cpKonteks = $tps
            ->map(fn ($tp) => trim(implode(' — ', array_filter([
                trim((string) $tp->kode_cp),
                trim((string) $tp->elemen_cp),
            ]))))
            ->filter()
            ->unique()
            ->implode('; ');
        $tpText = $tps->map(fn ($tp) => "- {$tp->kode}: {$tp->deskripsi} (Level: {$tp->level_kognitif}, Materi: {$tp->materi_pokok})")->implode("\n");

        $prompt = "PERAN: Anda penyusun asesmen Kurikulum Merdeka sesuai Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025.\n\n";
        $prompt .= "KONTEKS:\n- Mata Pelajaran: {$mapelNama}\n";
        $prompt .= '- Kelas: '.($tingkat !== '' ? "Kelas {$tingkat}" : 'Umum')."\n";
        $prompt .= '- Fase: '.($fase !== '' ? "Fase {$fase}" : '-')."\n";
        if ($cpKonteks !== '') {
            $prompt .= "- Capaian Pembelajaran: {$cpKonteks}\n";
        }
        $prompt .= "\nTUGAS: Susun {$targetLabel} (HANYA kisi-kisi dan indikator soal — BUKAN naskah butir soal/opsi/kunci) yang selaras dengan TP berikut:\n{$tpText}\n\n";
        $prompt .= "KAIDAH:\n";
        $prompt .= "1. Setiap item hanya menguji satu TP dan wajib mencantumkan tp_kode persis seperti daftar.\n";
        if ($jumlahPerTp > 0) {
            $prompt .= "   - Setiap TP pada daftar wajib mendapat TEPAT {$jumlahPerTp} indikator; jangan menumpuk pada satu TP.\n";
        }
        $prompt .= "2. Indikator soal memakai format \"Disajikan [stimulus], murid dapat [kata kerja operasional terukur] [materi]\".\n";
        $prompt .= "3. level_kognitif (C1-C6) harus sesuai kata kerja pada indikator dan tidak lebih rendah dari level TP.\n";
        $prompt .= "4. Sebarkan tingkat_kesulitan secara proporsional: 1 (Mudah), 2 (Sedang), 3 (Sukar) sesuai kompleksitas level kognitif indikator.\n";
        if ($targetTotal >= 3) {
            $prompt .= "   - Sekurang-kurangnya 30% indikator berada pada level C4-C6 (HOTS).\n";
        }
        if ($fixedType !== null) {
            $prompt .= "5. SEMUA indikator wajib memiliki question_type tepat: \"{$fixedType}\".\n";
        } else {
            $prompt .= "5. question_type salah satu: pg, pgk, pgkk, jodohkan, isian, esai.\n";
        }
        $prompt .= "6. estimated_minutes 2-15 sesuai tingkat kesulitan dan bentuk soal.\n";
        $prompt .= "7. Jangan menulis naskah soal, pilihan jawaban, kunci jawaban, atau pembahasan — butir soal akan disusun terpisah di Bank Soal.\n";
        $prompt .= "8. Isi catatan singkat berisi arahan stimulus/konteks yang disarankan untuk penyusun soal di Bank Soal.\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON array valid berisi {$targetTotal} objek dengan properti: tp_kode, materi, indikator_soal, level_kognitif, tingkat_kesulitan, estimated_minutes, question_type, catatan. JANGAN sertakan teks pembuka atau markdown fence.";

        $apiKey = app(\App\Services\AiKeyResolver::class)->forUser($request->user());

        $preview = [];
        $sumber = 'template';
        if ($apiKey !== '') {
            try {
                $model = \App\Services\GeminiClient::resolveModel();
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.7],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (! is_array($decoded)) {
                        $start = strpos($text, '['); $end = strrpos($text, ']');
                        if ($start !== false && $end !== false) {
                            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
                        }
                    }
                    if (is_array($decoded)) {
                        // AI bisa mengembalikan lebih dari yang diminta; simpan tepat
                        // sejumlah permintaan agar nomor dan kuota kartu tetap terkendali.
                        $preview = array_slice(array_values(array_filter($decoded, 'is_array')), 0, $targetTotal);
                        if (! empty($preview)) {
                            $sumber = 'ai';
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini generateItemsFromTp failed: ' . $e->getMessage());
            }
        }

        if (empty($preview)) {
            // Fallback template — TP dipakai bergilir dengan variasi level & tingkat kesulitan.
            $levelPool = ['C2', 'C3', 'C4', 'C5'];
            $sulitPool = [1, 2, 2, 3];
            foreach (range(1, $targetTotal) as $i) {
                $tp = $tps[($i - 1) % $tps->count()] ?? $tps->first();
                $materiFallback = $tp?->materi_pokok ?: 'Materi Pokok';
                $preview[] = [
                    '_tp_id' => (int) ($tp?->id ?? 0),
                    'materi' => $materiFallback,
                    'indikator_soal' => 'Disajikan konteks terkait '.$materiFallback.', peserta didik dapat menganalisis dan menyelesaikan permasalahan sesuai TP '.($tp?->kode ?: $i).'.',
                    'level_kognitif' => $tp?->level_kognitif ?: $levelPool[($i - 1) % count($levelPool)],
                    'tingkat_kesulitan' => $sulitPool[($i - 1) % count($sulitPool)],
                    'estimated_minutes' => 5,
                    'question_type' => $fixedType ?? 'pg',
                    'catatan' => 'Susun butir soal berdasarkan indikator ini di Bank Soal.',
                ];
            }
        }

        $tpByKode = [];
        $kodePerId = [];
        $levelPerId = [];
        foreach ($tps as $tp) {
            $kunci = KartusoalValidasiService::kunciTp($tp);
            $tpByKode[$kunci] = (int) $tp->id;
            $kodePerId[(int) $tp->id] = (string) ($tp->kode ?: ('#'.$tp->id));
            $levelPerId[(int) $tp->id] = $tp->level_kognitif;
        }

        $unmatched = 0;

        // Penulisan item atomik: bila satu gagal, tidak ada item yang tersimpan.
        // Panggilan AI sudah selesai di luar transaksi agar lock tidak ditahan lama.
        [$created, $createdPerTp] = DB::transaction(function () use ($kartu, $preview, $tpByKode, $kodePerId, $levelPerId, $fixedType, &$unmatched) {
            Kartusoal::whereKey($kartu->id)->lockForUpdate()->first();

            $nextNomor = (int) (KartusoalItem::where('kartu_soal_id', $kartu->id)->max('nomor') ?? 0) + 1;
            $created = 0;
            $createdPerTp = [];

            foreach ($preview as $item) {
                // TP harus dikenal; jangan menebak lewat round-robin bila kode AI tidak cocok.
                if (isset($item['_tp_id'])) {
                    $tpId = (int) $item['_tp_id'];
                } else {
                    $kodeAi = strtoupper((string) preg_replace('/\s+/', '', (string) ($item['tp_kode'] ?? '')));
                    $tpId = $tpByKode['kode:'.$kodeAi] ?? null;
                }

                if ($tpId === null || ! isset($kodePerId[$tpId])) {
                    $unmatched++;

                    continue;
                }

                $nomor = $nextNomor++;

                // Nilai di luar kaidah prompt tidak boleh masuk kolom terstruktur.
                $level = CapaianPembelajaran::normalisasiLevelKognitif($item['level_kognitif'] ?? null)
                    ?? CapaianPembelajaran::normalisasiLevelKognitif($levelPerId[$tpId] ?? null)
                    ?? 'C3';
                $jenis = $fixedType ?? (QuestionType::fromLegacy($item['question_type'] ?? null)?->value ?? 'pg');
                $menit = max(1, min(30, (int) ($item['estimated_minutes'] ?? 5)));
                $sulit = max(1, min(3, (int) ($item['tingkat_kesulitan'] ?? 2)));

                KartusoalItem::create([
                    'kartu_soal_id' => $kartu->id,
                    'question_type' => $jenis,
                    'tujuan_pembelajaran_id' => $tpId,
                    'nomor' => $nomor,
                    'materi' => $item['materi'] ?? null,
                    'indikator_soal' => $item['indikator_soal'] ?? null,
                    'level_kognitif' => $level,
                    'tingkat_kesulitan' => $sulit,
                    'estimated_minutes' => $menit,
                    'catatan' => $item['catatan'] ?? null,
                    'butir_soal' => null,
                    'opsi_json' => null,
                    'jawaban_benar_json' => null,
                    'pembahasan' => null,
                ]);
                $created++;
                $kodeTp = $kodePerId[$tpId];
                $createdPerTp[$kodeTp] = ($createdPerTp[$kodeTp] ?? 0) + 1;
            }

            return [$created, $createdPerTp];
        });

        if ($created === 0) {
            return response()->json([
                'success' => false,
                'message' => $unmatched > 0
                    ? 'Kode TP pada respons AI tidak dikenali; tidak ada indikator yang disimpan. Silakan coba lagi.'
                    : 'Tidak ada indikator yang dapat disimpan.',
                'unmatched' => $unmatched,
            ], 422);
        }

        $labelSumber = $sumber === 'ai' ? 'via AI' : 'dari template (AI tidak tersedia)';
        $this->catatAudit($kartu->id, $sumber === 'ai' ? 'GENERATE_ITEMS_AI' : 'GENERATE_ITEMS_TEMPLATE', "Generate {$created} indikator kisi-kisi dari " . $tps->count() . " TP {$labelSumber}.");

        $pesan = $sumber === 'ai'
            ? "Berhasil generate {$created} indikator kisi-kisi dari TP via AI."
            : "Layanan AI tidak tersedia; {$created} indikator dibuat dari template. Periksa dan sesuaikan sebelum diajukan.";

        return response()->json([
            'success' => true,
            'source' => $sumber,
            'message' => $pesan,
            'created' => $created,
            'unmatched' => $unmatched,
            'per_tp' => $createdPerTp,
        ]);
    }

    /**
     * Validasi ketercakupan TP pada kartu soal (AI integrasi Tahap 2).
     * Mengembalikan TP tercakup vs belum, dan saran AI untuk TP yang belum.
     */
    public function validateCoverage(Request $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::with(['items.tujuanPembelajaran', 'items.soal'])->findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak diizinkan mengelola kartu soal ini.'], 403);
        }

        // TP efektif butir = kolom butir, fallback TP soal bank yang ditaut. Satu jalur
        // hitung dengan analisis(): satu kode TP dihitung sekali, jadi total dan cakupan
        // di sini tidak bisa berbeda dari tp_total dan tp_tercover.
        $tertaut = $kartu->items
            ->map(fn (KartusoalItem $item) => (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id))
            ->filter()
            ->values()
            ->all();

        $cakupan = KartusoalValidasiService::cakupan($kartu, $tertaut);
        $covered = $cakupan['covered'];
        $missing = $cakupan['missing'];

        // Saran AI untuk TP yang belum tercakup (opsional)
        $saran = null;
        $apiKey = app(\App\Services\AiKeyResolver::class)->forUser($request->user());
        if ($apiKey !== '' && $missing->isNotEmpty()) {
            try {
                $missingText = $missing->map(fn ($tp) => "- {$tp->kode}: {$tp->deskripsi}")->implode("\n");
                $prompt = "PERAN: Anda adalah Ahli Asesmen. Kartu soal '{$kartu->judul}' belum mencakup TP berikut:\n{$missingText}\n\n";
                $prompt .= "Saran: butir soal (1-2) untuk setiap TP yang belum tercakup, dalam bentuk indikator soal singkat. Balas HANYA JSON array: [{\"tp_kode\":\"...\",\"saran_indikator\":\"...\"}].";
                $model = \App\Services\GeminiClient::resolveModel();
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.6],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $saran = array_values(array_filter($decoded, 'is_array'));
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini validateCoverage failed: ' . $e->getMessage());
            }
        }

        $total = $cakupan['total'];
        $pct = $cakupan['pct'];

        return response()->json([
            'success' => true,
            'data' => [
                'kartu_id' => $kartu->id,
                'judul' => $kartu->judul,
                'total_tp' => $total,
                'covered_count' => $covered->count(),
                'missing_count' => $missing->count(),
                'coverage_pct' => $pct,
                'covered' => $covered->map(fn ($tp) => ['id' => $tp->id, 'kode' => $tp->kode, 'tujuan' => $tp->deskripsi])->values(),
                'missing' => $missing->map(fn ($tp) => ['id' => $tp->id, 'kode' => $tp->kode, 'tujuan' => $tp->deskripsi])->values(),
                'tidak_sah_count' => $cakupan['tidak_sah']->count(),
                'tidak_sah' => $cakupan['tidak_sah']->map(fn ($tp) => ['id' => $tp->id, 'kode' => $tp->kode, 'tujuan' => $tp->deskripsi])->values(),
                'saran_ai' => $saran,
            ],
        ]);
    }

    /**
     * Saran perbaikan kisi-kisi (AI) berdasarkan analisis validasi.
     */
    public function suggestImprovement(Request $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::with(['items.tujuanPembelajaran'])->findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak diizinkan mengelola kartu soal ini.'], 403);
        }

        $validasi = KartusoalValidasiService::analisis($kartu);

        $apiKey = app(\App\Services\AiKeyResolver::class)->forUser($request->user());
        if ($apiKey === '') {
            return response()->json(['success' => false, 'message' => 'API Key Gemini belum diatur.'], 422);
        }

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Berikan saran perbaikan kisi-kisi kartu soal '{$kartu->judul}' (mapel: {$kartu->subject?->name}).\n";
        $prompt .= "Data validasi:\n";
        $prompt .= "- Total item: {$validasi['total_soal']}\n";
        $prompt .= "- Cakupan TP: {$validasi['pct_tp_cover']}% ({$validasi['tp_tercover']}/{$validasi['tp_total']})\n";
        $prompt .= "- HOTS (C4-C6): {$validasi['hots_pct']}%\n";
        $prompt .= "- Peringatan: " . implode('; ', array_column($validasi['warnings'], 'pesan')) . "\n\n";
        $prompt .= "Berikan saran konkret (3-5 poin) untuk memperbaiki kisi-kisi. Balas dalam bahasa Indonesia baku.";

        try {
            $model = \App\Services\GeminiClient::resolveModel();
            $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
            $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
            $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['temperature' => 0.6],
            ]);
            if (! $response->successful()) {
                return response()->json(['success' => false, 'message' => 'AI gagal merespons.'], 422);
            }
            $saran = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
        } catch (\Throwable $e) {
            Log::warning('Gemini suggestImprovement failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal menghubungi layanan AI. Silakan coba lagi.'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'kartu_id' => $kartu->id,
                'validasi' => $validasi,
                'saran' => $saran,
            ],
        ]);
    }

    /**
     * Generate satu rumusan indikator soal (kisi-kisi) dari TP terpilih via AI
     * untuk diisi ke form modal Tambah/Edit Indikator sebelum disimpan.
     */
    public function generateIndikatorFromTp(Request $request, int $kartuId): JsonResponse
    {
        $kartu = Kartusoal::with('subject')->findOrFail($kartuId);

        if (! $this->canManageKartu($kartu)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak diizinkan mengelola kartu soal ini.'], 403);
        }

        if ($tolak = $this->tolakBilaTerkunci($kartu)) {
            return $tolak;
        }

        $validated = $request->validate([
            'tp_id' => ['required', 'integer', 'exists:v_cakupan_pembelajaran,id'],
            'question_type' => ['nullable', 'string', 'in:pg,pgk,pgkk,jodohkan,isian,esai'],
            'level_kognitif' => ['nullable', 'string', 'in:C1,C2,C3,C4,C5,C6'],
            'tingkat_kesulitan' => ['nullable', 'integer', 'min:1', 'max:3'],
            'materi' => ['nullable', 'string', 'max:255'],
        ]);

        $tp = KartusoalValidasiService::tujuanUntukKartu($kartu)
            ->firstWhere('id', (int) $validated['tp_id']);

        if (! $tp) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran tidak valid untuk mapel, periode, atau tingkat kartu soal ini.',
            ], 422);
        }

        $apiKey = app(\App\Services\AiKeyResolver::class)->forUser($request->user());
        if ($apiKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'API Key Gemini belum diatur. Silakan atur terlebih dahulu di pengaturan AI.',
            ], 422);
        }

        $mapelNama = $kartu->subject?->name ?? 'Umum';
        $tingkat = $kartu->level !== null ? (string) $kartu->level : '';
        $fase = CapaianPembelajaran::faseDariTingkat($tingkat) ?? '';
        $materiInput = trim((string) ($validated['materi'] ?? '')) ?: trim((string) ($tp->materi_pokok ?? ''));
        $bentuk = $validated['question_type'] ?? 'pg';
        $levelTarget = $validated['level_kognitif'] ?? (CapaianPembelajaran::normalisasiLevelKognitif($tp->level_kognitif) ?: 'C3');
        $sulitTarget = (int) ($validated['tingkat_kesulitan'] ?? 2);

        $prompt = "PERAN: Anda penyusun asesmen Kurikulum Merdeka Indonesia sesuai Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025.\n\n";
        $prompt .= "KONTEKS:\n";
        $prompt .= "- Mata Pelajaran: {$mapelNama}\n";
        $prompt .= '- Kelas/Fase: '.($tingkat !== '' ? "Kelas {$tingkat}" : 'Umum').($fase !== '' ? " (Fase {$fase})" : '')."\n";
        $prompt .= "- Kode TP: {$tp->kode}\n";
        $prompt .= "- Tujuan Pembelajaran: {$tp->deskripsi}\n";
        if ($materiInput !== '') {
            $prompt .= "- Materi Pokok: {$materiInput}\n";
        }
        $prompt .= "- Target Bentuk Soal: {$bentuk}\n";
        $prompt .= "- Target Level Kognitif: {$levelTarget}\n";
        $prompt .= "- Target Tingkat Kesulitan: {$sulitTarget} (1=Mudah, 2=Sedang, 3=Sukar)\n\n";
        $prompt .= "TUGAS: Rumuskan TEPAT 1 indikator soal (HANYA kisi-kisi, BUKAN naskah butir soal/opsi/kunci) yang selaras dengan TP di atas.\n";
        $prompt .= "ATURAN:\n";
        $prompt .= "1. Gunakan format operasional: \"Disajikan [stimulus/konteks], peserta didik dapat [kata kerja operasional terukur] [materi].\"\n";
        $prompt .= "2. Level kognitif (C1-C6) harus sesuai kata kerja operasional pada indikator.\n";
        $prompt .= "3. Jangan menulis naskah soal, pilihan jawaban, kunci jawaban, atau pembahasan.\n";
        $prompt .= "4. Isi catatan singkat berupa arahan stimulus/konteks untuk penyusun soal di Bank Soal.\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA 1 objek JSON valid dengan properti: materi, indikator_soal, level_kognitif, question_type, tingkat_kesulitan, estimated_minutes, catatan. Tanpa markdown fence atau teks tambahan.";

        try {
            $model = \App\Services\GeminiClient::resolveModel();
            $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
            $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
            $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.7],
            ]);

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI gagal merespons. Silakan coba lagi beberapa saat.',
                ], 422);
            }

            $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
            $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
            $decoded = json_decode($text, true);
            if (! is_array($decoded)) {
                $start = strpos($text, '{');
                $end = strrpos($text, '}');
                if ($start !== false && $end !== false) {
                    $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
                }
            }

            if (! is_array($decoded) || trim((string) ($decoded['indikator_soal'] ?? '')) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Respons AI tidak berisi rumusan indikator yang valid. Silakan coba lagi.',
                ], 422);
            }

            $levelOut = CapaianPembelajaran::normalisasiLevelKognitif($decoded['level_kognitif'] ?? null) ?? $levelTarget;
            $jenisOut = QuestionType::fromLegacy($decoded['question_type'] ?? null)?->value ?? $bentuk;
            $sulitOut = max(1, min(3, (int) ($decoded['tingkat_kesulitan'] ?? $sulitTarget)));
            $menitOut = max(1, min(30, (int) ($decoded['estimated_minutes'] ?? 5)));

            return response()->json([
                'success' => true,
                'message' => 'Indikator soal berhasil dibuat dari TP '.$tp->kode.'.',
                'data' => [
                    'materi' => trim((string) ($decoded['materi'] ?? '')) ?: $materiInput,
                    'indikator_soal' => trim((string) $decoded['indikator_soal']),
                    'level_kognitif' => $levelOut,
                    'question_type' => $jenisOut,
                    'tingkat_kesulitan' => $sulitOut,
                    'estimated_minutes' => $menitOut,
                    'catatan' => trim((string) ($decoded['catatan'] ?? '')),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gemini generateIndikatorFromTp failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan AI. Silakan coba lagi.',
            ], 422);
        }
    }

    protected function catatAudit(?int $kartuId, string $aksi, ?string $detail, ?string $catatan = null): void
    {
        KartusoalAudit::create([
            'kartu_soal_id' => $kartuId,
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'detail' => $detail.($catatan ? " | Catatan: {$catatan}" : ''),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'waktu' => now(),
        ]);
    }
}
