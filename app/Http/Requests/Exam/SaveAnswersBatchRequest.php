<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class SaveAnswersBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'session_token' => ['nullable', 'string', 'max:64'],
            // Satu request menampung banyak jawaban agar flush antrean offline
            // tidak menjadi banjir request per-butir. Batas 100 butir per batch
            // tetap di bawah kapasitas satu jadwal tipikal.
            'answers' => ['required', 'array', 'min:1', 'max:100'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.answer' => ['nullable'], // string, array, atau map — sama seperti save tunggal
            'answers.*.is_doubtful' => ['nullable', 'boolean'],
        ];
    }
}
