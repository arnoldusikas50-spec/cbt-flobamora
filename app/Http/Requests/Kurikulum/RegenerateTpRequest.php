<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi POST regenerate-tp (perbaiki satu TP hasil AI).
 * Aturan dipindah apa adanya dari TujuanAiController::regenerateTp().
 */
class RegenerateTpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tujuan' => ['required', 'string', 'max:2000'],
            'instruksi' => ['required', 'string', 'max:500'],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp' => ['nullable', 'string', 'max:4000'],
            'elemen_cp' => ['nullable', 'string', 'max:255'],
            'kode_cp' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:5'],
            'fase' => ['nullable', 'string', 'max:10'],
        ];
    }
}
