<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class ToggleRaguRequest extends FormRequest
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
            'is_doubtful' => ['nullable', 'boolean'],
        ];
    }
}
