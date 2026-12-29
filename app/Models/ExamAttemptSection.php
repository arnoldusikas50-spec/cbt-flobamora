<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttemptSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_attempt_id',
        'exam_schedule_section_id',
        'question_bank_id',
        'urutan',
        'allocated_duration_minutes',
        'extra_time_minutes',
        'question_order_seed',
        'started_at',
        'completed_at',
        'status',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'allocated_duration_minutes' => 'integer',
        'extra_time_minutes' => 'integer',
        'question_order_seed' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function scheduleSection(): BelongsTo
    {
        return $this->belongsTo(ExamScheduleSection::class, 'exam_schedule_section_id');
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    /**
     * Apakah bagian ini adalah bagian ujian utama (reguler)?
     */
    public function isMainExam(): bool
    {
        return $this->exam_schedule_section_id === null;
    }

    public function isSurvey(): bool
    {
        return ! $this->isMainExam() && (bool) $this->questionBank?->isSurvey();
    }

    /**
     * Daftar ID butir tugas milik bagian ini.
     *
     * @return list<int>
     */
    public function idButir(): array
    {
        return collect($this->question_order_seed ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Sisa waktu khusus bagian ini dalam detik berdasarkan waktu server.
     * Tetap dibatasi oleh end_time jadwal utama (ditambah extra_time jika ada).
     */
    public function getRemainingSeconds(): int
    {
        if ($this->status !== 'in_progress' || ! $this->started_at) {
            return max(0, (int) (($this->allocated_duration_minutes + $this->extra_time_minutes) * 60));
        }

        $totalMinutes = $this->allocated_duration_minutes + $this->extra_time_minutes;
        $deadline = $this->started_at->copy()->addMinutes($totalMinutes);

        $schedule = $this->examAttempt?->examSchedule;
        if ($schedule && $schedule->end_time) {
            $scheduleCap = $schedule->end_time->copy()->addMinutes((int) $this->extra_time_minutes);
            if ($deadline->gt($scheduleCap)) {
                $deadline = $scheduleCap;
            }
        }

        return max(0, (int) Carbon::now()->diffInSeconds($deadline, false));
    }

    public function isExpired(): bool
    {
        return $this->status === 'in_progress' && $this->getRemainingSeconds() <= 0;
    }
}
