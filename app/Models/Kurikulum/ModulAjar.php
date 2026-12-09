<?php

namespace App\Models\Kurikulum;

use App\Models\Classroom;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Header dokumen Modul Ajar / RPM yang terhubung ke TP/ATP dan Bank Soal.
 */
class ModulAjar extends Model
{
    protected $table = 'modul_ajar';

    protected $fillable = [
        'teacher_id',
        'subject_id',
        'sebaran_id',
        'classroom_id',
        'academic_year_id',
        'academic_semester_id',
        'fase',
        'tingkat',
        'blok_jadwal',
        'model_pembelajaran_id',
        'modul_template_id',
        'judul',
        'kode_topik',
        'menit_per_jp',
        'kktp',
        'total_jp',
        'question_bank_id',
        'konteks_tambahan',
        'bagian',
        'versi',
        'kode_dokumen',
        'status',
        'finalized_at',
    ];

    protected $casts = [
        'teacher_id' => 'integer',
        'subject_id' => 'integer',
        'sebaran_id' => 'integer',
        'classroom_id' => 'integer',
        'academic_year_id' => 'integer',
        'academic_semester_id' => 'integer',
        'blok_jadwal' => 'array',
        'model_pembelajaran_id' => 'integer',
        'modul_template_id' => 'integer',
        'menit_per_jp' => 'integer',
        'kktp' => 'integer',
        'total_jp' => 'decimal:1',
        'question_bank_id' => 'integer',
        'bagian' => 'array',
        'versi' => 'integer',
        'finalized_at' => 'datetime',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function sebaran(): BelongsTo
    {
        return $this->belongsTo(SebaranMateri::class, 'sebaran_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function modelPembelajaran(): BelongsTo
    {
        return $this->belongsTo(ModelPembelajaran::class, 'model_pembelajaran_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ModulTemplate::class, 'modul_template_id');
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    public function modulTp(): HasMany
    {
        return $this->hasMany(ModulAjarTp::class, 'modul_ajar_id')->orderBy('urutan');
    }

    public function tujuanPembelajaran(): BelongsToMany
    {
        return $this->belongsToMany(TujuanPembelajaran::class, 'modul_ajar_tp', 'modul_ajar_id', 'tujuan_pembelajaran_id')
            ->withPivot(['urutan', 'jp_atp', 'jp_usulan', 'alasan_penyesuaian'])
            ->orderBy('modul_ajar_tp.urutan');
    }

    public function unitMateri(): HasMany
    {
        return $this->hasMany(ModulAjarUnitMateri::class, 'modul_ajar_id')->orderBy('urutan');
    }

    public function pertemuan(): HasMany
    {
        return $this->hasMany(ModulAjarPertemuan::class, 'modul_ajar_id')->orderBy('nomor');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(ModulAjarLampiran::class, 'modul_ajar_id');
    }

    public function pengesahan(): MorphMany
    {
        return $this->morphMany(Pengesahan::class, 'dokumen')->orderByDesc('versi');
    }
}
