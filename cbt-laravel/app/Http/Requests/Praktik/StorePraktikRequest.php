<?php

namespace App\Http\Requests\Praktik;

use App\Rules\PeriodeSelaras;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembuatan ujian praktik (FR-PR-01).
 */
class StorePraktikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'instruksi' => ['nullable', 'string'],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'kelas_id' => ['required', 'integer', 'exists:classrooms,id'],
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
