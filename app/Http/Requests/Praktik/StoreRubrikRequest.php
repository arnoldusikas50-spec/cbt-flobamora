<?php

namespace App\Http\Requests\Praktik;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi rubrik penilaian praktik (FR-PR-01).
 */
class StoreRubrikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_kriteria' => ['sometimes', 'string', 'max:20'],
            'nama_kriteria' => ['required', 'string', 'max:255'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'bobot_persen' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'tipe_penilaian' => ['sometimes', 'in:manual,otomatis,hybrid'],
            'dimensi_penilaian' => ['sometimes', 'in:keterampilan_praktis,proses_kerja,pemahaman_konsep,kreativitas,kolaborasi,komunikasi,hasil_akhir'],
            'tahap_penilaian' => ['sometimes', 'in:pra_praktik,selama_praktik,pasca_praktik,keseluruhan'],
            'izinkan_revisi' => ['sometimes', 'boolean'],
            'maksimum_revisi' => ['sometimes', 'integer', 'min:0'],
            'urutan' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
