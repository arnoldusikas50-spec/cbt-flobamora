<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class StartExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'token' => ['nullable', 'string', 'max:20'],
            'device_fingerprint' => ['nullable', 'string', 'max:255'],
        ];
    }
}
