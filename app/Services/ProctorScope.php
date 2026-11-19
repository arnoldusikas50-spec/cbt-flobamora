<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamProctorAllocation;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Batas pandang monitor ujian (port scoping pengawas CI4 Cbtstatus::index).
 *
 * CI4 membatasi ruang/sesi pengawas di sisi view saja, sehingga datanya tetap
 * terkirim utuh ke browser. Di sini pembatasan ditegakkan pada query, sejalan
 * dengan aturan proyek: kemampuan akses ditegakkan di server, bukan di UI.
 */
class ProctorScope
{
    /**
     * @param  array<int, array{room: int, session: int}>  $pairs
     */
    public function __construct(public readonly bool $unrestricted, public readonly array $pairs = []) {}

    public static function resolve(?User $user): self
    {
        if (! $user) {
            return new self(false);
        }

        // Admin & panitia memegang kepanitiaan penuh: tidak dibatasi (CI4 is_admin).
        if ($user->hasRole(['admin', 'panitia'])) {
            return new self(true);
        }

        $teacherId = Teacher::where('user_id', $user->id)->value('id');

        if (! $teacherId) {
            return new self(false);
        }

        $pairs = ExamProctorAllocation::where('teacher_id', $teacherId)
            ->get(['exam_schedule_id', 'exam_room_id', 'exam_session_id'])
            ->map(fn (ExamProctorAllocation $a) => [
                'schedule' => (int) $a->exam_schedule_id,
                'room' => (int) $a->exam_room_id,
                'session' => (int) $a->exam_session_id,
            ])
            ->unique(fn ($p) => "{$p['schedule']}-{$p['room']}-{$p['session']}")
            ->values()
            ->all();

        return new self(false, $pairs);
    }

    public function scheduleIds(): array
    {
        return array_values(array_unique(array_column($this->pairs, 'schedule')));
    }

    public function roomIds(): array
    {
        return array_values(array_unique(array_column($this->pairs, 'room')));
    }

    public function sessionIds(): array
    {
        return array_values(array_unique(array_column($this->pairs, 'session')));
    }

    public function allowsSchedule(int $scheduleId): bool
    {
        return $this->unrestricted || in_array($scheduleId, $this->scheduleIds(), true);
    }

    public function allowsAttempt(int $scheduleId, ?int $roomId, ?int $sessionId): bool
    {
        if ($this->unrestricted) {
            return true;
        }

        foreach ($this->pairs as $pair) {
            if ($pair['schedule'] === $scheduleId
                && $pair['room'] === $roomId
                && $pair['session'] === $sessionId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pasangan ruang+sesi yang diizinkan untuk satu jadwal.
     *
     * @return array<int, array{room: int, session: int}>
     */
    public function pairsForSchedule(int $scheduleId): array
    {
        return array_values(array_filter(
            $this->pairs,
            fn ($p) => $p['schedule'] === $scheduleId
        ));
    }

    /**
     * Batasi query exam_attempts lintas beberapa jadwal sekaligus (laporan langsung),
     * tetap per pasangan jadwal+ruang+sesi agar kombinasi silang tidak membuka ruang lain.
     *
     * @param  Builder<ExamAttempt>  $query
     * @param  array<int, int>  $scheduleIds
     */
    public function constrainAttemptsAcrossSchedules(Builder $query, array $scheduleIds): Builder
    {
        if ($this->unrestricted) {
            return $query->whereIn('exam_schedule_id', $scheduleIds);
        }

        $triples = array_values(array_filter(
            $this->pairs,
            fn ($p) => in_array($p['schedule'], $scheduleIds, true)
        ));

        if ($triples === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($triples) {
            foreach ($triples as $i => $t) {
                $method = $i === 0 ? 'where' : 'orWhere';
                $q->{$method}(fn ($w) => $w->where('exam_schedule_id', $t['schedule'])
                    ->where('exam_room_id', $t['room'])
                    ->where('exam_session_id', $t['session']));
            }
        });
    }

    /**
     * Batasi query exam_attempts. Kosong untuk pengguna terbatas tanpa penugasan.
     *
     * @param  Builder<ExamAttempt>  $query
     */
    public function constrainAttempts(Builder $query, int $scheduleId): Builder
    {
        if ($this->unrestricted) {
            return $query;
        }

        $pairs = $this->pairsForSchedule($scheduleId);

        return $query->where($this->pairClause($pairs, 'exam_room_id', 'exam_session_id'));
    }

    /**
     * Batasi roster siswa lewat alokasi ruang/sesi siswa.
     *
     * @param  Builder<Student>  $query
     */
    public function constrainStudents(Builder $query, int $scheduleId): Builder
    {
        if ($this->unrestricted) {
            return $query;
        }

        $pairs = $this->pairsForSchedule($scheduleId);

        return $query->whereHas(
            'studentExamAllocations',
            fn ($a) => $a->where($this->pairClause($pairs, 'exam_room_id', 'exam_session_id'))
        );
    }

    /**
     * WHERE (room = ? AND session = ?) OR (...) — bukan whereIn x whereIn, karena
     * kombinasi silang ruang-sesi akan membuka ruang yang tidak ditugaskan.
     *
     * @param  array<int, array{room: int, session: int}>  $pairs
     */
    private function pairClause(array $pairs, string $roomColumn, string $sessionColumn): \Closure
    {
        if ($pairs === []) {
            // Tidak ada penugasan: pastikan hasil kosong, bukan tidak terfilter.
            return fn ($q) => $q->whereRaw('1 = 0');
        }

        return function ($q) use ($pairs, $roomColumn, $sessionColumn) {
            foreach ($pairs as $i => $pair) {
                $method = $i === 0 ? 'where' : 'orWhere';
                $q->{$method}(fn ($w) => $w->where($roomColumn, $pair['room'])->where($sessionColumn, $pair['session']));
            }
        };
    }
}
