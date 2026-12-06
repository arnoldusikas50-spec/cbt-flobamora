<?php

namespace App\Services\Kurikulum;

use App\Models\AiGenerationLog;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Collection;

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
     * @return array{rpe_data: list<array<string, mixed>>, materi_units: list<array<string, mixed>>, ai_generated: bool}
     */
    public function generate(Subject $subject, User $user, array $params, Collection $tpList): array
    {
        $jpMinggu = max(1, (int) ($params['jp_per_minggu'] ?? 4));
        $totMinggu = max(10, (int) ($params['total_minggu_semester'] ?? 18));
        $nonEfektif = max(0, (int) ($params['minggu_tidak_efektif'] ?? 2));
        $mggEfektif = max(1, $totMinggu - $nonEfektif);
        $jpEfektif = $mggEfektif * $jpMinggu;
        $semester = (string) ($params['semester'] ?? 'ganjil');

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
                ])->values()->toJson(JSON_UNESCAPED_UNICODE);

                $system = 'Anda perancang Program Semester & Sebaran Materi Kurikulum Merdeka. Keluaran HANYA JSON valid.';
                $prompt = <<<PROMPT
Susun Sebaran Materi untuk Mata Pelajaran {$subject->name} (Fase {$params['fase']}, Kelas {$params['tingkat']}, Semester {$semester}).
Total Jam Efektif tersedia: {$jpEfektif} JP ({$mggEfektif} pekan efektif x {$jpMinggu} JP/pekan).
Daftar TP resmi: {$tpJson}
Fokus materi tambahan: {$params['fokus_materi']}
Aturan: bagi menjadi beberapa unit materi berurutan, tentukan tingkat_kesulitan (rendah|sedang|tinggi), alokasi_jp (bilangan bulat, total mendekati {$jpEfektif} JP), jumlah_pertemuan, dan daftar_tp yang dicakup.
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

                    return [
                        'rpe_data' => $rpeDefault,
                        'materi_units' => $this->normalisasiUnits($units, $jpEfektif, $jpMinggu),
                        'ai_generated' => true,
                    ];
                }
            } catch (\Throwable) {
                // Fallback ke generator algoritmik di bawah
            }
        }

        return [
            'rpe_data' => $rpeDefault,
            'materi_units' => $this->fallbackUnits($subject, $tpList, $jpEfektif, $jpMinggu),
            'ai_generated' => false,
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

        $rows = [];
        $sisaNonEfektif = $nonEfektif;
        foreach ($bulanList as $idx => $bulan) {
            $totalM = $baseMinggu + ($idx < $sisaMinggu ? 1 : 0);
            $ne = ($sisaNonEfektif > 0 && ($idx === 0 || $idx === $count - 1)) ? 1 : 0;
            if ($ne > 0) {
                $sisaNonEfektif--;
            }
            $rows[] = [
                'bulan' => $bulan,
                'total_minggu' => $totalM,
                'minggu_efektif' => max(0, $totalM - $ne),
                'kegiatan_non_efektif' => $ne > 0 ? ($idx === 0 ? 'MPLS / Awal Semester' : 'Asesmen Akhir Semester') : '-',
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $units
     * @return list<array<string, mixed>>
     */
    private function normalisasiUnits(array $units, int $jpEfektif, int $jpMinggu): array
    {
        $hasil = [];
        $totalAi = max(1, array_sum(array_map(fn ($u) => (int) ($u['alokasi_jp'] ?? 2), $units)));

        foreach ($units as $idx => $u) {
            $jp = max(2, (int) round(((int) ($u['alokasi_jp'] ?? 2) / $totalAi) * $jpEfektif));
            $diff = strtolower((string) ($u['tingkat_kesulitan'] ?? 'sedang'));
            if (! in_array($diff, ['rendah', 'sedang', 'tinggi'], true)) {
                $diff = 'sedang';
            }
            $hasil[] = [
                'urutan' => $idx + 1,
                'nama_unit' => (string) ($u['nama_unit'] ?? 'Unit '.($idx + 1)),
                'lingkup_materi' => (string) ($u['lingkup_materi'] ?? ''),
                'tingkat_kesulitan' => $diff,
                'alokasi_jp' => $jp,
                'jumlah_pertemuan' => max(1, (int) ceil($jp / max(1, $jpMinggu))),
                'tp_ids' => array_values(array_map('intval', (array) ($u['tp_ids'] ?? []))),
                'daftar_tp' => (array) ($u['daftar_tp'] ?? []),
            ];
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
                'jumlah_pertemuan' => max(1, (int) ceil($jpEfektif / max(1, $jpMinggu))),
                'tp_ids' => [],
                'daftar_tp' => [],
            ]];
        }

        $count = $tpList->count();
        $jpPerTp = max(2, intdiv($jpEfektif, $count));
        $sisa = max(0, $jpEfektif - ($jpPerTp * $count));
        $units = [];

        foreach ($tpList->values() as $idx => $tp) {
            $jp = $jpPerTp + ($idx === $count - 1 ? $sisa : 0);
            $units[] = [
                'urutan' => $idx + 1,
                'nama_unit' => $tp->materi_pokok ?: ($tp->materi_esensial ?: "Unit {$tp->kode}"),
                'lingkup_materi' => $tp->deskripsi,
                'tingkat_kesulitan' => 'sedang',
                'alokasi_jp' => $jp,
                'jumlah_pertemuan' => max(1, (int) ceil($jp / max(1, $jpMinggu))),
                'tp_ids' => [$tp->id],
                'daftar_tp' => [['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]],
            ];
        }

        return $units;
    }
}
