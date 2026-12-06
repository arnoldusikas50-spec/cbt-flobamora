<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\BatchSimpanTujuanAction;
use App\Actions\Tujuan\DuplikasiTujuanAction;
use App\Actions\Tujuan\GenerasiAlutDariTpAction;
use App\Actions\Tujuan\GenerasiKktpAction;
use App\Actions\Tujuan\GenerasiTpDariCpAction;
use App\Actions\Tujuan\HapusTujuanAction;
use App\Actions\Tujuan\ImporTujuanCsvAction;
use App\Actions\Tujuan\SalinTujuanAction;
use App\Actions\Tujuan\SimpanTujuanAction;
use App\Actions\Tujuan\StatusTujuanAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\AtpVersi;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\CakupanCpService;
use App\Services\PenugasanGuruService;
use App\Services\TujuanGuruService;
use App\Support\TujuanLinter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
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
class TujuanControllerBase extends Controller
{
    protected const TINGKAT = ['7', '8', '9', '10', '11', '12', '13'];

    protected const TINGKAT_SMA = ['10', '11', '12'];

    protected const TINGKAT_SMP = ['7', '8', '9'];

    public function __construct(
        protected TujuanGuruService $tujuan,
        protected PenugasanGuruService $penugasan,
        protected CakupanCpService $cakupan,
        protected SimpanTujuanAction $simpan,
        protected HapusTujuanAction $hapus,
        protected StatusTujuanAction $status,
        protected DuplikasiTujuanAction $duplikasi,
        protected SalinTujuanAction $salin,
        protected BatchSimpanTujuanAction $batch,
        protected ImporTujuanCsvAction $impor,
        protected GenerasiKktpAction $kktp,
        protected GenerasiTpDariCpAction $generateTp,
        protected GenerasiAlutDariTpAction $generateAlut
    ) {}

    public function index(Request $request): View
    {
        [$guru, $bebas, $idGuruDiabaikan] = $this->guruTerpilih($request);

        $filter = $this->filter($request);

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $activeSemester = AcademicSemester::query()->where('is_active', true)->first();

        $subjects = Subject::query()->orderBy('name')->get();

        // Guru hanya memilih mapel yang diampukan (assignments.mapel_kelas via
        // Teacher::mapelDiampuIds()); admin/panitia tetap melihat seluruh mapel.
        // Catatan: sumber penugasan modul TP adalah tabel `assignments`, bukan
        // question_banks/kartu_soal seperti PenugasanGuruService (yang dipakai
        // modul Nilai). TP adalah perencanaan mengajar, jai assignments lebih tepat.
        if (! $bebas && $guru !== null) {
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
                    fn ($q) => $q->where('academic_semester_id', (int) $semester))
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

        return view('guru.tujuan.index', [
            'tujuanList' => $tujuanList,
            'stats' => $stats,
            'cakupanCp' => $cakupanCp,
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
            'levels' => CapaianPembelajaran::LEVEL_KOGNITIF,
            'judul' => 'Tujuan Pembelajaran',
        ]);
    }

    protected function tingkatList(): array
    {
        $jenjang = strtoupper(trim((string) AppSetting::instance()->jenjang));

        if (in_array($jenjang, ['SMA', 'SMK', 'MA'], true)) {
            return self::TINGKAT_SMA;
        }

        if ($jenjang === 'SMP') {
            return self::TINGKAT_SMP;
        }

        return self::TINGKAT;
    }

