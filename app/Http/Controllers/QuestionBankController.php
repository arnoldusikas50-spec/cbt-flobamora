<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Http\Controllers\Concerns\MenjagaBankSoal;
use App\Http\Requests\QuestionBank\StoreQuestionBankRequest;
use App\Models\Classroom;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Rules\PeriodeSelaras;
use Illuminate\Contracts\View\View;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Bank soal: daftar, form tambah/ubah, detail, editor, sinkron kartu, urutan butir,
 * tampilkan, salin, hapus massal, ekspor/pulihkan cadangan. Metode soal per butir ada
 * di QuestionBankQuestionController; AI di QuestionBankAiController; impor Word di
 * QuestionBankImportController. Penjaga bersama ada di Concerns\MenjagaBankSoal.
 * Nama rute dan URL tidak berubah.
 */
class QuestionBankController extends Controller
{
    use MenjagaBankSoal;

    /**
     * List Question Banks with search and filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = QuestionBank::withCount('questions')->dapatDilihat($request->user());

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('level')) {
            $query->where('level', $request->input('level'));
        }

        // Filter bank berdasarkan parameter kalibrasi butir (standar asesmen).
        if ($request->filled('calibrated') && $request->boolean('calibrated')) {
            $query->whereHas('questions', fn ($q) => $q->whereNotNull('facility_index'));
        }

        if ($request->filled('min_facility')) {
            $min = (float) $request->input('min_facility');
            $query->whereHas('questions', fn ($q) => $q->where('facility_index', '>=', $min));
        }

        if ($request->filled('max_facility')) {
            $max = (float) $request->input('max_facility');
            $query->whereHas('questions', fn ($q) => $q->where('facility_index', '<=', $max));
        }

        if ($request->filled('min_discrimination')) {
            $min = (float) $request->input('min_discrimination');
            $query->whereHas('questions', fn ($q) => $q->where('discrimination_index', '>=', $min));
        }

        if ($request->filled('bloom_level')) {
            $bloom = strtoupper(trim((string) $request->input('bloom_level')));
            $query->whereHas('questions', fn ($q) => $q->where('bloom_level', $bloom));
        }

        if ($request->filled('tujuan_id')) {
            $tp = (int) $request->input('tujuan_id');
            $query->whereHas('questions', fn ($q) => $q->where('tujuan_pembelajaran_id', $tp));
        }

        // Batasi per_page agar klien tidak dapat meminta satu halaman raksasa.
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $banks = $query->latest()->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $banks,
        ]);
    }

    public function getSubtesOptions(): array
    {
        return QuestionBank::subtesOptions();
    }

    /**
     * Show form to create new Question Bank (CI4 parity: add.php).
     */
    public function createView(): View
    {
        $teachers = Teacher::orderBy('name')->get();
        $subjects = $this->subjectsDropdown();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();
        if (empty($levels)) {
            $levels = ['10', '11', '12'];
        }
        $examTypes = ExamType::ordered(true);
        [$kartuSoals, $kartuKuota, $kartuMeta] = $this->kartuOpsi();
        $bank = new QuestionBank;
        $subtesOptions = $this->getSubtesOptions();

        return view('cbt.banksoal.add', compact(
            'bank',
            'teachers',
            'subjects',
            'classrooms',
            'levels',
            'examTypes',
            'kartuSoals',
            'kartuKuota',
            'kartuMeta',
            'subtesOptions'
        ));
    }

    /**
     * Show form to edit Question Bank (CI4 parity: add.php in edit mode).
     */
    public function editView(int $id): View|RedirectResponse
    {
        $bank = QuestionBank::with(['kartuSoal', 'subject', 'teacher', 'examSchedules'])->findOrFail($id);

        if (! $this->canAccessBank($bank)) {
            return redirect()->route('cbt.admin.bank_soal')
                ->with('error', 'Akses ditolak untuk bank soal ini.');
        }

        $teachers = Teacher::orderBy('name')->get();
        $subjects = $this->subjectsDropdown();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();
        if (empty($levels)) {
            $levels = ['10', '11', '12'];
        }
        $examTypes = ExamType::ordered(true);
        [$kartuSoals, $kartuKuota, $kartuMeta] = $this->kartuOpsi($bank);
        $subtesOptions = $this->getSubtesOptions();
        $isLocked = $this->isBankLockedBySchedule($bank);

        return view('cbt.banksoal.add', compact(
            'bank',
            'teachers',
            'subjects',
            'classrooms',
            'levels',
            'examTypes',
            'kartuSoals',
            'kartuKuota',
            'kartuMeta',
            'subtesOptions',
            'isLocked'
        ));
    }

    /**
     * Daftar mapel untuk dropdown form bank soal: guru hanya melihat mapel yang
     * diampukan (assignments.mapel_kelas); admin/panitia tetap melihat semua.
     *
     * @return Collection<int, Subject>
     */
    private function subjectsDropdown(): Collection
    {
        $subjects = Subject::orderBy('name')->get();
        $user = auth()->user();

        if ($user?->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            $subjects = $subjects->whereIn('id', $user->teacher?->mapelDiampuIds() ?? [])->values();
        }

        return $subjects;
    }

    /**
     * Daftar kartu soal untuk dropdown bank + kuota rencana & metadata filter per kartu.
     *
     * Guru (bukan admin/panitia) hanya melihat kartu soal miliknya sendiri.
     * Di sisi form, dropdown difilter ulang agar hanya menampilkan kartu soal
     * sesuai mata pelajaran dan guru pengampu yang sedang dipilih.
     *
     * @return array{0: Collection<int, Kartusoal>, 1: array<int, array<string, int>>, 2: array<int, array<string, mixed>>}
     */
    protected function kartuOpsi(?QuestionBank $bank = null): array
    {
        $user = auth()->user();
        $isStaff = (bool) $user?->hasRole(['admin', 'panitia']);

        $query = Kartusoal::with(['items', 'creator.teacher'])->orderBy('judul');

        if ($user?->hasRole('guru') && ! $isStaff) {
            $teacherId = $user->teacher?->id;
            $currentKartuId = $bank?->kartu_soal_id;

            $query->where(function ($q) use ($user, $teacherId, $currentKartuId) {
                $q->where('created_by', $user->id);
                if ($teacherId) {
                    $q->orWhere('teacher_id', $teacherId);
                }
                if ($currentKartuId) {
                    $q->orWhere('id', $currentKartuId);
                }
            });
        }

        $kartuSoals = $query->get();

        $kartuKuota = $kartuSoals
            ->mapWithKeys(fn (Kartusoal $k) => [(int) $k->id => $k->quotaConfigFromItems()])
            ->all();

        $kartuMeta = $kartuSoals
            ->map(function (Kartusoal $k) {
                $ownerTeacherId = $k->teacher_id ?: $k->creator?->teacher?->id;

                return [
                    'id' => (int) $k->id,
                    'judul' => (string) $k->judul,
                    'status' => (string) $k->status,
                    'subject_id' => $k->subject_id ? (int) $k->subject_id : null,
                    'teacher_id' => $ownerTeacherId ? (int) $ownerTeacherId : null,
                    'exam_type_id' => $k->exam_type_id ? (int) $k->exam_type_id : null,
                ];
            })
            ->values()
            ->all();

        return [$kartuSoals, $kartuKuota, $kartuMeta];
    }

