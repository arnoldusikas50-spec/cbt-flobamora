<?php

namespace App\Services\Kurikulum;

use App\Models\AiGenerationLog;
use App\Models\IndikatorSoal;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Layanan pembuatan (AI) dan persetujuan Indikator Soal per Tujuan Pembelajaran (Bagian II §5.1).
 */
class IndikatorSoalService
{
    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
    ) {}

    /**
     * @return Collection<int, IndikatorSoal>
     */
    public function generateDariTp(TujuanPembelajaran $tp, User $user, int $jumlah = 3, string $sebaran = 'C2, C3, C4'): Collection
    {
        $apiKey = $this->keys->forUser($user);
        if ($apiKey === '') {
            throw new RuntimeException('API key Gemini belum dikonfigurasi.');
        }

        $materi = $tp->materi_esensial ?: ($tp->materi_pokok ?: '-');
        $system = 'Anda penyusun asesmen Kurikulum Merdeka Indonesia. Keluaran HANYA JSON valid sesuai skema.';
        $prompt = <<<PROMPT
Dari TP berikut, rumuskan {$jumlah} indikator soal yang operasional dan terukur.
TP: {$tp->deskripsi}
Materi esensial: {$materi}
Fase/Tingkat: {$tp->fase}/{$tp->tingkat}
Sebaran level kognitif: {$sebaran}
Aturan: tiap indikator memakai format "Disajikan [stimulus], murid dapat [kata kerja operasional terukur] [materi]". Tetap dalam lingkup TP.
Keluaran JSON: {"indikator":[{"rumusan":"","level_kognitif":"C1|C2|C3|C4|C5|C6","bentuk_soal_disarankan":"pg|pg_kompleks|menjodohkan|isian|uraian"}]}
PROMPT;

        $json = $this->gemini->kirimJson($apiKey, $prompt, 2048, $system);
        Validator::make($json, [
            'indikator' => 'required|array|min:1',
            'indikator.*.rumusan' => 'required|string|max:500',
            'indikator.*.level_kognitif' => 'required|string|max:4',
        ])->validate();

        AiGenerationLog::create([
            'user_id' => $user->id,
            'fitur' => 'indikator_soal',
            'prompt' => $prompt,
            'system_instruction' => $system,
            'response' => json_encode($json, JSON_UNESCAPED_UNICODE),
            'model' => $this->gemini->lastModel,
            'prompt_tokens' => $this->gemini->lastUsage['promptTokenCount'] ?? null,
            'output_tokens' => $this->gemini->lastUsage['candidatesTokenCount'] ?? null,
            'total_tokens' => $this->gemini->lastUsage['totalTokenCount'] ?? null,
            'status' => 'ok',
        ]);

        $tersimpan = collect();
        foreach ($json['indikator'] as $row) {
            $rumusan = mb_substr(trim((string) $row['rumusan']), 0, 500);
            if ($rumusan === '') {
                continue;
            }

            $indikator = IndikatorSoal::firstOrCreate(
                ['tujuan_pembelajaran_id' => $tp->id, 'rumusan' => $rumusan],
                [
                    'level_kognitif' => strtoupper(trim((string) $row['level_kognitif'])),
                    'bentuk_disarankan' => $row['bentuk_soal_disarankan'] ?? null,
                    'asal' => 'ai',
                    'disetujui' => false,
                ]
            );
            $tersimpan->push($indikator);
        }

        return $tersimpan;
    }

    public function setStatusPersetujuan(IndikatorSoal $indikator, bool $disetujui): IndikatorSoal
    {
        $indikator->update(['disetujui' => $disetujui]);

        return $indikator;
    }
}
