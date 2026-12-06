<?php

namespace App\Models\Kurikulum;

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

    public function modulAjar(): HasMany
    {
        return $this->hasMany(ModulAjar::class, 'sebaran_id');
    }
}
