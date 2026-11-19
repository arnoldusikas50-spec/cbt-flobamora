<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penyimpanan tanda tangan siswa (port Frontend\Cbt::saveSignature).
 * Data berupa data URL PNG dari canvas tanda tangan di layar ujian.
 */
class SaveSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'signature_data' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:2000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'signature_data.required' => 'Data tanda tangan kosong.',
            'signature_data.starts_with' => 'Format tanda tangan tidak valid (harus PNG base64).',
        ];
    }
}
