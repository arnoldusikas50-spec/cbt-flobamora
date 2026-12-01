<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamProctorAllocation;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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
     * Ringkasan zona pengawasan untuk banyak jadwal sekaligus.
     *
     * Versi per-jadwal (constrainStudents/constrainAttempts) menelan tiga kueri
     * per jadwal — ±18 kueri untuk enam jadwal. Di sini ketiganya diagregasi
     * menjadi tiga kueri total: pasangan (jadwal, ruang, sesi) dibangun sekali
     * sebagai derived table UNION dari memori, lalu di-join ke alokasi siswa
     * dan attempt.
     *
     * Semantik tiap angka identik dengan versi per-jadwal:
     *   - terdaftar : siswa dengan alokasi di pasangan ruang+sesi jadwal itu
     *                (EXISTS → COUNT DISTINCT student_id);
     *   - berjalan  : baris exam_attempts in_progress pada triple yang sama
     *                (bukan distinct siswa — attempt bisa lebih dari satu);
     *   - belum     : siswa terdaftar tanpa SATUPUN attempt pada jadwal itu,
     *                di ruang/sesi mana pun (mirror whereDoesntHave('attempts')).
     *
     * Hanya bermakna untuk scope terbatas; scope unrestricted tidak punya
     * pasangan untuk diagregasi dan tidak merender zona ini.
     *
     * @param  array<int, int>  $scheduleIds
     * @return array<int, array{terdaftar: int, berjalan: int, belum: int}>
     */
    public function zoneSummary(array $scheduleIds): array
    {
        $wanted = array_fill_keys(array_map('intval', $scheduleIds), true);

        $hasil = [];
        foreach ($scheduleIds as $id) {
            $hasil[(int) $id] = ['terdaftar' => 0, 'berjalan' => 0, 'belum' => 0];
        }

        $triples = array_values(array_filter(
            $this->pairs,
            fn ($p) => isset($wanted[$p['schedule']])
        ));

        if ($this->unrestricted || $triples === [] || $hasil === []) {
            return $hasil;
        }

        // Derived table (schedule_id, room_id, session_id) — satu baris per
        // pasangan penugasan, dibangun dari memori tanpa kueri tambahan.
        $union = null;
        foreach ($triples as $t) {
            $select = DB::query()->selectRaw(
                '? AS schedule_id, ? AS room_id, ? AS session_id',
                [$t['schedule'], $t['room'], $t['session']]
            );
            $union = $union === null ? $select : $union->unionAll($select);
        }

        // students memakai SoftDeletes — join eksplisit menggantikan global
        // scope Eloquent yang tidak ikut pada query builder mentah.
        $alokasiSiswa = function ($j) {
            $j->on('a.exam_room_id', '=', 't.room_id')
                ->on('a.exam_session_id', '=', 't.session_id');
        };
        $siswaAktif = function ($j) {
            $j->on('s.id', '=', 'a.student_id')->whereNull('s.deleted_at');
        };

        $terdaftar = DB::query()->fromSub($union, 't')
            ->join('student_exam_allocations as a', $alokasiSiswa)
            ->join('students as s', $siswaAktif)
            ->groupBy('t.schedule_id')
            ->selectRaw('t.schedule_id AS schedule_id, COUNT(DISTINCT a.student_id) AS c')
            ->pluck('c', 'schedule_id');

        $belum = DB::query()->fromSub($union, 't')
            ->join('student_exam_allocations as a', $alokasiSiswa)
            ->join('students as s', $siswaAktif)
            ->leftJoin('exam_attempts as ea', function ($j) {
                $j->on('ea.exam_schedule_id', '=', 't.schedule_id')
                    ->on('ea.student_id', '=', 'a.student_id');
            })
            ->whereNull('ea.id')
            ->groupBy('t.schedule_id')
            ->selectRaw('t.schedule_id AS schedule_id, COUNT(DISTINCT a.student_id) AS c')
            ->pluck('c', 'schedule_id');

        // Attempt membawa exam_schedule_id sendiri, jadi constrainAttempts-
        // AcrossSchedules + groupBy sudah cukup — tanpa derived table.
        $berjalan = $this->constrainAttemptsAcrossSchedules(
            ExamAttempt::query()
                ->whereIn('exam_schedule_id', $scheduleIds)
                ->where('status', 'in_progress'),
            $scheduleIds
        )->selectRaw('exam_schedule_id, COUNT(*) AS c')
            ->groupBy('exam_schedule_id')
            ->pluck('c', 'exam_schedule_id');

        foreach ($hasil as $id => &$row) {
            $row['terdaftar'] = (int) ($terdaftar[$id] ?? 0);
            $row['berjalan'] = (int) ($berjalan[$id] ?? 0);
            $row['belum'] = (int) ($belum[$id] ?? 0);
        }
        unset($row);

        return $hasil;
    }

    /**
     * Ringkasan live per pasangan ruang+sesi untuk banyak jadwal sekaligus.
     *
     * Versi per-RUANG dari zoneSummary(): angka yang sama (terdaftar/berjalan/
     * belum) tetapi diagregasi per triple (jadwal, ruang, sesi), sehingga panel
     * "Konsol Ruang" bisa menampilkan satu baris per ruang tanpa kueri per baris.
     *
     * @param  array<int, int>  $scheduleIds
     * @return array<string, array{terdaftar: int, berjalan: int, belum: int}>
     *         keyed "{schedule_id}-{room_id}-{session_id}"
     */
    public function roomSummary(array $scheduleIds): array
    {
        $wanted = array_fill_keys(array_map('intval', $scheduleIds), true);

        $hasil = [];
        foreach ($scheduleIds as $id) {
            $hasil[(int) $id] = [];
        }

        $triples = array_values(array_filter(
            $this->pairs,
            fn ($p) => isset($wanted[$p['schedule']])
        ));

        if ($this->unrestricted || $triples === []) {
            return [];
        }

        $union = null;
        foreach ($triples as $t) {
            $select = DB::query()->selectRaw(
                '? AS schedule_id, ? AS room_id, ? AS session_id',
                [$t['schedule'], $t['room'], $t['session']]
            );
            $union = $union === null ? $select : $union->unionAll($select);
        }

        $joinSesi = function ($j) {
            $j->on('a.exam_room_id', '=', 't.room_id')
                ->on('a.exam_session_id', '=', 't.session_id');
        };
        $joinSiswa = function ($j) {
            $j->on('s.id', '=', 'a.student_id')->whereNull('s.deleted_at');
        };

        $terdaftar = DB::query()->fromSub($union, 't')
            ->join('student_exam_allocations as a', $joinSesi)
            ->join('students as s', $joinSiswa)
            ->groupBy('t.schedule_id', 't.room_id', 't.session_id')
            ->selectRaw('t.schedule_id, t.room_id, t.session_id, COUNT(DISTINCT a.student_id) AS c')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->schedule_id}-{$r->room_id}-{$r->session_id}" => (int) $r->c]);

        $belum = DB::query()->fromSub($union, 't')
            ->join('student_exam_allocations as a', $joinSesi)
            ->join('students as s', $joinSiswa)
            ->leftJoin('exam_attempts as ea', function ($j) {
                $j->on('ea.exam_schedule_id', '=', 't.schedule_id')
                    ->on('ea.student_id', '=', 'a.student_id');
            })
            ->whereNull('ea.id')
            ->groupBy('t.schedule_id', 't.room_id', 't.session_id')
            ->selectRaw('t.schedule_id, t.room_id, t.session_id, COUNT(DISTINCT a.student_id) AS c')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->schedule_id}-{$r->room_id}-{$r->session_id}" => (int) $r->c]);

        $berjalan = $this->constrainAttemptsAcrossSchedules(
            ExamAttempt::query()
                ->whereIn('exam_schedule_id', $scheduleIds)
                ->where('status', 'in_progress')
                ->whereNotNull('exam_room_id')
                ->whereNotNull('exam_session_id'),
            $scheduleIds
        )->selectRaw('exam_schedule_id, exam_room_id, exam_session_id, COUNT(*) AS c')
            ->groupBy('exam_schedule_id', 'exam_room_id', 'exam_session_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->exam_schedule_id}-{$r->exam_room_id}-{$r->exam_session_id}" => (int) $r->c]);

        foreach ($triples as $t) {
            $kunci = "{$t['schedule']}-{$t['room']}-{$t['session']}";
            $hasil[$t['schedule']][] = [
                'room' => $t['room'],
                'session' => $t['session'],
                'terdaftar' => $terdaftar[$kunci] ?? 0,
                'berjalan' => $berjalan[$kunci] ?? 0,
                'belum' => $belum[$kunci] ?? 0,
            ];
        }

        return $hasil;
    }

    /**
     * Attempt yang perlu perhatian pengawas: pelanggaran tercatat atau diblokir.
     *
     * @param  array<int, int>  $scheduleIds
     * @return \Illuminate\Support\Collection<int, ExamAttempt>
     */
    public function attentionAttempts(array $scheduleIds, int $limit = 5)
    {
        if ($scheduleIds === [] || (! $this->unrestricted && $this->triplesFor($scheduleIds) === [])) {
            return collect();
        }

        return $this->constrainAttemptsAcrossSchedules(
            ExamAttempt::query()
                ->with(['student:id,name', 'examSchedule:id,title', 'examRoom:id,name', 'examSession:id,name,start_time,end_time'])
                ->whereIn('exam_schedule_id', $scheduleIds)
                ->where(fn ($q) => $q->where('violations_count', '>', 0)->orWhere('status', 'blocked')),
            $scheduleIds
        )->orderByDesc('violations_count')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<int, int>  $scheduleIds
     * @return array<int, array{schedule: int, room: int, session: int}>
     */
    private function triplesFor(array $scheduleIds): array
    {
        $wanted = array_fill_keys(array_map('intval', $scheduleIds), true);

        return array_values(array_filter(
            $this->pairs,
            fn ($p) => isset($wanted[$p['schedule']])
        ));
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
