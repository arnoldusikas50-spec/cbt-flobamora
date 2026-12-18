<?php

namespace App\Services;

use App\Exceptions\GeminiMaxTokensException;
use Illuminate\Support\Facades\Http;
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
        $sudahFallback404 = false;

        for ($percobaan = 1; $percobaan <= $maxRetries; $percobaan++) {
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
                    if ($response->status() === 404 && ! $sudahFallback404 && $model !== self::DEFAULT_MODEL) {
                        // Model lama (mis. gemini-2.5-flash) bisa ditolak 404 oleh API untuk kunci baru;
                        // alihkan sekali ke model default terbaru agar fitur AI tetap berjalan.
                        $sudahFallback404 = true;
                        $model = self::DEFAULT_MODEL;
                        $this->lastModel = $model;
                        $url = "{$baseUri}/models/{$model}:generateContent";
                        unset($payload['generationConfig']['thinkingConfig']);
                        $percobaan--;
                        continue;
                    }

                    $gagal = 'HTTP '.$response->status().' — '.mb_substr((string) $response->body(), 0, 200);
                }
            } catch (\Throwable $e) {
                $gagal = $e->getMessage();
            }

            if ($percobaan < $maxRetries) {
                sleep($retryDelay * $percobaan);
            }
        }

        if ($terpotong) {
            throw new GeminiMaxTokensException($maxOutputTokens);
        }

        throw new InvalidArgumentException('Gagal memanggil Gemini AI: '.($gagal ?? 'penyebab tidak diketahui'));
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
