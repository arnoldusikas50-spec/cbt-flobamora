<?php

namespace App\Http\Requests\Praktik;

use App\Models\Praktik;
use App\Rules\PeriodeSelaras;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembaruan ujian praktik.
 */
class UpdatePraktikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Update parsial: sebelah kolom periode bisa tidak dikirim, jadi pasangan diperiksa
     * terhadap nilai yang benar-benar akan tersimpan.
     */
    protected function prepareForValidation(): void
    {
        $praktik = $this->route('id') ? Praktik::find($this->route('id')) : null;

        if (! $praktik) {
            return;
        }

        foreach (['academic_year_id', 'academic_semester_id'] as $kolom) {
            if (! $this->filled($kolom) && $praktik->{$kolom}) {
                $this->merge([$kolom => $praktik->{$kolom}]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'judul' => ['sometimes', 'string', 'max:255'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'instruksi' => ['sometimes', 'nullable', 'string'],
            'mapel_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'kelas_id' => ['sometimes', 'integer', 'exists:classrooms,id'],
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['sometimes', 'integer', 'exists:academic_semesters,id', new PeriodeSelaras],
            'jenis_praktik' => ['sometimes', 'in:coding,simulasi,hands_on,upload_file,mixed'],
            'format_pengumpulan' => ['sometimes', 'in:file,url,teks,kode,screenshot,mixed'],
            'batasan_file' => ['sometimes', 'string'],
            'tanggal_mulai' => ['sometimes', 'date'],
            'tanggal_selesai' => ['sometimes', 'date'],
            'durasi_menit' => ['sometimes', 'integer', 'min:0'],
            'bobot' => ['sometimes', 'integer', 'min:1'],
            'kkm' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'aktifkan_penilaian_otomatis' => ['sometimes', 'boolean'],
            'aktifkan_anti_cheat' => ['sometimes', 'boolean'],
            'batas_tab_browser' => ['sometimes', 'boolean'],
            'batas_copy_paste' => ['sometimes', 'boolean'],
            'batas_screenshot' => ['sometimes', 'boolean'],
            'wajib_webcam' => ['sometimes', 'boolean'],
            'wajib_fullscreen' => ['sometimes', 'boolean'],
        ];
    }
}
