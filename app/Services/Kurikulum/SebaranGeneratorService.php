<?php

namespace App\Services\Kurikulum;

use App\Models\AiGenerationLog;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Generator Sebaran Materi & Rincian Pekan Efektif (RPE) dengan AI Gemini
 * dan fallback algoritmik berbasis daftar Tujuan Pembelajaran (TP).
 */
class SebaranGeneratorService
{
    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array{rpe_data: list<array<string, mixed>>, materi_units: list<array<string, mixed>>, ai_generated: bool, tp_total: int, tp_tercakup: int, tp_dengan_jp: int, jp_atp: int}
     */
    public function generate(Subject $subject, User $user, array $params, Collection $tpList): array
    {
        $jpMinggu = max(1, (int) ($params['jp_per_minggu'] ?? 4));
        $totMinggu = max(10, (int) ($params['total_minggu_semester'] ?? 18));
        $nonEfektif = max(0, (int) ($params['minggu_tidak_efektif'] ?? 2));
        $mggEfektif = max(1, $totMinggu - $nonEfektif);
        $jpEfektif = $mggEfektif * $jpMinggu;
        $semester = (string) ($params['semester'] ?? 'ganjil');

        // JP hasil ATP adalah acuan resmi bila sudah ada. Selisih terhadap JP
        // efektif dokumen dicatat di meta oleh pemanggil, tidak ditimpa diam-diam.
        $jpAtp = (int) $tpList->sum(fn (TujuanPembelajaran $tp) => (int) ($tp->jp ?? 0));
        $tpDenganJp = $tpList->filter(fn (TujuanPembelajaran $tp) => (int) ($tp->jp ?? 0) > 0)->count();

        $rpeDefault = $this->bangunRpeDefault($semester, $totMinggu, $nonEfektif);
        $useAi = (bool) ($params['use_ai'] ?? true);
        $apiKey = $useAi ? $this->keys->forUser($user) : '';

        if ($apiKey !== '') {
            try {
                $tpJson = $tpList->map(fn (TujuanPembelajaran $tp) => [
                    'id' => $tp->id,
                    'kode' => $tp->kode,
                    'deskripsi' => $tp->deskripsi,
                    'materi' => $tp->materi_esensial ?: $tp->materi_pokok,
                    'urutan_atp' => $tp->urutan,
                    'jp_atp' => (int) ($tp->jp ?? 0),
                ])->values()->toJson(JSON_UNESCAPED_UNICODE);

                $system = 'Anda perancang Program Semester & Sebaran Materi Kurikulum Merdeka. Keluaran HANYA JSON valid.';
                $prompt = <<<PROMPT
Susun Sebaran Materi untuk Mata Pelajaran {$subject->name} (Fase {$params['fase']}, Kelas {$params['tingkat']}, Semester {$semester}).
Total Jam Efektif tersedia: {$jpEfektif} JP ({$mggEfektif} pekan efektif x {$jpMinggu} JP/pekan).
Daftar TP resmi: {$tpJson}
Fokus materi tambahan: {$params['fokus_materi']}
Aturan: bagi menjadi beberapa unit materi berurutan, tentukan tingkat_kesulitan (rendah|sedang|tinggi), alokasi_jp (bilangan bulat, total mendekati {$jpEfektif} JP), jumlah_pertemuan, dan daftar_tp yang dicakup.
Gunakan HANYA id/kode TP dari daftar resmi. Bila TP memiliki jp_atp, jadikan JP tersebut sebagai acuan proporsi alokasi unit.
Keluaran JSON:
{"materi_units":[{"nama_unit":"","lingkup_materi":"","tingkat_kesulitan":"rendah|sedang|tinggi","alokasi_jp":8,"jumlah_pertemuan":2,"tp_ids":[1],"daftar_tp":[{"kode":"","deskripsi":""}]}]}
PROMPT;

                $json = $this->gemini->kirimJson($apiKey, $prompt, 4096, $system);
                $units = is_array($json['materi_units'] ?? null) ? $json['materi_units'] : [];

                if ($units !== []) {
                    AiGenerationLog::create([
                        'user_id' => $user->id,
                        'fitur' => 'sebaran_materi',
                        'prompt' => $prompt,
                        'system_instruction' => $system,
                        'response' => json_encode($json, JSON_UNESCAPED_UNICODE),
                        'model' => $this->gemini->lastModel,
                        'prompt_tokens' => $this->gemini->lastUsage['promptTokenCount'] ?? null,
                        'output_tokens' => $this->gemini->lastUsage['candidatesTokenCount'] ?? null,
                        'total_tokens' => $this->gemini->lastUsage['totalTokenCount'] ?? null,
                        'status' => 'ok',
                    ]);

                    $materiUnits = $this->normalisasiUnits($units, $jpEfektif, $jpMinggu, $tpList);

                    return [
                        'rpe_data' => $rpeDefault,
                        'materi_units' => $materiUnits,
                        'ai_generated' => true,
                        'tp_total' => $tpList->count(),
                        'tp_tercakup' => $this->hitungTpTercakup($materiUnits, $tpList),
                        'tp_dengan_jp' => $tpDenganJp,
                        'jp_atp' => $jpAtp,
                    ];
                }
            } catch (\Throwable $e) {
                // Kegagalan AI tidak menggagalkan permintaan: pakai generator algoritmik,
                // tetapi penyebabnya tetap dicatat supaya bisa ditelusuri.
                Log::warning('Generator sebaran materi gagal memakai AI; memakai fallback algoritmik.', [
                    'subject_id' => $subject->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $materiUnits = $this->fallbackUnits($subject, $tpList, $jpEfektif, $jpMinggu);

        return [
            'rpe_data' => $rpeDefault,
            'materi_units' => $materiUnits,
            'ai_generated' => false,
            'tp_total' => $tpList->count(),
            'tp_tercakup' => $this->hitungTpTercakup($materiUnits, $tpList),
            'tp_dengan_jp' => $tpDenganJp,
            'jp_atp' => $jpAtp,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bangunRpeDefault(string $semester, int $totMinggu, int $nonEfektif): array
    {
        $bulanList = str_contains(strtolower($semester), 'genap') || $semester === '2'
            ? ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni']
            : ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $count = count($bulanList);
        $baseMinggu = intdiv($totMinggu, $count);
        $sisaMinggu = $totMinggu % $count;

        $totalPerBulan = [];
        foreach ($bulanList as $idx => $bulan) {
            $totalPerBulan[$idx] = $baseMinggu + ($idx < $sisaMinggu ? 1 : 0);
        }

        /*
         * Seluruh pekan non-efektif harus tampil di RPE: jumlah minggu_efektif tabel
         * wajib sama dengan kolom sebaran.minggu_efektif, yang dihitung pemanggil sebagai
         * max(1, total - non-efektif). Karena itu alokasi dibatasi total-1 agar minimal
         * satu pekan efektif tetap ada (konsisten dengan jp_efektif).
         */
        $sisaNonEfektif = min(max(0, $nonEfektif), max(0, $totMinggu - 1));
        $nonEfektifPerBulan = array_fill(0, $count, 0);

        // Sebar bergantian dari awal dan akhir semester, satu pekan per bulan per putaran;
        // putaran berikutnya mengisi bulan yang masih punya pekan bersisa.
        $urutan = [];
        for ($i = 0; $i < $count; $i++) {
            $urutan[] = $i;
            if ($count - 1 - $i > $i) {
                $urutan[] = $count - 1 - $i;
            }
        }

        while ($sisaNonEfektif > 0) {
            foreach ($urutan as $idx) {
                if ($sisaNonEfektif > 0 && $nonEfektifPerBulan[$idx] < $totalPerBulan[$idx]) {
                    $nonEfektifPerBulan[$idx]++;
                    $sisaNonEfektif--;
                }
            }
        }

        $rows = [];
        foreach ($bulanList as $idx => $bulan) {
            $totalM = $totalPerBulan[$idx];
            $ne = $nonEfektifPerBulan[$idx];
            $rows[] = [
                'bulan' => $bulan,
                'total_minggu' => $totalM,
                'minggu_efektif' => $totalM - $ne,
                'kegiatan_non_efektif' => $ne > 0 ? $this->labelKegiatanNonEfektif($idx, $count) : '-',
            ];
        }

        return $rows;
    }

    /**
     * Keterangan agenda non-efektif untuk satu baris RPE.
     */
    private function labelKegiatanNonEfektif(int $idx, int $count): string
    {
        return match ($idx) {
            0 => 'MPLS / Awal Semester',
            $count - 1 => 'Asesmen Akhir Semester',
            default => 'Kegiatan Non-Efektif',
        };
    }

    /**
     * Normalisasi unit hasil AI.
     *
     * `$tpList` opsional agar pemanggil lama (unit test refleksi) tetap bekerja.
     * Bila diberikan, id/kode TP karangan model dibuang dan teks TP diganti
     * dengan rumusan resmi dari database — pola yang sama dengan ATP/ALUT.
     *
     * @param  array<int, array<string, mixed>>  $units
     * @param  Collection<int, TujuanPembelajaran>|null  $tpList
     * @return list<array<string, mixed>>
     */
    private function normalisasiUnits(array $units, int $jpEfektif, int $jpMinggu, ?Collection $tpList = null): array
    {
        $units = array_values($units);
        $bobot = array_map(fn ($u) => max(1, (int) ($u['alokasi_jp'] ?? 2)), $units);
        $jpPerUnit = $this->bagiJpProporsional($bobot, $jpEfektif);
        $indeksTp = $tpList === null ? null : $this->indeksTp($tpList);

        $hasil = [];

        foreach ($units as $idx => $u) {
            $jp = $jpPerUnit[$idx];
            $diff = strtolower((string) ($u['tingkat_kesulitan'] ?? 'sedang'));
            if (! in_array($diff, ['rendah', 'sedang', 'tinggi'], true)) {
                $diff = 'sedang';
            }
            [$tpIds, $daftarTp] = $this->resolusiTpUnit($u, $indeksTp);
            $metaTp = $this->ekstrakMetaPerangkatUnit($tpIds, $indeksTp);

            $hasil[] = [
                'urutan' => $idx + 1,
                'nama_unit' => (string) ($u['nama_unit'] ?? 'Unit '.($idx + 1)),
                'lingkup_materi' => (string) ($u['lingkup_materi'] ?? ''),
                'tingkat_kesulitan' => $diff,
                'alokasi_jp' => $jp,
                'jumlah_pertemuan' => $this->pertemuanDariJp($jp, $jpMinggu),
                'tp_ids' => $tpIds,
                'daftar_tp' => $daftarTp,
                'dimensi_profil' => $metaTp['dimensi_profil'],
                'pengalaman_belajar' => $metaTp['pengalaman_belajar'],
            ];
        }

        return $hasil;
    }

    /**
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @return array{id: Collection<int, TujuanPembelajaran>, kode: Collection<string, TujuanPembelajaran>}
     */
    private function indeksTp(Collection $tpList): array
    {
        return [
            'id' => $tpList->keyBy(fn (TujuanPembelajaran $tp) => (int) $tp->id),
            'kode' => $tpList
                ->filter(fn (TujuanPembelajaran $tp) => trim((string) $tp->kode) !== '')
                ->keyBy(fn (TujuanPembelajaran $tp) => trim((string) $tp->kode)),
        ];
    }

    /**
     * @param  array<string, mixed>  $unit
     * @param  array{id: Collection<int, TujuanPembelajaran>, kode: Collection<string, TujuanPembelajaran>}|null  $indeksTp
     * @return array{0: list<int>, 1: list<array{kode: string, deskripsi: string}>}
     */
    private function resolusiTpUnit(array $unit, ?array $indeksTp): array
    {
        if ($indeksTp === null) {
            return [
                array_values(array_unique(array_map('intval', (array) ($unit['tp_ids'] ?? [])))),
                (array) ($unit['daftar_tp'] ?? []),
            ];
        }

        $ids = collect((array) ($unit['tp_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $indeksTp['id']->has($id))
            ->unique()
            ->values();

        // AI kadang hanya mengisi daftar_tp tanpa tp_ids; cocokkan lewat kode resmi.
        if ($ids->isEmpty()) {
            foreach ((array) ($unit['daftar_tp'] ?? []) as $baris) {
                $kode = trim((string) ($baris['kode'] ?? ''));
                $tp = $kode !== '' ? $indeksTp['kode']->get($kode) : null;
                if ($tp !== null) {
                    $ids->push((int) $tp->id);
                }
            }
            $ids = $ids->unique()->values();
        }

        $daftar = $ids
            ->map(function (int $id) use ($indeksTp): array {
                $tp = $indeksTp['id']->get($id);

                return [
                    'kode' => trim((string) ($tp?->kode ?? '')),
                    'deskripsi' => (string) ($tp?->deskripsi ?? ''),
                ];
            })
            ->values()
            ->all();

        return [$ids->all(), $daftar];
    }

    /**
     * @param  list<array<string, mixed>>  $materiUnits
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     */
    private function hitungTpTercakup(array $materiUnits, Collection $tpList): int
    {
        $valid = $tpList->map(fn (TujuanPembelajaran $tp) => (int) $tp->id);

        return collect($materiUnits)
            ->flatMap(fn (array $unit) => (array) ($unit['tp_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->intersect($valid)
            ->count();
    }

    private function pertemuanDariJp(int $jp, int $jpMinggu): int
    {
        if ($jp <= 0) {
            return 0;
        }

        return max(1, (int) ceil($jp / max(1, $jpMinggu)));
    }

    /**
     * Bagi total JP ke unit secara proporsional terhadap $bobot, lalu bulatkan dengan
     * metode sisa terbesar sehingga jumlah akhir TEPAT sama dengan $jpTotal.
     *
     * @param  list<int>  $bobot
     * @return list<int>
     */
    private function bagiJpProporsional(array $bobot, int $jpTotal): array
    {
        $n = count($bobot);
        if ($n === 0) {
            return [];
        }

        // Lantai 2 JP per unit, otomatis turun bila total JP tidak cukup.
        $hasil = array_fill(0, $n, min(2, intdiv($jpTotal, $n)));
        $sisa = $jpTotal - array_sum($hasil);
        $totalBobot = max(1, array_sum($bobot));
        $pecahan = [];

        foreach ($bobot as $idx => $b) {
            $ideal = ($b / $totalBobot) * $sisa;
            $bulat = (int) floor($ideal);
            $hasil[$idx] += $bulat;
            $pecahan[$idx] = $ideal - $bulat;
        }

        // Sisa pembulatan ke bawah diberikan ke unit dengan pecahan terbesar.
        arsort($pecahan);
        foreach (array_slice(array_keys($pecahan), 0, $jpTotal - array_sum($hasil)) as $idx) {
            $hasil[$idx]++;
        }

        return $hasil;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fallbackUnits(Subject $subject, Collection $tpList, int $jpEfektif, int $jpMinggu): array
    {
        if ($tpList->isEmpty()) {
            return [[
                'urutan' => 1,
                'nama_unit' => 'Materi Pokok '.$subject->name,
                'lingkup_materi' => 'Penguasaan konsep esensial dan penerapan kontekstual',
                'tingkat_kesulitan' => 'sedang',
                'alokasi_jp' => $jpEfektif,
                'jumlah_pertemuan' => $this->pertemuanDariJp($jpEfektif, $jpMinggu),
                'tp_ids' => [],
                'daftar_tp' => [],
            ]];
        }

        $count = $tpList->count();
        // Bila TP sudah punya JP hasil ATP, pakai JP itu sebagai bobot proporsi;
        // TP tanpa JP tetap berbobot 1. Total akhir tetap tepat jp_efektif.
        $bobot = $tpList
            ->map(fn (TujuanPembelajaran $tp) => max(1, (int) ($tp->jp ?? 0)))
            ->values()
            ->all();
        $jpPerUnit = $this->bagiJpProporsional($bobot, $jpEfektif);
        $units = [];

        foreach ($tpList->values() as $idx => $tp) {
            $jp = $jpPerUnit[$idx];
            $units[] = [
                'urutan' => $idx + 1,
                'nama_unit' => $tp->materi_pokok ?: ($tp->materi_esensial ?: "Unit {$tp->kode}"),
                'lingkup_materi' => $tp->deskripsi,
                'tingkat_kesulitan' => 'sedang',
                'alokasi_jp' => $jp,
                'jumlah_pertemuan' => $this->pertemuanDariJp($jp, $jpMinggu),
                'tp_ids' => [$tp->id],
                'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
                'dimensi_profil' => $tp->dimensiProfilList(),
                'pengalaman_belajar' => $tp->pengalamanBelajarTerstruktur(),
            ];
        }

        return $units;
    }

    /**
     * @param  list<int>  $tpIds
     * @param  array{id: Collection<int, TujuanPembelajaran>, kode: Collection<string, TujuanPembelajaran>}|null  $indeksTp
     * @return array{dimensi_profil: array<int, string>, pengalaman_belajar: array<string, string>}
     */
    private function ekstrakMetaPerangkatUnit(array $tpIds, ?array $indeksTp): array
    {
        if ($indeksTp === null || $tpIds === []) {
            return ['dimensi_profil' => [], 'pengalaman_belajar' => []];
        }

        $tps = collect($tpIds)
            ->map(fn (int $id) => $indeksTp['id']->get($id))
            ->filter();

        $dimensi = $tps->flatMap(fn (TujuanPembelajaran $tp) => $tp->dimensiProfilList())
            ->unique()
            ->values()
            ->all();

        $pbPertama = $tps->map(fn (TujuanPembelajaran $tp) => $tp->pengalamanBelajarTerstruktur())
            ->first(fn (array $p) => $p['memahami'] !== '' || $p['mengaplikasikan'] !== '' || $p['merefleksikan'] !== '')
            ?? [];

        return [
            'dimensi_profil' => $dimensi,
            'pengalaman_belajar' => $pbPertama,
        ];
    }
}
