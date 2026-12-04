<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\AiGradingHistory;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\Question;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * AiGradingService — Penilaian esai berbantuan AI (FR-SC-05 / FR-SC-06).
 *
 * AI memberikan NILAI SARAN saja; guru tetap wajib meninjau dan menyetujui
 * sebelum nilai akhir tersimpan. Setiap keputusan AI dicatat di
 * cbt_ai_grading_history untuk jejak audit.
 *
 * Penanganan kegagalan penyedia AI (kuota 429, timeout, 5xx):
 *   - retry eksponensial dengan backoff,
 *   - bila tetap gagal → fallback manual (mengembalikan null, tidak memblokir ujian).
 */
class AiGradingService
{
    public function __construct(protected ScoringService $scoring) {}

    /* ------------------------------------------------------------------
     | 1. Minta saran nilai AI untuk satu jawaban esai
     ------------------------------------------------------------------ */

    /**
     * @return array{
     *   success: bool,
     *   ai_score?: float,
     *   ai_feedback?: string,
     *   history_id?: int,
     *   message: string,
     *   fallback?: bool
     * }
     */
    public function gradeEssay(ExamAnswer $answer): array
    {
        if ($answer->question?->question_type !== QuestionType::ESSAY) {
            throw new InvalidArgumentException('Penilaian AI hanya untuk butir soal bertipe esai / uraian.');
        }

        $config = config('ai.gemini');
        $provider = config('ai.provider');

        if (empty($config['api_key'])) {
            Log::warning('cbt.ai_grading.missing_api_key', ['provider' => $provider]);

            return $this->recordHistory(
                $answer,
                aiScore: null,
                aiFeedback: null,
                rawResponse: null,
                accepted: false,
                message: 'Kunci API AI belum dikonfigurasi; penilaian harus dilakukan manual oleh guru.',
                fallback: true
            );
        }

        $prompt = $this->buildPrompt($answer->question, $answer->answer);

        $response = $this->callGeminiWithRetry($config, $prompt);

        if (! $response['success']) {
            return $this->recordHistory(
                $answer,
                aiScore: null,
                aiFeedback: null,
                rawResponse: $response['raw'] ?? null,
                accepted: false,
                message: $response['message'],
                fallback: true
            );
        }

        $parsed = $this->parseGeminiResponse($response['data']);

        return $this->recordHistory(
            $answer,
            aiScore: $parsed['score'],
            aiFeedback: $parsed['feedback'],
            rawResponse: $response['data'],
            accepted: false,
            message: 'Saran nilai AI berhasil dihasilkan. Harap ditinjau dan disetujui oleh guru.',
        );
    }

    /* ------------------------------------------------------------------
     | 2. Guru menyetujui (atau menyesuaikan) saran AI
     ------------------------------------------------------------------ */

    /**
     * @return array{
     *   success: bool,
     *   answer_id: int,
     *   score: float,
     *   is_correct: bool,
     *   message: string
     * }
     */
    public function acceptAiGrade(
        ExamAnswer $answer,
        float $acceptedScore,
        int $acceptedBy
    ): array {
        if ($answer->question?->question_type !== QuestionType::ESSAY) {
            throw new InvalidArgumentException('Penilaian AI hanya untuk butir soal bertipe esai / uraian.');
        }

        $normalized = min(1.0, max(0.0, $acceptedScore / 100));
        $isCorrect = $acceptedScore >= config('ai.passing_grade', 75.0);

        $history = AiGradingHistory::where('exam_answer_id', $answer->id)
            ->orderBy('created_at', 'desc')
            ->first();

        DB::transaction(function () use ($answer, $normalized, $isCorrect, $acceptedScore, $acceptedBy, $history) {
            $answer->score = $normalized;
            $answer->is_correct = $isCorrect;
            $answer->save();

            if ($history) {
                $history->update([
                    'accepted' => true,
                    'accepted_score' => $acceptedScore,
                    'accepted_by' => $acceptedBy,
                    'accepted_at' => Carbon::now(),
                ]);
            }

            $this->recalculateAttemptResult($answer->examAttempt);
        });

        Log::info('cbt.ai_grading.accepted', [
            'answer_id' => $answer->id,
            'student_id' => $answer->examAttempt->student_id,
            'accepted_score' => $acceptedScore,
            'accepted_by' => $acceptedBy,
        ]);

        return [
            'success' => true,
            'answer_id' => $answer->id,
            'score' => $answer->fresh()->score,
            'is_correct' => $answer->fresh()->is_correct,
            'message' => 'Nilai esai berhasil disimpan dan nilai akhir peserta diperbarui.',
        ];
    }

