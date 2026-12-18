<?php

namespace App\Services\Kurikulum;

use App\Actions\Tujuan\GenerasiAlutDariTpAction;
use App\Actions\Tujuan\GenerasiKktpRubrikBatchAction;
use App\Actions\Tujuan\GenerasiPengalamanBelajarAction;
use App\Actions\Tujuan\GenerasiTpDariCpAction;
use App\Models\AcademicSemester;
use App\Models\AtpVersi;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\SebaranMateriTp;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CpElemenSync;
use Database\Seeders\ModulAjarMasterSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Orkestrator Studio Perangkat Ajar Terpadu:
 * CP -> TP + ATP (80% JP / 20% cadangan) -> KKTP Rubrik 4 Level ->
 * Pengalaman Belajar PM -> Sebaran Materi -> Modul Ajar AI -> Ekspor Excel.
 */
class KurikulumStudioService
{
    public const PERSEN_MAKS_TP = 0.8;

    public function __construct(
        private TujuanScopeService $tpScope,
        private GenerasiTpDariCpAction $tpGenerator,
        private GenerasiAlutDariTpAction $alutGenerator,
        private GenerasiKktpRubrikBatchAction $kktpBatchGenerator,
        private GenerasiPengalamanBelajarAction $pmGenerator,
        private SebaranGeneratorService $sebaranGenerator,
        private ModulAjarGenerator $modulGenerator,
        private CpElemenSync $elemenSync,
    ) {}