    /**
     * Store new Question Bank.
     */
    public function store(StoreQuestionBankRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        // CI4 menempelkan id_guru milik sesi pada bank baru (Cbtbanksoal::store), jadi guru
        // tidak bisa menitipkan bank ke guru lain — dan bank tanpa pemilik tidak akan pernah
        // terlihat oleh siapa pun setelah daftar dibatasi per pemilik.
        if (! $request->user()->hasRole(['admin', 'panitia'])) {
            $teacherId = $request->user()->teacher?->id;
            abort_if(
                $teacherId === null,
                422,
                'Akun Anda belum terhubung ke data guru (master). Hubungi admin untuk menautkan PTK/NUPTK sebelum membuat bank soal.'
            );
            $data['teacher_id'] = $teacherId;
        }

        // Field ringkasan adalah hasil hitung, bukan input: bank baru selalu kosong
        // dan statusnya belum selesai. quota_config/total_displayed untuk bank
        // tertaut kartu diturunkan server-side dari kartu — bukan dari klien.
        unset($data['total_questions'], $data['status_soal']);

        // Bank survei (Karakter / Sulingjar) berlaku untuk semua siswa lintas
        // tingkat, kelas, dan agama serta tidak memakai KKM/bobot kognitif.
        if (\App\Support\SurveiDimensi::isSurveyKategori($data['kategori_bank'] ?? null)) {
            $data['level'] = null;
            $data['classrooms_scope'] = null;
            $data['soal_agama'] = null;
            $data['kartu_soal_id'] = null;
            $data['kkm'] = 0;
            $data['weight_pg'] = 0;
        }

        $kartu = ! empty($data['kartu_soal_id']) ? Kartusoal::find($data['kartu_soal_id']) : null;

        if ($kartu) {
            $data['quota_config'] = $kartu->quotaConfigFromItems();
            $data['total_displayed'] = array_sum(array_map(
                fn ($v) => (int) $v,
                array_filter($data['quota_config'], fn ($k) => str_starts_with((string) $k, 'tampil_'), ARRAY_FILTER_USE_KEY)
            ));
        } elseif (! $request->user()->hasRole(['admin', 'panitia'])) {
            unset($data['quota_config'], $data['total_displayed']);
        } elseif ($request->has('quota_config')) {
            $data['quota_config'] = $request->input('quota_config');
        }

        $bank = QuestionBank::create($data);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bank Soal berhasil dibuat.',
                'data' => $bank,
            ], 201);
        }

        return redirect()->route('cbt.admin.bank_soal')->with('success', 'Bank Soal berhasil dibuat.');
    }

    /**
     * Show single Question Bank with questions.
     */
    public function show(int $id, Request $request): JsonResponse|View
    {
        $bank = $this->bankBerwenang($id, ['questions' => fn ($q) => $q->orderBy('number'), 'subject', 'teacher']);

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            if ($bank->isSurvey()) {
            return view('cbt.banksoal.detail_survei', $this->detailData($bank));
        }

        return view('cbt.banksoal.detail', $this->detailData($bank));
        }

        return response()->json([
            'success' => true,
            'data' => $bank,
        ]);
    }

    /**
     * Detail Question Bank View (CI4 parity: detail.php).
     */
    public function detailView(int $id): View
    {
        $bank = $this->bankBerwenang($id, [
            'questions' => fn ($q) => $q->orderBy('number'),
            'subject',
            'teacher',
            'kartuSoal',
            'examType',
            'examSchedules',
        ]);

        if ($bank->isSurvey()) {
            return view('cbt.banksoal.detail_survei', $this->detailData($bank));
        }

        return view('cbt.banksoal.detail', $this->detailData($bank));
    }

    /**
     * Data yang selalu dibutuhkan halaman detail: gembok jadwal dan URL aksi untuk JS.
     *
     * Gembok harus sampai ke JavaScript penataan ulang butir — tanpa flag ini halaman
     * detail tetap mengizinkan drag-and-drop pada bank yang sedang diujikan. URL aksi
     * dikirim dari route() supaya tidak ada lagi perakitan path dengan string.
     *
     * @return array{bank: QuestionBank, isLocked: bool, endpoints: array<string, string>}
     */
    private function detailData(QuestionBank $bank): array
    {
        return [
            'bank' => $bank,
            'isLocked' => $this->isBankLockedBySchedule($bank),
            'endpoints' => [
                'deleteQuestion' => route('cbt.question_banks.questions.destroy', ['id' => '__ID__']),
                'reorderQuestions' => route('cbt.question_banks.reorder_questions'),
                'saveTampilkan' => route('cbt.question_banks.save_tampilkan'),
                'syncKartu' => route('cbt.question_banks.sync_kartu'),
            ],
        ];
    }

    /**
     * Update Question Bank (FR-QB-08: lock check).
     */
    public function update(StoreQuestionBankRequest $request, int $id): JsonResponse|RedirectResponse
    {
        $bank = $this->bankBerwenang($id);

        // Check if locked by an active exam schedule (FR-QB-08)
        if ($this->isBankLockedBySchedule($bank)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.');
        }

        $data = $request->validated();

        // Guru sudah lewat gerbang kepemilikan di atas; jangan biarkan ia memakai jalur
        // update yang sama untuk menjual banknya ke guru lain.
        if (! $request->user()->hasRole(['admin', 'panitia'])) {
            unset($data['teacher_id']);
        }

        // Counter dan status selesai adalah hasil hitung dari isi butir, bukan input.
        unset($data['total_questions'], $data['status_soal']);

        $kategoriEfektif = $data['kategori_bank'] ?? $bank->kategori_bank;
        if (\App\Support\SurveiDimensi::isSurveyKategori($kategoriEfektif)) {
            $data['level'] = null;
            $data['classrooms_scope'] = null;
            $data['soal_agama'] = null;
            $data['kartu_soal_id'] = null;
            $data['kkm'] = 0;
            $data['weight_pg'] = 0;
        }

        // Bank tertaut kartu selalu memakai rencana kartu sebagai quota_config —
        // termasuk saat kartu_soal_id tidak dikirim (tautan tersimpan tetap berlaku).
        $kartuEfektif = array_key_exists('kartu_soal_id', $data)
            ? (! empty($data['kartu_soal_id']) ? Kartusoal::find($data['kartu_soal_id']) : null)
            : $bank->kartuSoal;

        if ($kartuEfektif) {
            $data['quota_config'] = $kartuEfektif->quotaConfigFromItems();
            $data['total_displayed'] = array_sum(array_map(
                fn ($v) => (int) $v,
                array_filter($data['quota_config'], fn ($k) => str_starts_with((string) $k, 'tampil_'), ARRAY_FILTER_USE_KEY)
            ));
        } elseif (! $request->user()->hasRole(['admin', 'panitia'])) {
            unset($data['quota_config'], $data['total_displayed']);
        } elseif ($request->has('quota_config')) {
            $data['quota_config'] = $request->input('quota_config');
        }

        $bank->update($data);

        // Perubahan quota_config/peta dapat mengubah definisi "selesai": counter dan
        // status dihitung ulang dari isi aktual, bukan dibiarkan basi dari sebelumnya.
        $bank->segarkanStatus();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bank Soal berhasil diperbarui.',
                'data' => $bank,
            ]);
        }

        return redirect()->route('cbt.admin.bank_soal')->with('success', 'Bank Soal berhasil diperbarui.');
    }

    /**
     * Delete Question Bank (FR-QB-08: prevent deletion if schedule is active).
     */
    public function destroy(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat dihapus.',
            ], 422);
        }

        if ($this->bankSurveiPunyaResponden($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Survei sudah memiliki jawaban responden dan tidak dapat dihapus agar riwayat laporan tetap utuh.',
            ], 422);
        }

        // Butir ikut di-soft-delete bersama bank agar tidak tertinggal sebagai baris
        // aktif yang masih terhitung di analitik, pemindaian berkas, dan pencarian.
        DB::transaction(function () use ($bank) {
            $bank->questions()->delete();
            $bank->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Bank Soal berhasil dihapus (soft-delete).',
        ]);
    }

    /**
     * Clone / Copy Question Bank with all questions.
     *
     * Salinan tetap tertaut ke kartu soal yang sama (dipakai layar paket A/B/C),
     * jadi quota_config-nya diturunkan ulang dari kartu — bukan disalin mentah dari
     * bank sumber yang bisa saja sudah menyimpang. parent_id dipetakan ulang ke
     * butir salinan; kode dibuat dengan sufiks acak yang dijamin unik.
     */
    public function copyBank(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id, ['questions', 'kartuSoal']);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat disalin.',
            ], 422);
        }

        // Menyalin bank adalah pengisian butir sekali jalan — deadline yang sama
        // dengan jalur simpan butir berlaku, bukan jalan pintas melewatinya.
        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        return DB::transaction(function () use ($bank) {
            $newBank = $bank->replicate();
            $newBank->code = $this->kodeCopyUnik($bank->code);
            $newBank->name = $bank->name.' (Salinan)';

            if ($bank->kartu_soal_id && $bank->kartuSoal) {
                $newBank->quota_config = $bank->kartuSoal->quotaConfigFromItems();
            }

            $newBank->save();

            // Dua tahap: butir dibuat dulu tanpa parent_id, lalu parent dipetakan
            // ke id salinan — parent_id warisan yang menunjuk bank asli tidak boleh
            // ikut tersalin.
            $petaId = [];
            foreach ($bank->questions as $q) {
                $newQ = $q->replicate();
                $newQ->question_bank_id = $newBank->id;
                $newQ->parent_id = null;
                $newQ->save();
                $petaId[(int) $q->id] = (int) $newQ->id;
            }

            foreach ($bank->questions as $q) {
                if ($q->parent_id && isset($petaId[(int) $q->parent_id])) {
                    Question::whereKey($petaId[(int) $q->id])
                        ->update(['parent_id' => $petaId[(int) $q->parent_id]]);
                }
            }

            $newBank->segarkanStatus();

            return response()->json([
                'success' => true,
                'message' => 'Bank Soal berhasil disalin.',
                'data' => $newBank->load('questions'),
            ], 201);
        });
    }

    /**
     * Kode salinan bank yang dijamin belum dipakai (termasuk yang sudah dihapus
     * lunak), dengan retry pada tabrakan.
     */
    private function kodeCopyUnik(string $kodeDasar): string
    {
        for ($i = 0; $i < 20; $i++) {
            $kandidat = $kodeDasar.'-COPY-'.strtoupper(\Illuminate\Support\Str::random(4));

            if (! QuestionBank::withTrashed()->where('code', $kandidat)->exists()) {
                return $kandidat;
            }
        }

        return $kodeDasar.'-COPY-'.strtoupper(\Illuminate\Support\Str::random(8));
    }

    /**
     * Bulk Delete Question Banks.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada bank soal yang dipilih.'], 400);
        }

        $banks = QuestionBank::whereIn('id', $ids)->get();

        // Satu id bank milik guru lain membatalkan seluruh permintaan: membiarkannya
        // lolos berarti guru lain kehilangan bank tanpa ada yang memberi tahu operator.
        foreach ($banks as $b) {
            abort_unless($this->canAccessBank($b), 403, 'Anda tidak berhak menghapus bank soal milik guru lain.');
        }

        $deleted = 0;
        $failed = 0;

        foreach ($banks as $b) {
            if ($this->isBankLockedBySchedule($b) || $this->bankSurveiPunyaResponden($b)) {
                $failed++;

                continue;
            }
            DB::transaction(function () use ($b) {
                $b->questions()->delete();
                $b->delete();
            });
            $deleted++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$deleted} bank soal berhasil dihapus.".($failed > 0 ? " ({$failed} dilewati karena sedang dipakai jadwal aktif atau sudah memiliki responden survei)" : ''),
        ]);
    }

    /**
     * Cegah penghapusan bank survei yang sudah memiliki jawaban siswa agar
     * laporan historis Survei Karakter / Sulingjar tidak kehilangan daftar butirnya.
     */
    private function bankSurveiPunyaResponden(QuestionBank $bank): bool
    {
        if (! $bank->isSurvey()) {
            return false;
        }

        $qIds = $bank->questions()->pluck('id');
        if ($qIds->isEmpty()) {
            return false;
        }

        return \App\Models\ExamAnswer::query()->whereIn('question_id', $qIds)->exists();
    }

    /**
     * Export Backup of Question Bank as JSON Download.
     */
    public function exportBackup(int $id)
    {
        $bank = $this->bankBerwenang($id, ['questions', 'subject', 'teacher']);
        $data = [
            'version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'bank' => $bank->toArray(),
            'questions' => $bank->questions->toArray(),
        ];

        $filename = 'backup_bank_'.str_replace([' ', '/', '\\'], '_', $bank->code).'_'.date('Ymd_His').'.json';

        return response()->json($data)
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * Restore bank soal dari berkas backup hasil exportBackup().
     *
     * Modal restore dulu hanya mengirim header bank, jadi seluruh butir di dalam berkas
     * hilang tanpa pernah dilaporkan padahal UI menjanjikan "Restore Berhasil".
     */
    public function restoreBackup(Request $request): JsonResponse|RedirectResponse
    {
        // Restore mengisi bank baru sekaligus — tunduk pada deadline pengisian
        // yang sama dengan jalur tulis butir lainnya (admin/panitia dikecualikan
        // oleh tolakLewatiDeadline() seperti CI4).
        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        // Setiap kolom yang dibaca di bawah harus ikut diberi aturan: validated() membuang
        // kunci array yang tidak memiliki aturan, jadi tanpa daftar ini bank hasil restore
        // hanya akan berisi code + name dan seluruh butirnya kehilangan opsi/kunci.
        $validated = $request->validate([
            'bank' => ['required', 'array'],
            'bank.code' => ['required', 'string', 'max:100', 'unique:question_banks,code'],
            'bank.name' => ['required', 'string', 'max:255'],
            'bank.subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'bank.teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'bank.academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'bank.academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id', new PeriodeSelaras('bank.academic_year_id')],
            'bank.exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'bank.level' => ['nullable', 'string', 'max:20'],
            'bank.subtes_code' => ['nullable', 'string', 'max:50'],
            'bank.kategori_bank' => ['nullable', 'string', 'in:reguler,survei_karakter,sulingjar'],
            'bank.classrooms_scope' => ['nullable', 'array'],
            'bank.quota_config' => ['nullable', 'array'],
            'bank.kartu_soal_id' => ['nullable', 'integer', 'exists:cbt_kartu_soal,id'],
            'bank.kkm' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bank.options_count' => ['nullable', 'integer', 'min:3', 'max:5'],
            'bank.total_displayed' => ['nullable', 'integer', 'min:0'],
            'bank.weight_pg' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bank.is_active' => ['nullable', 'boolean'],

            'questions' => ['present', 'array', 'max:1000'],
            'questions.*.content' => ['required', 'string'],
            'questions.*.id' => ['nullable', 'integer', 'min:1'],
            'questions.*.question_type' => ['nullable', 'string', 'max:20'],
            'questions.*.number' => ['nullable', 'integer', 'min:1'],
            'questions.*.parent_id' => ['nullable', 'integer', 'min:1'],
            'questions.*.stimulus' => ['nullable', 'string'],
            'questions.*.tampilkan' => ['nullable', 'boolean'],
            'questions.*.display_order' => ['nullable', 'integer', 'min:0'],
            'questions.*.interaction_type' => ['nullable', 'string', 'max:50'],
            'questions.*.interaction_data' => ['nullable', 'array'],
            'questions.*.competency_target' => ['nullable', 'string', 'max:255'],
            'questions.*.dimensi_survei' => ['nullable', 'string', 'max:60'],
            'questions.*.arah_pernyataan' => ['nullable', 'string', 'in:positif,negatif'],
            'questions.*.audio_file' => ['nullable', 'string', 'max:1024'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.answer_key' => ['nullable'],
            'questions.*.weight' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'questions.*.difficulty' => ['nullable', 'integer', 'min:1', 'max:5'],
            'questions.*.bloom_level' => ['nullable', 'string', 'max:20'],
            'questions.*.tujuan_pembelajaran_id' => ['nullable', 'integer', 'exists:v_cakupan_pembelajaran,id'],
        ], [
            'questions.*.content.required' => 'Ada butir tanpa teks soal; backup tidak dapat dipulihkan.',
            'questions.present' => 'Berkas backup tidak memuat bagian questions.',
            'questions.max' => 'Berkas backup memuat lebih dari 1000 butir; pecah berkas sebelum memulihkan.',
            'bank.code.unique' => 'Kode bank pada berkas sudah dipakai. Ubah kode sebelum memulihkan.',
            'bank.subject_id.exists' => 'Mata pelajaran pada berkas backup tidak ditemukan lagi di sistem.',
            'bank.exam_type_id.exists' => 'Jenis ujian pada berkas backup tidak ditemukan lagi di sistem.',
            'bank.academic_year_id.exists' => 'Tahun pelajaran pada berkas backup tidak ditemukan lagi di sistem.',
            'bank.academic_semester_id.exists' => 'Semester pada berkas backup tidak ditemukan lagi di sistem.',
        ]);

        $header = $validated['bank'];
        $butir = array_values($validated['questions']);

        // Tautan kartu dari backup hanya dipertahankan bila sah untuk user ini:
        // guru tidak boleh memulihkan bank yang menaut kartu milik guru lain.
        $kartuId = isset($header['kartu_soal_id']) ? (int) $header['kartu_soal_id'] : null;
        $kartu = $kartuId ? Kartusoal::find($kartuId) : null;

        // Bank tertaut kartu mengikuti peta kartu, bukan field peta pada berkas
        // backup — sama seperti store() yang mewarisi mapel/periode dari kartu.
        // Kartu juga harus sudah disetujui, gerbang yang sama dengan store().
        if ($kartu) {
            abort_unless(
                $kartu->status === 'approved',
                422,
                'Kartu Soal pada backup belum disetujui. Bank soal hanya dapat diikat ke Kartu Soal berstatus Approved.'
            );

            $header['subject_id'] = $kartu->subject_id;
            $header['exam_type_id'] = $kartu->exam_type_id;
            $header['academic_year_id'] = $kartu->academic_year_id;
            $header['academic_semester_id'] = $kartu->academic_semester_id;
        }

        if (! $request->user()->hasRole(['admin', 'panitia'])) {
            $teacherId = $request->user()->teacher?->id;
            abort_if(
                $teacherId === null,
                422,
                'Akun Anda belum terhubung ke data guru (master). Hubungi admin sebelum memulihkan bank soal.'
            );

            if ($kartu && (int) $kartu->created_by !== (int) $request->user()->id) {
                abort(422, 'Kartu Soal pada backup bukan milik Anda. Hapus tautan kartu atau minta pemilik kartu memulihkannya.');
            }

            // Mapel pada berkas backup tetap tunduk pada penugasan guru.
            $subjectId = (int) ($header['subject_id'] ?? 0);
            if ($subjectId > 0) {
                abort_unless(
                    in_array($subjectId, $request->user()->teacher?->mapelDiampuIds() ?? [], true),
                    422,
                    'Anda hanya dapat memulihkan bank soal untuk mata pelajaran yang diampukan.'
                );
            }
        } else {
            // Staff bebas memilih guru pengampu dari berkas backup; guru tidak —
            // bank hasil restore milik guru yang memulihkan.
            $teacherId = isset($header['teacher_id']) ? (int) $header['teacher_id'] : null;
        }

        // Restore menulis butir sebanyak isi berkas — bank tertaut kartu tetap
        // tunduk pada rencana kartu, sama seperti jalur tambah butir lainnya.
        if ($kartu) {
            $rencana = $kartu->plannedCountsByType();
            $isiBackup = [];

            foreach ($butir as $q) {
                $tipe = QuestionType::fromLegacy($q['question_type'] ?? 'pg') ?? QuestionType::SINGLE_CHOICE;
                $bucket = Kartusoal::quotaKey($tipe->value);
                $isiBackup[$bucket] = ($isiBackup[$bucket] ?? 0) + 1;
            }

            foreach ($isiBackup as $bucket => $jumlah) {
                $planned = $rencana[$bucket] ?? 0;

                if ($jumlah > $planned) {
                    abort(422, "Jumlah butir pada backup melebihi rencana Kartu Soal untuk jenis soal ini (rencana: {$planned}, pada backup: {$jumlah}).");
                }
            }
        }

        // Nomor butir aktif unik per bank; nomor ganda di berkas backup harus ditolak
        // di awal alih-alih meledak sebagai error unique 500 di tengah transaksi.
        $nomorTerpakai = [];
        foreach ($butir as $i => $q) {
            $nomor = (int) ($q['number'] ?? ($i + 1));

            if (isset($nomorTerpakai[$nomor])) {
                abort(422, "Berkas backup memuat nomor butir ganda ({$nomor}). Perbaiki nomor sebelum memulihkan.");
            }

            $nomorTerpakai[$nomor] = true;
        }

        $hasil = DB::transaction(function () use ($header, $butir, $teacherId, $kartu) {
            $bank = QuestionBank::create([
                'code' => $header['code'],
                'name' => $header['name'],
                'subject_id' => $header['subject_id'] ?? null,
                'teacher_id' => $teacherId,
                'academic_year_id' => $header['academic_year_id'] ?? null,
                'academic_semester_id' => $header['academic_semester_id'] ?? null,
                'exam_type_id' => $header['exam_type_id'] ?? null,
                'level' => $header['level'] ?? null,
                'subtes_code' => $header['subtes_code'] ?? null,
                'kategori_bank' => $header['kategori_bank'] ?? 'reguler',
                'classrooms_scope' => $header['classrooms_scope'] ?? null,
                'kartu_soal_id' => $kartu?->id,
                // Bank tertaut kartu memakai rencana kartu, bukan quota_config backup.
                'quota_config' => $kartu ? $kartu->quotaConfigFromItems() : ($header['quota_config'] ?? null),
                // total_displayed & weight_pg NOT NULL dengan default, jadi jangan pernah
                // dikirim null: backup lama bisa saja tidak memuat kolomnya sama sekali.
                'total_displayed' => (int) ($header['total_displayed'] ?? 0),
                'weight_pg' => (int) ($header['weight_pg'] ?? 100),
                'kkm' => $header['kkm'] ?? 75,
                'options_count' => $header['options_count'] ?? 5,
                'is_active' => $header['is_active'] ?? true,
                'total_questions' => 0,
            ]);

            $tpDilepas = 0;
            $petaIdLamaBaru = [];
            $parentPending = [];

            foreach ($butir as $i => $q) {
                // TP dari backup harus tetap sah untuk mapel/periode/pemilik bank
                // hasil restore; yang tidak lolos dilepas, bukan disimpan sebagai
                // rujukan yang tidak berlaku.
                $tujuanId = isset($q['tujuan_pembelajaran_id']) ? (int) $q['tujuan_pembelajaran_id'] : null;
                if ($tujuanId && ! $this->tujuanValidForBank($bank, $tujuanId)) {
                    $tujuanId = null;
                    $tpDilepas++;
                }

                $question = Question::create([
                    'question_bank_id' => $bank->id,
                    'question_type' => QuestionType::fromLegacy($q['question_type'] ?? 'pg')
                        ?? QuestionType::SINGLE_CHOICE,
                    'number' => (int) ($q['number'] ?? ($i + 1)),
                    'content' => (string) $q['content'],
                    'stimulus' => $q['stimulus'] ?? null,
                    'tampilkan' => array_key_exists('tampilkan', $q) ? (bool) $q['tampilkan'] : true,
                    'display_order' => (int) ($q['display_order'] ?? 0),
                    'interaction_type' => $q['interaction_type'] ?? null,
                    'interaction_data' => $q['interaction_data'] ?? null,
                    'competency_target' => isset($q['competency_target']) ? mb_substr((string) $q['competency_target'], 0, 255) : null,
                    'dimensi_survei' => $q['dimensi_survei'] ?? null,
                    'arah_pernyataan' => $q['arah_pernyataan'] ?? null,
                    'audio_file' => $q['audio_file'] ?? null,
                    'options' => $q['options'] ?? null,
                    'answer_key' => $q['answer_key'] ?? null,
                    'weight' => $q['weight'] ?? 1.0,
                    'difficulty' => (int) ($q['difficulty'] ?? 2),
                    'bloom_level' => $q['bloom_level'] ?? null,
                    'tujuan_pembelajaran_id' => $tujuanId,
                ]);
                $this->catatAuditButir($question, 'RESTORE', 'Restore backup: butir #' . $question->number . ' bank ' . $bank->code);

                if (isset($q['id'])) {
                    $petaIdLamaBaru[(int) $q['id']] = (int) $question->id;
                }

                $parentPending[] = [
                    'id' => $question->id,
                    'parent_id_lama' => isset($q['parent_id']) ? (int) $q['parent_id'] : null,
                ];
            }

            // parent_id pada backup merujuk id soal bank LAMA — petakan ke id
            // butir hasil restore supaya tidak menggantung atau menunjuk bank lain.
            foreach ($parentPending as $info) {
                $parentBaru = $info['parent_id_lama'] !== null
                    ? ($petaIdLamaBaru[$info['parent_id_lama']] ?? null)
                    : null;

                if ($parentBaru !== null && $parentBaru !== $info['id']) {
                    Question::whereKey($info['id'])->update(['parent_id' => $parentBaru]);
                }
            }

            $bank->segarkanStatus();

            return ['bank' => $bank, 'tp_dilepas' => $tpDilepas];
        });

        $bank = $hasil['bank'];
        $pesan = "Bank {$bank->code} dipulihkan bersama ".count($butir).' butir soal.';

        if ($hasil['tp_dilepas'] > 0) {
            $pesan .= " {$hasil['tp_dilepas']} butir kehilangan Tujuan Pembelajaran karena tidak lagi sah untuk bank ini.";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'data' => $bank->load('questions'),
            ], 201);
        }

        return redirect()->route('cbt.question_banks.detail', $bank->id)->with('success', $pesan);
    }

    /**
     * Interactive Question Authoring Suite (CI4 parity: soal.php / buatsoal).
     */
    public function editorView(int $id, Request $request): View|RedirectResponse
    {
        $bank = QuestionBank::with([
            'subject',
            'teacher',
            'questions' => fn ($q) => $q->orderBy('number'),
            'examSchedules',
            'kartuSoal.items.tujuanPembelajaran',
            'kartuSoal.items.soal',
        ])->findOrFail($id);

        if (! $this->canAccessBank($bank)) {
            return redirect()->route('cbt.admin.bank_soal')
                ->with('error', 'Akses ditolak untuk bank soal ini.');
        }

        $questions = $bank->questions;
        $isLocked = $this->isBankLockedBySchedule($bank);

        // Bank survei (Karakter / Sulingjar) memakai editor pernyataan reflektif khusus
        // tanpa kunci jawaban benar/salah, bobot nilai, maupun taksonomi Bloom.
        if ($bank->isSurvey()) {
            $dimensiOptions = \App\Support\SurveiDimensi::dimensiUntuk((string) $bank->kategori_bank);
            $presetOpsi = \App\Support\SurveiDimensi::presetOpsi();
            $quotas = $bank->getPlannedQuotas();

            return view('cbt.banksoal.soal_survei', compact(
                'bank',
                'questions',
                'dimensiOptions',
                'presetOpsi',
                'quotas',
                'isLocked'
            ));
        }

        $activeType = (string) $request->query('tab', '1'); // 1=PG, 2=PGK, 3=Jodoh, 4=Isian, 5=Esai
        $activeNumber = (int) $request->query('no', 1);

        $allowedTypes = match ((int) $activeType) {
            1 => ['pg'],
            2 => ['pgk', 'pgkk'],
            3 => ['jodohkan'],
            4 => ['isian'],
            5 => ['esai'],
            default => ['pg'],
        };

        $currentQuestion = $questions->first(function ($q) use ($activeNumber, $allowedTypes) {
            return (int) $q->number === $activeNumber
                && in_array($q->question_type?->value ?? (string) $q->question_type, $allowedTypes, true);
        });

        $quotas = $bank->getPlannedQuotas();
        if ($bank->kartuSoal) {
            $plannedKartu = $bank->kartuSoal->plannedCountsByType();
            $quotas['jml_pg'] = (int) ($plannedKartu['pg'] ?? $quotas['jml_pg']);
            $quotas['jml_kompleks'] = (int) ($plannedKartu['pgk'] ?? $quotas['jml_kompleks']);
            $quotas['jml_jodohkan'] = (int) ($plannedKartu['jodohkan'] ?? $quotas['jml_jodohkan']);
            $quotas['jml_isian'] = (int) ($plannedKartu['isian'] ?? $quotas['jml_isian']);
            $quotas['jml_esai'] = (int) ($plannedKartu['esai'] ?? $quotas['jml_esai']);
        }
        $targetTotal = $bank->getTotalTargetCount();
        if ($targetTotal <= 0) {
            $targetTotal = max(10, $questions->count());
        }

        $bloomLevels = [
            'C1' => 'C1 - Mengingat (Remember)',
            'C2' => 'C2 - Memahami (Understand)',
            'C3' => 'C3 - Mengaplikasikan (Apply)',
            'C4' => 'C4 - Menganalisis (Analyze)',
            'C5' => 'C5 - Mengevaluasi (Evaluate)',
            'C6' => 'C6 - Mencipta (Create)',
        ];

        $isLocked = $this->isBankLockedBySchedule($bank);

        $tujuanList = CapaianPembelajaran::query()
            ->cocokUntuk($bank->subject_id ?: null, $bank->academic_year_id ?: null, $bank->academic_semester_id ?: null)
            ->dipakaiOleh($bank->teacher_id ? (int) $bank->teacher_id : null)
            ->orderBy('kode')
            ->get(['id', 'kode', 'deskripsi', 'tingkat', 'fase']);

        // Daftar pilihan memakai definisi yang sama dengan gerbang simpan
        // (tujuanValidForBank): TP bertingkat hanya ditawarkan bila cocok
        // dengan level bank — atau level kartu tertaut bila bank tanpa level.
        $levelBank = trim((string) ($bank->level ?: $bank->kartuSoal?->level ?? ''));

        if ($levelBank !== '') {
            $tujuanList = $tujuanList
                ->filter(fn (CapaianPembelajaran $tp) => CapaianPembelajaran::cocokUntukKelas($tp->tingkat, $tp->fase, $levelBank))
                ->values();
        }

        $kartuItemsBySlot = [];
        $kartuJudul = $bank->kartuSoal?->judul ? (string) $bank->kartuSoal->judul : '';

        if ($bank->kartuSoal) {
            $ordinalPerTipe = [];
            $sortedKartuItems = $bank->kartuSoal->items
                ->sortBy(fn ($it) => (int) ($it->nomor ?? 0))
                ->values();

            foreach ($sortedKartuItems as $kItem) {
                $kMeta = $this->ekstrakMetaKartuItem($kItem, $bank);
                $kTypeEnum = \App\Enums\QuestionType::fromLegacy($kMeta['question_type']);
                $kLegacyType = $kTypeEnum?->toLegacyId() ?? 1;

                // Indeks 1: nomor asli di kartu soal (mis. 2_21 untuk PGK nomor global 21).
                if ($kItem->nomor) {
                    $slotKey = "{$kLegacyType}_{$kItem->nomor}";
                    if (! isset($kartuItemsBySlot[$slotKey])) {
                        $kartuItemsBySlot[$slotKey] = $kMeta;
                    }
                }

                // Indeks 2: urutan lokal 1-based per jenis soal (mis. 2_1, 3_1, 4_1, 5_1)
                // supaya tab PGK/Jodohkan/Isian/Uraian yang belum berisi soal tetap menemukan
                // indikator dan TP dari item kartu soal terkait.
                $ordinalPerTipe[$kLegacyType] = ($ordinalPerTipe[$kLegacyType] ?? 0) + 1;
                $ordinalKey = "{$kLegacyType}_{$ordinalPerTipe[$kLegacyType]}";
                if (! isset($kartuItemsBySlot[$ordinalKey])) {
                    $kartuItemsBySlot[$ordinalKey] = $kMeta;
                }

                // Indeks 3: jika item sudah tertaut ke soal di bank ini dengan nomor berbeda,
                // indeks juga pada slot soal aktual supaya editor tetap menemukannya.
                if ($kItem->soal && (int) $kItem->soal->question_bank_id === (int) $bank->id) {
                    $sLegacy = $kItem->soal->question_type?->toLegacyId() ?? $kLegacyType;
                    $kartuItemsBySlot["{$sLegacy}_{$kItem->soal->number}"] = $kMeta;
                }
            }
        }

        return view('cbt.banksoal.soal', compact(
            'bank',
            'questions',
            'activeType',
            'activeNumber',
            'currentQuestion',
            'quotas',
            'targetTotal',
            'bloomLevels',
            'tujuanList',
            'isLocked',
            'kartuItemsBySlot',
            'kartuJudul'
        ));
    }

    /**
     * Get Complete Detail of Question Bank; dipakai ekspor Word (cbt-word-export.js).
     */
    public function getDetailJson(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id, [
            'questions' => fn ($q) => $q->orderBy('number'),
            'subject',
            'teacher',
            'kartuSoal',
            'examType',
            'academicYear',
            'academicSemester',
        ]);

        $setting = AppSetting::instance();
        $classrooms = Classroom::all();

        $soalsData = [];
        foreach ($bank->questions as $q) {
            $options = $q->options ?? [];
            $opsiA = $options['a'] ?? ($options['opsi_a'] ?? ($options[0] ?? ''));
            $opsiB = $options['b'] ?? ($options['opsi_b'] ?? ($options[1] ?? ''));
            $opsiC = $options['c'] ?? ($options['opsi_c'] ?? ($options[2] ?? ''));
            $opsiD = $options['d'] ?? ($options['opsi_d'] ?? ($options[3] ?? ''));
            $opsiE = $options['e'] ?? ($options['opsi_e'] ?? ($options[4] ?? ''));

            $jawaban = $q->answer_key;
            if (is_array($jawaban) && count($jawaban) === 1 && isset($jawaban[0])) {
                $jawaban = $jawaban[0];
            }

            $soalsData[] = [
                'id_soal' => $q->id,
                'bank_id' => $q->question_bank_id,
                'nomor_soal' => $q->number,
                'jenis' => $q->question_type->toLegacyId(),
                'question_type' => $q->question_type->value,
                'soal' => $q->content,
                'opsi_a' => $opsiA,
                'opsi_b' => $opsiB,
                'opsi_c' => $opsiC,
                'opsi_d' => $opsiD,
                'opsi_e' => $opsiE,
                'options' => $options,
                'jawaban' => $jawaban,
                'answer_key' => $q->answer_key,
                'bobot' => (float) $q->weight,
                'tingkat' => $q->difficulty,
                'tampilkan' => (int) (bool) $q->tampilkan,
            ];
        }

        $quotas = $bank->getPlannedQuotas();

        $bankData = [
            'id_bank' => $bank->id,
            'id' => $bank->id,
            'bank_kode' => $bank->code,
            'code' => $bank->code,
            'nama_mapel' => $bank->subject?->name ?? 'Mata Pelajaran',
            'nama_guru' => $bank->teacher?->name ?? 'Admin',
            'bank_level' => $bank->level,
            'level' => $bank->level,
            'bank_kelas' => $bank->classrooms_scope,
            // Bank tidak punya kolom durasi sendiri; ambil dari jadwal pertama yang memakainya.
            'alokasi_waktu' => (int) ($bank->examSchedules()->value('duration_minutes') ?: 90),
            'duration' => (int) ($bank->examSchedules()->value('duration_minutes') ?: 90),
            'opsi' => (int) ($bank->options_count ?? 5),
            'total_options' => (int) ($bank->options_count ?? 5),
            'kkm' => $bank->kkm ?? 75,
            'status_soal' => $bank->status_soal ?? 0,
            'tampil_pg' => $quotas['tampil_pg'] ?? ($quotas['pg']['tampil'] ?? 0),
            'bobot_pg' => $quotas['bobot_pg'] ?? ($quotas['pg']['bobot'] ?? 0),
            'tampil_kompleks' => $quotas['tampil_kompleks'] ?? ($quotas['pgk']['tampil'] ?? 0),
            'bobot_kompleks' => $quotas['bobot_kompleks'] ?? ($quotas['pgk']['bobot'] ?? 0),
            'tampil_jodohkan' => $quotas['tampil_jodohkan'] ?? ($quotas['jodohkan']['tampil'] ?? 0),
            'bobot_jodohkan' => $quotas['bobot_jodohkan'] ?? ($quotas['jodohkan']['bobot'] ?? 0),
            'tampil_isian' => $quotas['tampil_isian'] ?? ($quotas['isian']['tampil'] ?? 0),
            'bobot_isian' => $quotas['bobot_isian'] ?? ($quotas['isian']['bobot'] ?? 0),
            'tampil_esai' => $quotas['tampil_esai'] ?? ($quotas['esai']['tampil'] ?? 0),
            'bobot_esai' => $quotas['bobot_esai'] ?? ($quotas['esai']['bobot'] ?? 0),
            'subject' => $bank->subject,
            'teacher' => $bank->teacher,
        ];

        return response()->json([
            'success' => true,
            'bank' => $bankData,
            'soals' => $soalsData,
            'kelas' => $classrooms,
            'setting' => $setting,
            'tp' => [
                'id_tp' => $bank->academic_year_id ?? 1,
                'tahun' => $bank->academicYear?->name ?? '2025/2026',
            ],
            'smt' => [
                'id_smt' => $bank->academic_semester_id ?? 1,
                'nama_smt' => $bank->academicSemester?->name ?? 'SEMESTER GANJIL',
            ],
            'total_siswa' => 0,
        ]);
    }

    /**
     * Check sync status with Kartu Soal (CI4 Parity: api-check-sync)
     */
    public function checkSyncStatus(int $id): JsonResponse
    {
        $bank = $this->bankBerwenang($id, ['kartuSoal.items.soal', 'questions']);
        $hasKartu = (bool) $bank->kartu_soal_id && $bank->kartuSoal;

        if (! $hasKartu) {
            return response()->json([
                'status' => true,
                'data' => [
                    'has_kartu_soal' => false,
                    'kartu_synced' => true,
                    'needs_sync' => false,
                    'message' => 'Bank soal tidak terhubung ke Kartu Soal.',
                ],
            ]);
        }

        $kartu = $bank->kartuSoal;
        $kartuItemsCount = $kartu->items ? $kartu->items->count() : 0;
        $actualQuestionsCount = $bank->questions->count();

        // Sinkronisasi tidak lagi hanya menghitung jumlah: tiap item kartu dicek
        // terhadap butir bank yang cocok, dan isi yang berbeda ikut melaporkan
        // konflik — bank dengan jumlah sama tetapi tipe/isi/TP salah tidak boleh
        // lagi dilaporkan "synced".
        //
        // Nomor aktif unik per bank lintas jenis. Item yang sudah tertaut dicocokkan
        // lewat soal_id karena sinkronisasi dapat menggeser nomornya bila nomor
        // kartu sudah dipakai jenis lain; item tanpa tautan dicari lewat nomor.
        $soalPerId = $bank->questions->keyBy(fn (Question $q) => (int) $q->id);
        $soalPerNomor = $bank->questions->keyBy(fn (Question $q) => (int) $q->number);

        $nomorKosong = 0;
        $isiBerbeda = 0;
        $tpBerbeda = 0;

        foreach ($kartu->items as $idx => $item) {
            $sumber = $item->asQuestion();

            if (! $sumber || trim(strip_tags((string) $sumber->content)) === '') {
                continue;
            }

            $nomor = (int) ($item->nomor ?: $idx + 1);
            $bucket = Kartusoal::quotaKey($sumber->question_type?->value ?? 'pg');
            $cocok = $item->soal_id ? $soalPerId->get((int) $item->soal_id) : null;

            if (! $cocok) {
                $kandidat = $soalPerNomor->get($nomor);
                $cocok = ($kandidat && Kartusoal::quotaKey(QuestionBank::tipeNilai($kandidat->question_type)) === $bucket)
                    ? $kandidat
                    : null;
            }

            if (! $cocok) {
                $nomorKosong++;

                continue;
            }

            $isiBank = trim(strip_tags((string) $cocok->content));
            $isiKartu = trim(strip_tags((string) $sumber->content));

            if ($isiBank !== '' && $isiBank !== $isiKartu) {
                $isiBerbeda++;
            }

            // Konflik TP ikut dilaporkan: isi yang sama dengan TP berbeda tetap
            // belum tersinkron, karena TP butir bank tidak pernah diperbaiki
            // sinkronisasi (slot terisi dilewati) — pemakai harus tahu.
            $tpKartu = (int) ($sumber->tujuan_pembelajaran_id ?? 0);

            if ($tpKartu > 0 && (int) ($cocok->tujuan_pembelajaran_id ?? 0) !== $tpKartu) {
                $tpBerbeda++;
            }
        }

        $needsSync = $kartuItemsCount !== $actualQuestionsCount
            || $nomorKosong > 0
            || $isiBerbeda > 0
            || $tpBerbeda > 0;

        return response()->json([
            'status' => true,
            'data' => [
                'has_kartu_soal' => true,
                'kartu_synced' => ! $needsSync,
                'kartu_judul' => $kartu->judul ?? 'Kartu Soal',
                'needs_sync' => $needsSync,
                'kartu_items_count' => $kartuItemsCount,
                'actual_questions_count' => $actualQuestionsCount,
                'nomor_kosong' => $nomorKosong,
                'isi_berbeda' => $isiBerbeda,
                'tp_berbeda' => $tpBerbeda,
            ],
        ]);
    }

    /**
     * Sync Question Bank items with Kartu Soal (CI4 Parity: api-sync-kartu)
     */
    public function syncKartu(Request $request): JsonResponse
    {
        $bankId = (int) ($request->input('id_bank') ?? $request->input('bank_id'));
        $bank = $this->bankBerwenang($bankId, ['kartuSoal.items.soal']);

        if (! $bank->kartu_soal_id || ! $bank->kartuSoal) {
            return response()->json([
                'status' => false,
                'message' => 'Bank soal ini belum dihubungkan dengan kartu soal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'status' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian. Butir baru dari kartu soal tidak bisa ditambahkan.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $kartu = $bank->kartuSoal;
        $bertambah = 0;
        $sudahAda = 0;
        $tanpaIsi = 0;
        $tpDilepas = 0;

        // Bank hanya boleh lahir/diperbarui dari kartu yang sudah disetujui; kartu
        // draft/revisi/submitted masih berubah dan butirnya belum final.
        if ((string) $kartu->status !== 'approved') {
            return response()->json([
                'status' => false,
                'message' => 'Kartu soal belum disetujui. Sinkronisasi hanya dapat dilakukan dari kartu soal berstatus approved.',
                'status_kartu' => $kartu->status,
            ], 422);
        }

        // Nomor aktif unik per bank lintas semua jenis: nomor yang sudah dipegang
        // butir hidup tidak ditimpa. Slot pencarian tetap menyaring jenis agar baris
        // terhapus lunak hanya dipulihkan untuk jenis yang sama; PGK/PGKK berbagi
        // satu bucket kuota.
        $tipePerBucket = [
            'pg' => ['pg'],
            'pgk' => ['pgk', 'pgkk'],
            'jodohkan' => ['jodohkan'],
            'isian' => ['isian'],
            'esai' => ['esai'],
        ];

        $numbering = app(\App\Services\QuestionNumberingService::class);

        DB::beginTransaction();
        try {
            foreach ($kartu->items as $idx => $item) {
                // Nomor dan seluruh isi butir diambil dari item kisi-kisi lewat asQuestion(),
                // jalur yang sama dengan generator bank.
                $sumber = $item->asQuestion();
                $nomor = (int) ($item->nomor ?: $idx + 1);

                if (! $sumber || trim(strip_tags((string) $sumber->content)) === '') {
                    $tanpaIsi++;

                    continue;
                }

                $tipeBucket = $numbering->bucketTypes($sumber->question_type ?? 'pg');

                // TP efektif wajib sah untuk bank ini sebelum dedup: dedup membandingkan
                // (konten, TP), jadi TP yang akan dilepas harus sudah diketahui kosong.
                $tujuanId = $sumber->tujuan_pembelajaran_id ? (int) $sumber->tujuan_pembelajaran_id : null;
                $tpTidakSah = false;
                if ($tujuanId && ! $this->tujuanValidForBank($bank, $tujuanId)) {
                    $tujuanId = null;
                    $tpTidakSah = true;
                }

                // 1) Idempoten lewat tautan item kisi-kisi (soal_id) bila masih hidup
                //    di bank ini DAN item memang tertaut ke bank ini.
                if ($item->soal_id && Question::where('question_bank_id', $bank->id)
                    ->where('id', $item->soal_id)
                    ->exists()) {
                    $sudahAda++;

                    continue;
                }

                // Tautan yang menunjuk soal di bank LAIN (atau soal yang sudah hilang)
                // tidak dianggap selesai: butir ini harus dibuatkan soal di bank ini dan
                // item ditautkan ulang ke soal baru tersebut.
                $perluTautUlang = true;

                // 2) Cegah duplikasi konten ternormalisasi pada bucket jenis yang sama
                //    dan TP efektif yang sama — isi sama untuk TP berbeda adalah butir sah.
                $dupKonten = $numbering->findDuplicateByContentAndTp(
                    $bank->id,
                    (string) $sumber->content,
                    $sumber->question_type,
                    $tujuanId
                );
                if ($dupKonten) {
                    if ($perluTautUlang) {
                        $this->tautkanKartuItemKeSoal($item, $bank, $dupKonten, true);
                    }
                    $sudahAda++;

                    continue;
                }

                // 3) withTrashed ikut diperiksa pada slot (nomor, bucket jenis):
                //    baris yang dihapus lunak dipulihkan alih-alih diduplikasi.
                $question = Question::withTrashed()
                    ->where('question_bank_id', $bank->id)
                    ->where('number', $nomor)
                    ->whereIn('question_type', $tipeBucket)
                    ->first();

                // Slot yang masih hidup tidak pernah ditimpa.
                if ($question && ! $question->trashed()) {
                    $sudahAda++;

                    continue;
                }

                // TP disalin hanya bila masih sah untuk mapel/periode/pemilik bank.
                if ($tpTidakSah) {
                    $tpDilepas++;
                }

                $isi = [
                    'question_type' => $sumber->question_type,
                    'content' => $sumber->content,
                    'audio_file' => $sumber->audio_file,
                    'options' => $sumber->options,
                    'answer_key' => $sumber->answer_key,
                    'weight' => $sumber->weight ?? 1.00,
                    'difficulty' => (int) ($sumber->difficulty ?? 2),
                    'bloom_level' => $sumber->bloom_level,
                    'competency_target' => $sumber->competency_target
                        ? mb_substr((string) $sumber->competency_target, 0, 255)
                        : null,
                    'tujuan_pembelajaran_id' => $tujuanId,
                ];

                if ($question) {
                    // Pulihkan baris soft-deleted: deleted_at diisi langsung karena
                    // bukan atribut fillable. Bila nomor aslinya kini sudah dipegang
                    // butir hidup jenis lain, pindahkan ke nomor bebas berikutnya.
                    $question->deleted_at = null;
                    $nomorTerpakai = Question::where('question_bank_id', $bank->id)
                        ->where('number', $nomor)
                        ->whereKeyNot($question->id)
                        ->exists();
                    if ($nomorTerpakai) {
                        $question->number = $numbering->allocateAvailableNumber($bank->id, $nomor);
                    }
                    $question->fill($isi);
                    $question->save();
                    $this->catatAuditButir($question, 'RESTORE', 'Sinkron kartu soal: butir #' . $question->number . ' bank ' . $bank->code);
                } else {
                    // Pastikan nomor baru tidak menabrak nomor global butir tipe lain.
                    $nomorBaru = $numbering->allocateAvailableNumber($bank->id, $nomor);
                    $question = Question::create($isi + [
                        'question_bank_id' => $bank->id,
                        'number' => $nomorBaru,
                    ]);
                    $this->catatAuditButir($question, 'CREATE', 'Sinkron kartu soal: butir #' . $question->number . ' bank ' . $bank->code);
                }

                if ($perluTautUlang) {
                    $this->tautkanKartuItemKeSoal($item, $bank, $question, true);
                }

                $bertambah++;
            }

            // Counter, kuota, dan status dihitung ulang dari isi aktual — sinkron
            // tidak lagi menyentuh total_questions secara manual.
            $bank->segarkanStatus();

            DB::commit();

            $ringkasan = "Sinkronisasi selesai: {$bertambah} butir baru dibuat dari kisi-kisi.";

            if ($sudahAda > 0) {
                $ringkasan .= " {$sudahAda} nomor sudah terisi dan tidak diubah.";
            }

            if ($tanpaIsi > 0) {
                $ringkasan .= " {$tanpaIsi} item kisi-kisi belum punya isi butir.";
            }

            if ($tpDilepas > 0) {
                $ringkasan .= " {$tpDilepas} butir kehilangan Tujuan Pembelajaran karena tidak lagi sah untuk bank ini.";
            }

            \App\Models\KartusoalAudit::create([
                'kartu_soal_id' => $kartu->id,
                'user_id' => $request->user()?->id,
                'aksi' => 'SYNC_BANK',
                'detail' => $ringkasan.' (bank '.$bank->code.')',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'waktu' => now(),
            ]);

            return response()->json([
                'status' => true,
                'success' => true,
                'message' => $ringkasan,
                'bertambah' => $bertambah,
                'sudah_ada' => $sudahAda,
                'tanpa_isi' => $tanpaIsi,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            \Illuminate\Support\Facades\Log::error('syncKartu gagal', ['bank_id' => $bank->id ?? null, 'exception' => $e]);

            return response()->json([
                'status' => false,
                'message' => 'Gagal sinkronisasi kartu soal. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Reorder Questions (CI4 Parity: Drag-and-drop table row reorder)
     *
     * Nomor baru selalu hasil penataan ulang nomor yang sudah dipakai baris yang
     * diseret. Klien tidak lagi mengirim nomor: tab detail memuat satu tipe soal
     * saja, jadi nomor kiriman klien (idx + 1) dulu menabrak nomor butir tipe lain
     * di bank yang sama.
     */
    public function reorderQuestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'min:1'],
            'question_ids' => ['required', 'array', 'min:2', 'max:500'],
            'question_ids.*' => ['required', 'integer', 'min:1'],
        ], [
            'question_ids.min' => 'Pilih minimal dua butir soal untuk mengubah urutan.',
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian. Urutan butir tidak bisa diubah.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $idButir = collect($validated['question_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // Hanya butir milik bank ini yang boleh ditata ulang; id asing membuat
        // jumlah hasil baca lebih kecil dari id yang diminta.
        $butir = Question::where('question_bank_id', $bank->id)
            ->whereIn('id', $idButir)
            ->get()
            ->keyBy('id');

        if ($butir->count() !== $idButir->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Ada butir soal yang bukan milik bank soal ini.',
            ], 422);
        }

        $slotNomor = $butir->pluck('number')->map(fn ($n) => (int) $n)->sort()->values();

        DB::transaction(function () use ($idButir, $slotNomor, $butir, $bank) {
            // Dua tahap: nomor aktif unik per bank, jadi menukar nomor langsung
            // (1 <-> 2) menabrak unique index. Pindahkan dulu ke nomor sementara
            // di atas nomor tertinggi, lalu tulis nomor final.
            $nomorSementara = (int) Question::where('question_bank_id', $bank->id)->max('number') + 1;

            foreach ($idButir as $i => $id) {
                $question = $butir->get($id);
                $nomorBaru = (int) $slotNomor[$i];

                if ((int) $question->number !== $nomorBaru) {
                    $question->update(['number' => $nomorSementara + $i]);
                }
            }

            foreach ($idButir as $i => $id) {
                $question = $butir->get($id);
                $nomorBaru = (int) $slotNomor[$i];

                if ((int) $question->number !== $nomorBaru) {
                    $question->update(['number' => $nomorBaru]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Urutan butir soal berhasil diperbarui.',
            'questions' => $butir->map(fn (Question $q) => [
                'id' => $q->id,
                'number' => (int) $q->number,
            ])->values(),
        ]);
    }

    /**
     * Pilih butir yang dikirim ke ujian (port CI4 Cbtbanksoal::saveSelected).
     *
     * Bedanya dengan aslinya dan alasannya:
     * - Kesamaan jumlah terpilih dengan kuota tampil ditegakkan di server. CI4 hanya
     *   memeriksa di browser (detail.php: `checked !== parseInt(jmlPgTampil)`), jadi
     *   permintaan yang dikirim langsung bisa membuat bank "selesai" dengan jumlah
     *   butir ujian yang salah.
     * - Id yang bukan milik kelompok jenis ini ditolak. CI4 me-reset per (bank, jenis)
     *   lalu menyalakan id tanpa filter jenis, sehingga id silang bisa menyalakan
     *   butir jenis lain di atas kuotanya.
     * - Hanya `status_soal` yang disinkronkan; port ini tidak punya kolom `status`
     *   ganda pada question_banks.
     */
    public function saveTampilkan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'min:1'],
            'jenis' => ['required', 'integer'],
            'soal' => ['nullable', 'array', 'max:500'],
            'soal.*' => ['required', 'integer', 'min:1'],
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);

        $kelompok = QuestionBank::kelompokTampilDariJenis((int) $validated['jenis']);

        if (! $kelompok) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis soal tidak dikenal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian. Butir yang dikirim ke ujian tidak bisa diubah.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $terpilih = collect($validated['soal'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $butirBank = Question::where('question_bank_id', $bank->id)
            ->whereIn('id', $terpilih)
            ->pluck('question_type', 'id');

        if ($butirBank->count() !== $terpilih->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Ada butir soal yang bukan milik bank soal ini.',
            ], 422);
        }

        $salahJenis = $butirBank
            ->filter(fn ($tipe) => Kartusoal::quotaKey(QuestionBank::tipeNilai($tipe)) !== $kelompok['bucket'])
            ->count();

        if ($salahJenis > 0) {
            return response()->json([
                'success' => false,
                'message' => "Ada butir yang bukan jenis {$kelompok['nama']}. Pilih butir dari tab yang sama.",
            ], 422);
        }

        $tersimpan = Question::where('question_bank_id', $bank->id)
            ->whereIn('question_type', $kelompok['tipe'])
            ->count();

        $target = $bank->targetTampil((int) $kelompok['jenis']);

        if ($target > 0 && $target > $tersimpan) {
            return response()->json([
                'success' => false,
                'message' => "Kuota tampil {$kelompok['nama']} ({$target} butir) melebihi butir tersimpan ({$tersimpan}). Tambah butir dulu di editor soal.",
            ], 422);
        }

        if ($target > 0 && $terpilih->count() !== $target) {
            return response()->json([
                'success' => false,
                'message' => "Butir {$kelompok['nama']} terpilih harus tepat {$target} sesuai kuota tampil (terkirim: {$terpilih->count()}).",
            ], 422);
        }

        // Jangan pernah meninggalkan bank tanpa satu pun butir: jadwal yang menunjuk
        // bank ini akan mengirim ujian kosong, dan itu baru terlihat saat siswa masuk.
        $tampilSekarang = $bank->hitungTampil();
        $proyeksiTampil = array_sum($tampilSekarang)
            - ($tampilSekarang[$kelompok['bucket']] ?? 0)
            + $terpilih->count();

        if ($proyeksiTampil === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Setidaknya satu butir harus tetap dikirim ke ujian — jadwal pada bank ini akan berisi nol soal.',
            ], 422);
        }

        DB::transaction(function () use ($bank, $kelompok, $terpilih) {
            Question::where('question_bank_id', $bank->id)
                ->whereIn('question_type', $kelompok['tipe'])
                ->update(['tampilkan' => false]);

            if ($terpilih->isNotEmpty()) {
                Question::where('question_bank_id', $bank->id)
                    ->whereIn('id', $terpilih)
                    ->update(['tampilkan' => true]);
            }
        });

        $cek = $bank->periksaKelengkapanTampil();
        $bank->segarkanStatus();
        $statusBaru = (int) $bank->status_soal;

        return response()->json([
            'success' => true,
            'status' => true,
            'message' => 'Butir yang dikirim ke ujian berhasil disimpan.',
            'check' => $terpilih->count(),
            'target' => $target,
            'bank_selesai' => $cek['selesai'],
            'status_soal' => $statusBaru,
            'rincian' => $cek['rincian'],
            'total_tampil' => $bank->totalTampil(),
        ]);
    }

    /**
     * Pratinjau cetak Naskah Soal (Portrait A4).
     */
    public function cetakNaskah(int $id, Request $request): View
    {
        $data = $this->siapkanDataCetakBank($id);
        $embed = $request->boolean('embed');
        $standalone = $request->boolean('standalone');

        if ($embed || $standalone) {
            $data['embed'] = $embed;

            return view('cbt.banksoal.cetak.naskah', $data);
        }

        $data['aktifDoc'] = 'naskah';
        $data['docUrl'] = route('cbt.question_banks.cetak_naskah', $id);

        return view('cbt.banksoal.cetak.preview', $data);
    }

    /**
     * Pratinjau cetak Kisi-Kisi Penulisan Soal (Landscape A4).
     */
    public function cetakKisiKisi(int $id, Request $request): View
    {
        $data = $this->siapkanDataCetakBank($id);
        $embed = $request->boolean('embed');
        $standalone = $request->boolean('standalone');

        if ($embed || $standalone) {
            $data['embed'] = $embed;

            return view('cbt.banksoal.cetak.kisi_kisi', $data);
        }

        $data['aktifDoc'] = 'kisi_kisi';
        $data['docUrl'] = route('cbt.question_banks.cetak_kisi_kisi', $id);

        return view('cbt.banksoal.cetak.preview', $data);
    }

    /**
     * Pratinjau cetak Kartu Telaah Soal Asesmen / Kartu Soal (Portrait A4).
     */
    public function cetakKartuSoal(int $id, Request $request): View
    {
        $data = $this->siapkanDataCetakBank($id);
        $embed = $request->boolean('embed');
        $standalone = $request->boolean('standalone');

        if ($embed || $standalone) {
            $data['embed'] = $embed;

            return view('cbt.banksoal.cetak.kartu_soal', $data);
        }

        $data['aktifDoc'] = 'kartu_soal';
        $data['docUrl'] = route('cbt.question_banks.cetak_kartu_soal', $id);

        return view('cbt.banksoal.cetak.preview', $data);
    }

    /**
     * Muat bank soal beserta relasi untuk seluruh dokumen cetak (Naskah, Kisi-kisi, Kartu Soal).
     *
     * @return array<string, mixed>
     */
    private function siapkanDataCetakBank(int $id): array
    {
        $bank = $this->bankBerwenang($id, [
            'subject',
            'teacher',
            'examType',
            'academicYear',
            'academicSemester',
            'examSchedules',
            'questions' => fn ($q) => $q->orderBy('number'),
            'questions.tujuanPembelajaran',
            'kartuSoal.items' => fn ($q) => $q->orderBy('nomor'),
            'kartuSoal.items.tujuanPembelajaran',
            'kartuSoal.items.soal',
        ]);

        $setting = AppSetting::instance();
        $questions = $bank->questions->values();
        $kartuItems = $bank->kartuSoal?->items ?? collect();

        $kartuByBankSoal = [];
        $kartuBySoalId = [];
        $kartuByBankNomorTipe = [];
        $kartuByBankOrdinal = [];
        $kartuByFallbackNomorTipe = [];
        $kartuByFallbackOrdinal = [];
        $ordinalByTipe = [];
        $ordinalByTipeFallback = [];
        $bankKartuIds = $bank->kartu_soal_id
            ? QuestionBank::where('kartu_soal_id', $bank->kartu_soal_id)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];

        foreach ($kartuItems as $item) {
            $tipe = strtolower(trim((string) $item->resolved_question_type));
            $bankItem = (int) ($item->bank_id ?? 0);
            $milikBank = $bankItem === (int) $bank->id;

            // Fallback terbatas: item bank sumber (bukan paket lain milik kartu ini).
            $bolehFallback = $bankItem === 0 || ! in_array($bankItem, $bankKartuIds, true);

            if ($item->soal_id) {
                if ($milikBank) {
                    $kartuByBankSoal[(int) $item->soal_id] = $item;
                }
                if ($bolehFallback) {
                    $kartuBySoalId[(int) $item->soal_id] = $item;
                }
            }

            $ordinalByTipe[$tipe] = ($ordinalByTipe[$tipe] ?? 0) + 1;
            if ($milikBank) {
                if ($item->nomor) {
                    $kartuByBankNomorTipe["{$tipe}_{$item->nomor}"] = $item;
                }
                $kartuByBankOrdinal["{$tipe}_ord_{$ordinalByTipe[$tipe]}"] = $item;
            }

            if ($bolehFallback) {
                if ($item->nomor) {
                    $kartuByFallbackNomorTipe["{$tipe}_{$item->nomor}"] = $item;
                }
                $ordinalByTipeFallback[$tipe] = ($ordinalByTipeFallback[$tipe] ?? 0) + 1;
                $kartuByFallbackOrdinal["{$tipe}_ord_{$ordinalByTipeFallback[$tipe]}"] = $item;
            }
        }

        $labelBentuk = [
            'pg' => 'Pilihan Ganda',
            'pgk' => 'PG Kompleks',
            'pgkk' => 'PG Kompleks (Benar/Salah)',
            'jodohkan' => 'Menjodohkan',
            'isian' => 'Isian Singkat',
            'esai' => 'Uraian',
        ];
        $kodeBentuk = [
            'pg' => 'PG',
            'pgk' => 'PGK',
            'pgkk' => 'PGK-BS',
            'jodohkan' => 'JODOH',
            'isian' => 'ISIAN',
            'esai' => 'URAIAN',
        ];
        $labelBloom = [
            'C1' => 'L1 (C1 - Mengingat)',
            'C2' => 'L1 (C2 - Memahami)',
            'C3' => 'L2 (C3 - Menerapkan)',
            'C4' => 'L3 (C4 - Menganalisis)',
            'C5' => 'L3 (C5 - Mengevaluasi)',
            'C6' => 'L3 (C6 - Mencipta)',
        ];

        $ordinalQ = [];
        $rows = [];
        foreach ($questions as $idx => $q) {
            $tipe = strtolower(trim((string) ($q->question_type?->value ?? $q->question_type ?? 'pg')));
            $ordinalQ[$tipe] = ($ordinalQ[$tipe] ?? 0) + 1;

            $kItem = $kartuByBankSoal[(int) $q->id]
                ?? $kartuBySoalId[(int) $q->id]
                ?? $kartuByBankNomorTipe["{$tipe}_{$q->number}"]
                ?? $kartuByBankOrdinal["{$tipe}_ord_{$ordinalQ[$tipe]}"]
                ?? $kartuByFallbackNomorTipe["{$tipe}_{$q->number}"]
                ?? $kartuByFallbackOrdinal["{$tipe}_ord_{$ordinalQ[$tipe]}"]
                ?? null;

            $tp = $q->tujuanPembelajaran ?: $kItem?->tujuanPembelajaran;
            $cpTeks = '';
            $tpTeks = '';
            if ($tp) {
                $tpTeks = trim((string) ($tp->deskripsi ?? ''));
                $elemen = trim((string) ($tp->elemen ?? ''), "[] \t\n\r\0\x0B");
                $cpDesc = trim((string) ($tp->capaian_pembelajaran ?? ''));
                if ($cpDesc !== '') {
                    $cpTeks = ($elemen !== '' ? "[{$elemen}] " : '').$cpDesc;
                } elseif ($tp->kode) {
                    $cpTeks = trim(($elemen !== '' ? "[{$elemen}] " : '').$tp->kode.' — '.$tpTeks);
                }
            }

            $bloom = strtoupper(trim((string) ($q->bloom_level ?: $kItem?->level_kognitif ?: '')));
            $levelLabel = $labelBloom[$bloom] ?? ($bloom !== '' ? $bloom : '—');
            $lingkup = trim((string) ($kItem?->materi ?? ($tp?->kode ?? '')));
            $indikator = trim((string) ($q->competency_target ?: $kItem?->indikator_soal ?: '—'));
            $pembahasan = trim((string) ($kItem?->pembahasan ?? ''));

            $rows[] = [
                'no' => $idx + 1,
                'nomor_soal' => (int) ($q->number ?: ($idx + 1)),
                'question' => $q,
                'kartu_item' => $kItem,
                'tipe' => $tipe,
                'bentuk_label' => $labelBentuk[$tipe] ?? strtoupper($tipe),
                'bentuk_kode' => $kodeBentuk[$tipe] ?? strtoupper($tipe),
                'cp' => $cpTeks !== '' ? $cpTeks : '—',
                'tp' => $tpTeks !== '' ? $tpTeks : '—',
                'lingkup_materi' => $lingkup !== '' ? $lingkup : '—',
                'indikator' => $indikator,
                'level' => $levelLabel,
                'bobot' => $q->weight ?? 1,
                'pembahasan' => $pembahasan,
            ];
        }

        // Jika bank belum punya butir soal tapi kartu soal tertaut punya item rencana,
        // tetap tampilkan kisi-kisi & kartu soal dari item rencana kartu.
        if ($rows === [] && $kartuItems->isNotEmpty()) {
            foreach ($kartuItems->values() as $idx => $kItem) {
                $tipe = strtolower(trim((string) $kItem->resolved_question_type));
                $tp = $kItem->tujuanPembelajaran;
                $elemenFallback = trim((string) ($tp?->elemen ?? ''), "[] \t\n\r\0\x0B");
                $bloom = strtoupper(trim((string) ($kItem->level_kognitif ?? '')));
                $rows[] = [
                    'no' => $idx + 1,
                    'nomor_soal' => (int) ($kItem->nomor ?: ($idx + 1)),
                    'question' => $kItem->asQuestion(),
                    'kartu_item' => $kItem,
                    'tipe' => $tipe,
                    'bentuk_label' => $labelBentuk[$tipe] ?? strtoupper($tipe),
                    'bentuk_kode' => $kodeBentuk[$tipe] ?? strtoupper($tipe),
                    'cp' => $tp?->deskripsi ? (($elemenFallback !== '' ? "[{$elemenFallback}] " : '').$tp->deskripsi) : '—',
                    'tp' => $tp?->deskripsi ?? '—',
                    'lingkup_materi' => trim((string) ($kItem->materi ?? ($tp?->kode ?? '—'))) ?: '—',
                    'indikator' => trim((string) ($kItem->indikator_soal ?? '—')) ?: '—',
                    'level' => $labelBloom[$bloom] ?? ($bloom !== '' ? $bloom : '—'),
                    'bobot' => 1,
                    'pembahasan' => trim((string) ($kItem->pembahasan ?? '')),
                ];
            }
        }

        $jadwal = $bank->examSchedules->sortBy('start_time')->first();
        $durasiMenit = (int) ($jadwal?->duration ?? 90);
        if ($durasiMenit <= 0) {
            $durasiMenit = 90;
        }
        $tanggalUjian = $jadwal?->start_time
            ? \Carbon\Carbon::parse($jadwal->start_time)->locale('id')->translatedFormat('l, d F Y')
            : now()->locale('id')->translatedFormat('l, d F Y');

        $tahunAjaran = trim((string) ($bank->academicYear?->name ?: ($bank->academicYear?->year ?? '')));
        $tahunAjaran = trim((string) preg_replace('/^(tahun\s+pelajaran|tahun\s+ajaran)\s+/i', '', $tahunAjaran));
        $semester = ucfirst(strtolower(trim((string) ($bank->academicSemester?->semester ?? ''))));
        $periode = trim($tahunAjaran.($semester !== '' ? ' '.$semester : ''));

        $grouped = [
            'pg' => $questions->filter(fn ($q) => strtolower($q->question_type?->value ?? (string) $q->question_type) === 'pg')->values(),
            'pgk' => $questions->filter(fn ($q) => in_array(strtolower($q->question_type?->value ?? (string) $q->question_type), ['pgk', 'pgkk'], true))->values(),
            'jodohkan' => $questions->filter(fn ($q) => strtolower($q->question_type?->value ?? (string) $q->question_type) === 'jodohkan')->values(),
            'isian' => $questions->filter(fn ($q) => strtolower($q->question_type?->value ?? (string) $q->question_type) === 'isian')->values(),
            'esai' => $questions->filter(fn ($q) => strtolower($q->question_type?->value ?? (string) $q->question_type) === 'esai')->values(),
        ];

        $fase = CapaianPembelajaran::faseDariTingkat((string) ($bank->level ?? '')) ?? '';

        return [
            'bank' => $bank,
            'setting' => $setting,
            'questions' => $questions,
            'grouped' => $grouped,
            'rows' => $rows,
            'durasiMenit' => $durasiMenit,
            'tanggalUjian' => $tanggalUjian,
            'periode' => $periode !== '' ? $periode : '—',
            'fase' => $fase,
        ];
    }
}