    protected function susunRencanaAlur(Collection $kandidat, Collection $perKode, array $alur): array
    {
        $rencana = [];
        $dilewati = [];
        $semesterDilewati = [];
        $semesterPerTahun = [];

        foreach ($alur as $semester) {
            if (! is_array($semester)) {
                continue;
            }

            // Label dinormalisasi: "Semester Ganjil"/"GANJIL " -> "ganjil".
            $labelMentah = trim((string) ($semester['semester'] ?? ''));
            $label = $this->normLabelSemester($labelMentah);
            $labelSemester = in_array($label, ['ganjil', 'genap'], true) ? $label : null;
            $semesterIdEksplisit = (int) ($semester['semester_id'] ?? 0) ?: null;
            $urutan = 0;

            foreach ((array) ($semester['items'] ?? []) as $it) {
                if (! is_array($it)) {
                    continue;
                }

                $tp = null;
                $tpId = (int) ($it['tp_id'] ?? 0);
                if ($tpId > 0) {
                    $tp = $kandidat->firstWhere('id', $tpId);
                }
                if ($tp === null) {
                    $kode = trim((string) ($it['kode'] ?? ''));
                    $cocok = $kode !== '' ? ($perKode->get($kode) ?? collect()) : collect();
                    // Kode boleh sama antar semester — hanya terapkan bila tepat satu.
                    $tp = $cocok->count() === 1 ? $cocok->first() : null;
                }
                if ($tp === null) {
                    $dilewati[] = $it['kode'] ?? ('#'.$tpId);

                    continue;
                }

                // Urutan dinomori ulang per semester: urutan dari klien tidak
                // dipercaya karena bisa duplikat/acak, ATP menuntut runtunan.
                $urutan++;
                $data = [
                    'urutan' => $urutan,
                    'jp' => max(1, (int) $it['jp']),
                ];

                // Alokasi semester disimpan di atp_semester_id; academic_semester_id
                // (semester asal TP) tidak lagi ditimpa oleh ATP.
                $targetId = null;
                if ($semesterIdEksplisit !== null) {
                    if ((int) AcademicSemester::query()->whereKey($semesterIdEksplisit)->value('academic_year_id') === (int) $tp->academic_year_id) {
                        $targetId = $semesterIdEksplisit;
                    } else {
                        // Semester dari tahun ajaran lain tidak boleh dipasangkan ke TP ini.
                        $semesterDilewati[] = $tp->kode ?: ('#'.$tp->id);
                    }
                } elseif ($labelSemester !== null) {
                    $tahunTp = (int) $tp->academic_year_id;
                    if (! isset($semesterPerTahun[$tahunTp])) {
                        $semesterPerTahun[$tahunTp] = AcademicSemester::query()
                            ->where('academic_year_id', $tahunTp)
                            ->get(['id', 'semester'])
                            ->mapWithKeys(fn ($s) => [$this->normLabelSemester((string) $s->semester) => (int) $s->id])
                            ->all();
                    }
                    $targetId = $semesterPerTahun[$tahunTp][$labelSemester] ?? null;
                    if ($targetId === null) {
                        $semesterDilewati[] = $tp->kode ?: ('#'.$tp->id);
                    }
                } elseif ($labelMentah !== '') {
                    // Label semester tidak dikenal — dilaporkan, bukan didiamkan.
                    $semesterDilewati[] = $tp->kode ?: ('#'.$tp->id);
                }

                $data['atp_semester_id'] = $targetId;

                $rencana[] = [$tp, $data, [
                    'label' => $labelSemester,
                    'semester_id' => $targetId,
                    'alasan' => trim((string) ($it['alasan'] ?? '')),
                    'tujuan' => (string) $tp->deskripsi,
                ]];
            }
        }

        return ['rencana' => $rencana, 'dilewati' => $dilewati, 'semester_dilewati' => $semesterDilewati];
    }

    protected function normLabelSemester(string $label): string
    {
        $label = strtolower(trim($label));
        $label = trim((string) preg_replace('/^semester\s+/u', '', $label));

        return $label;
    }

    protected function scopeDariRencana(array $rencana): array
    {
        $daftar = collect($rencana)->map(fn (array $baris) => trim((string) ($baris[0]->tingkat ?? '')));
        $terisi = $daftar->filter()->unique()->values();

        if ($terisi->count() > 1) {
            throw new InvalidArgumentException('ATP harus disusun untuk satu kelas. TP pada alur berasal dari kelas '.$terisi->implode(', ').'.');
        }

        $tingkat = $terisi->first() ?: null;

        if ($tingkat !== null && $daftar->contains(fn (string $t): bool => $t === '')) {
            throw new InvalidArgumentException('ATP tidak boleh mencampur TP berkelas dengan TP umum (tanpa tingkat).');
        }

        $fase = collect($rencana)
            ->map(fn (array $baris) => strtoupper(trim((string) ($baris[0]->fase ?? ''))))
            ->filter()
            ->unique()
            ->values();

        if ($fase->count() > 1) {
            throw new InvalidArgumentException('ATP harus berada dalam satu fase. TP pada alur berasal dari fase '.$fase->implode(', ').'.');
        }

        return ['tingkat' => $tingkat, 'fase' => $fase->first()];
    }

