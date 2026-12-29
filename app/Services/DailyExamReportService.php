<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamOfficialReport;
use App\Models\ExamSchedule;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan harian pelaksanaan ujian — port CI4 Laporan::buildLaporanHarian (L1573-2175).
 *
 * Satuan laporan adalah satu kombinasi mapel (jadwal) x ruang x sesi pada satu tanggal.
 * Angka kehadiran diambil dari Berita Acara yang diisipeserta ruang; kolom `started`
 * ditambahkan dari attempt nyata sebagai pengecekan silang (padanan jml_daftar_absen CI4).
 */
class DailyExamReportService
{
    public function build(string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();

        $schedules = ExamSchedule::with(['questionBank.subject', 'examType'])
            ->whereDate('start_time', $day)
            ->whereIn('status', ['active', 'completed'])
            ->orderBy('jam_ke')
            ->orderBy('title')
            ->get();

        $reports = ExamOfficialReport::query()
            ->with(['examRoom', 'examSession'])
            ->where('document_type', ExamOfficialReport::TYPE_BERITA_ACARA)
            ->whereDate('exam_date', $day)
            ->get();

        $attemptCounts = $schedules->isEmpty()
            ? collect()
            : ExamAttempt::query()
                ->selectRaw('exam_schedule_id, exam_room_id, exam_session_id, COUNT(*) as total')
                ->whereIn('exam_schedule_id', $schedules->pluck('id'))
                // Hanya attempt yang benar-benar berjalan/selesai — attempt
                // not_started/reset dibuat tetapi tidak pernah login peserta.
                ->whereIn('status', ['in_progress', 'blocked', 'completed'])
                ->whereNotNull('started_at')
                ->groupBy('exam_schedule_id', 'exam_room_id', 'exam_session_id')
                ->get()
                ->mapWithKeys(fn ($row) => [
                    "{$row->exam_schedule_id}-{$row->exam_room_id}-{$row->exam_session_id}" => (int) $row->total,
                ]);

        // Satu query alokasi untuk seluruh laporan: roomSessionPairs dan roster
        // sebelumnya masing-masing menembak query per jadwal / per pasangan
        // ruang-sesi (N+1). Pasangan dan roster kini diturunkan di memori dengan
        // semantik yang sama persis (cakupan kelas bank soal tetap berlaku).
        $allocations = StudentExamAllocation::with(['student.classroom', 'examRoom', 'examSession'])->get();

        $units = collect();

        foreach ($schedules as $schedule) {
            $scope = $this->scopeClassroomIds($schedule);

            foreach ($this->pairsFromAllocations($allocations, $scope) as $pair) {
                $roster = $this->rosterFromAllocations($allocations, $pair, $scope);
                $report = $reports->first(
                    fn (ExamOfficialReport $r) => $r->exam_schedule_id === $schedule->id
                        && $r->exam_room_id === $pair['room']
                        && $r->exam_session_id === $pair['session']
                );
                $started = $attemptCounts->get("{$schedule->id}-{$pair['room']}-{$pair['session']}", 0);

                $units->push($this->unit($schedule, $pair, $roster, $report, $started));
            }
        }

        return [
            'tanggal' => $day->toDateString(),
            'tanggal_indonesia' => format_hari_tanggal_id($day),
            'jadwal' => $schedules,
            'unit' => $units->values()->all(),
            'per_mapel' => $this->perSubject($units),
            'total' => $this->totals($units),
            'rentang_waktu' => $this->timeRange($units, $schedules),
            'absen_rinci' => $this->absenceDetail($units),
            'pengawas' => $this->supervisors($units),
            'kendala' => $this->obstacles($units),
            'berita_acara_luar_jadwal' => $this->orphanReports($reports, $units),
            'lampiran_foto' => $this->photos($reports),
            'catatan' => $this->notes($units),
        ];
    }

