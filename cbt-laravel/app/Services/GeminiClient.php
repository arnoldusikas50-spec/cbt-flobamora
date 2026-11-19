<?php

namespace App\Services;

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
     * @return array<string, mixed>|array<int, mixed>
     */
    public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024): array
    {
        $model = (string) config('ai.gemini.model', 'gemini-1.5-flash');
        $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";

        $timeout = (int) config('ai.gemini.timeout', 30);
        $maxRetries = max(1, (int) config('ai.gemini.max_retries', 3));
        $retryDelay = max(1, (int) config('ai.gemini.retry_base_delay', 2));

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'response_mime_type' => 'application/json',
                'temperature' => 0.5,
                'max_output_tokens' => $maxOutputTokens,
            ],
        ];

        $gagal = null;

        for ($percobaan = 1; $percobaan <= $maxRetries; $percobaan++) {
            try {
                $response = Http::timeout($timeout)->post($url, $payload);

                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $decoded = self::urai($text);

                    if ($decoded !== []) {
                        return $decoded;
                    }

                    $gagal = 'Respons AI tidak dapat dibaca sebagai JSON.';
                } else {
                    $gagal = 'HTTP '.$response->status().' — '.mb_substr((string) $response->body(), 0, 200);
                }
            } catch (\Throwable $e) {
                $gagal = $e->getMessage();
            }

            if ($percobaan < $maxRetries) {
                sleep($retryDelay * $percobaan);
            }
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
