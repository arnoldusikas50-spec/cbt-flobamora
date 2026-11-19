<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi batch update pelanggaran / blokir untuk multiple attempt.
 */
class BatchViolationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'violations' => ['required', 'array', 'min:1'],
            'violations.*.attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'violations.*.violations_count' => ['sometimes', 'integer', 'min:0'],
            'violations.*.blocked' => ['sometimes', 'boolean'],
            'violations.*.reason' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
