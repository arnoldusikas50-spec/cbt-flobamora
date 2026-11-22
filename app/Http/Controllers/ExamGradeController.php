<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Http\Requests\Exam\BatchGradeRequest;
use App\Http\Requests\Exam\BatchMarkRequest;
use App\Http\Requests\Exam\BatchViolationRequest;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Services\KunciBenarSalah;
use App\Services\KunciMenjodohkan;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamGradeController extends Controller
{
    protected ScoringService $scoring;

    public function __construct(ScoringService $scoring)
    {
        $this->scoring = $scoring;
    }

    /**
     * List exam results per schedule (FR-OP-04).
     */
    public function index(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);

        $results = ExamResult::with('student')
            ->where('exam_schedule_id', $schedule->id)
            ->latest()
            ->paginate($request->input('per_page', 25))->withQueryString();

        return response()->json([
            'success' => true,
            'schedule' => [
                'id' => $schedule->id,
                'title' => $schedule->title,
            ],
            'data' => $results,
        ]);
    }

    /**
     * Show detailed answers of a student attempt.
     */
    public function showStudentAnswers(int $attemptId): JsonResponse
    {
        $attempt = ExamAttempt::with(['student', 'answers.question'])->findOrFail($attemptId);

        // Hanya butir tugas attempt yang ditinjau — lingkup yang sama dengan agregasi
        // nilai, supaya guru tidak menilai baris yang memang tidak ikut berjumlah.
        $details = $attempt->saringButirTugas($attempt->answers)->map(function (ExamAnswer $answer) {
            $question = $answer->question;

            // Menjodohkan: tinjauan per baris (dipilih vs kunci), bukan array mentah.
            $menjodohkan = $question?->question_type === QuestionType::MATCHING
                ? KunciMenjodohkan::tinjauan($question->answer_key, $answer->answer)
                : null;

            // Benar/Salah per pernyataan: tinjau per huruf, bukan dua daftar yang sejajar.
            $pgkk = $question !== null && $question->adalahBenarSalah()
                ? KunciBenarSalah::tinjauan($question->options, $question->answer_key, $answer->answer)
                : null;

            return [
                'answer_id' => $answer->id,
                'question_id' => $answer->question_id,
                'question_number' => $question?->number,
                'question_type' => $question?->question_type->value,
                'question_content' => $question?->content,
                'question_weight' => $question ? (float) $question->weight : null,
                'options' => ($menjodohkan || $pgkk) ? null : $question?->options,
                'menjodohkan' => $menjodohkan,
                'pgkk' => $pgkk,
                'student_answer' => $answer->answer,
                'answer_key' => $question?->answer_key,
                'score' => $answer->score,
                'is_correct' => $answer->is_correct,
                'is_doubtful' => $answer->is_doubtful,
                'answered_at' => $answer->answered_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'student' => $attempt->student,
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'completed_at' => $attempt->completed_at?->toIso8601String(),
            ],
            'answers' => $details,
        ]);
    }

    /**
     * Manual grading for essay question (FR-SC-04 / Cbtnilai::inputEssai).
     */
    public function koreksiEsai(Request $request, int $answerId): JsonResponse
    {
        $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:500'],
        ]);

        $answer = ExamAnswer::with(['question', 'examAttempt'])->findOrFail($answerId);

        if ($answer->question?->question_type !== QuestionType::ESSAY) {
            return response()->json([
                'success' => false,
                'message' => 'Penilaian manual hanya untuk butir soal bertipe esai / uraian.',
            ], 422);
        }

        $inputScore = (float) $request->input('score');
        $normalizedScore = min(1.0, max(0.0, $inputScore / 100)); // normalized 0.0 - 1.0
        $kkm = $answer->examAttempt?->examSchedule?->kkmEfektif()
            ?? (float) config('cbt.nilai.kkm', 75);

        DB::transaction(function () use ($answer, $normalizedScore, $inputScore, $kkm) {
            $answer->score = $normalizedScore;
            $answer->is_correct = $inputScore >= $kkm;
            $answer->save();

            // Recalculate student result
            $attempt = $answer->examAttempt;
            if ($attempt) {
                $dinilai = $attempt->jawabanDinilai();
                $totalQuestions = max(1, $attempt->jumlahButir());
                $sumScore = (float) $dinilai->sum('score');
                $finalScore = round(($sumScore / $totalQuestions) * 100, 2);

                ExamResult::updateOrCreate(
                    [
                        'student_id' => $attempt->student_id,
                        'exam_schedule_id' => $attempt->exam_schedule_id,
                    ],
                    [
                        'exam_attempt_id' => $attempt->id,
                        'total_questions' => $attempt->jumlahButir(),
                        'total_answered' => $dinilai->count(),
                        'total_correct' => $dinilai->where('is_correct', true)->count(),
                        'raw_score' => $finalScore,
                        'final_score' => $finalScore,
                        'is_passed' => $finalScore >= $kkm,
                        'graded_at' => Carbon::now(),
                    ]
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Nilai esai berhasil disimpan dan nilai akhir peserta diperbarui.',
            'data' => [
                'answer_id' => $answer->id,
                'score' => $answer->fresh()->score,
                'is_correct' => $answer->fresh()->is_correct,
            ],
        ]);
    }

    /**
     * Recalculate all grades for a schedule (FR-SC-02 / Cbtnilai::recalculateAll).
     */
    public function recalculateSchedule(int $scheduleId): JsonResponse
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'attempts.answers'])->findOrFail($scheduleId);
        $totalTampil = $schedule->questionBank?->questions()->ditampilkan()->count() ?? 0;

        if ($totalTampil === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal tidak mengirim butir apa pun ke ujian (semua ditandai tidak tampil).',
            ], 422);
        }

        $updatedCount = 0;
        $kkm = $schedule->kkmEfektif();

        DB::transaction(function () use ($schedule, $kkm, &$updatedCount) {
            foreach ($schedule->attempts as $attempt) {
                // Re-evaluate every answer against current answer key
                foreach ($attempt->answers as $answer) {
                    $question = $answer->question;
                    if ($question && $question->question_type !== QuestionType::ESSAY) {
                        $eval = $this->scoring->skorSoal(
                            $question->question_type,
                            $answer->answer,
                            $question->answer_key,
                            $question->interaction_type,
                            $question->interaction_data
                        );
                        $answer->score = $eval['skor'];
                        $answer->is_correct = $eval['is_correct'];
                        $answer->save();
                    }
                }

                // Re-aggregate total score — penyebutnya butir tugas attempt ini,
                // dan hanya jawaban atas butir itulah yang berjumlah.
                $totalQuestions = $attempt->jumlahButir();
                $dinilai = $attempt->jawabanDinilai();
                $sumScore = (float) $dinilai->sum('score');
                $finalScore = round(($sumScore / max(1, $totalQuestions)) * 100, 2);

                ExamResult::updateOrCreate(
                    [
                        'student_id' => $attempt->student_id,
                        'exam_schedule_id' => $attempt->exam_schedule_id,
                    ],
                    [
                        'exam_attempt_id' => $attempt->id,
                        'total_questions' => $totalQuestions,
                        'total_answered' => $dinilai->count(),
                        'total_correct' => $dinilai->where('is_correct', true)->count(),
                        'raw_score' => $finalScore,
                        'final_score' => $finalScore,
                        'is_passed' => $finalScore >= $kkm,
                        'graded_at' => Carbon::now(),
                    ]
                );

                $updatedCount++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Seluruh nilai pada jadwal berhasil dihitung ulang ({$updatedCount} peserta).",
            'recalculated_participants' => $updatedCount,
        ]);
    }

    /**
     * Export grades to CSV.
     */
    public function exportCsv(int $scheduleId): StreamedResponse
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $results = ExamResult::with('student')
            ->where('exam_schedule_id', $schedule->id)
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"nilai_{$schedule->id}.csv\"",
        ];

        return response()->stream(function () use ($results) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['No', 'No Peserta', 'NIS', 'Nama Siswa', 'Total Soal', 'Dijawab', 'Benar', 'Nilai Akhir', 'Status']);

            foreach ($results as $i => $row) {
                fputcsv($handle, [
                    $i + 1,
                    $row->student?->participant_number ?? '-',
                    $row->student?->nis ?? '-',
                    $row->student?->name ?? '-',
                    $row->total_questions,
                    $row->total_answered,
                    $row->total_correct,
                    $row->final_score,
                    $row->is_passed ? 'LULUS' : 'REMEDIAL',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /* ------------------------------------------------------------------
     | Batch pengaturan nilai (port CI4 Cbtnilai::simpanNilaiInput,
     | save_katrol, save_pengurangan, mark_all) — FR-G8
     ------------------------------------------------------------------ */

    /**
     * Batch update nilai manual untuk multiple attempt dalam satu jadwal.
     */
    public function batchScore(BatchGradeRequest $request): JsonResponse
    {
        $scheduleId = $request->input('schedule_id');
        $schedule = ExamSchedule::findOrFail($scheduleId);

        $user = $request->user();
        if (! $user->hasRole(['admin', 'panitia', 'guru'])) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengubah nilai.',
            ], 403);
        }

        // Guru hanya boleh mengubah nilai pada jadwal yang mapelnya miliknya
        if ($user->hasRole('guru') && $user->teacher) {
            if ($schedule->questionBank->teacher_id !== $user->teacher->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak diizinkan mengubah nilai pada jadwal ini.',
                ], 403);
            }
        }

        $updated = 0;

        DB::transaction(function () use ($request, $scheduleId, $schedule, $user, &$updated) {
            foreach ($request->input('scores') as $item) {
                $attempt = ExamAttempt::where([
                    'id' => $item['attempt_id'],
                    'exam_schedule_id' => $scheduleId,
                ])->first();

                if (! $attempt) {
                    continue;
                }

                $normalized = min(1.0, max(0.0, (float) $item['score'] / 100));
                $isPassed = (float) $item['score'] >= $schedule->kkmEfektif();

                // Update jawaban terakhir (atau buat jika belum ada) untuk mencatat nilai manual
                $attempt->answers()->orderBy('id', 'desc')->first()?->update([
                    'score' => $normalized,
                    'is_correct' => $isPassed,
                ]);

                ExamResult::updateOrCreate(
                    [
                        'student_id' => $attempt->student_id,
                        'exam_schedule_id' => $scheduleId,
                    ],
                    [
                        'exam_attempt_id' => $attempt->id,
                        'raw_score' => (float) $item['score'],
                        'final_score' => (float) $item['score'],
                        'is_passed' => $isPassed,
                        'graded_at' => Carbon::now(),
                    ]
                );

                ExamActivityLog::create([
                    'exam_attempt_id' => $attempt->id,
                    'student_id' => $attempt->student_id,
                    'event_type' => 'BATCH_GRADE_UPDATED',
                    'payload' => [
                        'schedule_id' => $scheduleId,
                        'score' => $item['score'],
                        'feedback' => $item['feedback'] ?? null,
                        'graded_by' => $user->id,
                    ],
                    'ip_address' => $request->ip(),
                    'occurred_at' => Carbon::now(),
                ]);

                $updated++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Nilai batch berhasil diperbarui untuk {$updated} siswa.",
            'data' => [
                'schedule_id' => $scheduleId,
                'updated' => $updated,
            ],
        ]);
    }

    /**
     * Batch update pelanggaran dan blokir untuk multiple attempt.
     */
    public function batchViolations(BatchViolationRequest $request): JsonResponse
    {
        $scheduleId = $request->input('schedule_id');
        $schedule = ExamSchedule::findOrFail($scheduleId);

        $user = $request->user();
        if (! $user->hasRole(['admin', 'panitia', 'pengawas'])) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengubah pelanggaran.',
            ], 403);
        }

        $updated = 0;

        DB::transaction(function () use ($request, $scheduleId, &$updated) {
            foreach ($request->input('violations') as $item) {
                $attempt = ExamAttempt::where([
                    'id' => $item['attempt_id'],
                    'exam_schedule_id' => $scheduleId,
                ])->first();

                if (! $attempt) {
                    continue;
                }

                $attempt->increment('violations_count', (int) ($item['violations_count'] ?? 0));

                if ($item['blocked'] ?? false) {
                    $attempt->update([
                        'status' => 'blocked',
                        'proctor_note' => $item['reason'] ?? 'Diblokir oleh panitia/pengawas (batch).',
                    ]);
                }

                ExamActivityLog::create([
                    'exam_attempt_id' => $attempt->id,
                    'student_id' => $attempt->student_id,
                    'event_type' => 'BATCH_VIOLATION_UPDATED',
                    'payload' => [
                        'schedule_id' => $scheduleId,
                        'violations_count' => $item['violations_count'] ?? 0,
                        'blocked' => (bool) ($item['blocked'] ?? false),
                        'reason' => $item['reason'] ?? null,
                    ],
                    'ip_address' => $request->ip(),
                    'occurred_at' => Carbon::now(),
                ]);

                $updated++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Pelanggaran batch berhasil diperbarui untuk {$updated} siswa.",
            'data' => [
                'schedule_id' => $scheduleId,
                'updated' => $updated,
            ],
        ]);
    }

    /**
     * Batch mark-all — tandai semua (atau yang dipilih) sebagai sudah dikoreksi
     * atau belum dikoreksi (port CI4 Cbtnilai::mark_all).
     */
    public function batchMark(BatchMarkRequest $request): JsonResponse
    {
        $scheduleId = $request->input('schedule_id');
        $marked = (bool) $request->input('marked');

        $query = ExamAttempt::where('exam_schedule_id', $scheduleId)
            ->where('status', 'completed');

        if ($request->filled('attempt_ids')) {
            $query->whereIn('id', $request->input('attempt_ids'));
        }

        $updated = $query->update([
            'status' => $marked ? 'completed' : 'in_progress',
            'updated_at' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Batch mark-all berhasil: {$updated} attempt ditandai ".($marked ? 'selesai/dikoreksi' : 'belum dikoreksi').'.',
            'data' => [
                'schedule_id' => $scheduleId,
                'marked' => $marked,
                'updated' => $updated,
            ],
        ]);
    }
}