    /**
     * Pasangan ruang+sesi yang benar-benar terpakai pada jadwal ini (dari alokasi siswa).
     *
     * @return array<int, array{room: int, session: int, room_name: string, session_name: string}>
     */
    public function roomSessionPairs(ExamSchedule $schedule): array
    {
        $classroomIds = $this->scopeClassroomIds($schedule);

        $rows = StudentExamAllocation::query()
            ->with(['examRoom:id,name,code', 'examSession:id,name,code'])
            ->when(
                $classroomIds !== [],
                fn ($q) => $q->whereIn(
                    'student_id',
                    Student::whereIn('classroom_id', $classroomIds)->select('id')
                )
            )
            ->get()
            ->filter(fn (StudentExamAllocation $a) => $a->examRoom && $a->examSession);

        return $rows
            ->map(fn (StudentExamAllocation $a) => [
                'room' => (int) $a->exam_room_id,
                'session' => (int) $a->exam_session_id,
                'room_name' => $a->examRoom->name,
                'room_code' => $a->examRoom->code,
                'session_name' => $a->examSession->name,
                'session_code' => $a->examSession->code,
            ])
            ->unique(fn ($p) => "{$p['room']}-{$p['session']}")
            ->sortBy(fn (array $p) => [$p['room_name'], $p['session_name']])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Student>
     */
    public function roster(ExamSchedule $schedule, int $roomId, int $sessionId): Collection
    {
        $classroomIds = $this->scopeClassroomIds($schedule);

        return Student::query()
            ->with('classroom')
            ->whereIn(
                'id',
                StudentExamAllocation::where('exam_room_id', $roomId)
                    ->where('exam_session_id', $sessionId)
                    ->pluck('student_id')
            )
            ->when($classroomIds !== [], fn ($q) => $q->whereIn('classroom_id', $classroomIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    private function scopeClassroomIds(ExamSchedule $schedule): array
    {
        return array_values(array_filter((array) ($schedule->questionBank?->classrooms_scope ?? [])));
    }

    /**
     * Padanan roomSessionPairs() di atas koleksi alokasi yang sudah dimuat —
     * dipakai build() agar tidak memindai tabel alokasi per jadwal.
     *
     * @param  Collection<int, StudentExamAllocation>  $allocations
     * @param  array<int, int>  $scope
     * @return array<int, array{room: int, session: int, room_name: string, session_name: string, room_code: ?string, session_code: ?string}>
     */
    private function pairsFromAllocations(Collection $allocations, array $scope): array
    {
        return $allocations
            ->filter(fn (StudentExamAllocation $a) => $a->examRoom && $a->examSession)
            ->when($scope !== [], fn ($c) => $c->filter(
                fn (StudentExamAllocation $a) => $a->student !== null
                    && in_array($a->student->classroom_id, $scope, true)
            ))
            ->map(fn (StudentExamAllocation $a) => [
                'room' => (int) $a->exam_room_id,
                'session' => (int) $a->exam_session_id,
                'room_name' => $a->examRoom->name,
                'room_code' => $a->examRoom->code,
                'session_name' => $a->examSession->name,
                'session_code' => $a->examSession->code,
            ])
            ->unique(fn ($p) => "{$p['room']}-{$p['session']}")
            ->sortBy(fn (array $p) => [$p['room_name'], $p['session_name']])
            ->values()
            ->all();
    }

    /**
     * Padanan roster() di atas koleksi alokasi yang sudah dimuat.
     *
     * @param  Collection<int, StudentExamAllocation>  $allocations
     * @param  array{room: int, session: int}  $pair
     * @param  array<int, int>  $scope
     * @return Collection<int, Student>
     */
    private function rosterFromAllocations(Collection $allocations, array $pair, array $scope): Collection
    {
        return $allocations
            ->filter(fn (StudentExamAllocation $a) => (int) $a->exam_room_id === $pair['room']
                && (int) $a->exam_session_id === $pair['session'])
            ->pluck('student')
            ->filter()
            ->when($scope !== [], fn ($c) => $c->filter(
                fn (Student $s) => in_array($s->classroom_id, $scope, true)
            ))
            ->unique('id')
            ->sortBy(fn (Student $s) => mb_strtolower($s->name))
            ->values();
    }

    /**
     * @param  array{room: int, session: int, room_name: string, session_name: string}  $pair
     * @param  Collection<int, Student>  $roster
     */
    private function unit(ExamSchedule $schedule, array $pair, Collection $roster, ?ExamOfficialReport $report, int $started = 0): array
    {
        $content = $report?->content ?? [];
        $absences = $content['absences'] ?? [];

        $expected = $report ? (int) ($content['expected'] ?? $report->expected_count) : $roster->count();
        $present = $report ? (int) ($content['present'] ?? $report->present_count) : 0;
        $absent = $report ? (int) ($content['absent'] ?? $report->absent_count) : 0;

        return [
            'schedule_id' => $schedule->id,
            'schedule_title' => $schedule->title,
            'subject' => $schedule->questionBank?->subject?->name ?? '-',
            'exam_type' => $schedule->examType?->name,
            'room_id' => $pair['room'],
            'room_name' => $pair['room_name'],
            'session_id' => $pair['session'],
            'session_name' => $pair['session_name'],
            'roster_count' => $roster->count(),
            'kelas' => $roster->pluck('classroom.name')->filter()->unique()->sort()->values()->all(),
            'expected' => $expected,
            'present' => $present,
            'absent' => $absent,
            'started' => $started,
            // Sesi tanpa Berita Acara tidak punya angka hadir/absen untuk diselisihkan;
            // tanpa penjagaan ini nilainya -expected dan terbaca sebagai selisih semu.
            'selisih' => $report ? ($present + $absent) - $expected : 0,
            'selisih_sistem' => $roster->count() - $expected,
            'alasan_summary' => collect($absences)->groupBy('reason')->map->count()->all(),
            'absences' => $absences,
            'ada_berita_acara' => $report !== null,
            'report_id' => $report?->id,
            'status_report' => $report?->status,
            'jam_mulai' => $content['start_time'] ?? null,
            'jam_selesai' => $content['end_time'] ?? null,
            'obstacles' => $content['obstacles'] ?? null,
            'solutions' => $content['solutions'] ?? null,
            'supervisors' => $content['supervisors'] ?? [],
            'proctor_name' => $content['proctor_name'] ?? $report?->proctor_name,
            'lengkap' => $report !== null && $expected > 0 && ($present + $absent) === $expected,
        ];
    }

    private function perSubject(Collection $units): array
    {
        // Jadwal tanpa mapel tidak digabung ke satu baris "-": labelnya jatuh ke
        // judul jadwal supaya angka per-mapel tidak menyesatkan.
        return $units
            ->map(fn (array $u) => $u + [
                'mapel' => ($u['subject'] ?? '-') === '-' ? $u['schedule_title'] : $u['subject'],
            ])
            ->groupBy('mapel')
            ->map(fn (Collection $group) => [
                'subject' => $group->first()['mapel'],
                'peserta' => (int) $group->sum('roster_count'),
                'seharusnya' => (int) $group->sum('expected'),
                'hadir' => (int) $group->sum('present'),
                'tidak_hadir' => (int) $group->sum('absent'),
                'jml_sesi' => $group->count(),
                'jml_terisi' => $group->where('ada_berita_acara', true)->count(),
            ])
            ->sortBy('subject')
            ->values()
            ->all();
    }

    private function totals(Collection $units): array
    {
        $should = (int) $units->sum('expected');
        $hadir = (int) $units->sum('present');
        $absent = (int) $units->sum('absent');

        return [
            'total_sistem' => (int) $units->sum('roster_count'),
            'total_seharusnya' => $should,
            'total_hadir' => $hadir,
            'total_tidak_hadir' => $absent,
            'total_mulai' => (int) $units->sum('started'),
            'sesi_terisi' => $units->where('ada_berita_acara', true)->count(),
            'sesi_kosong' => $units->where('ada_berita_acara', false)->count(),
            'persentase_hadir' => $should > 0 ? round($hadir / $should * 100, 1) : null,
            'selisih' => ($hadir + $absent) - $should,
        ];
    }

    private function timeRange(Collection $units, Collection $schedules): array
    {
        $mulai = $units->pluck('jam_mulai')->filter()->sort()->first()
            ?? $schedules->pluck('start_time')->filter()->map->format('H:i')->sort()->first();
        $selesai = $units->pluck('jam_selesai')->filter()->sort()->reverse()->first()
            ?? $schedules->pluck('end_time')->filter()->map->format('H:i')->sort()->reverse()->first();

        return [
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'ruang' => $units->pluck('room_name')->unique()->sort()->values()->all(),
            'sesi' => $units->pluck('session_name')->unique()->sort()->values()->all(),
            'jenis_ujian' => $units->pluck('exam_type')->filter()->unique()->values()->all(),
        ];
    }

    /**
     * Daftar siswa tidak hadir, deduplikat per peserta (CI4 L1872-1938).
     */
    private function absenceDetail(Collection $units): array
    {
        return $units
            ->flatMap(function (array $unit) {
                $rows = collect($unit['absences'] ?? [])->groupBy('student_id')->map->first();

                return $rows->map(fn (array $row) => array_merge($row, [
                    'room_name' => $unit['room_name'],
                    'session_name' => $unit['session_name'],
                    'subject' => $unit['subject'],
                ]))->values();
            })
            ->sortBy(fn (array $row) => [$row['class_name'] ?? '', $row['name'] ?? ''])
            ->values()
            ->all();
    }

    private function supervisors(Collection $units): array
    {
        return $units
            ->flatMap(function (array $unit) {
                $rows = collect($unit['supervisors'] ?? []);

                if ($rows->isEmpty() && filled($unit['proctor_name'])) {
                    $rows = collect([['name' => $unit['proctor_name'], 'nip' => null]]);
                }

                return $rows->map(fn ($s) => [
                    'name' => $s['name'] ?? $unit['proctor_name'],
                    'nip' => $s['nip'] ?? null,
                    'room_name' => $unit['room_name'],
                    'session_name' => $unit['session_name'],
                    'subject' => $unit['subject'],
                ]);
            })
            ->unique(fn (array $s) => ($s['name'] ?? '-').'|'.($s['room_name'] ?? '-').'|'.($s['session_name'] ?? '-'))
            ->sortBy(fn (array $s) => [$s['room_name'] ?? '', $s['name'] ?? ''])
            ->values()
            ->all();
    }

    private function obstacles(Collection $units): array
    {
        return $units
            ->filter(fn (array $u) => filled($u['obstacles'] ?? null))
            ->map(fn (array $u) => [
                'room_name' => $u['room_name'],
                'session_name' => $u['session_name'],
                'subject' => $u['subject'],
                'obstacles' => $u['obstacles'],
                'solutions' => $u['solutions'] ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * Berita Acara yang tidak cocok dengan satuan jadwal mana pun hari itu.
     */
    private function orphanReports(Collection $reports, Collection $units): array
    {
        $keyed = $units->mapWithKeys(fn (array $u) => [
            "{$u['schedule_id']}-{$u['room_id']}-{$u['session_id']}" => true,
        ]);

        return $reports
            ->reject(fn (ExamOfficialReport $r) => $keyed->has(
                "{$r->exam_schedule_id}-{$r->exam_room_id}-{$r->exam_session_id}"
            ))
            ->map(fn (ExamOfficialReport $r) => [
                'report_id' => $r->id,
                'title' => $r->title,
                'room_name' => $r->examRoom?->name,
                'session_name' => $r->examSession?->name,
                'expected' => $r->expected_count,
                'present' => $r->present_count,
            ])
            ->values()
            ->all();
    }

    private function photos(Collection $reports, int $limit = 12): array
    {
        return $reports
            ->flatMap(fn (ExamOfficialReport $r) => $r->photos())
            ->take($limit)
            ->all();
    }

    private function notes(Collection $units): string
    {
        $kosong = $units->where('ada_berita_acara', false)->count();
        $selisih = $units->filter(fn (array $u) => $u['selisih'] !== 0)->count();
        $tidakLengkap = $units->filter(fn (array $u) => $u['ada_berita_acara'] && ! $u['lengkap'])->count();

        // Cross-check klaim Berita Acara (present) terhadap jejak login nyata
        // (started): hadir tanpa attempt = klaim tanpa bukti; attempt tanpa
        // status hadir = siswa masuk tetapi tidak tercatat di BA.
        $klaimLebih = $units->filter(
            fn (array $u) => $u['ada_berita_acara'] && $u['started'] > 0 && $u['present'] > $u['started']
        )->count();
        $loginTakTercatat = $units->filter(
            fn (array $u) => $u['ada_berita_acara'] && $u['started'] > $u['present']
        )->count();

        $catatan = [];

        if ($kosong > 0) {
            $catatan[] = "{$kosong} sesi belum memiliki Berita Acara.";
        }

        if ($tidakLengkap > 0) {
            $catatan[] = "{$tidakLengkap} Berita Acara belum merinci siswa tidak hadir.";
        }

        if ($selisih > 0) {
            $catatan[] = "{$selisih} sesi memiliki selisih jumlah hadir+tidak hadir dengan jumlah seharusnya.";
        }

        if ($klaimLebih > 0) {
            $catatan[] = "{$klaimLebih} sesi mencatat hadir lebih banyak daripada siswa yang benar-benar memulai ujian.";
        }

        if ($loginTakTercatat > 0) {
            $catatan[] = "{$loginTakTercatat} sesi memiliki siswa yang memulai ujian tetapi tidak tercatat hadir pada Berita Acara.";
        }

        return $catatan === [] ? 'Pelaksanaan tercatat lengkap untuk seluruh sesi pada tanggal ini.' : implode(' ', $catatan);
    }
}
