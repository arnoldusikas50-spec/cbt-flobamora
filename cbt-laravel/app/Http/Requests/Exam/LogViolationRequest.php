<?php

namespace App\Http\Requests\Exam;

use App\Models\ExamAttempt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LogViolationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'event_type' => ['required', 'string', Rule::in(array_keys(ExamAttempt::VIOLATION_EVENTS))],
            'payload' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'event_type.in' => 'Jenis pelanggaran tidak dikenal.',
        ];
    }
}
