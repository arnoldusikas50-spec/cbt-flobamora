<?php

namespace App\Models\Kurikulum;

use App\Models\AcademicSemester;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dokumen Sebaran Materi & Alokasi Waktu Efektif (RPE & Program Semester).
 */
class SebaranMateri extends Model
{
    protected $table = 'sebaran_materi';

    protected $fillable = [
        'kode_sebaran',
        'nama_dokumen',
        'teacher_id',
        'subject_id',
        'academic_year_id',
        'academic_semester_id',
        'fase',
        'tingkat',
        'jp_per_minggu',
        'total_minggu_semester',
        'minggu_tidak_efektif',
        'minggu_efektif',
        'jp_total',
        'jp_tidak_efektif',
        'jp_efektif',
        'rpe_data',
        'materi_units',
        'meta',
        'status',
        'ai_generated',
    ];

    protected $casts = [
        'teacher_id' => 'integer',
        'subject_id' => 'integer',
        'academic_year_id' => 'integer',
        'academic_semester_id' => 'integer',
        'jp_per_minggu' => 'integer',
        'total_minggu_semester' => 'integer',
        'minggu_tidak_efektif' => 'integer',
        'minggu_efektif' => 'integer',
        'jp_total' => 'integer',
        'jp_tidak_efektif' => 'integer',
        'jp_efektif' => 'integer',
        'rpe_data' => 'array',
        'materi_units' => 'array',
        'meta' => 'array',
        'ai_generated' => 'boolean',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class, 'academic_semester_id');
    }

    public function modulAjar(): HasMany
    {
        return $this->hasMany(ModulAjar::class, 'sebaran_id');
    }

    /** Tautan unit materi ke TP; FK nullable agar TP terhapus tetap terdeteksi. */
    public function tpLinks(): HasMany
    {
        return $this->hasMany(SebaranMateriTp::class, 'sebaran_id');
    }

    /** Riwayat snapshot sebelum regenerate/pulihkan. */
    public function versi(): HasMany
    {
        return $this->hasMany(SebaranMateriVersi::class, 'sebaran_id')->orderByDesc('id');
    }

    /**
     * Label semester dari relasi, bukan dari nilai id. Id academic_semesters
     * adalah auto-increment lintas tahun sehingga tidak boleh dibaca sebagai enum.
     */
    public function labelSemester(): string
    {
        $semester = strtolower(trim((string) ($this->academicSemester?->semester ?? '')));

        return match ($semester) {
            'ganjil', '1' => 'Ganjil',
            'genap', '2' => 'Genap',
            default => $semester !== '' ? ucfirst($semester) : '-',
        };
    }

    /** Label status manusiawi; satu sumber untuk daftar, detail, dan ekspor. */
    public function labelStatus(): string
    {
        return match ((string) $this->status) {
            'draft' => 'Draf',
            'diajukan' => 'Diajukan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => $this->status !== null && $this->status !== ''
                ? ucfirst((string) $this->status)
                : 'Draf',
        };
    }

    /** Tone badge status (border + background + teks) agar konsisten antarlayar. */
    public function toneStatus(): string
    {
        return match ((string) $this->status) {
            'disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'diajukan' => 'border-sky-200 bg-sky-50 text-sky-700',
            'ditolak' => 'border-rose-200 bg-rose-50 text-rose-700',
            default => 'border-amber-200 bg-amber-50 text-amber-800',
        };
    }

    public function iconStatus(): string
    {
        return match ((string) $this->status) {
            'disetujui' => 'ri-checkbox-circle-line',
            'diajukan' => 'ri-send-plane-line',
            'ditolak' => 'ri-close-circle-line',
            default => 'ri-draft-line',
        };
    }
}
