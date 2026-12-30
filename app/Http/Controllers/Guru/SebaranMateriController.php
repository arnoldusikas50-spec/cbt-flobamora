<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AppSetting;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\SebaranMateriTp;
use App\Models\Kurikulum\SebaranMateriVersi;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\DocumentPdfService;
use App\Services\Kurikulum\AlurKurikulumService;
use App\Services\Kurikulum\SebaranGeneratorService;
use App\Services\Kurikulum\TujuanScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Manajemen Sebaran Materi & Alokasi Waktu Efektif (RPE & Program Semester).
 *
 * Sebaran adalah dokumen turunan dari Tujuan Pembelajaran. Sejak perbaikan
 * relasi, TP sumber diambil lewat TujuanScopeService (semester efektif,
 * tingkat/fase, tahun ajaran, approved+active) dan setiap unit dicatat di
 * `sebaran_materi_tp` agar cakupan serta TP yang sudah dihapus dapat dideteksi.
 */
class SebaranMateriController extends Controller
{
    public function __construct(
        private SebaranGeneratorService $generator,
        private TujuanScopeService $tpScope,
        private AlurKurikulumService $alur,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $bebas = $user->hasRole(['admin', 'panitia']);
        $guru = $bebas ? null : Teacher::where('user_id', $user->id)->first();

        $query = SebaranMateri::query()
            ->with(['subject:id,name,code', 'teacher:id,name', 'academicSemester:id,semester'])
            ->withCount('modulAjar as modul_ajar_count')
            ->orderByDesc('updated_at');

        if (! $bebas) {
            if ($guru) {
                $query->where('teacher_id', $guru->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(fn (Builder $q) => $q->where('nama_dokumen', 'like', "%{$search}%")
                ->orWhere('kode_sebaran', 'like', "%{$search}%"));
        }

        // Tab status menjadi antrean kerja: admin/panitia bisa langsung membuka
        // "Diajukan" tanpa memindai seluruh daftar.
        $statusFilter = strtolower(trim((string) $request->input('status', '')));
        if (! in_array($statusFilter, ['draft', 'diajukan', 'disetujui', 'ditolak'], true)) {
            $statusFilter = '';
        }

        // Hitung tab dari scope pengguna + pencarian, bukan dari filter status
        // yang sedang aktif, supaya angka di setiap tab tetap bermakna.
        $statusCounts = (clone $query)
            ->reorder()
            ->select([])
            ->selectRaw('LOWER(status) as status_key, COUNT(*) as total')
            ->groupBy('status_key')
            ->pluck('total', 'status_key')
            ->map(fn ($total) => (int) $total)
            ->all();
        $totalDokumen = array_sum($statusCounts);

        if ($statusFilter !== '') {
            $query->whereRaw('LOWER(status) = ?', [$statusFilter]);
        }

        $list = $query->paginate(20)->withQueryString();
        $subjects = Subject::orderBy('name')->get(['id', 'name', 'code']);
        $teachers = $bebas ? Teacher::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json(['list' => $list]);
        }

        return view('guru.sebaran.index', compact(
            'list',
            'subjects',
            'teachers',
            'bebas',
            'search',
            'statusFilter',
            'statusCounts',
            'totalDokumen',
        ));
    }

    public function store(Request $request): JsonResponse
    {
        // Pembuatan memanggil AI secara sinkron (retry 3 x timeout 30 detik).
        @set_time_limit(180);

        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'nama_dokumen' => 'required|string|max:255',
            'fase' => 'required|string|max:5',
            'tingkat' => 'required|string|max:20',
            'semester' => 'required|in:ganjil,genap',
            'jp_per_minggu' => 'required|integer|min:1|max:12',
            'total_minggu_semester' => 'required|integer|min:10|max:26',
            'minggu_tidak_efektif' => 'required|integer|min:0|max:10',
            'fokus_materi' => 'nullable|string|max:1000',
            'use_ai' => 'boolean',
        ]);

        $user = $request->user();
        $bebas = $user->hasRole(['admin', 'panitia']);
        $guru = $this->tentukanGuru($user, isset($data['teacher_id']) ? (int) $data['teacher_id'] : null);
        $subject = Subject::findOrFail($data['subject_id']);

        if (! $bebas) {
            $this->pastikanMapelDiampu($guru, $subject->id);
        }

        $periode = AcademicSemester::periodeAktif();
        $tahunId = (int) ($periode['tahun'] ?? 0);
        $semesterId = $this->semesterIdUntuk($data['semester'], $tahunId);

        // Tanpa baris semester, periode dokumen tidak bisa dicatat dan scope TP
        // akan menebak semester aktif yang belum tentu sama dengan pilihan guru.
        if ($semesterId <= 0) {
            throw ValidationException::withMessages([
                'semester' => 'Semester '.$data['semester'].' belum terdaftar pada tahun ajaran aktif. Minta admin melengkapi data semester.',
            ]);
        }