    /* ------------------------------------------------------------------
     | 3. Riwayat AI untuk satu jawaban / satu peserta-jadwal
     ------------------------------------------------------------------ */

    public function historyForAnswer(ExamAnswer $answer)
    {
        return AiGradingHistory::where('exam_answer_id', $answer->id)
            ->with('acceptedBy')
            ->latest()
            ->get();
    }

    /* ------------------------------------------------------------------
     | Internal: panggil Gemini dengan retry + backoff
     ------------------------------------------------------------------ */

    protected function callGeminiWithRetry(array $config, string $prompt): array
    {
        $maxRetries = (int) ($config['max_retries'] ?? 3);
        $baseDelay = (int) ($config['retry_base_delay'] ?? 2);
        $lastError = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $res = Http::timeout($config['timeout'] ?? 30)
                    ->post("{$config['base_uri']}/models/{$config['model']}:generateContent?key={$config['api_key']}", [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.2,
                            'maxOutputTokens' => 512,
                        ],
                    ]);

                if ($res->successful()) {
                    return ['success' => true, 'data' => $res->json()];
                }

                $status = $res->status();

                // 429 kuota, 503/500 sementara → coba lagi; 400/401/403 → hentikan
                if (in_array($status, [400, 401, 403], true)) {
                    return [
                        'success' => false,
                        'message' => "Penyedia AI menolak permintaan (HTTP {$status}).",
                        'raw' => $res->body(),
                    ];
                }

