<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi simpan jawaban remedial (port Frontend\Cbt::saveJawabanRemedial).
 */
class SaveRemedialAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer' => ['required'],
        ];
    }
}
