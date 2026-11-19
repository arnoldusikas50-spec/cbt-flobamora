<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi batch update nilai manual untuk multiple siswa dalam satu jadwal
 * (port dari CI4 Cbtnilai::simpanNilaiInput / save_katrol).
 */
class BatchGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'scores.*.score' => ['required', 'numeric', 'min:0', 'max:100'],
            'scores.*.feedback' => ['sometimes', 'string', 'max:1000'],
        ];
    }
}
