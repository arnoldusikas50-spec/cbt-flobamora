<?php

namespace App\Actions\Exam;

use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Services\AgregasiNilaiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SelesaiUjianAction
{
    /**
     * Complete exam attempt idempotently and aggregate final scores.
     */
    public function execute(ExamAttempt $attempt): ExamResult
    {
        // Muat relasi yang dibutuhkan agregasi sekali di muka — saat auto-close
        // memproses ratusan attempt, lazy-load per baris di dalam transaksi
        // berubah menjadi N+1 query yang tidak perlu.
        $attempt->loadMissing(['answers', 'examSchedule.questionBank']);

        return DB::transaction(function () use ($attempt) {
            // If already completed and has result, return existing result (idempotency)
            if ($attempt->status === 'completed') {
                $existing = ExamResult::where('exam_attempt_id', $attempt->id)->first();
                if ($existing) {
                    return $existing;
                }
            }

            // 1. Mark attempt as completed
            $attempt->status = 'completed';
            $attempt->completed_at = $attempt->completed_at ?? Carbon::now();
            // Tutup sesi remedial yang terbuka (idempotensi lintas alur: FR-EX-05)
            if ($attempt->remedial_started_at && $attempt->remedial_ended_at === null) {
                $attempt->remedial_ended_at = Carbon::now();
            }
            $attempt->save();

            // 2. Jumlah butir tugas kognitif attempt ini — butir survei (Likert, Frekuensi,
            //    Kondisi, Ya/Tidak) tidak pernah ikut menjadi penyebut nilai atau KKM.
            $butirKognitif = $attempt->idButirKognitif();
            $totalQuestions = count($butirKognitif);

            // 3. Agregasi jawaban kognitif attempt — bobot per jenis soal -> bobot per butir soal
            $answers = $attempt->jawabanDinilai()
                ->filter(fn ($ans) => in_array((int) $ans->question_id, $butirKognitif, true))
                ->values();
            $totalAnswered = $answers->count();
            $totalCorrect = $answers->where('is_correct', true)->count();

            // 4. Hitung nilai dasar (skala 0 - 100) mengikuti bobot jenis & butir bank soal
            $agregasi = app(AgregasiNilaiService::class)->hitung($attempt, $answers);
            $rawScore = $agregasi['raw_score'];

            // Katrol yang sudah ditetapkan guru tetap berlaku saat agregasi ulang
            // (mis. submit remedial): nilai akhir = nilai dasar + poin katrol.
            $katrolSebelumnya = (float) (ExamResult::query()
                ->where('student_id', $attempt->student_id)
                ->where('exam_schedule_id', $attempt->exam_schedule_id)
                ->value('katrol_points') ?? 0.0);
            $finalScore = ExamResult::gabungKatrol($rawScore, $katrolSebelumnya);

            // 5. Ambang lulus mengikuti KKM jadwal/bank, bukan angka 75 tetap.
            $kkm = $attempt->examSchedule?->kkmEfektif()
                ?? (float) config('cbt.nilai.kkm', 75);

            // 6. Store/update into canonical ExamResult
            $result = ExamResult::updateOrCreate(
                [
                    'student_id' => $attempt->student_id,
                    'exam_schedule_id' => $attempt->exam_schedule_id,
                ],
                [
                    'exam_attempt_id' => $attempt->id,
                    'total_questions' => $totalQuestions,
                    'total_answered' => $totalAnswered,
                    'total_correct' => $totalCorrect,
                    'raw_score' => $rawScore,
                    'final_score' => $finalScore,
                    'is_passed' => $finalScore >= $kkm,
                    'graded_at' => Carbon::now(),
                ]
            );

            return $result;
        });
    }
}
