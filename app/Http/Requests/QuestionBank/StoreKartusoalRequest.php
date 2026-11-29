<?php

namespace App\Http\Requests\QuestionBank;

use App\Models\AppSetting;
use App\Models\Kartusoal;
use App\Rules\PeriodeSelaras;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi CRUD Kartu Soal / Kisi-kisi (FR-QB-07).
 */
class StoreKartusoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Controller mengisi periode yang kosong dari pengaturan aplikasi (baru) atau dari
     * kartu yang sedang diubah, jadi pasangan harus diperiksa setelah jatuh-balik itu —
     * mengirim semester saja tanpa tahun bisa menghasilkan pasangan silang.
     */
    protected function prepareForValidation(): void
    {
        $kartu = $this->route('id') ? Kartusoal::find($this->route('id')) : null;
        $sumber = $kartu ?: AppSetting::instance();

        foreach (['academic_year_id', 'academic_semester_id'] as $kolom) {
            if (! $this->filled($kolom) && $sumber->{$kolom}) {
                $this->merge([$kolom => $sumber->{$kolom}]);
            }
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();

            // Guru hanya boleh memilih mapel yang diampukan; admin/panitia bebas.
            // subject_id nullable, jadi kartu "Umum" tanpa mapel tetap sah.
            if ($user?->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
                $subjectId = (int) $this->input('subject_id');

                if ($subjectId > 0 && ! in_array($subjectId, $user->teacher?->mapelDiampuIds() ?? [], true)) {
                    $validator->errors()->add('subject_id', 'Anda hanya dapat memilih mata pelajaran yang diampukan.');
                }
            }
        });
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'level' => ['nullable', 'string', 'max:20'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id', new PeriodeSelaras],
            'exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
        ];
    }
}
