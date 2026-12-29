<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ExamAttempt extends Model
{
    use HasFactory;

    /**
     * Tingkat pelanggaran sesuai pemetaan CI4: Ringan = mulai/berada di luar layar penuh,
     * Sedang = keluar layar penuh, Berat = berpindah jendela/aplikasi.
     */
    public const TIER_RINGAN = 'ringan';

    public const TIER_SEDANG = 'sedang';

    public const TIER_BERAT = 'berat';

    public const TIER_COLUMNS = [
        self::TIER_RINGAN => 'violations_ringan',
        self::TIER_SEDANG => 'violations_sedang',
        self::TIER_BERAT => 'violations_berat',
    ];

    /**
     * Peristiwa anti-kecurangan yang dikenal server. Tingkat ditentukan di sini, bukan
     * oleh klien — siswa (atau skrip) tidak bisa menurunkan level pelanggaran sendiri.
     */
    public const VIOLATION_EVENTS = [
        'window_blur' => self::TIER_RINGAN,
        'not_fullscreen' => self::TIER_RINGAN,
        'screen_resize' => self::TIER_RINGAN,
        'fullscreen_exit' => self::TIER_SEDANG,
        'copy_paste' => self::TIER_SEDANG,
        'devtools_open' => self::TIER_SEDANG,
        'tab_switch' => self::TIER_BERAT,
        'app_blur' => self::TIER_BERAT,
    ];

    protected $fillable = [
        'exam_schedule_id',
        'student_id',
        'exam_room_id',
        'exam_session_id',
        'session_token',
        'device_fingerprint',
        'ip_address',
        'user_agent',
        'started_at',
        'completed_at',
        'allocated_duration_minutes',
        'extra_time_minutes',
        'remedial_attempts',
        'attempt_number',
        'remedial_started_at',
        'remedial_ended_at',
        'question_order_seed',
        'violations_count',
        'violations_ringan',
        'violations_sedang',
        'violations_berat',
        'status',
        'proctor_note',
        'has_signature',
        'sync_uuid',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'remedial_started_at' => 'datetime',
        'remedial_ended_at' => 'datetime',
        'allocated_duration_minutes' => 'integer',
        'extra_time_minutes' => 'integer',
        'remedial_attempts' => 'integer',
        'attempt_number' => 'integer',
        'question_order_seed' => 'array',
        'violations_count' => 'integer',
        'violations_ringan' => 'integer',
        'violations_sedang' => 'integer',
        'violations_berat' => 'integer',
        'has_signature' => 'boolean',
    ];

    public static function tierForEvent(string $eventType): ?string
    {
        return self::VIOLATION_EVENTS[$eventType] ?? null;
    }

    public function violationsSummary(): array
    {
        return [
            'ringan' => (int) $this->violations_ringan,
            'sedang' => (int) $this->violations_sedang,
            'berat' => (int) $this->violations_berat,
            'total' => (int) $this->violations_count,
        ];
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function examRoom(): BelongsTo
    {
        return $this->belongsTo(ExamRoom::class);
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class, 'id', 'exam_attempt_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ExamActivityLog::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ExamAttemptSection::class)->orderBy('urutan')->orderBy('id');
    }

    public function activeSection(): ?ExamAttemptSection
    {
        return $this->sections()
            ->with('questionBank')
            ->where('status', 'in_progress')
            ->orderBy('urutan')
            ->first();
    }

    public function isMultiSection(): bool
    {
        return $this->sections()->count() > 1;
    }

    /**
     * ID butir kognitif saja (ujian utama reguler) — mengecualikan butir survei
     * agar ExamResult (nilai, KKM, katrol) tidak pernah tercampur jawaban survei.
     *
     * @return list<int>
     */
    public function idButirKognitif(): array
    {
        $all = $this->idButir();
        if ($all === []) {
            return [];
        }

        $surveyTypes = array_map(fn ($t) => $t->value, \App\Enums\QuestionType::surveyTypes());

        return Question::query()
            ->whereIn('id', $all)
            ->whereNotIn('question_type', $surveyTypes)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Butir yang menjadi tugas attempt ini.
     *
     * Seed urutan attempt adalah catatan resmi isi ujian saat mulai: penilai tidak boleh
     * memakai isi bank hari ini, karena butir bisa berhenti dikirim ke ujian
     * (tampilkan = 0) setelah ujian berjalan. Attempt tanpa seed dihitung dari butir bank
     * yang masih ditandai tampil — sama dengan yang akan di-seed MulaiUjianAction.
     *
     * @return list<int>
     */
    public function idButir(): array
    {
        $seed = collect($this->question_order_seed ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        if ($seed !== []) {
            return $seed;
        }

        $bank = $this->examSchedule?->questionBank;

        if (! $bank) {
            return [];
        }

        return Question::where('question_bank_id', $bank->id)
            ->where('tampilkan', true)
            ->orderBy('number')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Penyebut nilai attempt: selalu jumlah butir tugas, bukan jumlah isi bank.
     */
    public function jumlahButir(): int
    {
        return count($this->idButir());
    }

    /**
     * Apakah butir ini bagian dari ujian attempt? Semua jalur TULIS jawaban wajib
     * bertanya di sini; tanpa penjaga ini klien bisa mengirim jawaban untuk butir
     * mana pun di tabel dan barisnya ikut dijumlahkan saat agregasi nilai.
     */
    public function adakahButir(int $questionId): bool
    {
        return in_array($questionId, $this->idButir(), true);
    }

    /**
     * Saringan yang sama dengan jawabanDinilai() untuk koleksi yang sudah dimuat
     * lebih dulu (rekap per halaman, analisis butir) supaya tidak memicu satu
     * query per attempt.
     *
     * @param  Collection<int, ExamAnswer>  $jawaban
     * @return Collection<int, ExamAnswer>
     */
    public function saringButirTugas(Collection $jawaban): Collection
    {
        $butir = $this->idButir();

        return $jawaban->filter(fn (ExamAnswer $answer) => in_array((int) $answer->question_id, $butir, true))->values();
    }

    /**
     * Jawaban yang ikut dihitung nilai — hanya butir tugas attempt ini.
     *
     * Paritas `CbtModel::hitungNilai` (CI4): daftar butir adalah base of truth,
     * jadi baris yatim (migrasi lama atau POST yang lolos sebelum penjaga ada)
     * tidak pernah menyumbang skor maupun jumlah terjawab.
     *
     * @return Collection<int, ExamAnswer>
     */
    public function jawabanDinilai(): Collection
    {
        return $this->saringButirTugas($this->answers);
    }

    /**
     * Calculate remaining duration in seconds based on server time (FR-DL-02).
     */
    public function getRemainingSeconds(): int
    {
        if (! in_array($this->status, ['in_progress', 'blocked'], true) || ! $this->started_at) {
            return 0;
        }

        $totalMinutes = $this->allocated_duration_minutes + $this->extra_time_minutes;
        $deadline = $this->started_at->copy()->addMinutes($totalMinutes);

        // Cap deadline by the schedule end_time + extra_time_minutes (dispensasi pengawas)
        if ($this->examSchedule && $this->examSchedule->end_time) {
            $scheduleCap = $this->examSchedule->end_time->copy()->addMinutes((int) $this->extra_time_minutes);
            if ($deadline->gt($scheduleCap)) {
                $deadline = $scheduleCap;
            }
        }

        $remaining = Carbon::now()->diffInSeconds($deadline, false);

        return max(0, (int) $remaining);
    }

    public function isExpired(): bool
    {
        return $this->getRemainingSeconds() <= 0;
    }

    /**
     * Sesi remedial sedang terbuka (sudah dimulai, belum diselesaikan).
     */
    public function isRemedialOpen(): bool
    {
        return $this->status === 'completed'
            && $this->remedial_started_at !== null
            && $this->remedial_ended_at === null;
    }

    /**
     * Sisa waktu remedial dalam detik (FR-DL-02: waktu ditentukan server).
     * Basis waktu di-reset pada saat mulai remedial (paritas startRemedial CI4).
     */
    public function getRemedialRemainingSeconds(): int
    {
        if (! $this->isRemedialOpen()) {
            return 0;
        }

        $totalMinutes = $this->allocated_duration_minutes + $this->extra_time_minutes;
        $deadline = $this->remedial_started_at->copy()->addMinutes($totalMinutes);

        if ($this->examSchedule && $this->examSchedule->end_time) {
            if ($deadline->gt($this->examSchedule->end_time)) {
                $deadline = $this->examSchedule->end_time;
            }
        }

        // Toleransi 60 detik mengikuti paritas CI4 (durasi + extra + 60)
        $deadline->addSeconds(60);

        return max(0, (int) now()->diffInSeconds($deadline, false));
    }

    public function isRemedialExpired(): bool
    {
        return $this->isRemedialOpen() && $this->getRemedialRemainingSeconds() <= 0;
    }
}
