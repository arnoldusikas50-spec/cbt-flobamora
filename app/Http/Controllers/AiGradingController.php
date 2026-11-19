<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Models\AiGradingHistory;
use App\Models\ExamAnswer;
use App\Services\AiGradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiGradingController extends Controller
{
    /**
     * Minta saran nilai AI untuk jawaban esai (FR-SC-05).
     *
     * AI memberikan nilai saran; guru tetap wajib meninjau & menyetujui.
     */
    public function grade(Request $request, int $answerId, AiGradingService $service): JsonResponse
    {
        $answer = ExamAnswer::with(['question', 'examAttempt'])->findOrFail($answerId);

        if ($answer->question->question_type !== QuestionType::ESSAY) {
            return response()->json([
                'success' => false,
                'message' => 'Penilaian AI hanya untuk butir soal bertipe esai / uraian.',
            ], 422);
        }

        // Guru hanya boleh menilai jawaban milik siswa dalam jadwal yang dapat diakses
        if (! Gate::allows('grade-essay', $answer)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan menilai jawaban ini.',
            ], 403);
        }

        try {
            $result = $service->gradeEssay($answer);

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => [
                    'answer_id' => $answer->id,
                    'question_id' => $answer->question_id,
                    'ai_score' => $result['ai_score'],
                    'ai_feedback' => $result['ai_feedback'],
                    'history_id' => $result['history_id'],
                    'fallback' => (bool) $result['fallback'],
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Guru menyetujui (atau menyesuaikan) saran AI (FR-SC-05).
     */
    public function accept(Request $request, int $answerId, AiGradingService $service): JsonResponse
    {
        $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $answer = ExamAnswer::with(['question', 'examAttempt'])->findOrFail($answerId);

        if ($answer->question->question_type !== QuestionType::ESSAY) {
            return response()->json([
                'success' => false,
                'message' => 'Penilaian AI hanya untuk butir soal bertipe esai / uraian.',
            ], 422);
        }

        if (! Gate::allows('grade-essay', $answer)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan menilai jawaban ini.',
            ], 403);
        }

        try {
            $result = $service->acceptAiGrade(
                $answer,
                (float) $request->input('score'),
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => [
                    'answer_id' => $result['answer_id'],
                    'score' => $result['score'],
                    'is_correct' => $result['is_correct'],
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Riwayat keputusan AI untuk satu jawaban esai (audit).
     */
    public function history(int $answerId): JsonResponse
    {
        $answer = ExamAnswer::with('question')->findOrFail($answerId);

        if (! Gate::allows('grade-essay', $answer)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan melihat riwayat penilaian ini.',
            ], 403);
        }

        $history = AiGradingHistory::where('exam_answer_id', $answer->id)
            ->with('acceptedBy:id,name')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $history->map(function (AiGradingHistory $h) {
                return [
                    'id' => $h->id,
                    'ai_score' => $h->ai_score,
                    'ai_feedback' => $h->ai_feedback,
                    'ai_provider' => $h->ai_provider,
                    'ai_model' => $h->ai_model,
                    'accepted' => (bool) $h->accepted,
                    'accepted_score' => $h->accepted_score,
                    'accepted_by' => $h->acceptedBy?->name,
                    'accepted_at' => $h->accepted_at?->toIso8601String(),
                    'created_at' => $h->created_at->toIso8601String(),
                ];
            }),
        ]);
    }
}