    /**
     * Muat seluruh data relasional untuk studio 6-tab pada satu scope kurikulum.
     *
     * @param  array{tingkat?:string, fase?:string, tahun_id?:int, semester_id?:int}  $scope
     * @return array<string, mixed>
     */
    public function muatWorkspace(Teacher $guru, Subject $subject, array $scope): array
    {
        $tingkat = trim((string) ($scope['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($scope['fase'] ?? '')));
        if ($fase === '' && $tingkat !== '' && ctype_digit($tingkat)) {
            $fase = CapaianPembelajaran::faseDariTingkat((int) $tingkat) ?? '';
        }

        $tahunId = (int) ($scope['tahun_id'] ?? 0);
        $semesterId = (int) ($scope['semester_id'] ?? 0);

        $cpRows = CapaianPembelajaran::query()
            ->master()
            ->where('is_active', true)
            ->where('mapel_id', $subject->id)
            ->when($fase !== '', fn ($q) => $q->untukFase($fase))
            ->when($tingkat !== '' && ctype_digit($tingkat), fn ($q) => $q->untukKelas($tingkat))
            ->orderBy('kode')
            ->get(['id', 'kode', 'elemen_cp', 'deskripsi', 'fase', 'tingkat', 'sumber_regulasi']);

        $tpCollection = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $tingkat,
            'fase' => $fase,
            'tahun_id' => $tahunId,
            'semester_id' => $semesterId,
            'hanya_aktif' => false,
        ])->with(['atpSemester:id,semester', 'academicSemester:id,semester'])->get();

        $tpRows = $tpCollection->map(fn (TujuanPembelajaran $tp) => $this->serializeTp($tp))->values()->all();

        $pbRows = $this->kelompokkanPengalaman($tpCollection);

        $sebaranRows = SebaranMateri::query()
            ->where('teacher_id', $guru->id)
            ->where('subject_id', $subject->id)
            ->when($tahunId > 0, fn ($q) => $q->where('academic_year_id', $tahunId))
            ->when($semesterId > 0, fn ($q) => $q->where('academic_semester_id', $semesterId))
            ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($fase !== '', fn ($q) => $q->where('fase', $fase))
            ->withCount('modulAjar as modul_ajar_count')
            ->orderByDesc('updated_at')
            ->get(['id', 'kode_sebaran', 'nama_dokumen', 'status', 'jp_per_minggu', 'minggu_efektif', 'jp_efektif', 'materi_units', 'ai_generated']);

        $modulRows = ModulAjar::query()
            ->where('teacher_id', $guru->id)
            ->where('subject_id', $subject->id)
            ->when($tahunId > 0, fn ($q) => $q->whereIn('academic_year_id', [0, $tahunId]))
            ->when($semesterId > 0, fn ($q) => $q->whereIn('academic_semester_id', [0, $semesterId]))
            ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($fase !== '', fn ($q) => $q->where('fase', $fase))
            ->with(['modelPembelajaran:id,nama,kode', 'template:id,nama,kode', 'modulTp:id,modul_ajar_id,tujuan_pembelajaran_id'])
            ->orderByDesc('updated_at')
            ->get(['id', 'sebaran_id', 'judul', 'kode_dokumen', 'status', 'total_jp', 'fase', 'tingkat', 'model_pembelajaran_id', 'modul_template_id', 'updated_at']);

        if (ModelPembelajaran::where('diverifikasi', true)->count() === 0 || ModulTemplate::where('aktif', true)->count() === 0) {
            (new ModulAjarMasterSeeder())->run();
        }

        $models = ModelPembelajaran::where('diverifikasi', true)->get(['id', 'kode', 'nama', 'cocok_untuk']);
        $templates = ModulTemplate::where('aktif', true)->get(['id', 'kode', 'nama', 'deskripsi']);

        $classrooms = Classroom::query()
            ->when($tingkat !== '' && ctype_digit($tingkat), fn ($q) => $q->where('level', $tingkat))
            ->orderBy('level')
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        $semestersTahun = AcademicSemester::query()
            ->when($tahunId > 0, fn ($q) => $q->where('academic_year_id', $tahunId))
            ->orderBy('id')
            ->get(['id', 'semester', 'academic_year_id', 'is_active']);

        return [
            'cp_rows' => $cpRows,
            'tp_rows' => $tpRows,
            'pb_rows' => $pbRows,
            'sebaran_rows' => $sebaranRows,
            'modul_rows' => $modulRows,
            'models' => $models,
            'templates' => $templates,
            'classrooms' => $classrooms,
            'semesters_tahun' => $semestersTahun,
            'dimensi_master' => TujuanPembelajaran::DIMENSI_PROFIL_LULUSAN,
        ];
    }

    /**
     * Langkah 1 -> 2: Generate draf TP + Dimensi Profil + Alokasi JP ATP (maks 80% JP tersedia) dari CP.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function generateTpDariCp(User $user, Subject $subject, array $params): array
    {
        $fase = strtoupper(trim((string) ($params['fase'] ?? '')));
        $tingkat = trim((string) ($params['tingkat'] ?? ''));
        if ($fase === '' && $tingkat !== '' && ctype_digit($tingkat)) {
            $fase = CapaianPembelajaran::faseDariTingkat($tingkat) ?? '';
        }

        $cpIds = array_values(array_filter(array_map('intval', (array) ($params['cp_ids'] ?? []))));
        $cpManual = trim((string) ($params['cp_text'] ?? ''));

        $cpQuery = CapaianPembelajaran::query()
            ->master()
            ->where('is_active', true)
            ->where('mapel_id', $subject->id)
            ->when($cpIds !== [], fn ($q) => $q->whereIn('id', $cpIds))
            ->when($cpIds === [] && $fase !== '', fn ($q) => $q->untukFase($fase))
            ->when($cpIds === [] && $tingkat !== '', fn ($q) => $q->untukKelas($tingkat))
            ->orderBy('kode');

        $cpMaster = $cpQuery->get(['id', 'kode', 'elemen_cp', 'deskripsi']);

        $sumberCp = $cpManual !== ''
            ? $cpManual
            : $cpMaster->map(fn ($cp) => "- [{$cp->kode}] Elemen ".($cp->elemen_cp ?: '-').': '.$cp->deskripsi)->implode("\n");

        if ($sumberCp === '') {
            throw new InvalidArgumentException("Belum ada teks CP atau Master CP untuk {$subject->name}. Tambahkan Master CP atau tempel teks CP terlebih dahulu.");
        }

        $semesterId = (int) ($params['semester_id'] ?? 0) ?: (int) (AcademicSemester::periodeAktif()['semester'] ?? 0);
        $semesterLabel = (string) (AcademicSemester::query()->whereKey($semesterId)->value('semester') ?? 'Ganjil');
        $prefixKode = $fase !== '' ? $fase : ($tingkat !== '' ? $tingkat : 'TP');

        $hasil = $this->tpGenerator->execute($user, [
            'mapel' => $subject->name,
            'fase' => CapaianPembelajaran::labelFase($fase ?: null),
            'tingkat' => $tingkat !== '' ? 'Kelas '.$tingkat : 'Umum',
            'kelas_list' => $tingkat !== '' ? 'Kelas '.$tingkat : 'Semua kelas',
            'semester' => $semesterId,
            'semester_label' => $semesterLabel,
            'elemen_cp' => (string) ($cpMaster->pluck('elemen_cp')->filter()->unique()->implode(', ')),
            'kode_cp' => (string) ($cpMaster->first()?->kode ?? ''),
            'jumlah' => (int) ($params['jumlah'] ?? 0),
            'sertakan_kktp' => false,
            'catatan' => (string) ($params['catatan'] ?? ''),
            'prefix_kode' => $prefixKode,
            'sumber_cp' => $sumberCp,
        ]);

        $jpPerMinggu = max(1, (int) ($params['jp_per_minggu'] ?? 3));
        $mingguEfektif = max(1, (int) ($params['minggu_efektif'] ?? 18));
        $jpTersedia = $jpPerMinggu * $mingguEfektif;
        $jpMaksTp = max(1, (int) floor($jpTersedia * self::PERSEN_MAKS_TP));

        $items = $hasil['items'];
        $n = count($items);
        $jpList = $n > 0 ? $this->bagiJpMerata($jpMaksTp, $n) : [];

        // Petakan tiap item ke cp_id terdekat berdasarkan nama elemen bila ada.
        $cpByElemen = $cpMaster->keyBy(fn ($c) => CpElemenSync::normalisasi($c->elemen_cp));
        $cpDefault = $cpMaster->first();

        $drafts = [];
        foreach ($items as $idx => $item) {
            $elemenNorm = CpElemenSync::normalisasi((string) ($item['elemen_cp'] ?? ''));
            $cpCocok = ($elemenNorm !== '' ? $cpByElemen->get($elemenNorm) : null) ?? $cpDefault;

            $drafts[] = [
                'id' => null,
                'urutan' => $idx + 1,
                'kode' => (string) ($item['kode'] ?? "{$prefixKode}.".($idx + 1)),
                'cp_id' => $cpCocok?->id,
                'kode_cp' => $cpCocok?->kode,
                'elemen_cp' => (string) ($item['elemen_cp'] ?? ($cpCocok?->elemen_cp ?? '')),
                'materi_pokok' => (string) ($item['materi_pokok'] ?? ''),
                'deskripsi' => (string) ($item['tujuan'] ?? ''),
                'level_kognitif' => (string) ($item['level_kognitif'] ?? 'C2'),
                'tp_sikap' => (string) ($item['tp_sikap'] ?? ''),
                'tp_keterampilan' => (string) ($item['tp_keterampilan'] ?? ''),
                'dimensi_profil' => (array) ($item['dimensi_profil'] ?? []),
                'jp' => $jpList[$idx] ?? 2,
                'atp_semester_id' => $semesterId,
                'semester_label' => ucfirst(strtolower($semesterLabel)),
                'peringatan' => (array) ($item['peringatan'] ?? []),
            ];
        }

        return [
            'items' => $drafts,
            'cakupan_cp' => $hasil['cakupan_cp'],
            'catatan' => $hasil['catatan'],
            'jp_tersedia' => $jpTersedia,
            'jp_maks_tp' => $jpMaksTp,
            'jp_cadangan' => max(0, $jpTersedia - array_sum(array_column($drafts, 'jp'))),
        ];
    }

    /**
     * Simpan/perbarui daftar TP & ATP (kode, elemen, materi, deskripsi, dimensi, semester, JP, urutan)
     * serta catat snapshot `AtpVersi`.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $scope
     * @return array{saved: int, updated: int, rows: array<int, array<string, mixed>>}
     */
    public function simpanTpAtp(Teacher $guru, Subject $subject, User $actor, array $items, array $scope, bool $replaceUnused = false): array
    {
        $semesterId = (int) ($scope['semester_id'] ?? 0) ?: (int) (AcademicSemester::periodeAktif()['semester'] ?? 0);
        $tahunId = AcademicSemester::tahunDariSemester($semesterId)
            ?? ((int) ($scope['tahun_id'] ?? 0) ?: $this->tpScope->tahunAjaranAktifId());
        $tingkat = trim((string) ($scope['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($scope['fase'] ?? '')));
        if ($fase === '' && $tingkat !== '' && ctype_digit($tingkat)) {
            $fase = CapaianPembelajaran::faseDariTingkat($tingkat) ?? '';
        }

        $saved = 0;
        $updated = 0;
        $hasilRows = [];

        DB::transaction(function () use ($guru, $subject, $actor, $items, $semesterId, $tahunId, $tingkat, $fase, $replaceUnused, &$saved, &$updated, &$hasilRows): void {
            $keepIds = collect($items)->pluck('id')->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->all();

            if ($replaceUnused) {
                $lama = $this->tpScope->query($guru->id, $subject->id, [
                    'tingkat' => $tingkat,
                    'fase' => $fase,
                    'tahun_id' => $tahunId,
                    'semester_id' => $semesterId,
                    'hanya_aktif' => false,
                ])->whereNotIn('id', $keepIds ?: [0])->get();

                foreach ($lama as $rowLama) {
                    if (! $rowLama->isUsed()) {
                        $rowLama->delete();
                    }
                }
            }

            $kodeDipakai = TujuanPembelajaran::query()
                ->tp()
                ->where('teacher_id', $guru->id)
                ->where('mapel_id', $subject->id)
                ->where('academic_semester_id', $semesterId)
                ->whereNotIn('id', $keepIds ?: [0])
                ->pluck('kode')
                ->map(fn ($k) => mb_strtoupper((string) $k))
                ->flip()
                ->all();

            foreach (array_values($items) as $idx => $item) {
                $deskripsi = trim((string) ($item['deskripsi'] ?? $item['tujuan'] ?? ''));
                if ($deskripsi === '') {
                    continue;
                }

                $tpId = (int) ($item['id'] ?? 0);
                $tp = $tpId > 0
                    ? TujuanPembelajaran::query()->tp()->milikGuru($guru->id)->find($tpId)
                    : null;

                $atpSemId = (int) ($item['atp_semester_id'] ?? $semesterId) ?: $semesterId;
                $kode = mb_strtoupper(mb_substr(trim((string) ($item['kode'] ?? '')), 0, 20));
                if ($kode === '' || ($tp === null && isset($kodeDipakai[$kode]))) {
                    $urut = $idx + 1;
                    $prefix = $fase !== '' ? $fase : ($tingkat !== '' ? $tingkat : 'TP');
                    do {
                        $kode = mb_strtoupper(mb_substr("{$prefix}.{$urut}", 0, 20));
                        $urut++;
                    } while (isset($kodeDipakai[$kode]));
                }
                $kodeDipakai[$kode] = true;

                $dimensi = TujuanPembelajaran::normalisasiDimensiList($item['dimensi_profil'] ?? []);
                $cpId = ! empty($item['cp_id']) ? (int) $item['cp_id'] : null;
                if ($cpId !== null) {
                    $cpValid = CapaianPembelajaran::query()->master()->where('mapel_id', $subject->id)->whereKey($cpId)->first();
                    $cpId = $cpValid?->id;
                }

                $elemenCp = CapaianPembelajaran::sanitasiTeks($item['elemen_cp'] ?? null);
                $elemenId = $this->elemenSync->resolusiElemenId($cpId, $elemenCp);
                $level = CapaianPembelajaran::normalisasiLevelKognitif($item['level_kognitif'] ?? null)
                    ?? CapaianPembelajaran::deteksiLevelKognitif($deskripsi);

                $atribut = [
                    'teacher_id' => $guru->id,
                    'mapel_id' => $subject->id,
                    'cp_id' => $cpId,
                    'elemen_id' => $elemenId,
                    'academic_year_id' => $tahunId,
                    'academic_semester_id' => $tp?->academic_semester_id ?: $semesterId,
                    'atp_semester_id' => $atpSemId,
                    'tingkat' => $tingkat !== '' ? $tingkat : ($tp?->tingkat ?: null),
                    'fase' => $fase !== '' ? $fase : ($tp?->fase ?: null),
                    'kode' => $kode,
                    'kode_cp' => CapaianPembelajaran::sanitasiKodeCp($item['kode_cp'] ?? $tp?->kode_cp),
                    'elemen_cp' => $elemenCp !== null ? mb_substr($elemenCp, 0, 100) : null,
                    'deskripsi' => $deskripsi,
                    'level_kognitif' => $level,
                    'materi_pokok' => ($m = CapaianPembelajaran::sanitasiTeks($item['materi_pokok'] ?? null)) !== null ? mb_substr($m, 0, 255) : null,
                    'dimensi_profil' => $dimensi !== [] ? $dimensi : null,
                    'jp' => max(1, (int) ($item['jp'] ?? 2)),
                    'urutan' => (int) ($item['urutan'] ?? ($idx + 1)),
                    'is_active' => true,
                    'status' => $tp?->status ?: 'approved',
                ];

                if ($tp !== null) {
                    $tp->update($atribut);
                    $updated++;
                } else {
                    $tp = TujuanPembelajaran::create($atribut);
                    $saved++;
                }

                $hasilRows[] = $tp->fresh(['atpSemester:id,semester', 'academicSemester:id,semester']);
            }

            if ($hasilRows !== []) {
                $this->catatVersiAtp($guru->id, $subject->id, $fase, $tingkat, $hasilRows, $actor->id);
            }
        });

        return [
            'saved' => $saved,
            'updated' => $updated,
            'rows' => array_map(fn (TujuanPembelajaran $tp) => $this->serializeTp($tp), $hasilRows),
        ];
    }

    /**
     * Langkah 2b: Susun ulang ATP (urutan + JP maksimal 80% JP tersedia) memakai AI dari TP tersimpan.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function susunAtpAi(User $user, Teacher $guru, Subject $subject, array $params): array
    {
        $tingkat = trim((string) ($params['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($params['fase'] ?? '')));
        $semesterId = (int) ($params['semester_id'] ?? 0) ?: (int) (AcademicSemester::periodeAktif()['semester'] ?? 0);
        $tahunId = (int) ($params['tahun_id'] ?? 0) ?: $this->tpScope->tahunAjaranAktifId();

        $tpList = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $tingkat,
            'fase' => $fase,
            'tahun_id' => $tahunId,
            'semester_id' => $semesterId,
            'hanya_aktif' => false,
        ])->get();

        if ($tpList->isEmpty()) {
            throw new InvalidArgumentException('Belum ada TP tersimpan untuk disusun menjadi ATP.');
        }

        $jpPerMinggu = max(1, (int) ($params['jp_per_minggu'] ?? 3));
        $mingguEfektif = max(1, (int) ($params['minggu_efektif'] ?? 18));
        $jpTersedia = $jpPerMinggu * $mingguEfektif;
        $jpMaksTp = max($tpList->count(), (int) floor($jpTersedia * self::PERSEN_MAKS_TP));

        $hasil = $this->alutGenerator->execute($user, [
            'mapel' => $subject->name,
            'fase' => CapaianPembelajaran::labelFase($fase ?: null),
            'jp_total' => $jpMaksTp,
            'jp_tersedia' => $jpTersedia,
            'catatan' => (string) ($params['catatan'] ?? ''),
            'tp' => $tpList->map(fn (TujuanPembelajaran $tp) => [
                'kode' => $tp->kode,
                'tujuan' => $tp->deskripsi,
                'level_kognitif' => $tp->level_kognitif,
                'elemen_cp' => $tp->elemen_cp,
            ])->values()->all(),
        ]);

        // Terapkan urutan & JP hasil ATP ke TP terkait jika mode apply.
        $byKode = $tpList->keyBy(fn (TujuanPembelajaran $tp) => (string) $tp->kode);
        $semestersTahun = AcademicSemester::query()
            ->when($tahunId > 0, fn ($q) => $q->where('academic_year_id', $tahunId))
            ->get()
            ->keyBy(fn ($s) => strtolower(trim((string) $s->semester)));

        $urutanPerSem = [];
        $updatedRows = [];
        DB::transaction(function () use ($hasil, $byKode, $semestersTahun, $semesterId, &$urutanPerSem, &$updatedRows): void {
            foreach ($hasil['alur'] as $blokSem) {
                $semKey = strtolower(trim((string) ($blokSem['semester'] ?? '')));
                $semTarget = $semestersTahun->get($semKey)?->id ?? $semesterId;

                foreach ($blokSem['items'] as $item) {
                    $tp = $byKode->get((string) $item['kode']);
                    if (! $tp) {
                        continue;
                    }
                    $urutanPerSem[$semTarget] = ($urutanPerSem[$semTarget] ?? 0) + 1;
                    $tp->update([
                        'urutan' => $urutanPerSem[$semTarget],
                        'jp' => (int) $item['jp'],
                        'atp_semester_id' => $semTarget,
                    ]);
                    $updatedRows[] = $tp->fresh(['atpSemester:id,semester', 'academicSemester:id,semester']);
                }
            }
        });

        if ($updatedRows !== []) {
            $this->catatVersiAtp($guru->id, $subject->id, $fase, $tingkat, $updatedRows, $user->id);
        }

        $segar = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $tingkat,
            'fase' => $fase,
            'tahun_id' => $tahunId,
            'semester_id' => $semesterId,
            'hanya_aktif' => false,
        ])->with(['atpSemester:id,semester', 'academicSemester:id,semester'])->get();

        return [
            'alur' => $hasil['alur'],
            'total_jp' => $hasil['total_jp'],
            'jp_tersedia' => $jpTersedia,
            'jp_cadangan' => max(0, $jpTersedia - $hasil['total_jp']),
            'catatan' => $hasil['catatan'],
            'rows' => $segar->map(fn (TujuanPembelajaran $tp) => $this->serializeTp($tp))->values()->all(),
        ];
    }

    /**
     * Langkah 3: Generate KKTP Rubrik 4 Level batch (per 6 TP) dan simpan ke database.
     *
     * @param  array<string, mixed>  $scope
     * @param  array<int, int>  $tpIds
     * @return array<int, array<string, mixed>>
     */
    public function generateDanSimpanKktp(User $user, Teacher $guru, Subject $subject, array $scope, array $tpIds = []): array
    {
        $tpList = $this->ambilTpScope($guru, $subject, $scope, $tpIds);
        $fase = strtoupper(trim((string) ($scope['fase'] ?? ($tpList->first()?->fase ?? 'E'))));

        $rubrikList = $this->kktpBatchGenerator->execute($user, $tpList, $subject->name, $fase);

        $this->simpanKktp($guru, $rubrikList);

        $segar = $this->ambilTpScope($guru, $subject, $scope, $tpIds);

        return $segar->map(fn (TujuanPembelajaran $tp) => $this->serializeTp($tp))->values()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function simpanKktp(Teacher $guru, array $items): int
    {
        $updated = 0;

        DB::transaction(function () use ($guru, $items, &$updated): void {
            foreach ($items as $item) {
                $tpId = (int) ($item['tp_id'] ?? $item['id'] ?? 0);
                if ($tpId <= 0) {
                    continue;
                }
                $tp = TujuanPembelajaran::query()->tp()->milikGuru($guru->id)->find($tpId);
                if (! $tp) {
                    continue;
                }

                $rubrik = [
                    'belum_layak' => trim((string) ($item['belum_layak'] ?? $item['belum'] ?? '')),
                    'layak' => trim((string) ($item['layak'] ?? '')),
                    'cakap' => trim((string) ($item['cakap'] ?? '')),
                    'mahir' => trim((string) ($item['mahir'] ?? '')),
                    'teknik_asesmen' => trim((string) ($item['teknik_asesmen'] ?? $item['teknik'] ?? '')),
                ];

                $teksRingkas = TujuanPembelajaran::formatKktpRubrikTeks($rubrik);

                $tp->update([
                    'kktp_rubrik' => $rubrik,
                    'kriteria_ketercapaian' => $teksRingkas !== '' ? $teksRingkas : $tp->kriteria_ketercapaian,
                ]);
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Langkah 4: Generate Pengalaman Belajar Pembelajaran Mendalam batch (per 6 topik) & sinkron ke TP + Sebaran.
     *
     * @param  array<string, mixed>  $scope
     * @param  array<int, int>  $tpIds
     * @return array<int, array<string, mixed>>
     */
    public function generateDanSimpanPengalaman(User $user, Teacher $guru, Subject $subject, array $scope, array $tpIds = []): array
    {
        $tpList = $this->ambilTpScope($guru, $subject, $scope, $tpIds);
        $fase = strtoupper(trim((string) ($scope['fase'] ?? ($tpList->first()?->fase ?? 'E'))));

        $pbList = $this->pmGenerator->execute($user, $tpList, $subject->name, $fase);

        $this->simpanPengalaman($guru, $subject, $scope, $pbList);

        $segar = $this->ambilTpScope($guru, $subject, $scope, $tpIds);

        return $this->kelompokkanPengalaman($segar);
    }

    /**
     * @param  array<string, mixed>  $scope
     * @param  array<int, array<string, mixed>>  $items
     */
    public function simpanPengalaman(Teacher $guru, Subject $subject, array $scope, array $items): int
    {
        $updated = 0;

        DB::transaction(function () use ($guru, $subject, $scope, $items, &$updated): void {
            foreach ($items as $item) {
                $tpIds = array_values(array_filter(array_map('intval', (array) ($item['tp_ids'] ?? []))));
                if ($tpIds === []) {
                    continue;
                }

                $payload = [
                    'topik' => trim((string) ($item['topik'] ?? '')),
                    'memahami' => trim((string) ($item['memahami'] ?? '')),
                    'mengaplikasikan' => trim((string) ($item['mengaplikasikan'] ?? '')),
                    'merefleksikan' => trim((string) ($item['merefleksikan'] ?? '')),
                    'kemitraan' => trim((string) ($item['kemitraan'] ?? '')),
                ];

                $tps = TujuanPembelajaran::query()->tp()->milikGuru($guru->id)->whereIn('id', $tpIds)->get();
                foreach ($tps as $tp) {
                    $tp->update(['pengalaman_belajar' => $payload]);
                    $updated++;
                }
            }

            // Sinkronkan pengalaman_belajar ke unit-unit SebaranMateri yang sudah ada pada scope ini.
            $sebaranList = SebaranMateri::query()
                ->where('teacher_id', $guru->id)
                ->where('subject_id', $subject->id)
                ->when(! empty($scope['tahun_id']), fn ($q) => $q->where('academic_year_id', (int) $scope['tahun_id']))
                ->when(! empty($scope['semester_id']), fn ($q) => $q->where('academic_semester_id', (int) $scope['semester_id']))
                ->get();

            $tpMap = $this->tpScope->query($guru->id, $subject->id, [
                'tingkat' => (string) ($scope['tingkat'] ?? ''),
                'fase' => (string) ($scope['fase'] ?? ''),
                'tahun_id' => (int) ($scope['tahun_id'] ?? 0),
                'semester_id' => (int) ($scope['semester_id'] ?? 0),
                'hanya_aktif' => false,
            ])->get()->keyBy('id');

            foreach ($sebaranList as $sebaran) {
                $units = (array) ($sebaran->materi_units ?? []);
                $berubah = false;
                foreach ($units as &$unit) {
                    $unitTpIds = array_map('intval', (array) ($unit['tp_ids'] ?? []));
                    foreach ($unitTpIds as $tid) {
                        $tp = $tpMap->get($tid);
                        if ($tp && is_array($tp->pengalaman_belajar)) {
                            $unit['pengalaman_belajar'] = $tp->pengalamanBelajarTerstruktur();
                            $unit['dimensi_profil'] = $tp->dimensiProfilList();
                            $berubah = true;
                            break;
                        }
                    }
                }
                unset($unit);
                if ($berubah) {
                    $sebaran->update(['materi_units' => $units]);
                }
            }
        });

        return $updated;
    }

    /**
     * Langkah 5a: Buat dokumen Sebaran Materi RPE otomatis dari TP/ATP scope aktif.
     *
     * @param  array<string, mixed>  $params
     */
    public function generateSebaran(User $user, Teacher $guru, Subject $subject, array $params): SebaranMateri
    {
        $semesterId = (int) ($params['semester_id'] ?? 0) ?: (int) (AcademicSemester::periodeAktif()['semester'] ?? 0);
        $tahunId = AcademicSemester::tahunDariSemester($semesterId)
            ?? ((int) ($params['tahun_id'] ?? 0) ?: $this->tpScope->tahunAjaranAktifId());
        $tingkat = trim((string) ($params['tingkat'] ?? '10')) ?: '10';
        $fase = strtoupper(trim((string) ($params['fase'] ?? ''))) ?: (CapaianPembelajaran::faseDariTingkat($tingkat) ?? 'E');

        $semesterNama = strtolower(trim((string) (AcademicSemester::query()->whereKey($semesterId)->value('semester') ?? 'ganjil')));
        $semesterKey = str_contains($semesterNama, 'genap') ? 'genap' : 'ganjil';

        $tpList = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => $tingkat,
            'fase' => $fase,
            'semester_id' => $semesterId,
            'tahun_id' => $tahunId,
        ])->get();

        if ($tpList->isEmpty()) {
            throw new InvalidArgumentException('Belum ada TP aktif/disetujui pada scope ini untuk menyusun Sebaran Materi.');
        }

        $jpPerMinggu = max(1, (int) ($params['jp_per_minggu'] ?? 3));
        $totalMinggu = max(10, (int) ($params['total_minggu_semester'] ?? 18));
        $nonEfektif = max(0, min($totalMinggu - 1, (int) ($params['minggu_tidak_efektif'] ?? 2)));
        $mingguEfektif = max(1, $totalMinggu - $nonEfektif);
        $jpTotal = $totalMinggu * $jpPerMinggu;
        $jpNonEfektif = $nonEfektif * $jpPerMinggu;
        $jpEfektif = $mingguEfektif * $jpPerMinggu;

        $hasil = $this->sebaranGenerator->generate($subject, $user, [
            'fase' => $fase,
            'tingkat' => $tingkat,
            'semester' => $semesterKey,
            'jp_per_minggu' => $jpPerMinggu,
            'total_minggu_semester' => $totalMinggu,
            'minggu_tidak_efektif' => $nonEfektif,
            'fokus_materi' => (string) ($params['fokus_materi'] ?? ''),
            'use_ai' => (bool) ($params['use_ai'] ?? true),
        ], $tpList);

        $namaDokumen = trim((string) ($params['nama_dokumen'] ?? ''))
            ?: "Program Semester {$subject->name} Kelas {$tingkat} (".ucfirst($semesterKey).')';

        $sebaran = DB::transaction(function () use (
            $namaDokumen,
            $guru,
            $subject,
            $tahunId,
            $semesterId,
            $fase,
            $tingkat,
            $jpPerMinggu,
            $totalMinggu,
            $nonEfektif,
            $mingguEfektif,
            $jpTotal,
            $jpNonEfektif,
            $jpEfektif,
            $hasil
        ): SebaranMateri {
            $sebaran = new SebaranMateri([
                'kode_sebaran' => 'TMP-'.Str::uuid(),
                'nama_dokumen' => $namaDokumen,
                'teacher_id' => $guru->id,
                'subject_id' => $subject->id,
                'academic_year_id' => $tahunId,
                'academic_semester_id' => $semesterId,
                'fase' => $fase,
                'tingkat' => $tingkat,
                'jp_per_minggu' => $jpPerMinggu,
                'total_minggu_semester' => $totalMinggu,
                'minggu_tidak_efektif' => $nonEfektif,
                'minggu_efektif' => $mingguEfektif,
                'jp_total' => $jpTotal,
                'jp_tidak_efektif' => $jpNonEfektif,
                'jp_efektif' => $jpEfektif,
                'rpe_data' => $hasil['rpe_data'],
                'materi_units' => $hasil['materi_units'],
                'meta' => [
                    'tp_total' => $hasil['tp_total'],
                    'tp_tercakup' => $hasil['tp_tercakup'],
                    'tp_dengan_jp' => $hasil['tp_dengan_jp'],
                    'jp_atp' => $hasil['jp_atp'],
                    'jp_selisih' => $hasil['jp_atp'] > 0 ? $jpEfektif - $hasil['jp_atp'] : null,
                ],
                'status' => 'draft',
                'ai_generated' => $hasil['ai_generated'],
            ]);
            $sebaran->save();

            $prefix = strtoupper(substr($subject->code ?: 'MPL', 0, 4));
            $sebaran->kode_sebaran = sprintf('SEB-%s-%s-%04d', $prefix, date('Y'), $sebaran->id);
            $sebaran->save();

            $now = now();
            $links = [];
            foreach (array_values((array) $hasil['materi_units']) as $uIdx => $unit) {
                foreach ((array) ($unit['daftar_tp'] ?? []) as $pos => $baris) {
                    $tpId = (int) (($unit['tp_ids'][$pos] ?? 0) ?: 0);
                    $links[] = [
                        'sebaran_id' => $sebaran->id,
                        'unit_index' => $uIdx,
                        'tujuan_pembelajaran_id' => $tpId > 0 ? $tpId : null,
                        'kode_snapshot' => mb_substr((string) ($baris['kode'] ?? ''), 0, 50) ?: null,
                        'deskripsi_snapshot' => (string) ($baris['deskripsi'] ?? ''),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if ($links !== []) {
                SebaranMateriTp::insert($links);
            }

            return $sebaran;
        });

        return $sebaran->fresh();
    }

    /**
     * Langkah 5b: Buat Modul Ajar terhubung ke Sebaran & TP lalu generate seluruh bagiannya dengan AI.
     *
     * @param  array<string, mixed>  $params
     */
    public function buatDanGenerateModul(User $user, Teacher $guru, Subject $subject, array $params): ModulAjar
    {
        if (ModelPembelajaran::where('diverifikasi', true)->count() === 0 || ModulTemplate::where('aktif', true)->count() === 0) {
            (new ModulAjarMasterSeeder())->run();
        }

        $tpIds = array_values(array_filter(array_map('intval', (array) ($params['tp_ids'] ?? []))));
        if ($tpIds === []) {
            throw new InvalidArgumentException('Pilih minimal satu Tujuan Pembelajaran untuk Modul Ajar.');
        }

        $tpList = TujuanPembelajaran::query()
            ->tp()
            ->aktif()
            ->milikGuru($guru->id)
            ->where('mapel_id', $subject->id)
            ->whereIn('id', $tpIds)
            ->orderBy('urutan')
            ->get();

        if ($tpList->isEmpty()) {
            throw new InvalidArgumentException('TP terpilih tidak valid, belum disetujui, atau bukan milik guru pengampu.');
        }

        $sebaranId = ! empty($params['sebaran_id']) ? (int) $params['sebaran_id'] : null;
        if ($sebaranId !== null) {
            $sebaran = SebaranMateri::query()->where('teacher_id', $guru->id)->where('subject_id', $subject->id)->find($sebaranId);
            $sebaranId = $sebaran?->id;
        }

        $modelId = ! empty($params['model_pembelajaran_id'])
            ? (int) $params['model_pembelajaran_id']
            : (int) ModelPembelajaran::where('diverifikasi', true)->value('id');
        $templateId = ! empty($params['modul_template_id'])
            ? (int) $params['modul_template_id']
            : (int) ModulTemplate::where('aktif', true)->value('id');

        $jumlahPertemuan = max(1, min(6, (int) ($params['jumlah_pertemuan'] ?? 2)));
        $totalJp = max($jumlahPertemuan, (int) $tpList->sum(fn ($tp) => (int) ($tp->jp ?: 2)));
        $baseJp = max(1, intdiv($totalJp, $jumlahPertemuan));
        $sisa = $totalJp - ($baseJp * $jumlahPertemuan);
        $blokJadwal = [];
        for ($i = 0; $i < $jumlahPertemuan; $i++) {
            $blokJadwal[] = min(6, max(1, $baseJp + ($i < $sisa ? 1 : 0)));
        }

        $tpUtama = $tpList->first();
        $judul = trim((string) ($params['judul'] ?? ''))
            ?: ($tpUtama?->materi_pokok ?: ($tpUtama?->materi_esensial ?: "Modul {$subject->name} ({$tpUtama?->kode})"));

        $sekolah = School::first();

        $modul = DB::transaction(function () use (
            $guru,
            $subject,
            $sebaranId,
            $params,
            $tpUtama,
            $blokJadwal,
            $modelId,
            $templateId,
            $judul,
            $sekolah,
            $totalJp,
            $tpList
        ): ModulAjar {
            $modul = ModulAjar::create([
                'teacher_id' => $guru->id,
                'subject_id' => $subject->id,
                'sebaran_id' => $sebaranId,
                'classroom_id' => ! empty($params['classroom_id']) ? (int) $params['classroom_id'] : null,
                'academic_year_id' => (int) ($params['academic_year_id'] ?? ($tpUtama?->academic_year_id ?? 0)),
                'academic_semester_id' => (int) ($params['academic_semester_id'] ?? ($tpUtama?->atp_semester_id ?: ($tpUtama?->academic_semester_id ?? 0))),
                'fase' => trim((string) ($params['fase'] ?? ($tpUtama?->fase ?? 'E'))),
                'tingkat' => trim((string) ($params['tingkat'] ?? ($tpUtama?->tingkat ?? '10'))),
                'blok_jadwal' => $blokJadwal,
                'model_pembelajaran_id' => $modelId,
                'modul_template_id' => $templateId,
                'judul' => $judul,
                'menit_per_jp' => (int) ($sekolah?->menit_per_jp ?? 45),
                'kktp' => (int) ($subject->kktp ?? 75),
                'total_jp' => $totalJp,
                'konteks_tambahan' => ! empty($params['konteks_tambahan']) ? (string) $params['konteks_tambahan'] : null,
                'status' => 'generating',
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

        try {
            $this->modulGenerator->generateUnitMateri($modul, $user);
            $this->modulGenerator->generateIdentifikasi($modul, $user);
            $this->modulGenerator->generateDesain($modul, $user);
            $this->modulGenerator->generatePengalamanSemuaPertemuan($modul, $user);
            $this->modulGenerator->generateAsesmenNonSoal($modul, $user);
            $this->modulGenerator->generateLampiranPelengkap($modul, $user);

            $modul->update(['status' => 'review']);
        } catch (\Throwable $e) {
            $modul->update(['status' => 'failed']);
            throw $e;
        }

        return $modul->fresh(['modelPembelajaran:id,nama,kode', 'template:id,nama,kode', 'modulTp.tujuanPembelajaran']);
    }

    /**
     * @param  array<string, mixed>  $scope
     * @param  array<int, int>  $tpIds
     * @return Collection<int, TujuanPembelajaran>
     */
    private function ambilTpScope(Teacher $guru, Subject $subject, array $scope, array $tpIds): Collection
    {
        $query = $this->tpScope->query($guru->id, $subject->id, [
            'tingkat' => (string) ($scope['tingkat'] ?? ''),
            'fase' => (string) ($scope['fase'] ?? ''),
            'tahun_id' => (int) ($scope['tahun_id'] ?? 0),
            'semester_id' => (int) ($scope['semester_id'] ?? 0),
            'hanya_aktif' => false,
        ]);

        if ($tpIds !== []) {
            $query->whereIn('id', $tpIds);
        }

        $list = $query->get();
        if ($list->isEmpty()) {
            throw new InvalidArgumentException('Belum ada Tujuan Pembelajaran pada scope ini.');
        }

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeTp(TujuanPembelajaran $tp): array
    {
        $sem = $tp->atpSemester?->semester ?? $tp->academicSemester?->semester;

        return [
            'id' => (int) $tp->id,
            'kode' => (string) $tp->kode,
            'cp_id' => $tp->cp_id ? (int) $tp->cp_id : null,
            'kode_cp' => (string) ($tp->kode_cp ?? ''),
            'elemen_cp' => (string) ($tp->elemen_cp ?? ''),
            'materi_pokok' => (string) ($tp->materi_pokok ?? ''),
            'deskripsi' => (string) $tp->deskripsi,
            'level_kognitif' => (string) ($tp->level_kognitif ?? ''),
            'dimensi_profil' => $tp->dimensiProfilList(),
            'jp' => (int) ($tp->jp ?? 0),
            'urutan' => $tp->urutan !== null ? (int) $tp->urutan : null,
            'atp_semester_id' => $tp->atp_semester_id ? (int) $tp->atp_semester_id : ($tp->academic_semester_id ? (int) $tp->academic_semester_id : null),
            'semester_label' => $sem ? ucfirst(strtolower(trim((string) $sem))) : 'Ganjil',
            'status' => (string) ($tp->status ?? 'draft'),
            'kktp_rubrik' => $tp->kktpRubrikTerstruktur(),
            'pengalaman_belajar' => $tp->pengalamanBelajarTerstruktur(),
        ];
    }

    /**
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @return array<int, array<string, mixed>>
     */
    private function kelompokkanPengalaman(Collection $tpList): array
    {
        return $tpList->groupBy(function (TujuanPembelajaran $tp): string {
            $topik = trim((string) ($tp->materi_pokok ?: ($tp->materi_esensial ?: $tp->elemen_cp)));

            return $topik !== '' ? $topik : ('Topik '.$tp->kode);
        })->map(function (Collection $tps, string $topik): array {
            $kodes = $tps->pluck('kode')->filter()->values();
            $kodeLabel = $kodes->count() > 1 ? $kodes->first().'–'.$kodes->last() : (string) ($kodes->first() ?? '');
            $pb = $tps->map(fn (TujuanPembelajaran $t) => $t->pengalamanBelajarTerstruktur())
                ->first(fn (array $p) => $p['memahami'] !== '' || $p['mengaplikasikan'] !== '' || $p['merefleksikan'] !== '')
                ?? ['topik' => $topik, 'memahami' => '', 'mengaplikasikan' => '', 'merefleksikan' => '', 'kemitraan' => ''];

            return [
                'topik' => $topik,
                'kode_tp' => $kodeLabel,
                'tp_ids' => $tps->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'memahami' => $pb['memahami'],
                'mengaplikasikan' => $pb['mengaplikasikan'],
                'merefleksikan' => $pb['merefleksikan'],
                'kemitraan' => $pb['kemitraan'],
            ];
        })->values()->all();
    }

    /**
     * @return list<int>
     */
    private function bagiJpMerata(int $totalJp, int $jumlah): array
    {
        if ($jumlah <= 0) {
            return [];
        }
        $dasar = max(1, intdiv($totalJp, $jumlah));
        $sisa = max(0, $totalJp - ($dasar * $jumlah));
        $hasil = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $hasil[] = $dasar + ($i < $sisa ? 1 : 0);
        }

        return $hasil;
    }

    /**
     * @param  array<int, TujuanPembelajaran>  $rows
     */
    private function catatVersiAtp(int $teacherId, int $subjectId, string $fase, string $tingkat, array $rows, int $userId): void
    {
        $perSem = [];
        $totalJpSemua = 0;

        foreach ($rows as $r) {
            $semId = $r->atp_semester_id ? (int) $r->atp_semester_id : ($r->academic_semester_id ? (int) $r->academic_semester_id : null);
            $semLabel = ucfirst(strtolower(trim((string) ($r->atpSemester?->semester ?? $r->academicSemester?->semester ?? 'Ganjil'))));
            $key = $semId ? 'id:'.$semId : 'label:'.$semLabel;

            if (! isset($perSem[$key])) {
                $perSem[$key] = [
                    'semester' => $semLabel,
                    'semester_id' => $semId,
                    'total_jp' => 0,
                    'items' => [],
                ];
            }

            $jp = (int) ($r->jp ?? 0);
            $totalJpSemua += $jp;
            $perSem[$key]['total_jp'] += $jp;
            $perSem[$key]['items'][] = [
                'tp_id' => (int) $r->id,
                'kode' => (string) $r->kode,
                'jp' => $jp,
                'urutan' => (int) ($r->urutan ?? 0),
                'tujuan' => (string) $r->deskripsi,
            ];
        }

        $alur = array_values($perSem);

        DB::transaction(function () use ($teacherId, $subjectId, $fase, $tingkat, $totalJpSemua, $alur, $userId): void {
            AtpVersi::query()
                ->where('teacher_id', $teacherId)
                ->where('subject_id', $subjectId)
                ->where('status', 'applied')
                ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat), fn ($q) => $q->where(fn ($q2) => $q2->whereNull('tingkat')->orWhere('tingkat', '')))
                ->when($fase !== '', fn ($q) => $q->where(fn ($q2) => $q2->where('fase', $fase)->orWhereNull('fase')))
                ->update(['status' => 'archived']);

            AtpVersi::create([
                'teacher_id' => $teacherId,
                'subject_id' => $subjectId,
                'nama' => 'Studio ATP '.date('d/m/Y H:i'),
                'status' => 'applied',
                'fase' => $fase !== '' ? $fase : null,
                'tingkat' => $tingkat !== '' ? $tingkat : null,
                'total_jp' => $totalJpSemua,
                'alur' => $alur,
                'user_id' => $userId,
            ]);
        });
    }
}
