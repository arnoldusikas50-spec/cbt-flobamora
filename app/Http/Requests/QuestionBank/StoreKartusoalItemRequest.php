<?php

namespace App\Http\Requests\QuestionBank;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi tambah/update item kartu soal.
 */
class StoreKartusoalItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Item kartu soal berfokus pada kisi-kisi / indikator soal.
     * Tetap menerima tautan soal_id atau butir_soal untuk kompatibilitas API lama,
     * tetapi indikator_soal sudah cukup tanpa harus mengisi butir soal.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $hasSoal = (int) $this->input('soal_id') > 0;
            $hasButir = trim(strip_tags((string) $this->input('butir_soal'))) !== '';
            $hasIndikator = trim(strip_tags((string) $this->input('indikator_soal'))) !== '';

            if (! $hasSoal && ! $hasButir && ! $hasIndikator) {
                $validator->errors()->add(
                    'indikator_soal',
                    'Indikator soal wajib diisi pada kisi-kisi kartu soal.'
                );
            }
        });
    }

    public function rules(): array
    {
        return [
            'bank_id' => ['nullable', 'integer', 'exists:question_banks,id'],
            'soal_id' => ['nullable', 'integer', 'exists:questions,id'],
            'question_type' => ['nullable', 'string', 'in:pg,pgk,pgkk,jodohkan,isian,esai'],
            'tujuan_pembelajaran_id' => ['nullable', 'integer', 'exists:v_cakupan_pembelajaran,id'],
            'nomor' => ['sometimes', 'integer', 'min:1'],
            'materi' => ['nullable', 'string', 'max:255'],
            'indikator_soal' => ['nullable', 'string'],
            'level_kognitif' => ['nullable', 'string', 'max:20'],
            'tingkat_kesulitan' => ['nullable', 'integer', 'min:1', 'max:3'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string'],
            'butir_soal' => ['nullable', 'string'],
            'opsi_json' => ['nullable'],
            'jawaban_benar_json' => ['nullable'],
            'pembahasan' => ['nullable', 'string'],
        ];
    }
}
