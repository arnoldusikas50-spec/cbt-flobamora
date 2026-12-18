<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi POST alut-apply (terapkan hasil ATP ke TP).
 * Aturan dipindah apa adanya dari TujuanAiController::applyAlut().
 */
class ApplyAlutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'alur' => ['required', 'array', 'min:1'],
            'alur.*.semester' => ['nullable', 'string', 'max:30'],
            'alur.*.semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'alur.*.items' => ['required', 'array', 'min:1'],
            'alur.*.items.*.tp_id' => ['nullable', 'integer'],
            'alur.*.items.*.kode' => ['nullable', 'string', 'max:50'],
            'alur.*.items.*.jp' => ['required', 'integer', 'min:1', 'max:60'],
            'alur.*.items.*.urutan' => ['nullable', 'integer', 'min:1'],
            'alur.*.items.*.alasan' => ['nullable', 'string', 'max:300'],
            'jp_total' => ['required', 'integer', 'min:2', 'max:300'],
            'allow_partial' => ['nullable', 'boolean'],
            'mode' => ['nullable', Rule::in(['apply', 'draft'])],
            'nama' => ['nullable', 'string', 'max:200'],
        ];
    }
}
