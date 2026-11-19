<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGradingHistory extends Model
{
    use HasFactory;

    protected $table = 'cbt_ai_grading_history';

    protected $fillable = [
        'exam_answer_id',
        'student_id',
        'exam_schedule_id',
        'question_id',
        'ai_score',
        'ai_feedback',
        'ai_provider',
        'ai_model',
        'ai_raw_response',
        'accepted',
        'accepted_score',
        'accepted_by',
        'accepted_at',
    ];

    protected $casts = [
        'ai_score' => 'decimal:2',
        'accepted_score' => 'decimal:2',
        'accepted' => 'boolean',
        'accepted_at' => 'datetime',
    ];

    public function examAnswer(): BelongsTo
    {
        return $this->belongsTo(ExamAnswer::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }
}
