<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi POST kktp (generate Kriteria Ketercapaian Tujuan Pembelajaran).
 * Aturan dipindah apa adanya dari TujuanAiController::generateKktp().
 */
class KktpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'deskripsi' => ['required', 'string'],
            'level_kognitif' => ['nullable', 'string', 'max:5'],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
            'tujuan_id' => ['nullable', 'integer'],
        ];
    }
}
