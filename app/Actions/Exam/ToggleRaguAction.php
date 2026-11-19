<?php

namespace App\Actions\Exam;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use Carbon\Carbon;
use InvalidArgumentException;

class ToggleRaguAction
{
    public function execute(ExamAttempt $attempt, int $questionId, ?bool $isDoubtful = null): ExamAnswer
    {
        if ($attempt->status !== 'in_progress' || $attempt->isExpired()) {
            throw new InvalidArgumentException('Sesi ujian tidak aktif atau waktu telah habis.');
        }

        $answer = ExamAnswer::firstOrNew([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $questionId,
        ]);

        $answer->is_doubtful = $isDoubtful ?? ! $answer->is_doubtful;
        $answer->answered_at = $answer->answered_at ?? Carbon::now();
        $answer->save();

        return $answer;
    }
}
