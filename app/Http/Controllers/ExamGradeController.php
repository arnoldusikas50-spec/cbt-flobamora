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
use App\Models\User;
use App\Services\Document\OfficeExportService;
use App\Services\KatrolNilaiService;
use App\Services\NilaiBreakdownService;
use App\Services\RekapNilaiService;
use App\Services\RincianJawabanService;
use App\Services\ScoringRecalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ExamGradeController extends Controller
{
    public function __construct(
        protected ScoringRecalculator $recalculator,
        protected KatrolNilaiService $katrol,
        protected RekapNilaiService $rekapNilai,
        protected NilaiBreakdownService $breakdown,
    ) {}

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

        // Rincian butir dibangun satu layanan yang juga dipakai halaman koreksi,
        // supaya endpoint JSON dan halaman tidak pernah berbeda isi.
        $details = app(RincianJawabanService::class)->untukAttempt($attempt);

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
     * Manual grading untuk esai — alias lama yang tetap dilayani.
     */
    public function koreksiEsai(Request $request, int $answerId): JsonResponse
    {
        return $this->koreksiJawaban($request, $answerId);
    }

    /**
     * Koreksi manual jawaban isian singkat dan esai/uraian (FR-SC-04).
     *
     * Skor dari guru disimpan ternormalisasi (0–1) dengan penanda
     * manually_graded, sehingga hitung ulang jadwal tidak menimpanya.
     */
    public function koreksiJawaban(Request $request, int $answerId): JsonResponse
    {
        $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:500'],
        ]);

        $answer = ExamAnswer::with(['question', 'examAttempt.examSchedule.questionBank'])->findOrFail($answerId);
        $tipe = $answer->question?->question_type;

        if (! in_array($tipe, [QuestionType::ESSAY, QuestionType::SHORT_ANSWER], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Koreksi manual hanya untuk butir isian singkat atau esai / uraian.',
            ], 422);
        }

        $attempt = $answer->examAttempt;

        if ($attempt === null) {
            return response()->json([
                'success' => false,
                'message' => 'Jawaban ini tidak terhubung dengan attempt peserta.',
            ], 422);
        }

        $this->pastikanBolehMenilai($request->user(), $attempt->examSchedule);

        $inputScore = (float) $request->input('score');
        $normalizedScore = min(1.0, max(0.0, $inputScore / 100));
        $kkm = $attempt->examSchedule?->kkmEfektif()
            ?? (float) config('cbt.nilai.kkm', 75);

        // Esai: ambang "benar" mengikuti KKM (paritas CI4). Isian singkat hanya
        // bernilai penuh saat guru memberi 100 — nilai parsial tetap parsial.
        $benar = $tipe === QuestionType::ESSAY
            ? $inputScore >= $kkm
            : $normalizedScore >= 0.999;

        DB::transaction(function () use ($answer, $normalizedScore, $benar, $request) {
            $answer->fill([
                'score' => $normalizedScore,
                'is_correct' => $benar,
                'manually_graded' => true,
                'graded_by' => $request->user()?->id,
                'graded_at' => Carbon::now(),
            ])->save();

            // Agregasi ulang lewat mesin yang sama dengan submit/hitung ulang:
            // nilai akhir tetap nilai dasar + katrol yang sudah ditetapkan.
            $this->recalculator->recalculateAttempt(
                $answer->examAttempt->fresh(['answers.question', 'examSchedule.questionBank'])
            );
        });

        $segar = $answer->fresh();
        $resultSegar = ExamResult::where('exam_attempt_id', $attempt->id)->first();

        return response()->json([
            'success' => true,
            'message' => 'Nilai jawaban berhasil disimpan dan nilai akhir peserta diperbarui.',
            'data' => [
                'answer_id' => $segar->id,
                'score' => $segar->score,
                'is_correct' => $segar->is_correct,
                'manually_graded' => (bool) $segar->manually_graded,
                'result' => $resultSegar ? [
                    'raw_score' => (float) $resultSegar->raw_score,
                    'katrol_points' => (float) $resultSegar->katrol_points,
                    'final_score' => (float) $resultSegar->final_score,
                    'is_passed' => (bool) $resultSegar->is_passed,
                    'kkm' => (float) $kkm,
                ] : null,
            ],
        ]);
    }

    /**
     * Recalculate all grades for a schedule (FR-SC-02).
     */
    public function recalculateSchedule(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = ExamSchedule::with('questionBank')->findOrFail($scheduleId);
        $this->pastikanBolehMenilai($request->user(), $schedule);

        $totalTampil = $schedule->questionBank?->questions()->ditampilkan()->count() ?? 0;

        if ($totalTampil === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal tidak mengirim butir apa pun ke ujian (semua ditandai tidak tampil).',
            ], 422);
        }

        $hasil = $this->recalculator->recalculateSchedule($schedule->id);

        return response()->json([
            'success' => true,
            'message' => "Seluruh nilai pada jadwal berhasil dihitung ulang ({$hasil['attempts']} peserta).",
            'recalculated_participants' => $hasil['attempts'],
        ]);
    }

    /**
     * Export grades to Excel (.xlsx) via PhpSpreadsheet.
     */
    public function exportCsv(Request $request, int $scheduleId): Response
    {
        $schedule = ExamSchedule::with('questionBank.subject')->findOrFail($scheduleId);
        $this->pastikanBolehMenilai($request->user(), $schedule);

        $kelasId = $request->input('kelas');
        $search = trim((string) $request->input('q', ''));

        $results = ExamResult::with(['student.classroom'])
            ->where('exam_schedule_id', $schedule->id)
            ->leftJoin('students as st', 'st.id', '=', 'exam_results.student_id')
            ->when($kelasId !== null && $kelasId !== '', fn ($q) => $q->where('st.classroom_id', (int) $kelasId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('st.name', 'like', '%'.$search.'%')
                    ->orWhere('st.nis', 'like', '%'.$search.'%');
            }))
            ->orderBy('st.name')
            ->select('exam_results.*')
            ->get();

        $rincian = $this->breakdown->perAttempt($results);

        $head = ['No', 'No Peserta', 'NIS', 'Nama Siswa', 'Kelas', 'Mata Pelajaran',
            'Total Soal', 'Dijawab', 'Benar', 'PG / Objektif', 'Esai', 'Isian',
            'Nilai Dasar', 'Katrol', 'Nilai Akhir', 'Status'];

        $rows = $results->values()->map(function (ExamResult $row, int $i) use ($schedule, $rincian) {
            $bentuk = $rincian[(int) $row->exam_attempt_id] ?? [];

            return [
                $i + 1,
                $row->student?->participant_number ?? '-',
                $row->student?->nis ?? '-',
                $row->student?->name ?? '-',
                $row->student?->classroom?->name ?? '-',
                $schedule->questionBank?->subject?->name ?? $schedule->questionBank?->name ?? '-',
                $row->total_questions,
                $row->total_answered,
                $row->total_correct,
                $bentuk['multiple_choice_score'] ?? 0,
                $bentuk['essay_score'] ?? 0,
                $bentuk['short_answer_score'] ?? 0,
                $row->raw_score,
                $row->katrol_points,
                $row->final_score,
                $row->is_passed ? 'LULUS' : 'REMEDIAL',
            ];
        })->all();

        return app(OfficeExportService::class)
            ->xlsx($head, $rows, 'nilai-'.$schedule->id.'.xlsx', 'Nilai');
    }

    /**
     * Unduh rekap nilai per mata pelajaran × kelas (seluruh jadwal dalam lingkup).
     */
    public function exportRekap(Request $request): Response
    {
        $filter = [
            'mapel' => $request->input('mapel'),
            'kelas' => $request->input('kelas'),
        ];

        $rows = $this->rekapNilai->baris($request->user(), $filter)
            ->values()
            ->map(fn ($row, int $i) => [
                $i + 1,
                $row->mapel,
                $row->kelas,
                $row->jadwal,
                $row->peserta,
                $row->rata,
                $row->tertinggi,
                $row->terendah,
                $row->tuntas,
                $row->belum,
                $row->persen_tuntas.'%',
            ])->all();

        return app(OfficeExportService::class)->xlsx(
            ['No', 'Mata Pelajaran', 'Kelas', 'Jumlah Jadwal', 'Peserta', 'Rata-Rata Nilai Akhir',
                'Tertinggi', 'Terendah', 'Tuntas', 'Belum Tuntas', '% Tuntas'],
            $rows,
            'rekap-nilai-per-mapel-kelas.xlsx',
            'Rekap Nilai'
        );
    }

    /* ------------------------------------------------------------------
     | Katrol nilai & pengaturan nilai (FR-G8)
     ------------------------------------------------------------------ */

    /**
     * Katrol nilai satu jadwal: tambah poin, nilai minimal, atau reset.
     */
    public function katrol(Request $request, int $scheduleId): JsonResponse
    {
        $input = $request->validate([
            'mode' => ['required', 'in:tambah,minimal,reset'],
            'nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'attempt_ids' => ['nullable', 'array'],
            'attempt_ids.*' => ['integer', 'exists:exam_attempts,id'],
            'hanya_belum_tuntas' => ['nullable', 'boolean'],
            'kelas_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $schedule = ExamSchedule::with('questionBank')->findOrFail($scheduleId);
        $user = $request->user();

        abort_unless($user !== null, 403, 'Harus login untuk mengubah nilai.');
        $this->pastikanBolehMenilai($user, $schedule);

        $hasil = $this->katrol->terapkan(
            $schedule,
            $user,
            $input['mode'],
            (float) ($input['nilai'] ?? 0),
            array_map('intval', (array) ($input['attempt_ids'] ?? [])),
            (bool) ($input['hanya_belum_tuntas'] ?? false),
            ! empty($input['kelas_id']) ? (int) $input['kelas_id'] : null,
        );

        return response()->json([
            'success' => true,
            'message' => $hasil['updated'] > 0
                ? $hasil['updated'].' nilai peserta diperbarui (mode '.$hasil['mode'].').'
                : 'Tidak ada nilai yang berubah pada jadwal ini.',
            'data' => $hasil,
        ]);
    }

    /**
     * Batch update nilai akhir untuk multiple attempt dalam satu jadwal.
     *
     * Nilai dari guru diperlakukan sebagai target nilai akhir (katrol), bukan
     * ditulis ke baris jawaban terakhir seperti port lama — tulisan ke jawaban
     * membuat skor butir rusak dan hilang pada hitung ulang berikutnya.
     */
    public function batchScore(BatchGradeRequest $request): JsonResponse
    {
        $scheduleId = (int) $request->input('schedule_id');
        $schedule = ExamSchedule::with('questionBank')->findOrFail($scheduleId);

        $user = $request->user();
        if (! $user || ! $user->hasRole(['admin', 'panitia', 'guru'])) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan mengubah nilai.',
            ], 403);
        }

        // Guru hanya boleh mengubah nilai pada jadwal yang mapelnya miliknya.
        if ($user->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            if ((int) $schedule->questionBank?->teacher_id !== (int) ($user->teacher?->id ?? 0)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak diizinkan mengubah nilai pada jadwal ini.',
                ], 403);
            }
        }

        $updated = 0;

        DB::transaction(function () use ($request, $schedule, $user, &$updated) {
            foreach ($request->input('scores') as $item) {
                $result = ExamResult::query()
                    ->where('exam_schedule_id', $schedule->id)
                    ->where('exam_attempt_id', (int) $item['attempt_id'])
                    ->first();

                if (! $result) {
                    continue;
                }

                $this->katrol->aturNilaiAkhir(
                    $result,
                    $schedule,
                    (float) $item['score'],
                    $user,
                    $item['feedback'] ?? null
                );

                ExamActivityLog::create([
                    'exam_attempt_id' => $result->exam_attempt_id,
                    'student_id' => $result->student_id,
                    'event_type' => 'BATCH_GRADE_UPDATED',
                    'payload' => [
                        'schedule_id' => $schedule->id,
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

    /**
     * Admin/panitia boleh semua jadwal; guru hanya jadwal dari bank miliknya.
     */
    private function pastikanBolehMenilai(?User $user, ?ExamSchedule $schedule): void
    {
        abort_unless($user !== null, 403, 'Harus login untuk mengubah nilai.');

        if ($user->hasRole(['admin', 'panitia'])) {
            return;
        }

        $teacherId = (int) ($user->teacher?->id ?? 0);

        abort_unless(
            $schedule !== null && $teacherId > 0 && (int) $schedule->questionBank?->teacher_id === $teacherId,
            403,
            'Anda tidak mengajar bank soal pada jadwal ini.'
        );
    }
}