                $lastError = "HTTP {$status}: ".$res->body();

            } catch (ConnectionException $e) {
                $lastError = 'Koneksi ke penyedia AI gagal: '.$e->getMessage();
            } catch (RequestException $e) {
                $lastError = $e->getMessage();
                if ($e->response?->status() && in_array($e->response->status(), [400, 401, 403], true)) {
                    return [
                        'success' => false,
                        'message' => "Penyedia AI menolak permintaan (HTTP {$e->response->status()}).",
                        'raw' => $e->response->body(),
                    ];
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }

            if ($attempt < $maxRetries) {
                usleep($baseDelay * 1_000_000 * $attempt); // backoff linier: 2s, 4s, 6s …
                Log::warning('cbt.ai_grading.retry', [
                    'attempt' => $attempt,
                    'max_retries' => $maxRetries,
                    'error' => $lastError,
                ]);
            }
        }

        return [
            'success' => false,
            'message' => "Penyedia AI tidak tersedia setelah {$maxRetries} percobaan. {$lastError}",
            'raw' => null,
        ];
    }

    /* ------------------------------------------------------------------
     | Internal: prompt + parsing respons Gemini
     ------------------------------------------------------------------ */

    protected function buildPrompt(Question $question, mixed $answer): string
    {
        $answerText = is_array($answer) ? json_encode($answer, JSON_UNESCAPED_UNICODE) : (string) $answer;
        $keyText = is_array($question->answer_key) ? json_encode($question->answer_key, JSON_UNESCAPED_UNICODE) : (string) ($question->answer_key ?? '-');

        return <<<PROMPT
Anda adalah penilai essay ujian sekolah. Berikan nilai 0-100 dan feedback singkat (maksimal 2 kalimat) untuk jawaban siswa berikut.

Soal: {$question->content}
Tipe: {$question->question_type}
Kunci jawaban / referensi: {$keyText}
Jawaban siswa: {$answerText}

Respon HARUS dalam format JSON tepat, tanpa teks tambahan di luar JSON:
{"skor": 0-100, "feedback": "string"}

Contoh: {"skor": 85, "feedback": "Jawaban mencakup konsep inti namun kurang detail."}
PROMPT;
    }

    protected function parseGeminiResponse(array $data): array
    {
        $text = '';

        try {
            $candidates = $data['candidates'] ?? [];
            if (is_array($candidates) && ! empty($candidates)) {
                $content = $candidates[0]['content'] ?? null;
                if (is_array($content)) {
                    $parts = $content['parts'] ?? [];
                    if (is_array($parts) && ! empty($parts)) {
                        $text = $parts[0]['text'] ?? '';
                    }
                }
            }
        } catch (\Throwable) {
            $text = '';
        }

        $score = 0.0;
        $feedback = 'Tidak ada feedback dari AI.';

        if ($text !== '') {
            $cleaned = trim($text);
            // Bersihkan blok markdown ```json ... ``` jika ada
            $cleaned = preg_replace('/^```json\s*/i', '', $cleaned);
            $cleaned = preg_replace('/\s*```$/', '', $cleaned);

            $decoded = json_decode($cleaned, true);

            if (is_array($decoded)) {
                $score = (float) ($decoded['skor'] ?? $decoded['score'] ?? 0);
                $feedback = (string) ($decoded['feedback'] ?? '');
            }
        }

        $score = min(100.0, max(0.0, round($score, 2)));

        return ['score' => $score, 'feedback' => $feedback];
    }

    /* ------------------------------------------------------------------
     | Internal: catat riwayat + re-agregasi hasil
     ------------------------------------------------------------------ */

    protected function recordHistory(
        ExamAnswer $answer,
        ?float $aiScore,
        ?string $aiFeedback,
        ?array $rawResponse,
        bool $accepted,
        string $message,
        bool $fallback = false
    ): array {
        $history = AiGradingHistory::create([
            'exam_answer_id' => $answer->id,
            'student_id' => $answer->examAttempt->student_id,
            'exam_schedule_id' => $answer->examAttempt->exam_schedule_id,
            'question_id' => $answer->question_id,
            'ai_score' => $aiScore,
            'ai_feedback' => $aiFeedback,
            'ai_provider' => config('ai.provider'),
            'ai_model' => config('ai.gemini.model'),
            'ai_raw_response' => $rawResponse ? json_encode($rawResponse, JSON_UNESCAPED_UNICODE) : null,
            'accepted' => $accepted,
        ]);

        return [
            'success' => true,
            'ai_score' => $aiScore,
            'ai_feedback' => $aiFeedback,
            'history_id' => $history->id,
            'message' => $message,
            'fallback' => $fallback,
        ];
    }

    protected function recalculateAttemptResult(ExamAttempt $attempt): void
    {
        // Sama dengan jalur submit & rekap guru: pakai AgregasiNilaiService
        // (bobot per jenis soal -> bobot per butir soal) dan pertahankan katrol.
        $attempt->loadMissing(['answers', 'examSchedule.questionBank']);
        $jumlahButir = $attempt->jumlahButir();
        $dinilai = $attempt->jawabanDinilai();

        $nilaiDasar = app(AgregasiNilaiService::class)->hitung($attempt, $dinilai)['raw_score'];
        $katrolSebelumnya = (float) (ExamResult::query()
            ->where('student_id', $attempt->student_id)
            ->where('exam_schedule_id', $attempt->exam_schedule_id)
            ->value('katrol_points') ?? 0.0);
        $finalScore = ExamResult::gabungKatrol($nilaiDasar, $katrolSebelumnya);
        $kkm = $attempt->examSchedule?->kkmEfektif() ?? (float) config('ai.passing_grade', 75.0);

        ExamResult::updateOrCreate(
            [
                'student_id' => $attempt->student_id,
                'exam_schedule_id' => $attempt->exam_schedule_id,
            ],
            [
                'exam_attempt_id' => $attempt->id,
                'total_questions' => $jumlahButir,
                'total_answered' => $dinilai->count(),
                'total_correct' => $dinilai->where('is_correct', true)->count(),
                'raw_score' => $nilaiDasar,
                'final_score' => $finalScore,
                'is_passed' => $finalScore >= $kkm,
                'graded_at' => Carbon::now(),
            ]
        );
    }
}
