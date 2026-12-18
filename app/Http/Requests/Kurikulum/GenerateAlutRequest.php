<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi POST alut (generate Alur Tujuan/ATP dari TP terpilih).
 * Aturan dipindah apa adanya dari TujuanAiController::generateAlut().
 */
class GenerateAlutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tp_ids' => ['required', 'array', 'min:2', 'max:60'],
            'tp_ids.*' => ['integer', 'exists:v_cakupan_pembelajaran,id'],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'jp_total' => ['required', 'integer', 'min:2', 'max:300'],
            'jp_tersedia' => ['nullable', 'integer', 'min:1', 'max:400'],
            'tingkat' => ['nullable', 'string', 'max:5'],
            'fase' => ['nullable', 'string', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