        $tpList = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $data['tingkat'],
            'fase' => $data['fase'],
            'semester_id' => $semesterId,
            'tahun_id' => $tahunId,
        ])->get();

        $hasil = $this->generator->generate($subject, $user, [
            'fase' => $data['fase'],
            'tingkat' => $data['tingkat'],
            'semester' => $data['semester'],
            'jp_per_minggu' => $data['jp_per_minggu'],
            'total_minggu_semester' => $data['total_minggu_semester'],
            'minggu_tidak_efektif' => $data['minggu_tidak_efektif'],
            'fokus_materi' => $data['fokus_materi'] ?? '',
            'use_ai' => $data['use_ai'] ?? true,
        ], $tpList);

        $jp = $this->hitungJp(
            (int) $data['jp_per_minggu'],
            (int) $data['total_minggu_semester'],
            (int) $data['minggu_tidak_efektif'],
        );
        $meta = $this->metaDari($hasil, $tpList, $jp, (string) $data['fase'], (string) $data['tingkat'], $semesterId);

        $atribut = [
            'nama_dokumen' => $data['nama_dokumen'],
            'teacher_id' => $guru->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $tahunId,
            'academic_semester_id' => $semesterId,
            'fase' => $data['fase'],
            'tingkat' => $data['tingkat'],
            'jp_per_minggu' => $data['jp_per_minggu'],
            'total_minggu_semester' => $data['total_minggu_semester'],
            'minggu_tidak_efektif' => $data['minggu_tidak_efektif'],
            'minggu_efektif' => $jp['minggu_efektif'],
            'jp_total' => $jp['jp_total'],
            'jp_tidak_efektif' => $jp['jp_tidak_efektif'],
            'jp_efektif' => $jp['jp_efektif'],
            'rpe_data' => $hasil['rpe_data'],
            'materi_units' => $hasil['materi_units'],
            'meta' => $meta,
            'status' => 'draft',
            'ai_generated' => $hasil['ai_generated'],
        ];

        $sebaran = DB::transaction(function () use ($atribut) {
            $sebaran = $this->simpanKodeBaru(new SebaranMateri($atribut));
            $this->sinkronkanTp($sebaran);

            return $sebaran;
        });

        return response()->json([
            'ok' => true,
            'sebaran' => $sebaran->load(['subject:id,name,code', 'teacher:id,name', 'academicSemester:id,semester']),
            'meta' => $meta,
            'cakupan' => [
                'tp_total' => $meta['tp_total'],
                'tp_tercakup' => $meta['tp_tercakup'],
                'jp_atp' => $meta['jp_atp'],
                'jp_selisih' => $meta['jp_selisih'],
            ],
        ], 201);
    }

    /**
     * Preflight sebelum generate: berapa TP resmi yang akan dipakai.
     * Dipanggil modal pembuatan sebaran agar pengguna tidak menunggu AI lalu
     * mendapatkan dokumen tanpa TP.
     */
    public function preflight(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'fase' => 'required|string|max:5',
            'tingkat' => 'required|string|max:20',
            'semester' => 'required|in:ganjil,genap',
        ]);

        $user = $request->user();
        $bebas = $user->hasRole(['admin', 'panitia']);

        $guru = $bebas
            ? (! empty($data['teacher_id']) ? Teacher::find((int) $data['teacher_id']) : null)
            : Teacher::where('user_id', $user->id)->first();

        if (! $guru) {
            return response()->json([
                'ok' => true,
                'tp_total' => 0,
                'jp_atp' => 0,
                'siap' => false,
                'pesan' => $bebas
                    ? 'Pilih guru pengampu untuk melihat TP yang tersedia.'
                    : 'Akun Anda belum terhubung ke data guru.',
            ]);
        }

        $periode = AcademicSemester::periodeAktif();
        $tahunId = (int) ($periode['tahun'] ?? 0);
        $semesterId = $this->semesterIdUntuk($data['semester'], $tahunId);

        if ($semesterId <= 0) {
            return response()->json([
                'ok' => true,
                'tp_total' => 0,
                'jp_atp' => 0,
                'siap' => false,
                'pesan' => 'Semester '.$data['semester'].' belum terdaftar pada tahun ajaran aktif. Minta admin melengkapi data semester.',
            ]);
        }

        $tpList = $this->tpScope->query($guru->id, (int) $data['subject_id'], [
            'tingkat' => $data['tingkat'],
            'fase' => $data['fase'],
            'semester_id' => $semesterId,
            'tahun_id' => $tahunId,
        ])->get();

        $total = $tpList->count();
        $jp = (int) $tpList->sum(fn (TujuanPembelajaran $tp) => (int) ($tp->jp ?? 0));

        return response()->json([
            'ok' => true,
            'tp_total' => $total,
            'jp_atp' => $jp,
            'siap' => $total > 0,
            'pesan' => $total > 0
                ? $total.' TP resmi siap dipakai'.($jp > 0 ? ' ('.$jp.' JP ATP)' : '').'.'
                : 'Belum ada TP approved+aktif untuk mapel, kelas, dan semester ini. Dokumen tetap bisa dibuat, tetapi unitnya akan berisi TP kosong.',
        ]);
    }

    public function show(Request $request, SebaranMateri $sebaran)
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->load(['subject', 'teacher', 'modulAjar', 'academicSemester']);

        $validTps = $this->queryScope($sebaran)->get(['id', 'kode']);
        $validIds = $validTps
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        $links = $sebaran->tpLinks()->get();
        $snapshotIds = collect((array) ($sebaran->materi_units ?? []))
            ->flatMap(fn ($u) => (array) ($u['tp_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($links->isNotEmpty()) {
            $linkedIds = $links
                ->pluck('tujuan_pembelajaran_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
            $tpCovered = $linkedIds->intersect($validIds)->unique()->count();
            $coveredIds = $linkedIds->intersect($validIds)->unique()->values();
            // TP yang tautannya NULL atau berada di luar scope dihitung stale.
            $staleLinks = $links->filter(fn (SebaranMateriTp $link) => ! $link->tujuan_pembelajaran_id
                || ! $validIds->contains((int) $link->tujuan_pembelajaran_id));
            $tpStale = $staleLinks
                ->map(fn (SebaranMateriTp $link) => $link->tujuan_pembelajaran_id
                    ? 'id:'.$link->tujuan_pembelajaran_id
                    : 'kode:'.($link->kode_snapshot ?? ''))
                ->unique()
                ->count();
            // Jumlah TP stale per unit agar baris yang bermasalah bisa ditandai langsung.
            $stalePerUnit = $staleLinks
                ->groupBy(fn (SebaranMateriTp $link) => (int) $link->unit_index)
                ->map(fn ($rows) => $rows->count())
                ->all();
        } else {
            // Dokumen lama (sebelum tabel tautan) tetap dihitung dari snapshot
            // JSON. Unit lama sering hanya menyimpan daftar_tp (kode), jadi kode
            // yang cocok dengan TP sah ikut dihitung tercakup.
            $kodeKeId = $validTps
                ->filter(fn (TujuanPembelajaran $tp) => trim((string) $tp->kode) !== '')
                ->mapWithKeys(fn (TujuanPembelajaran $tp) => [trim((string) $tp->kode) => (int) $tp->id]);

            $coveredIds = $snapshotIds->intersect($validIds)
                ->merge(
                    collect((array) ($sebaran->materi_units ?? []))
                        ->flatMap(fn ($u) => (array) ($u['daftar_tp'] ?? []))
                        ->map(fn ($tp) => trim((string) ($tp['kode'] ?? '')))
                        ->filter()
                        ->map(fn (string $kode) => $kodeKeId->get($kode))
                        ->filter()
                )
                ->unique()
                ->values();
            $tpCovered = $coveredIds->count();
            $tpStale = $snapshotIds->diff($validIds)->count();
            $stalePerUnit = [];
            foreach ((array) ($sebaran->materi_units ?? []) as $idx => $unit) {
                $jumlah = collect((array) ($unit['tp_ids'] ?? []))
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->diff($validIds)
                    ->count();
                if ($jumlah > 0) {
                    $stalePerUnit[$idx] = $jumlah;
                }
            }
        }

        // Daftar TP resmi yang belum masuk dokumen. Dipakai untuk menjelaskan
        // bahwa cakupan < 100% bisa jadi disengaja, bukan otomatis kesalahan.
        $tpBelumTercakup = $this->queryScope($sebaran)
            ->when($coveredIds->isNotEmpty(), fn (Builder $q) => $q->whereNotIn('id', $coveredIds->all()))
            ->orderBy('kode')
            ->get(['id', 'kode', 'deskripsi'])
            ->map(fn (TujuanPembelajaran $tp) => [
                'kode' => (string) ($tp->kode ?: 'TP'),
                'deskripsi' => Str::limit((string) $tp->deskripsi, 140),
            ])
            ->values();

        // Indikator posisi dokumen dalam alur CP→TP→ATP→Sebaran pada scope-nya.
        $alur = null;
        if ($sebaran->teacher !== null && (int) $sebaran->subject_id > 0) {
            $alur = $this->alur->untuk($sebaran->teacher, (int) $sebaran->subject_id, [
                'tingkat' => (string) ($sebaran->tingkat ?? ''),
                'fase' => (string) ($sebaran->fase ?? ''),
                'tahun_id' => (int) $sebaran->academic_year_id,
                'semester_id' => (int) $sebaran->academic_semester_id,
            ]);
        }

        $semuaUnitTpIds = $snapshotIds->merge($coveredIds)->filter()->unique()->values();
        $tpMapPerUnit = $semuaUnitTpIds->isNotEmpty()
            ? TujuanPembelajaran::query()
                ->whereIn('id', $semuaUnitTpIds->all())
                ->get(['id', 'kode', 'dimensi_profil', 'pengalaman_belajar', 'materi_pokok', 'materi_esensial'])
                ->keyBy('id')
            : collect();
        $tpByKodePerUnit = $tpMapPerUnit->filter(fn (TujuanPembelajaran $t) => trim((string) $t->kode) !== '')
            ->keyBy(fn (TujuanPembelajaran $t) => trim((string) $t->kode));

        $materiUnits = collect((array) ($sebaran->materi_units ?? []))
            ->map(function ($unit) use ($tpMapPerUnit, $tpByKodePerUnit) {
                $unit = is_array($unit) ? $unit : [];
                $unitTpIds = array_map('intval', (array) ($unit['tp_ids'] ?? []));
                $tps = collect($unitTpIds)->map(fn (int $id) => $tpMapPerUnit->get($id))->filter();

                if ($tps->isEmpty() && ! empty($unit['daftar_tp'])) {
                    $tps = collect((array) $unit['daftar_tp'])
                        ->map(fn ($b) => $tpByKodePerUnit->get(trim((string) ($b['kode'] ?? ''))))
                        ->filter();
                }

                if (empty($unit['dimensi_profil']) && $tps->isNotEmpty()) {
                    $unit['dimensi_profil'] = $tps->flatMap(fn (TujuanPembelajaran $t) => $t->dimensiProfilList())->unique()->values()->all();
                }

                $pm = is_array($unit['pengalaman_belajar'] ?? null) ? $unit['pengalaman_belajar'] : [];
                $hasPm = ! empty($pm['memahami']) || ! empty($pm['mengaplikasikan']) || ! empty($pm['merefleksikan']);
                if (! $hasPm && $tps->isNotEmpty()) {
                    $unit['pengalaman_belajar'] = $tps->map(fn (TujuanPembelajaran $t) => $t->pengalamanBelajarTerstruktur())
                        ->first(fn (array $p) => $p['memahami'] !== '' || $p['mengaplikasikan'] !== '' || $p['merefleksikan'] !== '')
                        ?? [];
                }

                return $unit;
            })
            ->all();

        return view('guru.sebaran.detail', [
            'sebaran' => $sebaran,
            'alur' => $alur,
            'rpeData' => (array) ($sebaran->rpe_data ?? []),
            'materiUnits' => $materiUnits,
            'tpTotal' => $validIds->count(),
            'tpCovered' => $tpCovered,
            'tpBelumTercakup' => $tpBelumTercakup,
            'tpStale' => $tpStale,
            'stalePerUnit' => $stalePerUnit,
            'meta' => (array) ($sebaran->meta ?? []),
            'catatanRevisi' => $this->catatanRevisi($sebaran),
            'statusMeta' => (array) (((array) ($sebaran->meta ?? []))['status_meta'] ?? []),
            'bebas' => $request->user()->hasRole(['admin', 'panitia']),
        ]);
    }

    /**
     * Susun ulang snapshot dari TP yang sah saat ini tanpa menghapus riwayat.
     */
    public function regenerate(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);
        @set_time_limit(180);

        if (! $request->user()->hasRole(['admin', 'panitia']) && $sebaran->status === 'disetujui') {
            abort(403, 'Dokumen yang sudah disetujui hanya dapat disusun ulang oleh admin/panitia.');
        }

        $data = $request->validate([
            'fokus_materi' => 'nullable|string|max:1000',
            'use_ai' => 'boolean',
        ]);

        $sebaran->loadMissing(['subject', 'teacher', 'academicSemester']);
        $subject = $sebaran->subject;
        $guru = $sebaran->teacher;
        if (! $subject || ! $guru) {
            return response()->json(['ok' => false, 'message' => 'Mapel atau guru pengampu tidak ditemukan.'], 422);
        }

        $semesterId = (int) $sebaran->academic_semester_id;
        if ($semesterId <= 0) {
            $semesterId = (int) (AcademicSemester::periodeAktif()['semester'] ?? 0);
        }
        $semesterLabel = strtolower(trim((string) ($sebaran->academicSemester?->semester ?? 'ganjil')));
        if (! in_array($semesterLabel, ['ganjil', 'genap'], true)) {
            $semesterLabel = 'ganjil';
        }

        $tpList = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $sebaran->tingkat,
            'fase' => $sebaran->fase,
            'semester_id' => $semesterId,
            'tahun_id' => (int) $sebaran->academic_year_id ?: $this->tpScope->tahunAjaranAktifId(),
        ])->get();

        $hasil = $this->generator->generate($subject, $request->user(), [
            'fase' => $sebaran->fase,
            'tingkat' => $sebaran->tingkat,
            'semester' => $semesterLabel,
            'jp_per_minggu' => (int) $sebaran->jp_per_minggu,
            'total_minggu_semester' => (int) $sebaran->total_minggu_semester,
            'minggu_tidak_efektif' => (int) $sebaran->minggu_tidak_efektif,
            'fokus_materi' => $data['fokus_materi'] ?? '',
            'use_ai' => $data['use_ai'] ?? true,
        ], $tpList);

        $jp = $this->hitungJp(
            (int) $sebaran->jp_per_minggu,
            (int) $sebaran->total_minggu_semester,
            (int) $sebaran->minggu_tidak_efektif,
        );
        $meta = $this->metaDari($hasil, $tpList, $jp, (string) $sebaran->fase, (string) $sebaran->tingkat, $semesterId);

        DB::transaction(function () use ($sebaran, $request, $hasil, $jp, $meta) {
            $this->simpanVersi($sebaran, (int) $request->user()->id, 'sebelum_regenerate');
            $sebaran->update([
                'minggu_efektif' => $jp['minggu_efektif'],
                'jp_total' => $jp['jp_total'],
                'jp_tidak_efektif' => $jp['jp_tidak_efektif'],
                'jp_efektif' => $jp['jp_efektif'],
                'rpe_data' => $hasil['rpe_data'],
                'materi_units' => $hasil['materi_units'],
                'meta' => $meta,
                'status' => 'draft',
                'ai_generated' => $hasil['ai_generated'],
            ]);
            $this->sinkronkanTp($sebaran->fresh());
        });

        return response()->json([
            'ok' => true,
            'message' => 'Sebaran berhasil disusun ulang dari TP yang sah saat ini.',
            'meta' => $meta,
            'sebaran' => $sebaran->fresh(['subject:id,name,code', 'teacher:id,name', 'academicSemester:id,semester']),
        ]);
    }

    /**
     * Ubah nama dokumen dan status persetujuan. Perubahan JP harus lewat regenerate.
     */
    public function update(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);

        $data = $request->validate([
            'nama_dokumen' => 'sometimes|required|string|max:255',
            'status' => 'sometimes|required|in:draft,diajukan,disetujui,ditolak',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $bebas = $request->user()->hasRole(['admin', 'panitia']);

        if (! $bebas && $sebaran->status === 'disetujui') {
            abort(403, 'Dokumen yang sudah disetujui hanya dapat diubah oleh admin/panitia.');
        }

        if (isset($data['status']) && ! $bebas && ! in_array($data['status'], ['draft', 'diajukan'], true)) {
            abort(403, 'Guru hanya dapat mengajukan atau mengembalikan dokumen ke draf.');
        }

        $catatan = trim((string) ($data['catatan'] ?? ''));

        // Penolakan tanpa alasan membuat guru tidak tahu apa yang harus
        // diperbaiki, jadi catatan wajib diisi saat status menjadi ditolak.
        if (($data['status'] ?? null) === 'ditolak' && $catatan === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Tuliskan alasan penolakan agar guru tahu bagian yang perlu direvisi.',
            ]);
        }

        // Sebelum diajukan/disetujui, pastikan dokumen masih punya TP resmi.
        // Dokumen dengan 0 TP (mis. guru belum membuat TP) tidak boleh masuk
        // antrean persetujuan karena tidak ada dasar kurikulum yang tercakup.
        if (isset($data['status']) && in_array($data['status'], ['diajukan', 'disetujui'], true)) {
            $validTps = $this->queryScope($sebaran)->count();
            if ($validTps === 0) {
                throw ValidationException::withMessages([
                    'status' => 'Tidak dapat mengajukan dokumen: belum ada TP resmi (approved + aktif) untuk mapel, kelas, dan semester ini. Buat TP terlebih dahulu di menu Tujuan Pembelajaran.',
                ]);
            }
        }

        if (array_key_exists('nama_dokumen', $data)) {
            $sebaran->nama_dokumen = $data['nama_dokumen'];
        }
        if (array_key_exists('status', $data)) {
            $sebaran->status = $data['status'];

            $meta = (array) ($sebaran->meta ?? []);
            $meta['status_meta'] = [
                'status' => $data['status'],
                'catatan' => $catatan !== '' ? $catatan : null,
                'oleh' => $request->user()->name,
                'pada' => now()->toIso8601String(),
            ];

            if ($catatan !== '') {
                $meta['catatan_revisi'] = $catatan;
            }
            if ($data['status'] === 'disetujui') {
                // Catatan revisi lama tidak relevan lagi setelah disetujui.
                unset($meta['catatan_revisi']);
            }

            $sebaran->meta = $meta;
        }
        $sebaran->save();

        return response()->json(['ok' => true, 'sebaran' => $sebaran]);
    }

    public function duplicate(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);

        $copy = DB::transaction(function () use ($sebaran) {
            $copy = $sebaran->replicate(['kode_sebaran', 'created_at', 'updated_at']);
            $copy->nama_dokumen = $sebaran->nama_dokumen.' (Salinan)';
            $copy->status = 'draft';

            $meta = (array) ($sebaran->meta ?? []);
            // Metadata persetujuan/penolakan milik dokumen asal tidak boleh
            // terbawa: salinan selalu draft baru.
            foreach (['status_meta', 'catatan_revisi', 'dipulihkan_dari_versi', 'periode_direset'] as $kunci) {
                unset($meta[$kunci]);
            }
            $meta['disalin_dari'] = (int) $sebaran->id;

            // Salinan untuk tahun ajaran baru mengikuti periode aktif; salinan
            // dalam tahun yang sama mempertahankan periode asal.
            $tahunAktif = $this->tpScope->tahunAjaranAktifId();
            $periode = AcademicSemester::periodeAktif();
            if ($tahunAktif > 0 && (int) $sebaran->academic_year_id !== $tahunAktif) {
                $copy->academic_year_id = $tahunAktif;
                $copy->academic_semester_id = (int) ($periode['semester'] ?? 0);
                $meta['periode_direset'] = true;
            }
            $copy->meta = $meta;

            $copy = $this->simpanKodeBaru($copy);
            $this->sinkronkanTp($copy);

            return $copy;
        });

        return response()->json(['ok' => true, 'sebaran' => $copy], 201);
    }

    public function destroy(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);

        // Guru hanya boleh menghapus draf/revisi. Dokumen yang sudah diajukan
        // atau disetujui menyimpan jejak persetujuan, jadi penghapusannya
        // diserahkan ke admin/panitia.
        if (! $request->user()->hasRole(['admin', 'panitia'])
            && ! in_array((string) $sebaran->status, ['draft', 'ditolak'], true)) {
            abort(403, 'Dokumen yang sudah diajukan/disetujui hanya dapat dihapus oleh admin/panitia.');
        }

        // Modul Ajar memakai FK nullOnDelete: menghapus Sebaran akan melepas
        // asal-usul modul tanpa jejak. Tolak sampai modulnya dihapus/dilepas.
        $jumlahModul = $sebaran->modulAjar()->count();
        if ($jumlahModul > 0) {
            return response()->json([
                'ok' => false,
                'message' => "Dokumen masih menjadi sumber {$jumlahModul} Modul Ajar. Hapus modul terkait terlebih dahulu.",
            ], 422);
        }

        $sebaran->delete();

        return response()->json(['ok' => true]);
    }

    /** Riwayat snapshot sebelum regenerate/pemulihan. */
    public function versi(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);

        $rows = $sebaran->versi()
            ->with('user:id,name')
            ->limit(50)
            ->get()
            ->map(fn (SebaranMateriVersi $v) => [
                'id' => $v->id,
                'alasan' => $v->alasan,
                'alasan_label' => $v->alasanLabel(),
                'nama_dokumen' => $v->nama_dokumen,
                'jumlah_unit' => $v->jumlahUnit(),
                'jumlah_tp' => $v->jumlahTp(),
                'total_jp' => collect((array) ($v->materi_units ?? []))->sum(fn ($u) => (int) ($u['alokasi_jp'] ?? 0)),
                'user' => $v->user?->name,
                'created_at' => optional($v->created_at)->translatedFormat('d M Y H:i'),
            ]);

        return response()->json(['ok' => true, 'data' => $rows]);
    }

    public function pulihkanVersi(Request $request, SebaranMateri $sebaran, int $versiId): JsonResponse
    {
        $this->authorizeView($request, $sebaran);

        // Dokumen yang sudah disetujui tidak boleh dikembalikan ke versi lama
        // oleh guru: itu sama dengan membatalkan persetujuan secara diam-diam.
        if (! $request->user()->hasRole(['admin', 'panitia']) && $sebaran->status === 'disetujui') {
            abort(403, 'Dokumen yang sudah disetujui hanya dapat dipulihkan oleh admin/panitia.');
        }

        $versi = $sebaran->versi()->find($versiId);
        if ($versi === null) {
            return response()->json(['ok' => false, 'message' => 'Versi tidak ditemukan.'], 404);
        }

        if (! $versi->materi_units && ! $versi->rpe_data) {
            return response()->json(['ok' => false, 'message' => 'Versi ini tidak memiliki snapshot materi.'], 422);
        }

        DB::transaction(function () use ($sebaran, $versi, $request) {
            $this->simpanVersi($sebaran, (int) $request->user()->id, 'sebelum_pulihkan');

            // Snapshot membawa metadata status saat itu. Karena pemulihan
            // menghasilkan draft baru, metadata persetujuan/penolakan lama
            // dibuang agar tidak muncul kembali di layar.
            $meta = array_merge((array) ($sebaran->meta ?? []), (array) ($versi->meta ?? []));
            foreach (['status_meta', 'catatan_revisi', 'dipulihkan_dari_versi', 'periode_direset', 'disalin_dari'] as $kunci) {
                unset($meta[$kunci]);
            }
            $meta['dipulihkan_dari_versi'] = (int) $versi->id;

            $sebaran->update([
                'nama_dokumen' => $versi->nama_dokumen ?: $sebaran->nama_dokumen,
                'rpe_data' => $versi->rpe_data,
                'materi_units' => $versi->materi_units,
                'meta' => $meta,
                'status' => 'draft',
            ]);
            $this->sinkronkanTp($sebaran->fresh());
        });

        return response()->json(['ok' => true, 'message' => 'Versi berhasil dipulihkan.']);
    }

    public function exportPdf(Request $request, SebaranMateri $sebaran, DocumentPdfService $pdf)
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->load(['subject', 'teacher', 'academicSemester']);
        $sekolah = School::first();
        $appSetting = AppSetting::instance();

        $view = view('guru.sebaran.export_pdf', [
            'sebaran' => $sebaran,
            'rpeData' => (array) ($sebaran->rpe_data ?? []),
            'materiUnits' => (array) ($sebaran->materi_units ?? []),
            'ringkasan' => $this->ringkasanEkspor($sebaran),
            'namaSekolah' => $sekolah?->name ?: ($appSetting->namaSekolah() ?: '-'),
            'kepalaSekolah' => $sekolah?->headmaster_name ?: ($appSetting->headmaster_name ?: '-'),
            'nipKepala' => $sekolah?->headmaster_nip ?: ($appSetting->headmaster_nip ?: '-'),
            'kotaTtd' => $sekolah?->kota_tanda_tangan ?: ($appSetting->village ?: 'Nunuanah'),
        ]);

        $slug = Str::slug($sebaran->nama_dokumen) ?: 'sebaran-materi';

        return $pdf->download($view, "sebaran-{$slug}.pdf", 'portrait');
    }

    public function exportWord(Request $request, SebaranMateri $sebaran)
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->load(['subject', 'teacher', 'academicSemester']);
        $sekolah = School::first();
        $appSetting = AppSetting::instance();
        $namaSekolah = $sekolah?->name ?: ($appSetting->namaSekolah() ?: '-');
        $kepalaSekolah = $sekolah?->headmaster_name ?: ($appSetting->headmaster_name ?: '-');
        $nipKepala = $sekolah?->headmaster_nip ?: ($appSetting->headmaster_nip ?: '-');
        $kotaTtd = $sekolah?->kota_tanda_tangan ?: ($appSetting->village ?: 'Nunuanah');
        $ringkasan = $this->ringkasanEkspor($sebaran);

        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord();
        $word->setDefaultFontName('Bookman Old Style');
        $word->setDefaultFontSize(10);
        $section = $word->addSection(['marginTop' => 1020, 'marginBottom' => 1020, 'marginLeft' => 1134, 'marginRight' => 1134]);

        $section->addText('SEBARAN MATERI & RINCIAN PEKAN EFEKTIF (RPE)', ['bold' => true, 'size' => 13, 'color' => '1E3A8A'], ['alignment' => Jc::CENTER]);
        $section->addText($sebaran->nama_dokumen, ['bold' => true, 'size' => 11, 'color' => '1E40AF'], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $section->addText("Satuan Pendidikan : {$namaSekolah}");
        $section->addText('Mata Pelajaran    : '.($sebaran->subject?->name ?? '-'));
        $section->addText('Guru Pengampu     : '.($sebaran->teacher?->name ?? '-'));
        $section->addText("Semester          : {$sebaran->labelSemester()}");
        $section->addText("Fase / Kelas      : Fase {$sebaran->fase} / {$sebaran->tingkat}");
        $section->addText("Jam Efektif       : {$sebaran->jp_efektif} JP ({$sebaran->minggu_efektif} Pekan x {$sebaran->jp_per_minggu} JP)");
        $section->addText('Cakupan TP        : '.$this->teksCakupanTp($ringkasan));
        $section->addText('Status Dokumen    : '.$sebaran->labelStatus());
        $section->addTextBreak(1);

        $section->addText('1. Rincian Pekan Efektif (RPE)', ['bold' => true, 'size' => 11, 'color' => '1E40AF']);
        $t1 = $section->addTable(['borderSize' => 6, 'borderColor' => '93C5FD', 'cellMargin' => 80]);
        $t1->addRow();
        foreach (['No', 'Bulan', 'Jml Minggu', 'Minggu Efektif', 'Keterangan Non-Efektif'] as $h) {
            $t1->addCell(1900, ['bgColor' => '2563EB'])->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
        }
        foreach ((array) ($sebaran->rpe_data ?? []) as $i => $r) {
            $t1->addRow();
            $t1->addCell(800)->addText((string) ($i + 1), ['size' => 9]);
            $t1->addCell(2000)->addText((string) ($r['bulan'] ?? '-'), ['bold' => true, 'size' => 9]);
            $t1->addCell(1600)->addText((string) ($r['total_minggu'] ?? 0), ['size' => 9]);
            $t1->addCell(1800)->addText((string) ($r['minggu_efektif'] ?? 0), ['bold' => true, 'size' => 9]);
            $t1->addCell(3300)->addText((string) ($r['kegiatan_non_efektif'] ?? '-'), ['size' => 9]);
        }

        $section->addTextBreak(1);
        $section->addText('2. Peta Distribusi Lingkup Materi, TP & Alokasi Pertemuan', ['bold' => true, 'size' => 11, 'color' => '1E40AF']);
        $t2 = $section->addTable(['borderSize' => 6, 'borderColor' => '93C5FD', 'cellMargin' => 80]);
        $t2->addRow();
        foreach (['No', 'Unit Materi', 'Kesulitan', 'Tujuan Pembelajaran (TP)', 'Alokasi JP', 'Pertemuan'] as $i => $h) {
            $lebar = [600, 2600, 1000, 3400, 1000, 1000][$i] ?? 1000;
            $t2->addCell($lebar, ['bgColor' => '2563EB'])->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 8]);
        }
        foreach ((array) ($sebaran->materi_units ?? []) as $i => $u) {
            $t2->addRow();
            $t2->addCell(600)->addText((string) ($i + 1), ['size' => 9]);
            $t2->addCell(2600)->addText((string) ($u['nama_unit'] ?? '-'), ['bold' => true, 'size' => 9]);
            $t2->addCell(1000)->addText(ucfirst((string) ($u['tingkat_kesulitan'] ?? 'sedang')), ['size' => 8]);
            $selTp = $t2->addCell(3400);
            $daftarTp = (array) ($u['daftar_tp'] ?? []);
            if ($daftarTp === []) {
                $selTp->addText('-', ['size' => 8]);
            } else {
                foreach ($daftarTp as $tp) {
                    $selTp->addText(trim(((string) ($tp['kode'] ?? 'TP')).' — '.((string) ($tp['deskripsi'] ?? ''))), ['size' => 8]);
                }
            }
            $t2->addCell(1000)->addText(($u['alokasi_jp'] ?? 0).' JP', ['size' => 9]);
            $t2->addCell(1000)->addText(($u['jumlah_pertemuan'] ?? 1).' Pertemuan', ['size' => 8]);
        }

        // Blok tanda tangan wajib sama dengan versi PDF.
        $section->addTextBreak(1);
        $tandaTangan = $section->addTable(['borderSize' => 0, 'cellMargin' => 80]);
        $tandaTangan->addRow();
        $kiri = $tandaTangan->addCell(4500);
        $kiri->addText('Mengetahui,', ['size' => 9]);
        $kiri->addText('Kepala '.$namaSekolah, ['size' => 9]);
        $kiri->addTextBreak(3);
        $kiri->addText($kepalaSekolah, ['bold' => true, 'underline' => 'single', 'size' => 9.5]);
        $kiri->addText('NIP. '.$nipKepala, ['size' => 9]);

        $kanan = $tandaTangan->addCell(4500);
        $kanan->addText($kotaTtd.', '.now()->translatedFormat('d F Y'), ['size' => 9]);
        $kanan->addText('Guru Mata Pelajaran', ['size' => 9]);
        $kanan->addTextBreak(3);
        $kanan->addText($sebaran->teacher?->name ?? '-', ['bold' => true, 'underline' => 'single', 'size' => 9.5]);
        $kanan->addText('NIP. '.($sebaran->teacher?->nip ?? '-'), ['size' => 9]);

        $path = storage_path("app/exports/sebaran-{$sebaran->id}.docx");
        @mkdir(dirname($path), 0775, true);
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return response()->download($path, "sebaran-{$sebaran->kode_sebaran}.docx")->deleteFileAfterSend(true);
    }

    /**
     * Kalimat cakupan TP yang dipakai header PDF/Word.
     *
     * @param  array{tp_tercatat:int, tp_tercakup:?int, tp_total:?int}  $ringkasan
     */
    private function teksCakupanTp(array $ringkasan): string
    {
        if ($ringkasan['tp_total'] !== null && $ringkasan['tp_total'] > 0) {
            return ($ringkasan['tp_tercakup'] ?? 0).'/'.$ringkasan['tp_total'].' TP resmi semester ini';
        }

        return $ringkasan['tp_tercatat'].' TP tercatat di unit materi';
    }

    /**
     * Ringkasan yang wajib tampil sama di PDF dan Word: jumlah TP yang
     * tercatat di unit serta status rekonsiliasi JP terhadap ATP.
     *
     * @return array{tp_tercatat:int, tp_tercakup:?int, tp_total:?int, jp_atp:?int, jp_selisih:?int}
     */
    private function ringkasanEkspor(SebaranMateri $sebaran): array
    {
        $meta = (array) ($sebaran->meta ?? []);
        $units = (array) ($sebaran->materi_units ?? []);

        $tpIds = collect($units)
            ->flatMap(fn ($unit) => (array) ($unit['tp_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique();

        // Dokumen lama/AI kadang hanya mengisi daftar_tp; tanpa fallback ini
        // header ekspor menulis "0 TP tercatat" padahal tabelnya memuat TP.
        $tpTercatat = $tpIds->isNotEmpty()
            ? $tpIds->count()
            : collect($units)
                ->flatMap(fn ($unit) => (array) ($unit['daftar_tp'] ?? []))
                ->map(fn ($tp) => trim((string) ($tp['kode'] ?? '')))
                ->filter()
                ->unique()
                ->count();

        return [
            'tp_tercatat' => $tpTercatat,
            'tp_tercakup' => isset($meta['tp_tercakup']) ? (int) $meta['tp_tercakup'] : null,
            'tp_total' => isset($meta['tp_total']) ? (int) $meta['tp_total'] : null,
            'jp_atp' => isset($meta['jp_atp']) ? (int) $meta['jp_atp'] : null,
            'jp_selisih' => isset($meta['jp_selisih']) ? (int) $meta['jp_selisih'] : null,
        ];
    }

    /**
     * Catatan revisi terakhir yang harus terlihat oleh guru pemilik dokumen.
     */
    private function catatanRevisi(SebaranMateri $sebaran): ?string
    {
        $meta = (array) ($sebaran->meta ?? []);
        $catatan = $meta['catatan_revisi'] ?? ($meta['status_meta']['catatan'] ?? null);
        $catatan = is_string($catatan) ? trim($catatan) : '';

        return $catatan !== '' ? $catatan : null;
    }

    private function authorizeView(Request $request, SebaranMateri $sebaran): void
    {
        $user = $request->user();
        if ($user->hasRole(['admin', 'panitia'])) {
            return;
        }
        $guru = Teacher::where('user_id', $user->id)->first();
        abort_unless($guru && (int) $sebaran->teacher_id === (int) $guru->id, 403);
    }

    private function tentukanGuru(User $user, ?int $teacherId): Teacher
    {
        if ($user->hasRole(['admin', 'panitia'])) {
            if ($teacherId !== null && $teacherId > 0) {
                return Teacher::findOrFail($teacherId);
            }
            $sendiri = Teacher::where('user_id', $user->id)->first();
            if ($sendiri) {
                return $sendiri;
            }

            throw ValidationException::withMessages([
                'teacher_id' => 'Pilih guru pengampu terlebih dahulu. Admin/panitia tidak lagi otomatis memakai guru pertama.',
            ]);
        }

        $guru = Teacher::where('user_id', $user->id)->first();
        if ($guru === null) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Akun Anda belum terhubung ke data guru. Hubungi admin.',
            ]);
        }

        return $guru;
    }

    private function pastikanMapelDiampu(Teacher $guru, int $subjectId): void
    {
        $diampu = $guru->mapelDiampuIds();

        // Guru yang belum punya data penugasan tidak dikunci (data lama), tetapi
        // begitu penugasan diisi, mapel di luar daftar ditolak.
        if ($diampu !== [] && ! in_array($subjectId, $diampu, true)) {
            throw ValidationException::withMessages([
                'subject_id' => 'Anda hanya dapat membuat sebaran untuk mata pelajaran yang diampukan.',
            ]);
        }
    }

    /**
     * @return array{minggu_efektif:int, jp_total:int, jp_tidak_efektif:int, jp_efektif:int}
     */
    private function hitungJp(int $jpMinggu, int $totalMinggu, int $nonEfektif): array
    {
        $jpMinggu = max(1, $jpMinggu);
        $totalMinggu = max(10, $totalMinggu);
        $nonEfektif = max(0, $nonEfektif);
        $mingguEfektif = max(1, $totalMinggu - $nonEfektif);

        return [
            'minggu_efektif' => $mingguEfektif,
            'jp_total' => $totalMinggu * $jpMinggu,
            'jp_tidak_efektif' => $nonEfektif * $jpMinggu,
            'jp_efektif' => $mingguEfektif * $jpMinggu,
        ];
    }

    /**
     * @param  array<string, mixed>  $hasil
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @param  array{minggu_efektif:int, jp_total:int, jp_tidak_efektif:int, jp_efektif:int}  $jp
     * @return array<string, mixed>
     */
    private function metaDari(array $hasil, Collection $tpList, array $jp, string $fase, string $tingkat, int $semesterId): array
    {
        $units = collect((array) ($hasil['materi_units'] ?? []));
        $jpAtp = (int) ($hasil['jp_atp'] ?? 0);

        return [
            'versi_format' => 2,
            'sumber' => ($hasil['ai_generated'] ?? false) ? 'ai' : 'fallback',
            'semester_id' => $semesterId,
            'fase' => $fase,
            'tingkat' => $tingkat,
            'tp_total' => $tpList->count(),
            'tp_tercakup' => (int) ($hasil['tp_tercakup'] ?? 0),
            'tp_dengan_jp' => (int) ($hasil['tp_dengan_jp'] ?? 0),
            'jp_atp' => $jpAtp > 0 ? $jpAtp : null,
            'jp_selisih' => $jpAtp > 0 ? $jp['jp_efektif'] - $jpAtp : null,
            'unit_tanpa_jp' => $units->filter(fn ($u) => (int) ($u['alokasi_jp'] ?? 0) <= 0)->count(),
        ];
    }

    private function semesterIdUntuk(string $semester, int $tahunId): int
    {
        if ($tahunId > 0) {
            $id = (int) AcademicSemester::query()
                ->where('academic_year_id', $tahunId)
                ->whereRaw('LOWER(semester) = ?', [strtolower($semester)])
                ->value('id');
            if ($id > 0) {
                return $id;
            }
        }

        $aktif = AcademicSemester::query()->where('is_active', true)->first();
        if ($aktif && strtolower(trim((string) $aktif->semester)) === strtolower($semester)) {
            return (int) $aktif->id;
        }

        return 0;
    }

    private function queryScope(SebaranMateri $sebaran): Builder
    {
        return $this->tpScope->query((int) $sebaran->teacher_id, (int) $sebaran->subject_id, [
            'tingkat' => $sebaran->tingkat,
            'fase' => $sebaran->fase,
            'semester_id' => (int) $sebaran->academic_semester_id ?: (int) (AcademicSemester::periodeAktif()['semester'] ?? 0),
            'tahun_id' => (int) $sebaran->academic_year_id ?: $this->tpScope->tahunAjaranAktifId(),
        ]);
    }

    /**
     * Simpan tautan unit ke TP. Tautan dengan FK NULL tetap dibuat bila ada
     * snapshot kode, sehingga TP yang kemudian dihapus/dikeluarkan dari scope
     * muncul sebagai "stale" pada halaman detail.
     */
    private function sinkronkanTp(SebaranMateri $sebaran): void
    {
        $sebaran->tpLinks()->delete();

        $units = array_values((array) ($sebaran->materi_units ?? []));
        $allIds = [];
        $allKode = [];

        foreach ($units as $unit) {
            foreach ((array) ($unit['tp_ids'] ?? []) as $id) {
                if ((int) $id > 0) {
                    $allIds[(int) $id] = true;
                }
            }
            foreach ((array) ($unit['daftar_tp'] ?? []) as $baris) {
                $kode = trim((string) ($baris['kode'] ?? ''));
                if ($kode !== '') {
                    $allKode[$kode] = true;
                }
            }
        }

        if ($allIds === [] && $allKode === []) {
            return;
        }

        $ids = array_keys($allIds);
        $kode = array_keys($allKode);
        $valid = $this->queryScope($sebaran)
            ->where(function (Builder $q) use ($ids, $kode) {
                if ($ids !== []) {
                    $q->whereIn('id', $ids);
                }
                if ($kode !== []) {
                    $ids !== [] ? $q->orWhereIn('kode', $kode) : $q->whereIn('kode', $kode);
                }
            })
            ->get();

        $byId = $valid->keyBy(fn (TujuanPembelajaran $tp) => (int) $tp->id);
        $byKode = $valid
            ->filter(fn (TujuanPembelajaran $tp) => trim((string) $tp->kode) !== '')
            ->keyBy(fn (TujuanPembelajaran $tp) => trim((string) $tp->kode));

        $rows = [];
        $now = now();

        foreach ($units as $idx => $unit) {
            $unitIds = collect((array) ($unit['tp_ids'] ?? []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values();
            $daftar = collect((array) ($unit['daftar_tp'] ?? []))->values();
            $terpakai = [];

            foreach ($unitIds as $pos => $tpId) {
                $tp = $byId->get($tpId);
                $snapshot = $daftar->get($pos);
                $kodeSnapshot = trim((string) ($tp?->kode ?? ($snapshot['kode'] ?? '')));
                $deskripsiSnapshot = (string) ($tp?->deskripsi ?? ($snapshot['deskripsi'] ?? ''));

                // Id bisa sudah tidak sah (TP dipindah semester/dihapus) sementara
                // kode snapshot masih menunjuk TP yang sah. Pakai kode sebagai
                // jembatan agar tautan tidak jatuh ke NULL dan dihitung stale.
                if ($tp === null && $kodeSnapshot !== '') {
                    $tp = $byKode->get($kodeSnapshot);
                    $deskripsiSnapshot = (string) ($tp?->deskripsi ?? $deskripsiSnapshot);
                }

                if ($tp === null && $kodeSnapshot === '') {
                    continue;
                }

                $kunci = $kodeSnapshot !== '' ? 'k:'.$kodeSnapshot : 'i:'.$tpId;
                if (isset($terpakai[$kunci])) {
                    continue;
                }
                $terpakai[$kunci] = true;

                $rows[] = [
                    'sebaran_id' => $sebaran->id,
                    'unit_index' => $idx,
                    'tujuan_pembelajaran_id' => $tp?->id,
                    'kode_snapshot' => $kodeSnapshot !== '' ? $kodeSnapshot : null,
                    'deskripsi_snapshot' => $deskripsiSnapshot !== '' ? $deskripsiSnapshot : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Daftar TP yang tidak punya tp_ids (umum pada keluaran AI) tetap ditautkan.
            foreach ($daftar as $baris) {
                $kodeSnapshot = trim((string) ($baris['kode'] ?? ''));
                if ($kodeSnapshot === '' || isset($terpakai['k:'.$kodeSnapshot])) {
                    continue;
                }
                $tp = $byKode->get($kodeSnapshot);
                $terpakai['k:'.$kodeSnapshot] = true;

                $rows[] = [
                    'sebaran_id' => $sebaran->id,
                    'unit_index' => $idx,
                    'tujuan_pembelajaran_id' => $tp?->id,
                    'kode_snapshot' => $kodeSnapshot,
                    'deskripsi_snapshot' => (string) ($tp?->deskripsi ?? ($baris['deskripsi'] ?? '')),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            SebaranMateriTp::insert($chunk);
        }
    }

    private function simpanVersi(SebaranMateri $sebaran, int $userId, string $alasan): SebaranMateriVersi
    {
        return $sebaran->versi()->create([
            'user_id' => $userId,
            'nama_dokumen' => $sebaran->nama_dokumen,
            'rpe_data' => $sebaran->rpe_data,
            'materi_units' => $sebaran->materi_units,
            'meta' => $sebaran->meta,
            'alasan' => $alasan,
        ]);
    }

    /**
     * Simpan dokumen lalu lengkapi kode berbasis id baris.
     *
     * Kode memakai placeholder unik sebelum baris tersimpan agar constraint
     * `kode_sebaran` yang unik tetap terpenuhi pada INSERT pertama.
     */
    private function simpanKodeBaru(SebaranMateri $sebaran): SebaranMateri
    {
        if (! $sebaran->exists) {
            $sebaran->kode_sebaran = 'TMP-'.Str::uuid();
            $sebaran->save();

            $subject = Subject::find($sebaran->subject_id);
            $prefix = strtoupper(substr($subject?->code ?: 'MPL', 0, 4));

            $sebaran->kode_sebaran = sprintf('SEB-%s-%s-%04d', $prefix, date('Y'), $sebaran->id);
            $sebaran->save();

            return $sebaran;
        }

        $sebaran->save();

        return $sebaran;
    }
}
