<?php

namespace App\Http\Controllers\Guru;

use App\Exports\ModulExporter;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateModulAjarJob;
use App\Models\ExamSchedule;
use App\Models\IndikatorSoal;
use App\Models\KartusoalItem;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarKegiatan;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\Pengesahan;
use App\Models\Kurikulum\Referensi;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Policies\ModulAjarPolicy;
use App\Policies\TujuanPolicy;
use Database\Seeders\ModulAjarMasterSeeder;
use App\Services\DocumentPdfService;
use App\Services\Kurikulum\AlokasiWaktuService;
use App\Services\Kurikulum\IndikatorSoalService;
use App\Services\Kurikulum\KetercapaianTpService;
use App\Services\Kurikulum\ModulAjarGenerator;
use App\Services\Kurikulum\ModulAsesmenBuilder;
use App\Services\Kurikulum\SintaksPlanner;
use App\Services\Kurikulum\TelaahKartuAiService;
use App\Services\Kurikulum\TujuanScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manajemen Modul Ajar / RPM terpadu: pemilihan TP dari ATP, rencana alokasi waktu,
 * sintaks model pembelajaran, pipeline AI, validasi konsistensi, finalisasi & pengesahan.
 */
class ModulAjarController extends Controller
{
    public function __construct(
        private ModulAjarPolicy $policy,
        private TujuanPolicy $tujuanPolicy,
        private ModulAjarGenerator $generator,
        private AlokasiWaktuService $alokasi,
        private SintaksPlanner $sintaks,
        private ModulAsesmenBuilder $asesmen,
        private IndikatorSoalService $indikatorService,
        private TelaahKartuAiService $telaahAi,
        private KetercapaianTpService $ketercapaianTp,
        private TujuanScopeService $tpScope,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $query = ModulAjar::query()
            ->with([
                'subject:id,name,code',
                'teacher:id,name',
                'sebaran:id,kode_sebaran,nama_dokumen',
                'classroom:id,name',
                'modelPembelajaran:id,kode,nama',
                'template:id,kode,nama',
                'pertemuan:id,modul_ajar_id,jp',
                'modulTp.tujuanPembelajaran:id,kode',
            ])
            ->orderByDesc('updated_at');

        $guru = null;
        if (! $this->policy->bebas($user)) {
            $guru = Teacher::where('user_id', $user->id)->first();
            if ($guru) {
                $query->where('teacher_id', $guru->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('teacher_id')) {
            $query->where('teacher_id', (int) $request->input('teacher_id'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }

        $moduls = $query->paginate(20)->withQueryString();
        if (ModelPembelajaran::where('diverifikasi', true)->count() === 0 || ModulTemplate::where('aktif', true)->count() === 0) {
            (new ModulAjarMasterSeeder())->run();
        }
        $models = ModelPembelajaran::where('diverifikasi', true)->get(['id', 'kode', 'nama', 'cocok_untuk']);
        $templates = ModulTemplate::where('aktif', true)->get(['id', 'kode', 'nama', 'deskripsi']);

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json([
                'modul' => $moduls,
                'master' => [
                    'model_pembelajaran' => $models,
                    'template' => $templates,
                ],
            ]);
        }

        $subjects = Subject::orderBy('name')->get(['id', 'name', 'code']);

        return view('guru.modul_ajar.index', compact('moduls', 'subjects'));
    }

    public function generator(Request $request)
    {
        if (ModelPembelajaran::where('diverifikasi', true)->count() === 0 || ModulTemplate::where('aktif', true)->count() === 0) {
            (new ModulAjarMasterSeeder())->run();
        }

        $user = $request->user();
        $bebas = $this->policy->bebas($user);
        $guru = $bebas ? null : Teacher::where('user_id', $user->id)->first();
        $teachers = $bebas ? Teacher::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();
        $models = ModelPembelajaran::where('diverifikasi', true)->get(['id', 'kode', 'nama', 'cocok_untuk']);
        $templates = ModulTemplate::where('aktif', true)->get(['id', 'kode', 'nama', 'deskripsi']);
        $subjects = Subject::orderBy('name')->get(['id', 'name', 'code']);
        $tpList = TujuanPembelajaran::query()
            ->tp()
            ->aktif()
            ->when(! $bebas, fn ($q) => $guru ? $q->milikGuru($guru->id) : $q->whereRaw('1 = 0'))
            ->orderBy('urutan')
            ->limit(150)
            ->get(['id', 'teacher_id', 'kode', 'deskripsi', 'materi_pokok', 'mapel_id', 'fase', 'tingkat', 'jp']);

        $sebaranPrefill = null;
        if ($request->filled('sebaran_id')) {
            $sebaran = SebaranMateri::find((int) $request->input('sebaran_id'));
            if ($sebaran && ($bebas || ($guru && $sebaran->teacher_id === $guru->id))) {
                $units = array_values((array) ($sebaran->materi_units ?? []));
                $unitIdx = max(0, (int) $request->input('unit', 0));
                $unit = $units[$unitIdx] ?? null;

                if (is_array($unit)) {
                    $unitTpIds = collect((array) ($unit['tp_ids'] ?? []))
                        ->map(fn ($id) => (int) $id)
                        ->filter(fn ($id) => $id > 0)
                        ->values()
                        ->all();
                    $unitTpCodes = collect((array) ($unit['daftar_tp'] ?? []))
                        ->pluck('kode')
                        ->filter()
                        ->map(fn ($c) => trim((string) $c))
                        ->values()
                        ->all();

                    $matchedTps = collect();
                    if ($unitTpIds !== [] || $unitTpCodes !== []) {
                        // Scope yang sama dengan halaman Sebaran: kode TP tidak unik
                        // lintas semester/tahun, jadi tanpa scope ini prefill bisa
                        // menarik TP dari periode lain.
                        $matchedTps = $this->tpScope->query((int) $sebaran->teacher_id, (int) $sebaran->subject_id, [
                            'tingkat' => $sebaran->tingkat,
                            'fase' => $sebaran->fase,
                            'semester_id' => (int) $sebaran->academic_semester_id ?: (int) (AcademicSemester::periodeAktif()['semester'] ?? 0),
                            'tahun_id' => (int) $sebaran->academic_year_id ?: $this->tpScope->tahunAjaranAktifId(),
                        ])
                            ->where(function ($q) use ($unitTpIds, $unitTpCodes) {
                                if ($unitTpIds !== []) {
                                    $q->whereIn('id', $unitTpIds);
                                }
                                if ($unitTpCodes !== []) {
                                    $method = $unitTpIds !== [] ? 'orWhereIn' : 'whereIn';
                                    $q->{$method}('kode', $unitTpCodes);
                                }
                            })
                            ->orderBy('urutan')
                            ->get(['id', 'teacher_id', 'kode', 'deskripsi', 'materi_pokok', 'mapel_id', 'fase', 'tingkat', 'jp']);
                    }

                    // Bila tidak ada TP yang cocok, biarkan kosong: prefill TP yang
                    // salah lebih berbahaya daripada guru memilih TP secara manual.
                    $tpList = $tpList->concat($matchedTps)->unique('id')->values();
                    $resolvedTpIds = $matchedTps->pluck('id')->map(fn ($id) => (string) $id)->values()->all();

                    $alokasiJp = max(2, (int) ($unit['alokasi_jp'] ?? 2));
                    $pertemuan = max(1, (int) ($unit['jumlah_pertemuan'] ?? 1));
                    $baseJp = max(1, intdiv($alokasiJp, $pertemuan));
                    $sisaJp = $alokasiJp - ($baseJp * $pertemuan);
                    $blokArr = [];
                    for ($i = 0; $i < $pertemuan; $i++) {
                        $jpItem = $baseJp + ($i < $sisaJp ? 1 : 0);
                        $blokArr[] = min(6, max(1, $jpItem));
                    }

                    $sebaranPrefill = [
                        'sebaran_id' => $sebaran->id,
                        'kode_sebaran' => $sebaran->kode_sebaran,
                        'unit_index' => $unitIdx,
                        'nama_unit' => (string) ($unit['nama_unit'] ?? ''),
                        'lingkup_materi' => (string) ($unit['lingkup_materi'] ?? ''),
                        'teacher_id' => $sebaran->teacher_id ? (string) $sebaran->teacher_id : '',
                        'subject_id' => (string) $sebaran->subject_id,
                        'academic_year_id' => $sebaran->academic_year_id,
                        'academic_semester_id' => $sebaran->academic_semester_id,
                        'judul' => (string) ($unit['nama_unit'] ?: ($unit['lingkup_materi'] ?? '')),
                        'tingkat' => (string) ($sebaran->tingkat ?? '10'),
                        'fase' => (string) ($sebaran->fase ?? 'E'),
                        'blok_input' => implode(',', $blokArr),
                        'alokasi_teks' => "{$alokasiJp} JP ({$pertemuan} Pertemuan)",
                        'tp_ids' => $resolvedTpIds,
                        'tp_tidak_ditemukan' => $matchedTps->isEmpty(),
                        'selected_quick_tp' => $resolvedTpIds[0] ?? '',
                        'tingkat_kesulitan' => (string) ($unit['tingkat_kesulitan'] ?? 'sedang'),
                    ];
                }
            }
        }

        return view('guru.modul_ajar.generator', compact('models', 'templates', 'subjects', 'tpList', 'teachers', 'bebas', 'sebaranPrefill'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'sebaran_id' => 'nullable|exists:sebaran_materi,id',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'academic_year_id' => 'nullable|integer',
            'academic_semester_id' => 'nullable|integer',
            'fase' => 'nullable|string|max:5',
            'tingkat' => 'nullable|string|max:20',
            'blok_jadwal' => 'nullable|array|min:1',
            'blok_jadwal.*' => 'integer|min:1|max:6',
            'model_pembelajaran_id' => 'required|exists:model_pembelajaran,id',
            'modul_template_id' => 'required|exists:modul_template,id',
            'judul' => 'required|string|max:255',
            'kode_topik' => 'nullable|string|max:30',
            'konteks_tambahan' => 'nullable|string|max:2000',
            'tp_ids' => 'required|array|min:1',
            'tp_ids.*' => 'integer|exists:tujuan_pembelajaran,id',
        ]);

        $user = $request->user();
        $bebas = $this->policy->bebas($user);
        $subject = Subject::findOrFail($data['subject_id']);

        $tpIds = array_values(array_unique(array_map('intval', $data['tp_ids'])));

        if ($bebas) {
            $guru = $request->filled('teacher_id')
                ? Teacher::findOrFail((int) $request->input('teacher_id'))
                : Teacher::where('user_id', $user->id)->first();

            $tpList = TujuanPembelajaran::query()
                ->tp()
                ->aktif()
                ->where('mapel_id', $subject->id)
                ->whereIn('id', $tpIds)
                ->orderBy('urutan')
                ->get();

            if (! $guru && $tpList->isNotEmpty()) {
                $guru = Teacher::find($tpList->first()->teacher_id);
            }
            abort_if(! $guru, 422, 'Guru pengampu tidak ditemukan.');
        } else {
            $guru = Teacher::where('user_id', $user->id)->firstOrFail();
            $tpList = TujuanPembelajaran::query()
                ->tp()
                ->aktif()
                ->milikGuru($guru->id)
                ->where('mapel_id', $subject->id)
                ->whereIn('id', $tpIds)
                ->orderBy('urutan')
                ->get();
        }

        $sekolah = School::first();
        abort_if($tpList->count() !== count($tpIds), 422, 'Sebagian TP tidak valid atau bukan milik guru/mapel yang dipilih.');

        // Sebaran asal harus milik guru pengampu yang sama dan satu mapel:
        // tautan silang akan membuat jejak hulu-hilir menyesatkan.
        if (! empty($data['sebaran_id'])) {
            $sebaran = SebaranMateri::find((int) $data['sebaran_id']);
            abort_if(! $sebaran || (int) $sebaran->teacher_id !== (int) $guru->id, 422, 'Dokumen Sebaran yang dipilih bukan milik guru pengampu.');
            abort_if((int) $sebaran->subject_id !== (int) $subject->id, 422, 'Mata pelajaran Sebaran tidak sama dengan Modul Ajar.');
        }

        $modul = DB::transaction(function () use ($data, $guru, $sekolah, $subject, $tpList) {
            $totalJp = (int) $tpList->sum(fn ($tp) => (int) ($tp->jp ?: 2));

            $modul = ModulAjar::create([
                'teacher_id' => $guru->id,
                'subject_id' => $subject->id,
                'sebaran_id' => $data['sebaran_id'] ?? null,
                'classroom_id' => $data['classroom_id'] ?? null,
                'academic_year_id' => $data['academic_year_id'] ?? 0,
                'academic_semester_id' => $data['academic_semester_id'] ?? 0,
                'fase' => $data['fase'] ?? $tpList->first()?->fase,
                'tingkat' => $data['tingkat'] ?? $tpList->first()?->tingkat,
                'blok_jadwal' => $data['blok_jadwal'] ?? [2],
                'model_pembelajaran_id' => $data['model_pembelajaran_id'],
                'modul_template_id' => $data['modul_template_id'],
                'judul' => $data['judul'],
                'kode_topik' => $data['kode_topik'] ?? null,
                'menit_per_jp' => (int) ($sekolah?->menit_per_jp ?? 45),
                'kktp' => (int) ($subject->kktp ?? 75),
                'total_jp' => $totalJp,
                'konteks_tambahan' => $data['konteks_tambahan'] ?? null,
                'status' => 'draft',
            ]);

            foreach ($tpList as $idx => $tp) {
                $modul->modulTp()->create([
                    'tujuan_pembelajaran_id' => $tp->id,
                    'urutan' => $idx + 1,
                    'jp_atp' => $tp->jp ?: 2,
                ]);
            }

            return $modul;
        });

        return response()->json([
            'modul' => $modul->load(['modulTp.tujuanPembelajaran', 'modelPembelajaran', 'template']),
        ], 201);
    }

    public function show(Request $request, ModulAjar $modul)
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);

        $modul->load([
            'subject',
            'classroom',
            'modelPembelajaran',
            'template',
            'modulTp.tujuanPembelajaran',
            'unitMateri',
            'pertemuan.kegiatan',
            'lampiran',
            'pengesahan',
        ]);

        $identitasAlokasi = $this->alokasi->formatIdentitasAlokasi($modul);

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json([
                'modul' => $modul,
                'identitas_alokasi' => $identitasAlokasi,
            ]);
        }

        $models = ModelPembelajaran::where('diverifikasi', true)->get(['id', 'kode', 'nama']);
        $sekolah = School::first();
        $referensi = Referensi::query()
            ->where('diverifikasi', true)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $modul->subject_id))
            ->get();

        return view('guru.modul_ajar.show', compact('modul', 'identitasAlokasi', 'models', 'sekolah', 'referensi'));
    }

    private function pastikanBelumTerkunci(ModulAjar $modul): void
    {
        abort_if(
            in_array($modul->status, ['final', 'dicetak', 'disahkan'], true),
            422,
            'Dokumen sudah final/terkunci. Buat versi revisi untuk mengubah.'
        );
    }

    public function rencanaAlokasi(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        $this->pastikanBelumTerkunci($modul);

        $ringkasan = $this->generator->generateUnitMateri($modul, $request->user());

        return response()->json([
            'ringkasan' => $ringkasan,
            'identitas_alokasi' => $this->alokasi->formatIdentitasAlokasi($modul),
            'unit_materi' => $modul->unitMateri()->get(),
            'pertemuan' => $modul->pertemuan()->with('unitMateri')->get(),
        ]);
    }

    public function rekomendasiModel(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);

        return response()->json($this->generator->rekomendasiModel($modul, $request->user()));
    }

    public function gantiModel(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        $this->pastikanBelumTerkunci($modul);
        $data = $request->validate([
            'model_pembelajaran_id' => 'required|exists:model_pembelajaran,id',
        ]);

        $usangCount = 0;
        DB::transaction(function () use ($modul, $data, &$usangCount) {
            $modul->update(['model_pembelajaran_id' => $data['model_pembelajaran_id']]);
            $usangCount = $this->sintaks->tandaiUsangSaatGantiModel($modul);
        });

        return response()->json([
            'ok' => true,
            'kegiatan_ditandai_usang' => $usangCount,
        ]);
    }

    public function generate(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        abort_if(in_array($modul->status, ['final', 'dicetak', 'disahkan'], true), 422, 'Dokumen sudah final/terkunci.');

        $user = $request->user();
        $tahap = (string) $request->input('tahap', 'all');

        if ($tahap === 'all' && $request->boolean('use_queue') && config('queue.default') !== 'sync') {
            $modul->update(['status' => 'generating']);
            GenerateModulAjarJob::dispatch($modul->id, $user->id);

            return response()->json([
                'ok' => true,
                'queued' => true,
                'status' => 'generating',
            ]);
        }

        @set_time_limit(180);
        $statusAwal = $modul->status;
        $modul->update(['status' => 'generating']);

        $lampiran = ['berhasil' => [], 'gagal' => []];

        try {
            match ($tahap) {
                'template' => $this->generator->generateDariTemplate($modul),
                'unit_materi' => $this->generator->generateUnitMateri($modul, $user),
                'identifikasi' => $this->generator->generateIdentifikasi($modul, $user),
                'desain' => $this->generator->generateDesain($modul, $user),
                'pengalaman' => $this->generator->generatePengalamanSemuaPertemuan($modul, $user),
                'asesmen' => $this->generator->generateAsesmenNonSoal($modul, $user),
                'lampiran' => $lampiran = $this->generator->generateLampiranPelengkap($modul, $user),
                default => (function () use ($modul, $user, &$lampiran) {
                    if ($modul->unitMateri()->count() === 0) {
                        $this->generator->generateUnitMateri($modul, $user);
                    }
                    $this->generator->generateIdentifikasi($modul, $user);
                    $this->generator->generateDesain($modul, $user);
                    $this->generator->generatePengalamanSemuaPertemuan($modul, $user);
                    $this->generator->generateAsesmenNonSoal($modul, $user);
                    $lampiran = $this->generator->generateLampiranPelengkap($modul, $user);
                })(),
            };

            $modul->update(['status' => in_array($tahap, ['all', 'lampiran', 'template'], true) ? 'review' : 'draft']);
        } catch (\Throwable $e) {
            // Gagal membuat ulang lampiran tidak membatalkan dokumen inti yang sudah ada.
            $statusBaru = $tahap === 'lampiran' && in_array($statusAwal, ['draft', 'review'], true)
                ? $statusAwal
                : 'failed';

            $modul->update(['status' => $statusBaru]);
            report($e);

            return response()->json([
                'ok' => false,
                'tahap' => $tahap,
                'status' => $statusBaru,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'queued' => false,
            'tahap' => $tahap,
            'lampiran_gagal' => $lampiran['gagal'],
            'modul' => $modul->fresh(['pertemuan.kegiatan', 'lampiran']),
        ]);
    }

    /**
     * Kanvas A4 mentah untuk iframe di halaman generator.
     * Memakai partial dokumen yang sama dengan halaman pratinjau.
     */
    public function canvas(Request $request, ModulAjar $modul)
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);

        $modul->load([
            'subject',
            'classroom',
            'teacher',
            'modelPembelajaran',
            'template',
            'modulTp.tujuanPembelajaran',
            'pertemuan.kegiatan',
            'lampiran',
        ]);

        $identitasAlokasi = $this->alokasi->formatIdentitasAlokasi($modul);
        $sekolah = School::first();
        $referensi = Referensi::query()
            ->where('diverifikasi', true)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $modul->subject_id))
            ->get();

        return response()
            ->view('guru.modul_ajar.canvas_embed', compact('modul', 'identitasAlokasi', 'sekolah', 'referensi'))
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function status(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);

        return response()->json([
            'status' => $modul->status,
            'updated_at' => $modul->updated_at,
        ]);
    }

    public function updateKegiatan(Request $request, ModulAjarKegiatan $kegiatan): JsonResponse
    {
        $modul = $kegiatan->pertemuan->modulAjar;
        abort_unless($this->policy->update($request->user(), $modul), 403);
        $this->pastikanBelumTerkunci($modul);

        $data = $request->validate([
            'isi' => 'required|array',
            'disetujui' => 'boolean',
        ]);

        $kegiatan->update([
            'isi' => $data['isi'],
            'disetujui' => $data['disetujui'] ?? $kegiatan->disetujui,
            'usang' => false,
        ]);

        return response()->json(['ok' => true, 'kegiatan' => $kegiatan]);
    }

    public function generateKegiatanAi(Request $request, ModulAjarKegiatan $kegiatan): JsonResponse
    {
        $modul = $kegiatan->pertemuan->modulAjar;
        abort_unless($this->policy->update($request->user(), $modul), 403);
        $this->pastikanBelumTerkunci($modul);

        $isi = $this->generator->generateSatuKegiatan($kegiatan, $request->user());

        return response()->json(['ok' => true, 'isi' => $isi]);
    }

    public function validasi(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);
        $masalah = $this->generator->validasiKonsistensi($modul);

        return response()->json([
            'valid' => $masalah === [],
            'masalah' => $masalah,
        ]);
    }

    public function finalisasi(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);

        $masalah = $this->generator->validasiKonsistensi($modul);
        if ($masalah !== []) {
            return response()->json(['valid' => false, 'masalah' => $masalah], 422);
        }

        $kodeDokumen = $modul->kode_dokumen ?: sprintf(
            'MA/%s/%s/%s/%04d-v%d',
            strtoupper(substr($modul->subject?->code ?: 'MAPEL', 0, 5)),
            $modul->fase ?: 'X',
            date('Y'),
            $modul->id,
            $modul->versi
        );

        $modul->update([
            'kode_dokumen' => $kodeDokumen,
            'status' => 'final',
            'finalized_at' => now(),
        ]);

        return response()->json(['ok' => true, 'modul' => $modul]);
    }

    public function cetak(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        abort_unless(in_array($modul->status, ['final', 'dicetak'], true), 422, 'Modul harus difinalisasi sebelum dicetak.');

        $snapshot = json_encode($modul->load(['modulTp', 'pertemuan.kegiatan', 'lampiran'])->toArray());
        $hash = hash('sha256', (string) $snapshot);

        $pengesahan = Pengesahan::updateOrCreate(
            [
                'dokumen_type' => ModulAjar::class,
                'dokumen_id' => $modul->id,
                'versi' => $modul->versi,
            ],
            [
                'kode_dokumen' => $modul->kode_dokumen,
                'hash_isi' => $hash,
                'status' => 'menunggu_ttd',
                'dicetak_at' => now(),
                'dicetak_oleh' => $request->user()->id,
            ]
        );

        $modul->update(['status' => 'dicetak']);

        return response()->json(['ok' => true, 'pengesahan' => $pengesahan]);
    }

    public function unggahScan(Request $request, ModulAjar $modul)
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        abort_unless(in_array($modul->status, ['dicetak', 'disahkan'], true), 422, 'Klik "Kunci & Tandai Dicetak" terlebih dahulu sebelum mengunggah scan.');

        $data = $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tanggal_pengesahan' => 'required|date',
            'nama_pengesah' => 'required|string|max:150',
            'jabatan_pengesah' => 'nullable|string|max:150',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $path = $request->file('file')->store("pengesahan/modul-{$modul->id}", 'public');

        $pengesahan = $modul->pengesahan()->where('versi', $modul->versi)->firstOrFail();
        $pengesahan->update([
            'status' => 'disahkan',
            'file_scan_path' => $path,
            'tanggal_pengesahan' => $data['tanggal_pengesahan'],
            'nama_pengesah' => $data['nama_pengesah'],
            'jabatan_pengesah' => $data['jabatan_pengesah'] ?? 'Kepala Sekolah',
            'diunggah_oleh' => $request->user()->id,
            'diunggah_at' => now(),
            'catatan' => $data['catatan'] ?? null,
        ]);

        $modul->update(['status' => 'disahkan']);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'pengesahan' => $pengesahan]);
        }

        return back()->with('success', 'Scan pengesahan berhasil diunggah.');
    }

    public function revisi(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        abort_unless(in_array($modul->status, ['final', 'dicetak', 'disahkan'], true), 422, 'Hanya modul final/dicetak/disahkan yang perlu dibuat versi revisinya.');

        $modul->load(['modulTp', 'unitMateri', 'pertemuan.kegiatan', 'lampiran']);

        $baru = DB::transaction(function () use ($modul) {
            $versiBaru = $modul->versi + 1;
            $kodeDasar = preg_replace('/-v\d+$/', '', (string) $modul->kode_dokumen);

            $baru = $modul->replicate(['kode_dokumen', 'finalized_at', 'created_at', 'updated_at']);
            $baru->versi = $versiBaru;
            $baru->kode_dokumen = $kodeDasar ? "{$kodeDasar}-v{$versiBaru}" : null;
            $baru->status = 'draft';
            $baru->finalized_at = null;
            $baru->save();

            foreach ($modul->modulTp as $tp) {
                $baru->modulTp()->create($tp->only(['tujuan_pembelajaran_id', 'urutan', 'jp_atp', 'jp_usulan', 'alasan_penyesuaian']));
            }

            foreach ($modul->unitMateri as $unit) {
                $baru->unitMateri()->create($unit->only(['tujuan_pembelajaran_id', 'urutan', 'uraian', 'jenis', 'kompleksitas', 'estimasi_jp_ai', 'jp', 'dikunci_guru']));
            }

            foreach ($modul->pertemuan as $p) {
                $pBaru = $baru->pertemuan()->create($p->only(['nomor', 'judul', 'jp', 'catatan_antar_pertemuan', 'estimasi_menit_mandiri']));
                foreach ($p->kegiatan as $k) {
                    $pBaru->kegiatan()->create($k->only(['urutan', 'jenis', 'tahap', 'pengalaman', 'menit', 'isi', 'disetujui', 'usang']));
                }
            }

            foreach ($modul->lampiran as $lamp) {
                $baru->lampiran()->create($lamp->only(['jenis', 'judul', 'isi', 'disetujui']));
            }

            $modul->update(['status' => 'direvisi']);

            return $baru;
        });

        return response()->json(['ok' => true, 'modul' => $baru], 201);
    }

    public function destroy(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        abort_if(in_array($modul->status, ['dicetak', 'disahkan'], true), 422, 'Dokumen yang sudah dicetak/disahkan tidak dapat dihapus.');

        $modul->delete();

        return response()->json(['ok' => true]);
    }

    public function rakitAsesmen(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->update($request->user(), $modul), 403);
        $this->pastikanBelumTerkunci($modul);

        $data = $request->validate([
            'komposisi' => 'required|array|min:1',
            'komposisi.*.tp_id' => 'required|integer|exists:tujuan_pembelajaran,id',
            'komposisi.*.question_type' => 'nullable|string|max:30',
            'komposisi.*.bloom_level' => 'nullable|string|max:4',
            'komposisi.*.jumlah' => 'required|integer|min:1|max:50',
        ]);

        // Validasi: setiap tp_id dalam komposisi harus merupakan TP yang
        // terlampir pada modul (modul_ajar_tp). Tanpa ini, guru bisa memasukkan
        // tp_id dari modul/periode lain yang tidak relevan.
        $modulTpIds = $modul->modulTp()->pluck('tujuan_pembelajaran_id')->all();
        $komposisiTpIds = array_map(fn ($baris) => (int) $baris['tp_id'], $data['komposisi']);
        $tpTidakTerlampir = array_diff($komposisiTpIds, $modulTpIds);
        if ($tpTidakTerlampir !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'Terdapat Tujuan Pembelajaran yang tidak terlampir pada modul ini: '
                    . implode(', ', array_map('strval', $tpTidakTerlampir))
                    . '. Hanya TP yang terdaftar di modul yang boleh dirakit asesmennya.',
            ], 422);
        }

        $hasil = $this->asesmen->rakitDariBlueprint($modul, $data['komposisi']);
        $remedialPengayaan = $this->asesmen->ambilSoalRemedialDanPengayaan($modul);

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'soal_sumatif'],
            [
                'judul' => 'Lampiran 1.c Soal Sumatif & Kisi-kisi',
                'isi' => [
                    'kisi_kisi' => $hasil['kisi_kisi'],
                    'question_ids' => $hasil['terpilih']->pluck('id')->values()->all(),
                    'kekurangan' => $hasil['kekurangan'],
                ],
            ]
        );

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'remedial'],
            [
                'judul' => 'Lampiran 4 Remedial dan Pengayaan',
                'isi' => [
                    'remedial_ids' => $remedialPengayaan['remedial']->pluck('id')->values()->all(),
                    'pengayaan_ids' => $remedialPengayaan['pengayaan']->pluck('id')->values()->all(),
                ],
            ]
        );

        return response()->json([
            'ok' => true,
            'terpilih_count' => $hasil['terpilih']->count(),
            'kisi_kisi' => $hasil['kisi_kisi'],
            'kekurangan' => $hasil['kekurangan'],
            'remedial_count' => $remedialPengayaan['remedial']->count(),
            'pengayaan_count' => $remedialPengayaan['pengayaan']->count(),
        ]);
    }

    public function analisisRemedialCbt(Request $request, ModulAjar $modul): JsonResponse
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);

        return response()->json([
            'kktp' => $modul->kktp,
            'analisis' => $this->asesmen->analisisRemedialDariCbt($modul),
        ]);
    }

    public function generateIndikatorTp(Request $request, TujuanPembelajaran $tp): JsonResponse
    {
        abort_unless($this->tujuanPolicy->milik($request->user(), $tp), 403);

        $data = $request->validate([
            'jumlah' => 'nullable|integer|min:1|max:10',
            'sebaran' => 'nullable|string|max:50',
        ]);

        $indikator = $this->indikatorService->generateDariTp(
            $tp,
            $request->user(),
            (int) ($data['jumlah'] ?? 3),
            (string) ($data['sebaran'] ?? 'C2, C3, C4')
        );

        return response()->json(['ok' => true, 'indikator' => $indikator]);
    }

    public function approveIndikator(Request $request, IndikatorSoal $indikator): JsonResponse
    {
        $data = $request->validate(['disetujui' => 'required|boolean']);

        return response()->json([
            'ok' => true,
            'indikator' => $this->indikatorService->setStatusPersetujuan($indikator, (bool) $data['disetujui']),
        ]);
    }

    public function exportDocx(Request $request, ModulAjar $modul, ModulExporter $exporter)
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);
        $draft = ! in_array($modul->status, ['final', 'dicetak', 'disahkan'], true);
        $path = $exporter->build($modul, $draft);
        $slug = Str::slug($modul->judul) ?: 'modul-ajar';

        return response()->download($path, "modul-ajar-{$slug}-v{$modul->versi}.docx")->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request, ModulAjar $modul, DocumentPdfService $pdf)
    {
        abort_unless($this->policy->view($request->user(), $modul), 403);

        $modul->load([
            'subject',
            'classroom',
            'teacher',
            'modelPembelajaran',
            'template',
            'modulTp.tujuanPembelajaran',
            'pertemuan.kegiatan',
            'lampiran',
        ]);

        $identitasAlokasi = $this->alokasi->formatIdentitasAlokasi($modul);
        $sekolah = School::first();
        $referensi = Referensi::query()
            ->where('diverifikasi', true)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $modul->subject_id))
            ->get();

        $view = view('guru.modul_ajar.export_pdf', compact('modul', 'identitasAlokasi', 'sekolah', 'referensi'));
        $slug = Str::slug($modul->judul) ?: 'modul-ajar';

        return $pdf->download($view, "modul-ajar-{$slug}-v{$modul->versi}.pdf", 'portrait');
    }

    public function telaahKartuItem(Request $request, KartusoalItem $item): JsonResponse
    {
        $hasil = $this->telaahAi->telaah($item, $request->user());

        return response()->json(['ok' => true, 'telaah' => $hasil]);
    }

    public function ketercapaianTp(Request $request, ExamSchedule $schedule): JsonResponse
    {
        $ambang = (int) $request->input('ambang', 75);

        return response()->json([
            'schedule_id' => $schedule->id,
            'ambang' => $ambang,
            'laporan' => $this->ketercapaianTp->laporanUntukJadwal($schedule, $ambang),
        ]);
    }
}
