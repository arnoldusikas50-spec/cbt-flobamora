<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_attempt_id',
        'student_id',
        'exam_schedule_id',
        'total_questions',
        'total_answered',
        'total_correct',
        'raw_score',
        'final_score',
        'katrol_points',
        'katrol_note',
        'katrol_by',
        'katrol_at',
        'is_passed',
        'graded_at',
        'sync_uuid',
    ];

    protected $casts = [
        'total_questions' => 'integer',
        'total_answered' => 'integer',
        'total_correct' => 'integer',
        'raw_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'katrol_points' => 'decimal:2',
        'katrol_by' => 'integer',
        'katrol_at' => 'datetime',
        'is_passed' => 'boolean',
        'graded_at' => 'datetime',
    ];

    /**
     * Nilai akhir dari nilai dasar + poin katrol, dijepit 0–100.
     *
     * Dipakai semua jalur yang menulis final_score (submit, hitung ulang,
     * koreksi manual, katrol) supaya satu baris hasil tidak pernah punya dua
     * rumus nilai akhir yang berbeda.
     */
    public static function gabungKatrol(float $dasar, float $katrol): float
    {
        return round(min(100.0, max(0.0, $dasar + $katrol)), 2);
    }

    public function dikatrol(): bool
    {
        return (float) $this->katrol_points !== 0.0;
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function katrolOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'katrol_by');
    }
}
