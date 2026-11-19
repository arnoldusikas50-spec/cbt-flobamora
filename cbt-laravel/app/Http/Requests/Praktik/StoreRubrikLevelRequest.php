<?php

namespace App\Http\Requests\Praktik;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi level rubrik.
 */
class StoreRubrikLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'level' => ['required', 'integer', 'min:1'],
            'nama_level' => ['required', 'string', 'max:50'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'nilai_min' => ['sometimes', 'numeric', 'min:0'],
            'nilai_max' => ['sometimes', 'numeric', 'min:0'],
            'indikator_otomatis' => ['sometimes', 'string'],
        ];
    }
}
