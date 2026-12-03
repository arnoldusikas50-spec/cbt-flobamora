<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'answer',
        'score',
        'is_correct',
        'is_doubtful',
        'manually_graded',
        'graded_by',
        'graded_at',
        'revision_version',
        'answered_at',
    ];

    protected $casts = [
        'answer' => 'array',
        'score' => 'decimal:4',
        'is_correct' => 'boolean',
        'is_doubtful' => 'boolean',
        'manually_graded' => 'boolean',
        'graded_by' => 'integer',
        'graded_at' => 'datetime',
        'revision_version' => 'integer',
        'answered_at' => 'datetime',
    ];

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
