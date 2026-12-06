<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi POST import/impor TP (CSV/XLSX).
 * Aturan dipindah apa adanya dari TujuanImportExportController::imporBerkas().
 */
class ImporTujuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mapel_id' => ['required', 'integer'],
            'file_csv' => ['required', 'file', 'max:'.(int) (config('cbt.import.max_upload_bytes') / 1024), 'mimes:csv,txt,xlsx,xls'],
        ];
    }
}