    protected function batasiScopeAtp(Builder $query, ?string $tingkat, ?string $fase, int $tahunId): Builder
    {
        if ($tahunId > 0) {
            $query = $this->batasiTahunAjaran($query, $tahunId);
        }

        if ($tingkat !== null && $tingkat !== '') {
            $query->where('tingkat', (string) $tingkat);
        } else {
            $query->where(fn ($q) => $q->whereNull('tingkat')->orWhere('tingkat', ''));
            if ($fase !== null && $fase !== '') {
                $query->where(fn ($q) => $q->where('fase', $fase)->orWhereNull('fase'));
            }
        }

        return $query;
    }

    protected function batasiTahunAjaran(Builder $query, int $tahunId): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('academic_year_id')->orWhere('academic_year_id', 0)->orWhere('academic_year_id', $tahunId));
    }

    protected function tahunAjaranAktifId(): int
    {
        return (int) AcademicYear::query()->where('is_active', true)->value('id');
    }

    protected function scopeTingkatDariList(array $list): array
    {
        $terisi = collect($list)
            ->map(fn ($t) => trim((string) ($t['tingkat'] ?? '')))
            ->filter()
            ->unique()
            ->values();

        if ($terisi->count() > 1) {
            return [false, false];
        }

        $umum = collect($list)->contains(fn ($t) => trim((string) ($t['tingkat'] ?? '')) === '');

        return [$terisi->first() ?: null, $terisi->isNotEmpty() && $umum];
    }

    protected function susunAlurTersimpan(array $rencana): array
    {
        $cacheNama = [];
        $grup = [];

        foreach ($rencana as [$tp, $data, $meta]) {
            $key = $meta['semester_id'] !== null
                ? 'id:'.$meta['semester_id']
                : ($meta['label'] !== null ? 'label:'.$meta['label'] : 'tanpa');

            if (! isset($grup[$key])) {
                $grup[$key] = [
                    'semester' => $this->labelSemesterAlur($meta, $cacheNama),
                    'semester_id' => $meta['semester_id'],
                    'items' => [],
                ];
            }

            $grup[$key]['items'][] = [
                'tp_id' => (int) $tp->id,
                'kode' => $tp->kode,
                'jp' => (int) $data['jp'],
                'urutan' => (int) $data['urutan'],
                'alasan' => $meta['alasan'],
                'tujuan' => $meta['tujuan'],
            ];
        }

        return array_values($grup);
    }

    protected function labelSemesterAlur(array $meta, array &$cacheNama): string
    {
        if ($meta['label'] !== null) {
            return ucfirst((string) $meta['label']);
        }

        if ($meta['semester_id'] !== null) {
            $id = (int) $meta['semester_id'];
            if (! array_key_exists($id, $cacheNama)) {
                $cacheNama[$id] = AcademicSemester::query()->whereKey($id)->value('semester');
            }
            $nama = $this->normLabelSemester((string) $cacheNama[$id]);
            if ($nama !== '') {
                return ucfirst($nama);
            }
        }

        return 'Tanpa Semester';
    }

    protected function arsipkanVersiAktif(int $teacherId, int $mapelId, ?string $tingkat, ?string $fase, ?int $kecualiId = null): void
    {
        AtpVersi::query()
            ->where('teacher_id', $teacherId)
            ->where('subject_id', $mapelId)
            ->where('status', 'applied')
            ->when($kecualiId !== null, fn ($q) => $q->whereKeyNot($kecualiId))
            ->where(function ($q) use ($tingkat) {
                if ($tingkat !== null && $tingkat !== '') {
                    $q->where('tingkat', (string) $tingkat);
                } else {
                    $q->where(fn ($q2) => $q2->whereNull('tingkat')->orWhere('tingkat', ''));
                }
            })
            ->where(function ($q) use ($fase) {
                if ($fase !== null && $fase !== '') {
                    $q->where('fase', $fase);
                } else {
                    $q->where(fn ($q2) => $q2->whereNull('fase')->orWhere('fase', ''));
                }
            })
            ->update(['status' => 'arsip']);
    }

    protected function simpanVersiAtp(int $teacherId, int $mapelId, ?string $fase, ?string $tingkat, int $totalJp, array $alur, ?int $userId, ?string $nama = null, string $status = 'applied'): ?AtpVersi
    {
        try {
            return DB::transaction(function () use ($teacherId, $mapelId, $fase, $tingkat, $totalJp, $alur, $userId, $nama, $status) {
                if ($status === 'applied') {
                    $this->arsipkanVersiAktif($teacherId, $mapelId, $tingkat, $fase);
                }

                $mapelNama = Subject::query()->whereKey($mapelId)->value('name') ?: 'Mapel';
                $labelKelas = $tingkat !== null && $tingkat !== '' ? ' Kelas '.$tingkat : '';
                $labelStatus = $status === 'draft' ? ' (Draft)' : '';

                return AtpVersi::create([
                    'teacher_id' => $teacherId,
                    'subject_id' => $mapelId,
                    'nama' => trim((string) $nama) ?: 'ATP '.$mapelNama.$labelKelas.$labelStatus.' '.now()->format('d/m/Y H:i'),
                    'status' => $status,
                    'fase' => $fase,
                    'tingkat' => $tingkat !== null && $tingkat !== '' ? (string) $tingkat : null,
                    'total_jp' => $totalJp,
                    'alur' => $alur,
                    'user_id' => $userId,
                ]);
            });
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan versi ATP: '.$e->getMessage());

            return null;
        }
    }

    protected function konteksCpMaster(?Subject $mapel, string $fase): string
    {
        if (! $mapel) {
            return '';
        }

        $rows = CapaianPembelajaran::master()
            ->where('mapel_id', $mapel->id)
            ->where('is_active', true)
            ->when($fase !== '', fn ($q) => $q->untukFase($fase))
            // Batas longgar: elemen CP resmi bisa lebih dari segelintir — prompt
            // yang terpotong diam-diam membuat AI kehilangan rujukan CP.
            ->limit(40)
            ->get(['kode', 'elemen_cp', 'deskripsi']);

        if ($rows->isEmpty()) {
            return '';
        }

        return $rows->map(function ($row) {
            $prefix = trim(($row->kode ? "[{$row->kode}] " : '').($row->elemen_cp ? "Elemen {$row->elemen_cp}: " : ''));

            return '- '.$prefix.trim((string) $row->deskripsi);
        })->implode("\n");
    }

    protected function guruTerpilih(Request $request): array
    {
        $user = $request->user();
        abort_if($user === null, 403, 'Harus login untuk membuka Tujuan Pembelajaran.');

        $bebas = $this->penugasan->bebas($user);
        $idGuru = (int) ($request->input('id_guru') ?? 0);

        if (! $bebas) {
            // Guru selalu memakai barisnya sendiri; id_guru dari klien diabaikan.
            $guru = Teacher::query()->where('user_id', $user->id)->first();

            return [$guru, false, $idGuru > 0];
        }

        if ($idGuru > 0) {
            $guru = Teacher::query()->find($idGuru);
            abort_if($guru === null, 404, 'Guru yang dipilih tidak ditemukan.');

            return [$guru, true, false];
        }

        // Admin/panitia tanpa id_guru eksplisit → guru=null agar view menampilkan
        // prompt "pilih guru". Sebelumnya jatuh ke record Teacher sendiri yang
        // bisa membingungkan admin (mengira melihat semua, padahal lihat TP sendiri).
        return [null, true, false];
    }

    protected function guruTulis(Request $request): Teacher
    {
        [$guru] = $this->guruTerpilih($request);

        if ($guru === null) {
            throw new InvalidArgumentException('Silakan pilih Guru terlebih dahulu');
        }

        return $guru;
    }

    protected function pastikanMapelDiampu(Request $request, ?Teacher $guru, int $mapelId): void
    {
        $user = $request->user();

        if ($user !== null && $this->penugasan->bebas($user)) {
            return;
        }

        if ($guru === null || ! in_array($mapelId, $guru->mapelDiampuIds(), true)) {
            throw new InvalidArgumentException('Anda hanya dapat memilih mata pelajaran yang diampukan.');
        }
    }

    protected function filter(Request $request): array
    {
        return [
            // 'all' atau kosong = semua semester (opsi default "— Semua Semester —"
            // di view); nilai lain = id academic_semesters.
            'semester' => $request->input('semester'),
            'mapel' => $request->input('mapel_id') ?: $request->input('mapel'),
            'tingkat' => $request->input('tingkat'),
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ];
    }

    protected function validasiTujuan(Request $request): array
    {
        if (! $request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }
        if (! $request->has('deskripsi') && $request->has('tujuan')) {
            $request->merge(['deskripsi' => $request->input('tujuan')]);
        }
        if (! $request->has('academic_semester_id') && $request->has('id_smt')) {
            $request->merge(['academic_semester_id' => $request->input('id_smt')]);
        }

        return $request->validate([
            'kode' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['required', 'string'],
            'tingkat' => ['nullable', 'integer', 'between:1,99'],
            'fase' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp_id' => ['nullable', 'integer', 'exists:capaian_pembelajaran,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'kode_cp' => ['nullable', 'string', 'max:30'],
            'elemen_cp' => ['nullable', 'string', 'max:100'],
            'tp_sikap' => ['nullable', 'string', 'max:2000'],
            'tp_keterampilan' => ['nullable', 'string', 'max:2000'],
            'level_kognitif' => ['nullable', 'string', Rule::in(CapaianPembelajaran::LEVEL_KOGNITIF)],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
            'kriteria_ketercapaian' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(['draft', 'approved'])],
            'id_guru' => ['nullable', 'integer'],
        ]);
    }

    protected function validasiIds(Request $request): array
    {
        if ($request->has('ids')) {
            $input = $request->validate([
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ]);

            return $input['ids'];
        }

        if ($request->has('id')) {
            $input = $request->validate([
                'id' => ['required', 'integer'],
            ]);

            return [(int) $input['id']];
        }

        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        return $input['ids'];
    }

    protected function peringatanLevel(array $input): ?string
    {
        if (empty($input['deskripsi']) || empty($input['level_kognitif'])) {
            return null;
        }

        $detected = CapaianPembelajaran::deteksiLevelKognitif((string) $input['deskripsi']);

        if ($detected !== null && $detected !== strtoupper(trim((string) $input['level_kognitif']))) {
            return "Level kognitif yang dipilih ({$input['level_kognitif']}) tidak sesuai dengan KKO (terdeteksi {$detected}).";
        }

        return null;
    }

    protected function peringatanLinter(array $input): array
    {
        return TujuanLinter::periksa((string) ($input['deskripsi'] ?? ''), $input['level_kognitif'] ?? null);
    }

    protected function peringatanCp(array $input, TujuanPembelajaran $tp): array
    {
        $adaRujukan = trim((string) ($input['kode_cp'] ?? '')) !== ''
            || trim((string) ($input['elemen_cp'] ?? '')) !== ''
            || (int) ($input['cp_id'] ?? 0) > 0;

        if (! $adaRujukan || $tp->cp_id !== null) {
            return [];
        }

        return ['Kode/elemen CP tidak ditemukan pada master CP mapel ini; TP tidak akan terhitung dalam ketercakupan CP. Periksa ejaan atau pilih CP dari daftar.'];
    }

    protected function jalankan(callable $aksi): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'status' => true] + $aksi());
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
