<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamScheduleSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_schedule_id',
        'question_bank_id',
        'urutan',
        'duration_minutes',
        'randomize_questions',
        'wajib_selesai',
        'is_active',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'duration_minutes' => 'integer',
        'randomize_questions' => 'boolean',
        'wajib_selesai' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function attemptSections(): HasMany
    {
        return $this->hasMany(ExamAttemptSection::class);
    }

    public function isSurvey(): bool
    {
        return (bool) $this->questionBank?->isSurvey();
    }
}
