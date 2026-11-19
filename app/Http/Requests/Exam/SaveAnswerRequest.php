<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class SaveAnswerRequest extends FormRequest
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
            'answer' => ['nullable'], // can be string, array, or boolean map
            'is_doubtful' => ['nullable', 'boolean'],
            'client_timestamp' => ['nullable', 'integer'], // for offline queue sync ordering
        ];
    }
}
