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
        'is_passed' => 'boolean',
        'graded_at' => 'datetime',
    ];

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
}
