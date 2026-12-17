<?php

namespace App\Http\Requests\QuestionBank;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi impor soal dari file Word (.docx) yang sudah diparses di sisi klien.
 *
 * Format body (multipart/form-data, port dari CI4 Cbtbanksoal::uploadSoal):
 *   id_bank        -> ID bank soal tujuan
 *   replace        -> '1' jika ingin mengganti semua soal lama di bank ini
 *   soal[<jenis>][<nomor>][soal]        -> konten soal (HTML)
 *   soal[<jenis>][<nomor>][opsi][A..E]  -> opsi (jenis 1 & 2)
 *   soal[<jenis>][<nomor>][kunci][]     -> kunci jawaban
 *   soal[<jenis>][<nomor>][baris][..]   -> baris tabel (jenis 3)
 *   soal[<jenis>][<nomor>][kolom][..]   -> kolom tabel (jenis 3)
 *
 * Jenis soal (port 1:1 dari CI4):
 *   1 = pilihan ganda (pg), 2 = kompleks (pgk), 3 = menjodohkan (jodohkan),
 *   4 = isian singkat (isian), 5 = uraian/esai (esai).
 */
class ImportQuestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_bank' => ['required', 'integer', 'exists:question_banks,id'],
            'replace' => ['sometimes', 'boolean'],
            'soal' => ['required', 'array'],
            'soal.*.*' => ['array'],
            'soal.*.*.soal' => ['sometimes', 'string'],
            'soal.*.*.opsi' => ['sometimes', 'array'],
            'soal.*.*.opsi.*' => ['string'],
            'soal.*.*.baris' => ['sometimes', 'array'],
            'soal.*.*.baris.*' => ['string'],
            'soal.*.*.kolom' => ['sometimes', 'array'],
            'soal.*.*.kolom.*' => ['string'],
            // Jenis 1-2 mengirim daftar huruf, jenis 3 mengirim peta kode baris =>
            // daftar kode kolom, jenis 4-5 mengirim satu teks kunci.
            'soal.*.*.kunci' => ['sometimes'],
            // TP per butir bersifat opsional; bila dikirim harus ada di himpunan
            // cakupan, dan kesesuaiannya dengan mapel/periode/pemilik bank
            // diperiksa controller memakai tujuanValidForBank().
            'soal.*.*.tujuan_pembelajaran_id' => ['sometimes', 'nullable', 'integer', 'exists:v_cakupan_pembelajaran,id'],
            'soal.*.*.tujuan_id' => ['sometimes', 'nullable', 'integer', 'exists:v_cakupan_pembelajaran,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_bank.required' => 'Bank soal tujuan harus dipilih.',
            'id_bank.exists' => 'Bank soal tidak ditemukan.',
            'soal.required' => 'Tidak ada data soal yang dikirim.',
            'soal.*.*.soal.string' => 'Teks soal harus berupa tulisan, bukan daftar.',
            'soal.*.*.opsi.*.string' => 'Isi opsi jawaban harus berupa tulisan.',
            'soal.*.*.baris.*.string' => 'Daftar baris menjodohkan harus berupa tulisan.',
            'soal.*.*.kolom.*.string' => 'Daftar kolom menjodohkan harus berupa tulisan.',
        ];
    }
}
