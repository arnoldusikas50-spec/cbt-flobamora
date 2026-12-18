<?php

namespace App\Http\Requests\Kurikulum;

use App\Models\CapaianPembelajaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi simpan TP tunggal (store/update) dan batch (data.*).
 * Aturan dipindah apa adanya dari TujuanControllerBase::validasiTujuan()
 * dan TujuanCrudController::batchStore(); alias field CI4 dinormalisasi
 * di prepareForValidation() persis seperti semula.
 */
class SimpanTujuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi tetap di policy/aksi; middleware route sudah membatasi role.
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('mapel_id') && $this->has('id_mapel')) {
            $this->merge(['mapel_id' => $this->input('id_mapel')]);
        }
        if (! $this->has('deskripsi') && $this->has('tujuan')) {
            $this->merge(['deskripsi' => $this->input('tujuan')]);
        }
        if (! $this->has('academic_semester_id') && $this->has('id_smt')) {
            $this->merge(['academic_semester_id' => $this->input('id_smt')]);
        }
        if ($this->boolean('dimensi_profil_submitted') && ! $this->has('dimensi_profil')) {
            $this->merge(['dimensi_profil' => []]);
        }
    }

    public function rules(): array
    {
        if ($this->has('data')) {
            return [
                'data' => ['required', 'array'],
                'data.*.mapel_id' => ['required', 'integer'],
                'data.*.cp_id' => ['nullable', 'integer', 'exists:capaian_pembelajaran,id'],
                'data.*.deskripsi' => ['required', 'string'],
                'data.*.tujuan' => ['nullable', 'string'],
                'data.*.academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
                'data.*.tingkat' => ['nullable', 'integer', 'between:1,99'],
                'data.*.fase' => ['nullable', 'string', 'max:5'],
                'data.*.kode' => ['nullable', 'string', 'max:20'],
                'data.*.kode_cp' => ['nullable', 'string', 'max:30'],
                'data.*.elemen_cp' => ['nullable', 'string', 'max:100'],
                'data.*.level_kognitif' => ['nullable', 'string', 'max:20'],
                'data.*.materi_pokok' => ['nullable', 'string', 'max:255'],
                'data.*.kriteria_ketercapaian' => ['nullable', 'string'],
                'data.*.tp_sikap' => ['nullable', 'string'],
                'data.*.tp_keterampilan' => ['nullable', 'string'],
                'data.*.dimensi_profil' => ['nullable', 'array'],
                'data.*.dimensi_profil.*' => ['string', 'max:100'],
                'data.*.kktp_rubrik' => ['nullable', 'array'],
                'data.*.kktp_rubrik.belum_layak' => ['nullable', 'string', 'max:2000'],
                'data.*.kktp_rubrik.layak' => ['nullable', 'string', 'max:2000'],
                'data.*.kktp_rubrik.cakap' => ['nullable', 'string', 'max:2000'],
                'data.*.kktp_rubrik.mahir' => ['nullable', 'string', 'max:2000'],
                'data.*.kktp_rubrik.teknik_asesmen' => ['nullable', 'string', 'max:1000'],
                'data.*.pengalaman_belajar' => ['nullable', 'array'],
                'data.*.pengalaman_belajar.topik' => ['nullable', 'string', 'max:500'],
                'data.*.pengalaman_belajar.memahami' => ['nullable', 'string', 'max:3000'],
                'data.*.pengalaman_belajar.mengaplikasikan' => ['nullable', 'string', 'max:3000'],
                'data.*.pengalaman_belajar.merefleksikan' => ['nullable', 'string', 'max:3000'],
                'data.*.pengalaman_belajar.kemitraan' => ['nullable', 'string', 'max:1000'],
                'data.*.is_active' => ['nullable', 'boolean'],
                'data.*.status' => ['nullable', 'string', Rule::in(['draft', 'approved', 'rejected'])],
                'skip_duplicates' => ['nullable', 'boolean'],
                'replace' => ['nullable', 'boolean'],
            ];
        }

        return [
            'kode' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['required', 'string'],
            'tingkat' => ['nullable', 'integer', 'between:1,99'],
            'fase' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp_id' => ['nullable', 'integer', 'exists:capaian_pembelajaran,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'kode_cp' => ['nullable', 'string', 'max:30'],
            'elemen_cp' => ['nullable', 'string', 'max:100'],
            'tp_sikap' => ['nullable', 'string', 'max:2000'],
            'tp_keterampilan' => ['nullable', 'string', 'max:2000'],
            'level_kognitif' => ['nullable', 'string', Rule::in(CapaianPembelajaran::LEVEL_KOGNITIF)],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
            'kriteria_ketercapaian' => ['nullable', 'string', 'max:5000'],
            'dimensi_profil' => ['nullable', 'array'],
            'dimensi_profil.*' => ['string', 'max:100'],
            'kktp_rubrik' => ['nullable', 'array'],
            'kktp_rubrik.belum_layak' => ['nullable', 'string', 'max:2000'],
            'kktp_rubrik.layak' => ['nullable', 'string', 'max:2000'],
            'kktp_rubrik.cakap' => ['nullable', 'string', 'max:2000'],
            'kktp_rubrik.mahir' => ['nullable', 'string', 'max:2000'],
            'kktp_rubrik.teknik_asesmen' => ['nullable', 'string', 'max:1000'],
            'pengalaman_belajar' => ['nullable', 'array'],
            'pengalaman_belajar.topik' => ['nullable', 'string', 'max:500'],
            'pengalaman_belajar.memahami' => ['nullable', 'string', 'max:3000'],
            'pengalaman_belajar.mengaplikasikan' => ['nullable', 'string', 'max:3000'],
            'pengalaman_belajar.merefleksikan' => ['nullable', 'string', 'max:3000'],
            'pengalaman_belajar.kemitraan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(['draft', 'approved'])],
            'id_guru' => ['nullable', 'integer'],
        ];
    }
}
