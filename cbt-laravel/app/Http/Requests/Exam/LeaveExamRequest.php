<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pencatatan keluar/pindah menganggur dari layar ujian
 * (port Frontend\Cbt::leavecbt — pencatatan audit (audit) tanpa penilaian pelanggaran).
 */
class LeaveExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
