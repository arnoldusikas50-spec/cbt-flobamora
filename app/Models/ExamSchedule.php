<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSchedule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question_bank_id',
        'exam_type_id',
        'academic_year_id',
        'academic_semester_id',
        'title',
        'start_time',
        'end_time',
        'duration_minutes',
        'min_answer_minutes',
        'jam_ke',
        'randomize_questions',
        'randomize_options',
        'show_results',
        'monitor_pelanggaran',
        'auto_block_violations',
        'lockdown_browser',
        'disable_copy_paste',
        'require_fullscreen',
        'require_token',
        'token',
        'token_expires_at',
        'status',
        'remedial_max_attempts',
        'kkm',
        'sync_uuid',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'token_expires_at' => 'datetime',
        'duration_minutes' => 'integer',
        'min_answer_minutes' => 'integer',
        'jam_ke' => 'integer',
        'randomize_questions' => 'boolean',
        'randomize_options' => 'boolean',
        'show_results' => 'boolean',
        'monitor_pelanggaran' => 'boolean',
        'auto_block_violations' => 'boolean',
        'lockdown_browser' => 'boolean',
        'disable_copy_paste' => 'boolean',
        'require_fullscreen' => 'boolean',
        'require_token' => 'boolean',
        'remedial_max_attempts' => 'integer',
        'kkm' => 'decimal:2',
    ];

    /**
     * Ambang ketuntasan yang berlaku untuk jadwal ini.
     *
     * KKM jadwal kosong (0) berarti "belum diisi", jadi rantainya jatuh ke KKM
     * bank soal lalu ke konfigurasi sekolah. Semua jalur yang menentukan lulus
     * (submit, koreksi esai, hitung ulang, remedial) wajib lewat sini supaya
     * satu jadwal tidak punya dua ambang berbeda.
     */
    public function kkmEfektif(): float
    {
        return (float) ($this->kkm ?: $this->questionBank?->kkm ?: config('cbt.nilai.kkm', 75));
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    public function proctorAllocations(): HasMany
    {
        return $this->hasMany(ExamProctorAllocation::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ExamScheduleSection::class)->orderBy('urutan')->orderBy('id');
    }

    public function activeSections(): HasMany
    {
        return $this->sections()->where('is_active', true);
    }

    public function hasSurveySections(): bool
    {
        return $this->activeSections()->exists();
    }

    /**
     * Rencana urutan pengerjaan terpadu (survei sebelum -> ujian utama -> survei sesudah).
     *
     * @return list<array{type:string, schedule_section_id:?int, question_bank_id:int, title:string, kategori:string, urutan:int, duration_minutes:int, randomize_questions:bool, wajib_selesai:bool}>
     */
    public function orderedSectionsPlan(): array
    {
        $this->loadMissing(['questionBank', 'activeSections.questionBank']);

        $plan = [];

        foreach ($this->activeSections->where('urutan', '<=', 1)->sortBy([['urutan', 'asc'], ['id', 'asc']]) as $sec) {
            if (! $sec->questionBank) {
                continue;
            }
            $plan[] = [
                'type' => 'survey',
                'schedule_section_id' => (int) $sec->id,
                'question_bank_id' => (int) $sec->question_bank_id,
                'title' => $sec->questionBank->labelTampil(),
                'kategori' => (string) ($sec->questionBank->kategori_bank ?? 'survei_karakter'),
                'urutan' => (int) $sec->urutan,
                'duration_minutes' => (int) $sec->duration_minutes,
                'randomize_questions' => (bool) $sec->randomize_questions,
                'wajib_selesai' => (bool) $sec->wajib_selesai,
            ];
        }

        if ($this->question_bank_id) {
            $plan[] = [
                'type' => 'main',
                'schedule_section_id' => null,
                'question_bank_id' => (int) $this->question_bank_id,
                'title' => (string) ($this->title ?: $this->questionBank?->labelTampil() ?: 'Ujian Utama'),
                'kategori' => (string) ($this->questionBank?->kategori_bank ?? 'reguler'),
                'urutan' => 1,
                'duration_minutes' => (int) $this->duration_minutes,
                'randomize_questions' => (bool) $this->randomize_questions,
                'wajib_selesai' => true,
            ];
        }

        foreach ($this->activeSections->where('urutan', '>', 1)->sortBy([['urutan', 'asc'], ['id', 'asc']]) as $sec) {
            if (! $sec->questionBank) {
                continue;
            }
            $plan[] = [
                'type' => 'survey',
                'schedule_section_id' => (int) $sec->id,
                'question_bank_id' => (int) $sec->question_bank_id,
                'title' => $sec->questionBank->labelTampil(),
                'kategori' => (string) ($sec->questionBank->kategori_bank ?? 'survei_karakter'),
                'urutan' => (int) $sec->urutan,
                'duration_minutes' => (int) $sec->duration_minutes,
                'randomize_questions' => (bool) $sec->randomize_questions,
                'wajib_selesai' => (bool) $sec->wajib_selesai,
            ];
        }

        return $plan;
    }

    public function totalEstimatedDurationMinutes(): int
    {
        return array_sum(array_column($this->orderedSectionsPlan(), 'duration_minutes'));
    }

    public function isCurrentlyOpen(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $now = Carbon::now();

        return $now->gte($this->start_time) && $now->lte($this->end_time);
    }

    public function validateToken(?string $inputToken): bool
    {
        if (! $this->require_token) {
            return true;
        }

        if (empty($inputToken) || empty($this->token)) {
            return false;
        }

        if (! hash_equals(strtoupper(trim($this->token)), strtoupper(trim($inputToken)))) {
            return false;
        }

        if ($this->token_expires_at && Carbon::now()->gt($this->token_expires_at)) {
            return false;
        }

        return true;
    }
}
