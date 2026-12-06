<?php

namespace App\Services\Kurikulum;

use App\Models\AiGenerationLog;
use App\Models\KartusoalItem;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Telaah otomatis butir kartu soal menggunakan AI (Bagian II §5.3).
 * Hasil telaah hanya sebagai saran; keputusan akhir tetap di penelaah manusia.
 */
class TelaahKartuAiService
{
    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
    ) {}

    /**
     * @return array{layak: bool, temuan: list<array{aspek: string, masalah: string, saran: string}>}
     */
    public function telaah(KartusoalItem $item, User $user): array
    {
        $apiKey = $this->keys->forUser($user);
        if ($apiKey === '') {
            throw new RuntimeException('API key Gemini belum dikonfigurasi.');
        }

        $opsi = json_encode($item->opsi_json ?? [], JSON_UNESCAPED_UNICODE);
        $kunci = json_encode($item->jawaban_benar_json ?? [], JSON_UNESCAPED_UNICODE);
        $bentuk = (string) ($item->question_type ?? '-');

        $system = 'Anda penelaah instrumen asesmen Kurikulum Merdeka Indonesia. Keluaran HANYA JSON valid sesuai skema.';
        $prompt = <<<PROMPT
Telaah butir soal berikut terhadap indikator.
Bentuk: {$bentuk} | Level kognitif: {$item->level_kognitif} | Indikator: {$item->indikator_soal}
Materi: {$item->materi}
Butir soal: {$item->butir_soal}
Opsi: {$opsi}
Kunci jawaban: {$kunci}
Pembahasan: {$item->pembahasan}
Periksa: (1) kesesuaian dengan indikator dan level kognitif, (2) kunci benar/ganda, (3) kualitas & homogenitas pengecoh, (4) ambiguitas bahasa, (5) bias SARA/gender, (6) kejelasan stimulus.
Keluaran JSON: {"layak":true,"temuan":[{"aspek":"","masalah":"","saran":""}]}
PROMPT;

        $json = $this->gemini->kirimJson($apiKey, $prompt, 2048, $system);
        Validator::make($json, [
            'layak' => 'required|boolean',
            'temuan' => 'present|array',
        ])->validate();

        AiGenerationLog::create([
            'user_id' => $user->id,
            'fitur' => 'telaah_kartu_soal',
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
            'layak' => (bool) $json['layak'],
            'temuan' => array_values((array) $json['temuan']),
        ];
    }
}
