<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Support\TeksKunci;

/**
 * Rincian jawaban satu attempt untuk layar koreksi manual.
 *
 * Dipakai bersama oleh endpoint JSON dan halaman koreksi supaya keduanya membaca
 * butir yang sama: butir tugas attempt (seed), tinjauan menjodohkan dan
 * benar/salah per baris, serta penanda butir yang boleh dinilai guru.
 * Menjodohkan dan benar/salah ditinjau dari aturan yang sama dengan penilai —
 * `answer_key` mentah akan tercetak sebagai "Array" di Blade.
 */
class RincianJawabanService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function untukAttempt(ExamAttempt $attempt): array
    {
        $attempt->loadMissing(['answers.question']);

        // Hanya butir tugas kognitif attempt yang ditinjau — butir survei
        // (Karakter / Sulingjar) bersifat reflektif dan tidak boleh muncul di layar
        // koreksi manual guru.
        return $attempt->saringButirTugas($attempt->answers)
            ->filter(function (ExamAnswer $answer) {
                $tipe = $answer->question?->question_type;

                return ! ($tipe instanceof QuestionType && $tipe->isSurvey());
            })
            ->map(function (ExamAnswer $answer) {
                $question = $answer->question;
                $tipe = $question?->question_type;

                // Menjodohkan: tinjauan per baris (dipilih vs kunci), bukan array mentah.
                $menjodohkan = $tipe === QuestionType::MATCHING
                    ? KunciMenjodohkan::tinjauan($question->answer_key, $answer->answer)
                    : null;

                // Benar/Salah per pernyataan: tinjau per huruf, bukan dua daftar sejajar.
                $pgkk = $question !== null && $question->adalahBenarSalah()
                    ? KunciBenarSalah::tinjauan($question->options, $question->answer_key, $answer->answer)
                    : null;

                return [
                    'answer_id' => $answer->id,
                    'question_id' => $answer->question_id,
                    'question_number' => $question?->number,
                    'question_type' => $tipe?->value,
                    'question_content' => $question?->content,
                    'question_weight' => $question ? (float) $question->weight : null,
                    'options' => ($menjodohkan || $pgkk) ? null : $question?->options,
                    'menjodohkan' => $menjodohkan,
                    'pgkk' => $pgkk,
                    'student_answer' => $answer->answer,
                    // Kunci esai warisan masih berbentuk dokumen HTML; layar koreksi
                    // mencetaknya sebagai teks, jadi kuncinya dirapikan lebih dulu.
                    'answer_key' => TeksKunci::rapikan($question?->answer_key),
                    'score' => $answer->score,
                    'is_correct' => $answer->is_correct,
                    'is_doubtful' => $answer->is_doubtful,
                    // Butir yang boleh dikoreksi guru: isian singkat dan esai/uraian.
                    'perlu_koreksi' => in_array($tipe, [QuestionType::ESSAY, QuestionType::SHORT_ANSWER], true),
                    'manually_graded' => (bool) $answer->manually_graded,
                    'answered_at' => $answer->answered_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();
    }
}
