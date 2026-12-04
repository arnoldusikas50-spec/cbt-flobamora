<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\Question;

/**
 * Rincian skor per bentuk soal untuk sekumpulan hasil ujian.
 *
 * Menggunakan AgregasiNilaiService (bobot per jenis soal -> bobot per butir soal),
 * sehingga seluruh kolom bentuk soal selalu menjumlah ke Nilai Dasar.
 */
class NilaiBreakdownService
{
    public function __construct(protected AgregasiNilaiService $agregasi) {}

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

        $attempts = ExamAttempt::query()
            ->with(['answers', 'examSchedule.questionBank'])
            ->whereIn('id', $attemptIds)
            ->get()
            ->keyBy('id');

        $semuaButirIds = $attempts
            ->flatMap(fn (ExamAttempt $a) => $a->idButir() ?: $a->answers->pluck('question_id')->all())
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $questionsById = $semuaButirIds === []
            ? collect()
            : Question::query()->whereIn('id', $semuaButirIds)->get(['id', 'question_type', 'weight'])->keyBy('id');

        $hasil = [];

        foreach ($results as $result) {
            if ($result->exam_attempt_id === null) {
                continue;
            }

            /** @var ExamAttempt|null $attempt */
            $attempt = $attempts->get((int) $result->exam_attempt_id);
            if (! $attempt) {
                continue;
            }

            $hitung = $this->agregasi->hitung($attempt, null, $questionsById);
            $perType = $hitung['per_type'];

            $hasil[(int) $result->exam_attempt_id] = [
                'multiple_choice_score' => $hitung['multiple_choice_score'],
                'essay_score' => $hitung['essay_score'],
                'short_answer_score' => $hitung['short_answer_score'],
                'pg' => $perType['pg'],
                'pgk' => $perType['pgk'],
                'pgkk' => $perType['pgkk'],
                'jodohkan' => $perType['jodohkan'],
            ];
        }

        return $hasil;
    }
}
