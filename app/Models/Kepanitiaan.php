<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kepanitiaan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cbt_kepanitiaan';

    protected $fillable = [
        'academic_year_id',
        'academic_semester_id',
        'exam_type_id',
        'nomor_sk',
        'judul_sk',
        'singkatan_kegiatan',
        'memperhatikan',
        'menimbang',
        'mengingat',
        'menetapkan',
        'diktum',
        'sumber_anggaran',
        'tempat_ditetapkan',
        'tanggal_ditetapkan',
        'jabatan_penandatangan',
        'nama_penandatangan',
        'pangkat_penandatangan',
        'nip_penandatangan',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'menimbang' => 'array',
        'mengingat' => 'array',
        'diktum' => 'array',
        'tanggal_ditetapkan' => 'date',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(KepanitiaanAnggota::class, 'kepanitiaan_id')->orderBy('urutan')->orderBy('id');
    }

    public function susunan(): HasMany
    {
        return $this->hasMany(KepanitiaanSusunan::class, 'kepanitiaan_id')->orderBy('kelompok')->orderBy('urutan')->orderBy('id');
    }

    public function pengawas(): HasMany
    {
        return $this->hasMany(KepanitiaanPengawas::class, 'kepanitiaan_id')->orderBy('urutan')->orderBy('id');
    }
}
