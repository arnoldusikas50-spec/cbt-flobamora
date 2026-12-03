<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use Illuminate\Support\Collection;

/**
 * Rincian skor per bentuk soal untuk sekumpulan hasil ujian.
 *
 * Denominator-nya sama dengan agregasi nilai (skor per butir ÷ total butir
 * hasil), jadi seluruh kolom bentuk soal selalu menjumlah ke Nilai Akhir.
 * Kolom PG/objektif hanya berisi bentuk objektif (PG, PGK, PGKK, menjodohkan);
 * isian singkat dan esai punya kolomnya sendiri supaya butir yang sama tidak
 * terhitung dua kali di halaman rekap.
 * Lingkup butir mengikuti butir tugas attempt — bukan isi bank hari ini —
 * supaya baris yatim tidak pernah menyumbang skor.
 */
class NilaiBreakdownService
{
    /** Bentuk butir yang dinilai otomatis dan tampil pada kolom PG / objektif. */
    private const TIPE_OBJEKTIF = ['pg', 'pgk', 'pgkk', 'jodohkan'];

    /**
     * @param  iterable<ExamResult>  $results
     * @return array<int, array<string, float>>  keyed by exam_attempt_id
     */
    public function perAttempt(iterable $results): array
    {
        $results = collect($results);
        $attemptIds = $results->pluck('exam_attempt_id')->filter()->unique()->values()->all();

        if ($attemptIds === []) {
            return [];
        }

        $perBentuk = ExamAnswer::query()
            ->whereIn('exam_answers.exam_attempt_id', $attemptIds)
            ->join('questions', 'questions.id', '=', 'exam_answers.question_id')
            ->selectRaw('exam_answers.exam_attempt_id, exam_answers.question_id, questions.question_type, SUM(COALESCE(exam_answers.score, 0)) as skor')
            ->groupBy('exam_answers.exam_attempt_id', 'exam_answers.question_id', 'questions.question_type')
            ->get();

        $butirTugas = ExamAttempt::query()->whereIn('id', $attemptIds)->get()
            ->mapWithKeys(fn (ExamAttempt $attempt) => [$attempt->id => $attempt->idButir()]);

        $perBentuk = $perBentuk->filter(function ($baris) use ($butirTugas) {
            return in_array((int) $baris->question_id, $butirTugas->get($baris->exam_attempt_id) ?? [], true);
        })->groupBy('exam_attempt_id');

        $hasil = [];

        foreach ($results as $result) {
            if ($result->exam_attempt_id === null) {
                continue;
            }

            /** @var Collection<int, object> $baris */
            $baris = $perBentuk->get($result->exam_attempt_id) ?? collect();
            $total = max(1, (int) $result->total_questions);
            $persen = fn (Collection $grup): float => round(((float) $grup->sum('skor')) / $total * 100, 1);

            $hasil[(int) $result->exam_attempt_id] = [
                'multiple_choice_score' => $persen($baris->whereIn('question_type', self::TIPE_OBJEKTIF)),
                'essay_score' => $persen($baris->where('question_type', 'esai')),
                'short_answer_score' => $persen($baris->where('question_type', 'isian')),
                'pg' => $persen($baris->where('question_type', 'pg')),
                'pgk' => $persen($baris->where('question_type', 'pgk')),
                'pgkk' => $persen($baris->where('question_type', 'pgkk')),
                'jodohkan' => $persen($baris->where('question_type', 'jodohkan')),
            ];
        }

        return $hasil;
    }
}
