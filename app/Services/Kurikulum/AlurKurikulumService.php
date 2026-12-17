<?php

namespace App\Services\Kurikulum;

use App\Models\AcademicSemester;
use App\Models\AtpVersi;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use App\Services\CakupanCpService;
use Illuminate\Support\Collection;

/**
 * Rangkuman satu scope kurikulum: CP → TP → ATP → Sebaran Materi.
 *
 * Scope yang dihormati sama dengan modul hilir (TujuanScopeService):
 * mapel, tingkat/kelas, fase, tahun ajaran, dan semester efektif
 * (`COALESCE(atp_semester_id, academic_semester_id)`). Tahap CP memakai
 * CakupanCpService dengan himpunan TP scope yang sama, jadi persentase
 * ketercakupan yang tampil di pipeline selalu cocok dengan TP yang
 * benar-benar berlaku pada periode terpilih.
 */
class AlurKurikulumService
{
    public function __construct(
        private CakupanCpService $cakupan,
        private TujuanScopeService $tpScope,
    ) {}

    /**
     * @param  array{tingkat?:mixed, fase?:mixed, tahun_id?:mixed, semester_id?:mixed}  $scope
     * @return array<string, mixed>
     */
    public function untuk(Teacher $guru, int $subjectId, array $scope = []): array
    {
        $periode = AcademicSemester::periodeAktif();
        $tahunId = (int) ($scope['tahun_id'] ?? 0) ?: (int) $periode['tahun'];
        $semesterId = (int) ($scope['semester_id'] ?? 0) ?: (int) $periode['semester'];

        $tingkat = trim((string) ($scope['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($scope['fase'] ?? '')));

        if ($fase === '' && $tingkat !== '' && ctype_digit($tingkat)) {
            $fase = CapaianPembelajaran::faseDariTingkat((int) $tingkat) ?? '';
        }

        // Semua status ikut dihitung — pipeline adalah alat pantau, bukan
        // hanya daftar TP yang sudah layak pakai.
        $tp = $this->tpScope
            ->query($guru->id, $subjectId, [
                'tingkat' => $tingkat,
                'fase' => $fase,
                'tahun_id' => $tahunId,
                'semester_id' => $semesterId,
                'hanya_aktif' => false,
            ])
            ->get();

        $cp = $this->cakupan->untuk(
            $guru,
            $subjectId,
            $fase !== '' ? $fase : null,
            $tp,
        );

        $statusCounts = $tp->countBy(fn (TujuanPembelajaran $t) => (string) ($t->status ?? 'draft'));
        $totalTp = $tp->count();
        $approved = (int) ($statusCounts['approved'] ?? 0);
        $tpBerlaku = $tp->filter(fn (TujuanPembelajaran $t) => $t->is_active && $t->status === 'approved')->count();

        // ATP: alokasi semester + JP + urutan pada TP scope ini.
        $dialokasikan = $tp->filter(fn (TujuanPembelajaran $t) => (int) ($t->atp_semester_id ?? 0) > 0)->count();
        $denganJp = $tp->filter(fn (TujuanPembelajaran $t) => (int) ($t->jp ?? 0) > 0)->count();
        $denganUrutan = $tp->filter(fn (TujuanPembelajaran $t) => $t->urutan !== null)->count();
        $atpLengkap = $tp->filter(fn (TujuanPembelajaran $t) => (int) ($t->atp_semester_id ?? 0) > 0
            && (int) ($t->jp ?? 0) > 0
            && $t->urutan !== null)->count();
        $jpTotal = (int) $tp->sum(fn (TujuanPembelajaran $t) => (int) ($t->jp ?? 0));

        $versiQuery = AtpVersi::query()
            ->where('teacher_id', $guru->id)
            ->where('subject_id', $subjectId)
            ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat), fn ($q) => $q->whereNull('tingkat'))
            ->when($fase !== '', fn ($q) => $q->where('fase', $fase), fn ($q) => $q->whereNull('fase'));
        $versiTerakhir = (clone $versiQuery)->orderByDesc('id')->first();
        $versiTotal = (clone $versiQuery)->count();

        $sebQuery = SebaranMateri::query()
            ->where('teacher_id', $guru->id)
            ->where('subject_id', $subjectId)
            ->when($tahunId > 0, fn ($q) => $q->where('academic_year_id', $tahunId))
            ->when($semesterId > 0, fn ($q) => $q->where('academic_semester_id', $semesterId))
            ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($fase !== '', fn ($q) => $q->where('fase', $fase));

        $sebPerStatus = (clone $sebQuery)
            ->selectRaw('LOWER(COALESCE(status, \'\')) as status_key, COUNT(*) as total')
            ->groupBy('status_key')
            ->pluck('total', 'status_key')
            ->map(fn ($v) => (int) $v)
            ->all();
        $totalSeb = array_sum($sebPerStatus);
        $sebDisetujui = (int) ($sebPerStatus['disetujui'] ?? 0);

        $sebaran = (clone $sebQuery)
            ->withCount('modulAjar as modul_ajar_count')
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get(['id', 'kode_sebaran', 'nama_dokumen', 'status', 'jp_efektif', 'academic_semester_id']);

        $statusTp = match (true) {
            $totalTp === 0 => 'kosong',
            $approved === $totalTp => 'selesai',
            default => 'proses',
        };

        $statusAtp = match (true) {
            $tpBerlaku === 0 => 'kosong',
            $atpLengkap >= $tpBerlaku => 'selesai',
            $atpLengkap > 0 || $dialokasikan > 0 => 'parsial',
            default => 'belum',
        };

        $statusSeb = match (true) {
            $totalSeb === 0 => 'kosong',
            $sebDisetujui > 0 => 'selesai',
            default => 'proses',
        };

        $statusCp = match (true) {
            ($cp['total'] ?? 0) === 0 => 'kosong',
            (float) ($cp['persen'] ?? 0) >= 100.0 => 'selesai',
            ($cp['tercakup'] ?? 0) > 0 => 'parsial',
            default => 'belum',
        };

        return [
            'guru' => $guru,
            'subject_id' => $subjectId,
            'tingkat' => $tingkat,
            'fase' => $fase,
            'tahun_id' => $tahunId,
            'semester_id' => $semesterId,
            'cp' => $cp,
            'tp' => [
                'total' => $totalTp,
                'approved' => $approved,
                'status_counts' => $statusCounts->all(),
                'contoh' => $tp->take(5)->map(fn (TujuanPembelajaran $t) => [
                    'id' => $t->id,
                    'kode' => $t->kode,
                    'deskripsi' => \Illuminate\Support\Str::limit((string) $t->deskripsi, 80),
                    'status' => (string) ($t->status ?? 'draft'),
                ])->all(),
            ],
            'atp' => [
                'tp_berlaku' => $tpBerlaku,
                'dialokasikan' => $dialokasikan,
                'dengan_jp' => $denganJp,
                'dengan_urutan' => $denganUrutan,
                'atp_lengkap' => $atpLengkap,
                'jp_total' => $jpTotal,
                'versi_total' => $versiTotal,
                'versi_terakhir' => $versiTerakhir,
            ],
            'sebaran' => [
                'total' => $totalSeb,
                'per_status' => $sebPerStatus,
                'disetujui' => $sebDisetujui,
                'daftar' => $sebaran,
            ],
            'tahap' => [
                [
                    'key' => 'cp',
                    'label' => 'CP',
                    'nama' => 'Capaian Pembelajaran',
                    'icon' => 'ri-book-open-line',
                    'status' => $statusCp,
                    'ringkas' => ($cp['total'] ?? 0) > 0
                        ? ($cp['tercakup'] ?? 0).'/'.$cp['total'].' tercakup ('.($cp['persen'] ?? 0).'%)'
                        : 'Belum ada master CP',
                ],
                [
                    'key' => 'tp',
                    'label' => 'TP',
                    'nama' => 'Tujuan Pembelajaran',
                    'icon' => 'ri-focus-3-line',
                    'status' => $statusTp,
                    'ringkas' => $totalTp > 0
                        ? $approved.'/'.$totalTp.' disetujui'
                        : 'Belum ada TP',
                ],
                [
                    'key' => 'atp',
                    'label' => 'ATP',
                    'nama' => 'Alur Tujuan Pembelajaran',
                    'icon' => 'ri-route-line',
                    'status' => $statusAtp,
                    'ringkas' => $tpBerlaku > 0
                        ? $atpLengkap.'/'.$tpBerlaku.' TP teralokasi'.($jpTotal > 0 ? ' · '.$jpTotal.' JP' : '')
                        : 'Menunggu TP disetujui',
                ],
                [
                    'key' => 'sebaran',
                    'label' => 'Sebaran',
                    'nama' => 'Sebaran Materi (RPE)',
                    'icon' => 'ri-calendar-check-line',
                    'status' => $statusSeb,
                    'ringkas' => $totalSeb > 0
                        ? $totalSeb.' dokumen · '.$sebDisetujui.' disetujui'
                        : 'Belum ada dokumen',
                ],
            ],
        ];
    }
}
