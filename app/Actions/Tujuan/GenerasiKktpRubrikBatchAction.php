<?php

namespace App\Actions\Tujuan;

use App\Models\AiGenerationLog;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Susun KKTP (Kriteria Ketercapaian Tujuan Pembelajaran) berbentuk rubrik 4 level
 * (Belum Layak, Layak, Cakap, Mahir) beserta teknik asesmen secara batch (maks 6 TP
 * per panggilan AI agar keluaran tetap tajam dan tidak terpotong token).
 */
class GenerasiKktpRubrikBatchAction
{
    public const UKURAN_BATCH = 6;

    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
    ) {}

    /**
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @return array<int, array{
     *     tp_id: int,
     *     kode: string,
     *     belum_layak: string,
     *     layak: string,
     *     cakap: string,
     *     mahir: string,
     *     teknik_asesmen: string
     * }>
     */
    public function execute(User $user, Collection $tpList, string $mapelNama, string $fase): array
    {
        if ($tpList->isEmpty()) {
            throw new InvalidArgumentException('Pilih atau buat minimal satu Tujuan Pembelajaran terlebih dahulu.');
        }

        $apiKey = trim($this->keys->forUser($user));
        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda atau Pengaturan Sistem.');
        }

        $systemPrompt = <<<'SYS'
            Anda pakar asesmen Kurikulum Merdeka Indonesia (Panduan Pembelajaran dan Asesmen Kemendikdasmen).
            Tugas: menyusun KKTP berbentuk rubrik 4 level (Belum Layak, Layak, Cakap, Mahir) dan saran teknik asesmen singkat untuk setiap Tujuan Pembelajaran (TP).

            KRITERIA SETIAP LEVEL
            - Belum Layak: baru dapat melakukan bagian dasar dengan bantuan/bimbingan guru.
            - Layak: mampu melakukan secara mandiri namun masih ada kekeliruan kecil atau belum lengkap.
            - Cakap: mampu melakukan secara benar, lengkap, dan mandiri sesuai tuntutan TP.
            - Mahir: melampaui Cakap, disertai penerapan kontekstual, analisis mendalam, atau kreasi lanjutan.

            ATURAN KELUARAN
            - Deskripsi setiap level wajib konkret dan dapat diamati (bukan kata umum seperti "kurang baik").
            - Gunakan persis kode TP dari masukan.
            - Balas HANYA JSON valid sesuai skema, tanpa teks pembuka atau pagar markdown.
            SYS;

        $hasilPeta = [];
        $byKode = $tpList->keyBy(fn (TujuanPembelajaran $tp) => (string) $tp->kode);

        foreach ($tpList->values()->chunk(self::UKURAN_BATCH) as $batch) {
            $payloadTp = $batch->map(fn (TujuanPembelajaran $tp) => [
                'kode' => (string) $tp->kode,
                'tp' => (string) $tp->deskripsi,
                'materi' => (string) ($tp->materi_pokok ?? ''),
                'level_kognitif' => (string) ($tp->level_kognitif ?? ''),
            ])->values()->toJson(JSON_UNESCAPED_UNICODE);

            $userPrompt = <<<USER
                Susun KKTP rubrik 4 level untuk Mapel {$mapelNama} (Fase {$fase}).
                Daftar TP:
                {$payloadTp}

                Balas HANYA JSON:
                {"kktp":[{"kode":"","belum_layak":"","layak":"","cakap":"","mahir":"","teknik_asesmen":""}]}
                USER;

            try {
                $json = $this->gemini->kirimJson($apiKey, $userPrompt, 4096, $systemPrompt);
            } catch (\Throwable $e) {
                $this->catatLog($user, $systemPrompt, $userPrompt, null, 'error', 0);
                throw $e;
            }

            $rows = is_array($json['kktp'] ?? null)
                ? $json['kktp']
                : (is_array($json['items'] ?? null) ? $json['items'] : (array_is_list($json) ? $json : []));

            $this->catatLog($user, $systemPrompt, $userPrompt, $json, 'success', count($rows));

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $kode = trim((string) ($row['kode'] ?? ''));
                $tp = $byKode->get($kode);
                if (! $tp) {
                    continue;
                }

                $hasilPeta[(int) $tp->id] = [
                    'tp_id' => (int) $tp->id,
                    'kode' => (string) $tp->kode,
                    'belum_layak' => trim((string) ($row['belum_layak'] ?? $row['belum'] ?? '')),
                    'layak' => trim((string) ($row['layak'] ?? '')),
                    'cakap' => trim((string) ($row['cakap'] ?? '')),
                    'mahir' => trim((string) ($row['mahir'] ?? '')),
                    'teknik_asesmen' => trim((string) ($row['teknik_asesmen'] ?? $row['teknik'] ?? '')),
                ];
            }
        }

        return array_values($hasilPeta);
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>|null  $response
     */
    private function catatLog(?User $user, string $system, string $prompt, ?array $response, string $status, int $count): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user?->id,
                'fitur' => 'generate_kktp_rubrik',
                'system_instruction' => $system,
                'prompt' => $prompt,
                'response' => $response !== null ? json_encode($response, JSON_UNESCAPED_UNICODE) : null,
                'model' => $this->gemini->lastModel !== '' ? $this->gemini->lastModel : null,
                'prompt_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => $usage['candidatesTokenCount'] ?? ($usage['totalTokenCount'] ?? null),
                'total_tokens' => $usage['totalTokenCount'] ?? null,
                'status' => $status,
                'item_count' => $count,
            ]);
        } catch (\Throwable) {
            // Kegagalan audit tidak menggagalkan generate.
        }
    }
}
