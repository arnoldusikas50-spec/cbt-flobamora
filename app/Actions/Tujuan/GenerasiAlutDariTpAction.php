<?php

namespace App\Actions\Tujuan;

use App\Models\AiGenerationLog;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use InvalidArgumentException;

/**
 * Susun Alur Tujuan Pembelajaran (ALUT/ATP) dari TP yang SUDAH ditetapkan guru.
 * Berbeda dengan generate TP, di sini AI tidak menulis rumusan baru — ia hanya
 * mengurutkan TP, membagi ke semester, dan mengalokasikan JP, sehingga hasilnya
 * tetap patuh pada TP resmi tanpa halusinasi konten.
 */
class GenerasiAlutDariTpAction
{
    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys
    ) {}

    /**
     * @param  array<string, mixed>  $konteks  keys: mapel, fase, jp_total, tp (list), catatan
     * @return array{alur: array<int, array<string, mixed>>, total_jp: int, catatan: string}
     */
    public function execute(User $user, array $konteks): array
    {
        $apiKey = trim($this->keys->forUser($user));

        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda.');
        }

        [$systemPrompt, $userPrompt] = $this->bangunPrompt($konteks);

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $userPrompt, 4096, $systemPrompt);
        } catch (\Throwable $e) {
            $this->catat($user, $systemPrompt, $userPrompt, null, 'error');
            throw $e;
        }

        $this->catat($user, $systemPrompt, $userPrompt, $hasil);

        return $this->normalisasi($hasil, $konteks);
    }

    /**
     * @param  array<string, mixed>  $k
     * @return array{0: string, 1: string}
     */
    public function bangunPrompt(array $k): array
    {
        $systemPrompt = <<<'SYS'
            Kamu adalah pakar kurikulum dan perencanaan pembelajaran Indonesia (Kurikulum Merdeka).

            TUGAS
            Menyusun Alur Tujuan Pembelajaran (ALUT/ATP) dari daftar Tujuan Pembelajaran (TP) yang SUDAH ditetapkan. Kamu TIDAK boleh mengubah, menambah, atau mengurangi rumusan TP — gunakan persis kode dan bunyi TP yang diberikan.

            KAIDAH
            1. Kelompokkan TP ke "Semester Ganjil" dan "Semester Genap" sesuai kesiapan dan prasyarat; TP prasyarat lebih dulu.
            2. Di dalam tiap semester, urutkan TP dari yang paling mudah ke paling kompleks (merujuk level kognitif C1-C6 dan materi prasyarat).
            3. Alokasikan JP (jam pelajaran) per TP bilangan bulat >= 1; total JP seluruh alur harus sama dengan jp_total yang diberikan. Alokasi proporsional terhadap beban materi — TP kompleks dapat lebih besar.
            4. Tiap entri wajib menyertakan "alasan" singkat (maks ~15 kata) mengapa TP itu di posisi/semester tersebut.
            5. Jangan mengarang TP baru. Jika daftar TP kurang untuk satu semester penuh, tetap alokasikan wajar dan jelaskan di "catatan".

            KELUARAN
            Balas HANYA JSON valid sesuai skema, tanpa teks pembuka, markdown, atau komentar.
            SYS;

        $barisTp = '';
        foreach ((array) ($k['tp'] ?? []) as $tp) {
            $kode = trim((string) ($tp['kode'] ?? ''));
            $tujuan = trim((string) ($tp['tujuan'] ?? ''));
            $level = trim((string) ($tp['level_kognitif'] ?? ''));
            $elemen = trim((string) ($tp['elemen_cp'] ?? ''));
            $barisTp .= "- {$kode} | {$level} | {$elemen} | {$tujuan}\n";
        }

        $jpTotal = (int) ($k['jp_total'] ?? 0);
        $jpTersedia = (int) ($k['jp_tersedia'] ?? 0);
        $infoKuota = $jpTersedia > 0
            ? "Total JP tersedia: {$jpTersedia} JP; maksimal alokasi TP (80%, sisa 20% cadangan asesmen): {$jpTotal} JP"
            : "Total JP setahun: {$jpTotal}";
        $catatan = trim((string) ($k['catatan'] ?? ''));
        $mapel = trim((string) ($k['mapel'] ?? ''));
        $fase = trim((string) ($k['fase'] ?? ''));

        $userPrompt = <<<USER
            <konteks>
            Mata Pelajaran: {$mapel}
            Fase: {$fase}
            {$infoKuota}
            Catatan guru: {$catatan}
            </konteks>

            <tujuan_pembelajaran>
            {$barisTp}
            </tujuan_pembelajaran>

            <skema_json>
            {
              "alur": [
                {
                  "semester": "Ganjil",
                  "total_jp": 0,
                  "items": [
                    {"kode": "kode TP persis seperti daftar", "jp": 2, "urutan": 1, "alasan": "alasan singkat"}
                  ]
                },
                {
                  "semester": "Genap",
                  "total_jp": 0,
                  "items": [
                    {"kode": "...", "jp": 2, "urutan": 1, "alasan": "..."}
                  ]
                }
              ],
              "catatan": "catatan untuk guru bila ada"
            }
            </skema_json>

            Susun ALUT sekarang. Total JP seluruh alur wajib {$jpTotal} JP.
            USER;

        return [$systemPrompt, $userPrompt];
    }

    /**
     * @param  array<string, mixed>  $hasil
     * @param  array<string, mixed>  $konteks
     * @return array{alur: array<int, array<string, mixed>>, total_jp: int, catatan: string}
     */
    private function normalisasi(array $hasil, array $konteks): array
    {
        $jpTotal = max(1, (int) ($konteks['jp_total'] ?? 1));
        $validKode = [];
        foreach ((array) ($konteks['tp'] ?? []) as $tp) {
            $kode = trim((string) ($tp['kode'] ?? ''));
            if ($kode !== '') {
                $validKode[$kode] = true;
            }
        }

        $rawAlur = $hasil['alur'] ?? ($hasil['data'] ?? []);
        if (! is_array($rawAlur)) {
            $rawAlur = [];
        }

        $alur = [];
        $totalJp = 0;
        foreach ($rawAlur as $semester) {
            if (! is_array($semester)) {
                continue;
            }
            $items = [];
            foreach ((array) ($semester['items'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $kode = trim((string) ($item['kode'] ?? ''));
                // Buang TP karangan: hanya kode yang ada di daftar input yang boleh lolos.
                if ($kode === '' || ($validKode !== [] && ! isset($validKode[$kode]))) {
                    continue;
                }
                $jp = max(1, (int) ($item['jp'] ?? 1));
                $totalJp += $jp;
                $items[] = [
                    'kode' => $kode,
                    'jp' => $jp,
                    'urutan' => max(1, (int) ($item['urutan'] ?? count($items) + 1)),
                    'alasan' => trim((string) ($item['alasan'] ?? '')),
                ];
            }
            if ($items === []) {
                continue;
            }
            usort($items, fn ($a, $b) => $a['urutan'] <=> $b['urutan']);
            $items = array_map(function ($it, $i) {
                $it['urutan'] = $i + 1;

                return $it;
            }, $items, array_keys($items));
            $alur[] = [
                'semester' => trim((string) ($semester['semester'] ?? '')) ?: 'Lainnya',
                'total_jp' => array_sum(array_column($items, 'jp')),
                'items' => $items,
            ];
        }

        // Koreksi total JP: bila AI meleset dari jp_total, skala proporsional.
        if ($totalJp > 0 && $totalJp !== $jpTotal) {
            $faktor = $jpTotal / $totalJp;
            $sisa = $jpTotal;
            foreach ($alur as &$sem) {
                $sem['total_jp'] = 0;
                foreach ($sem['items'] as &$it) {
                    $it['jp'] = max(1, (int) round($it['jp'] * $faktor));
                    $sem['total_jp'] += $it['jp'];
                }
                unset($it);
                $sisa -= $sem['total_jp'];
            }
            unset($sem);
            // Serap selisih pembulatan ke item terakhir.
            if ($sisa !== 0 && $alur !== []) {
                $last = count($alur) - 1;
                $li = count($alur[$last]['items']) - 1;
                $alur[$last]['items'][$li]['jp'] = max(1, $alur[$last]['items'][$li]['jp'] + $sisa);
                $alur[$last]['total_jp'] += $sisa;
            }
            $totalJp = array_sum(array_map(fn ($s) => $s['total_jp'], $alur));
        }

        return [
            'alur' => $alur,
            'total_jp' => $totalJp,
            'catatan' => trim((string) ($hasil['catatan'] ?? '')),
        ];
    }

    private function catat(User $user, string $system, string $userPrompt, ?array $response, string $status = 'success'): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user->id,
                'fitur' => 'generate_alut',
                'system_instruction' => $system,
                'prompt' => $userPrompt,
                'response' => $response !== null ? json_encode($response, JSON_UNESCAPED_UNICODE) : null,
                'model' => $this->gemini->lastModel !== '' ? $this->gemini->lastModel : null,
                'prompt_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => $usage['candidatesTokenCount'] ?? ($usage['totalTokenCount'] ?? null),
                'total_tokens' => $usage['totalTokenCount'] ?? null,
                'status' => $status,
            ]);
        } catch (\Throwable) {
            // Kegagalan audit tidak boleh menggagalkan generate.
        }
    }
}
