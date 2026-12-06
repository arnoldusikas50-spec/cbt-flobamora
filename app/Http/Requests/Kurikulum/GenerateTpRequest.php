<?php

namespace App\Http\Requests\Kurikulum;

use App\Support\TingkatKelas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi POST generate-tp (generate TP dari CP 046 via AI).
 * Aturan dipindah apa adanya dari TujuanAiController::generateTpFromCp().
 */
class GenerateTpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp' => ['nullable', 'string', 'max:4000'],
            'elemen_cp' => ['nullable', 'string', 'max:255'],
            'kode_cp' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:5', Rule::in(array_map('strval', TingkatKelas::daftar()))],
            'fase' => ['nullable', 'string', 'max:10', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            // Jumlah TP tidak dibatasi; `jumlah` hanya permintaan opsional dari guru.
            'jumlah' => ['nullable', 'integer', 'min:1'],
            'sertakan_kktp' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
