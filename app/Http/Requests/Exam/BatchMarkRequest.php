<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi batch mark-all (tandai semua sebagai sudah dikoreksi / tidak).
 */
class BatchMarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'marked' => ['required', 'boolean'],
            'attempt_ids' => ['sometimes', 'array'],
            'attempt_ids.*' => ['integer', 'exists:exam_attempts,id'],
        ];
    }
}
