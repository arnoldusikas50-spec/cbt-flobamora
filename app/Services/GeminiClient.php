<?php

namespace App\Services;

use App\Exceptions\GeminiMaxTokensException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Klien Gemini JSON yang dipakai fitur AI interaktif (KKTP otomatis).
 *
 * Dua pemanggil lain (penilaian esai dan generator soal bank) masih punya blok HTTP sendiri;
 * klien baru ini sengaja tidak merombak keduanya — permukaannya kecil: satu prompt, satu
 * balasan JSON, retry dari konfigurasi yang sama.
 */
class GeminiClient
{
    /**
     * usageMetadata dari panggilan terakhir — diisi setelah kirimJson berhasil,
     * dipakai pencatatan generation log tanpa mengubah bentuk hasil.
     *
     * @var array<string, mixed>
     */
    public array $lastUsage = [];

    public const DEFAULT_MODEL = 'gemini-3.5-flash-lite';

    /** Model yang dipakai pada panggilan terakhir — untuk generation log. */
    public string $lastModel = '';

    /** finishReason panggilan terakhir (mis. STOP, MAX_TOKENS, SAFETY). */
    public string $lastFinishReason = '';

    /**
     * Tentukan model Gemini aktif dari pengaturan aplikasi atau config.
     */
    public static function resolveModel(): string
    {
        $model = '';
        try {
            $model = trim((string) (\App\Models\AppSetting::instance()->gemini_model ?? ''));
        } catch (\Throwable) {
            $model = '';
        }

        if ($model === '') {
            $model = trim((string) config('ai.gemini.model', self::DEFAULT_MODEL));
        }

        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    /**
     * @return array<string, mixed>|array<int, mixed>
     */
    public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
    {
        $model = self::resolveModel();
        $this->lastModel = $model;
        $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUri}/models/{$model}:generateContent";

        $timeout = (int) config('ai.gemini.timeout', 30);
        $maxRetries = max(1, (int) config('ai.gemini.max_retries', 3));
        $retryDelay = max(1, (int) config('ai.gemini.retry_base_delay', 2));

        $generationConfig = [
            'response_mime_type' => 'application/json',
            'temperature' => 0.5,
            'max_output_tokens' => $maxOutputTokens,
        ];

        if (str_starts_with($model, 'gemini-2.5')) {
            // Model 2.5 menyalakan thinking secara bawaan dan memotong jatah max_output_tokens.
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => $generationConfig,
        ];

        if ($systemInstruction !== null && trim($systemInstruction) !== '') {
            $payload['system_instruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $gagal = null;
        $terpotong = false;
        $statusTerakhir = null;
        $modelDicoba = [$model];

        for ($percobaan = 1; $percobaan <= $maxRetries; $percobaan++) {
            $statusTerakhir = null;

            try {
                // Kunci dikirim lewat header, bukan query string, supaya tidak tercatat di log proksi.
                $response = Http::timeout($timeout)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post($url, $payload);

                if ($response->successful()) {
                    $usage = $response->json('usageMetadata');
                    $this->lastUsage = is_array($usage) ? $usage : [];

                    $parts = $response->json('candidates.0.content.parts');
                    $text = is_array($parts)
                        ? collect($parts)
                            ->reject(fn ($part) => is_array($part) && ($part['thought'] ?? false) === true)
                            ->pluck('text')
                            ->filter(fn ($item) => is_string($item) && $item !== '')
                            ->implode('')
                        : '';
                    $finishReason = (string) ($response->json('candidates.0.finishReason') ?? '');
                    $this->lastFinishReason = $finishReason;

                    $decoded = self::urai($text);

                    if ($decoded !== []) {
                        return $decoded;
                    }

                    if ($finishReason === 'MAX_TOKENS') {
                        // Jangan diulang: permintaan yang sama akan terpotong di titik yang
                        // sama. Pemanggil memutuskan memecah CP per elemen.
                        $terpotong = true;
                        break;
                    }

                    $gagal = 'Respons AI tidak dapat dibaca sebagai JSON.'
                        .($finishReason !== '' ? " (finishReason: {$finishReason})" : '');
                } else {
                    $statusTerakhir = $response->status();
                    $gagal = 'HTTP '.$statusTerakhir.' — '.mb_substr((string) $response->body(), 0, 200);

                    if (in_array($statusTerakhir, [404, 429, 503], true)) {
                        // 404 = model tidak tersedia untuk kunci ini (model legacy yang dipensiunkan),
                        // 503 = model kelebihan beban di sisi Google, 429 = batas laju per model.
                        // Ketiganya melekat pada model, jadi pindah ke model cadangan yang belum
                        // dicoba sebelum mengulang model yang sama.
                        $cadangan = self::modelCadangan($model, $modelDicoba);

                        if ($cadangan !== null) {
                            $modelDicoba[] = $model;
                            $model = $cadangan;
                            $this->lastModel = $model;
                            $url = "{$baseUri}/models/{$model}:generateContent";
                            if (str_starts_with($model, 'gemini-2.5')) {
                                $payload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];
                            } else {
                                unset($payload['generationConfig']['thinkingConfig']);
                            }
                            $percobaan--;
                            continue;
                        }

                        if ($statusTerakhir === 404) {
                            // Model yang tidak tersedia tidak akan pulih dengan retry model yang sama.
                            break;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $gagal = $e->getMessage();
            }

            if ($percobaan < $maxRetries) {
                // 429/503: jeda eksponensial lebih panjang — lonjakan beban Google biasanya
                // mereda dalam belasan detik, bukan 2-4 detik seperti jeda biasa.
                $jeda = in_array($statusTerakhir, [429, 503], true)
                    ? $retryDelay * (2 ** $percobaan)
                    : $retryDelay * $percobaan;
                sleep(min($jeda, 30));
            }
        }

        if ($terpotong) {
            throw new GeminiMaxTokensException($maxOutputTokens);
        }

        Log::warning('GeminiClient gagal memanggil Gemini AI (model '.$this->lastModel.').', [
            'status' => $statusTerakhir,
            'error' => $gagal,
        ]);

        $pesan = match ($statusTerakhir) {
            503 => 'layanan Gemini sedang mengalami beban tinggi (HTTP 503). Silakan coba lagi beberapa menit lagi.',
            429 => 'batas permintaan Gemini tercapai (HTTP 429). Silakan tunggu sebentar lalu coba lagi.',
            404 => 'model Gemini yang dipilih tidak tersedia untuk kunci API ini (HTTP 404). Pilih gemini-3.5-flash-lite di Pengaturan AI, lalu coba lagi.',
            default => $gagal ?? 'penyebab tidak diketahui',
        };

        throw new InvalidArgumentException('Gagal memanggil Gemini AI: '.$pesan);
    }

    /**
     * Model cadangan generasi saat ini untuk fallback 404/429/503, dari yang paling hemat.
     * Model legacy 2.x sengaja tidak termasuk: untuk kunci API baru Google menolaknya
     * dengan 404 "no longer available to new users", jadi model itu hanya akan menjadi
     * model terakhir yang gagal.
     *
     * @param  array<int, string>  $modelDicoba
     */
    private static function modelCadangan(string $modelAktif, array $modelDicoba): ?string
    {
        foreach ([self::DEFAULT_MODEL, 'gemini-3.5-flash'] as $kandidat) {
            if ($kandidat !== $modelAktif && ! in_array($kandidat, $modelDicoba, true)) {
                return $kandidat;
            }
        }

        return null;
    }

    /**
     * Toleran terhadap pagar markdown dan pembungkus objek — sama seperti CI4 parseAIResponse().
     *
     * @return array<string, mixed>|array<int, mixed>
     */
    public static function urai(string $teks): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return [];
        }

        $teks = preg_replace('/^```(?:json)?\s*|\s*```$/u', '', $teks) ?? $teks;

        $decoded = json_decode($teks, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        foreach ([['{', '}'], ['[', ']']] as [$awal, $akhir]) {
            $mulai = strpos($teks, $awal);
            $selesai = strrpos($teks, $akhir);

            if ($mulai !== false && $selesai !== false && $selesai > $mulai) {
                $decoded = json_decode(substr($teks, $mulai, $selesai - $mulai + 1), true);

                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }
}
