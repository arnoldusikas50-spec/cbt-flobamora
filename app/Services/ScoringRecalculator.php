<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ScoringRecalculator — Mesin hitung ulang nilai.
 *
 * Port dari `cbt:recalculate_jadwal` (CI4) & logika recalculateSchedule di
 * ExamGradeController: evaluasi ulang seluruh jawaban terhadap kunci terkini
 * (kecuali esai yang dinilai manual/AI), lalu re-agregasi tabel hasil.
 *
 * Dipakai oleh artisanda `cbt:recalculate-jadwal` (via antrean `scoring`)
 * dan oleh command sync `--sync` untuk mode inline.
 */
class ScoringRecalculator
{
    public function __construct(
        protected ScoringService $scoring,
        protected AgregasiNilaiService $agregasi,
    ) {}

    /**
     * Hitung ulang seluruh nilai siswa dalam satu jadwal.
     *
     * @param  int  $scheduleId  ID jadwal (diresolusi di dalam, tahan penghapusan)
     * @return array{schedule_id: int, attempts: int, skipped: bool}
     */
    public function recalculateSchedule(int $scheduleId): array
    {
        $schedule = ExamSchedule::query()->find($scheduleId);

        if (! $schedule) {
            throw new \InvalidArgumentException("Jadwal ujian #{$scheduleId} tidak ditemukan.");
        }

        $totalQuestions = $schedule->questionBank
            ? $schedule->questionBank->questions()->ditampilkan()->count()
            : 0;

        // Bank tidak mengirim butir apa pun (semua ditandai tidak tampil): jangan
        // pernah menimpa hasil dengan nol — attempt tetap dipertahankan apa adanya.
        if ($totalQuestions === 0) {
            return [
                'schedule_id' => $scheduleId,
                'attempts' => 0,
                'skipped' => true,
            ];
        }

        $processed = 0;

        ExamAttempt::query()
            ->where('exam_schedule_id', $schedule->id)
            ->where('status', 'completed')
            ->with(['answers', 'answers.question', 'examSchedule.questionBank'])
            ->orderBy('id')
            ->chunkById(200, function ($attempts) use (&$processed) {
                DB::transaction(function () use ($attempts, &$processed) {
                    foreach ($attempts as $attempt) {
                        $this->recalculateAttempt($attempt);
                        $processed++;
                    }
                });
            });

        return [
            'schedule_id' => $scheduleId,
            'attempts' => $processed,
            'skipped' => false,
        ];
    }

    /**
     * Evaluasi ulang jawaban satu attempt + re-agregasi hasil (idempoten).
     *
     * Penyebut dan lingkup agregasi selalu butir tugas attempt — bukan jumlah butir
     * tampil bank hari ini. Attempt yang sama harus bernilai sama baik saat submit,
     * saat rekap guru, maupun saat antrean scoring menghitung ulang jadwal.
     */
    public function recalculateAttempt(ExamAttempt $attempt): ExamResult
    {
        foreach ($attempt->answers as $answer) {
            $question = $answer->question;

            // Esai dan isian singkat yang sudah dikoreksi guru adalah sumber
            // kebenaran — tidak boleh ditimpa penyekoran otomatis (FR-SC-04/05).
            // Butir survei (Likert/Frekuensi/Kondisi/Ya-Tidak) juga tidak pernah dinilai.
            if ($question && ! $question->isSurvey() && $question->question_type !== QuestionType::ESSAY && ! $answer->manually_graded) {
                $eval = $this->scoring->skorSoal(
                    $question->question_type,
                    $answer->answer,
                    $question->answer_key,
                    $question->interaction_type ?: $question->parent?->interaction_type,
                    $question->interaction_data ?: $question->parent?->interaction_data,
                    $question->options
                );

                $answer->score = $eval['skor'];
                $answer->is_correct = $eval['is_correct'];
                $answer->save();
            }
        }

        $butirKognitif = $attempt->idButirKognitif();
        $jumlahButir = count($butirKognitif);
        $dinilai = $attempt->jawabanDinilai()
            ->filter(fn ($ans) => in_array((int) $ans->question_id, $butirKognitif, true))
            ->values();

        $nilaiDasar = $this->agregasi->hitung($attempt, $dinilai)['raw_score'];

        // Katrol yang sudah ditetapkan guru dipertahankan saat hitung ulang:
        // nilai akhir = nilai dasar + poin katrol, bukan nilai dasar saja.
        $sebelumnya = ExamResult::query()
            ->where('student_id', $attempt->student_id)
            ->where('exam_schedule_id', $attempt->exam_schedule_id)
            ->first();
        $finalScore = ExamResult::gabungKatrol($nilaiDasar, (float) ($sebelumnya->katrol_points ?? 0));

        $kkm = $attempt->examSchedule?->kkmEfektif()
            ?? (float) config('cbt.nilai.kkm', 75);

        return ExamResult::updateOrCreate(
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
