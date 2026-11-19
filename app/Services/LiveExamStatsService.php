<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Agregat ringan per jadwal untuk polling layar pemantau
 * (port CI4 Cbtstatus::getLiveStats).
 *
 * Angka per jadwal diambil dengan satu query GROUP BY, bukan satu query per baris,
 * karena endpoint ini di-poll tiap beberapa detik oleh seluruh pengawas yang membuka
 * halaman. Jumlah "belum" diturunkan dari master (ruang lingkup bank soal atau alokasi
 * ruang+sesi pengawas), bukan dari tabel attempts, karena attempt baru dibuat saat
 * siswa menekan mulai.
 */
class LiveExamStatsService
{
    /**
     * @return array{tanggal: string, disusun_pada: string, jadwal: array<int, array<string, mixed>>}
     */
    public function build(string $tanggal, ProctorScope $scope): array
    {
        $jadwalList = ExamSchedule::query()
            ->with('questionBank')
            ->whereDate('start_time', $tanggal)
            ->when(
                ! $scope->unrestricted,
                fn ($q) => $q->whereIn('id', $scope->scheduleIds() ?: [0])
            )
            ->orderBy('start_time')
            ->get();

        if ($jadwalList->isEmpty()) {
            return [
                'tanggal' => $tanggal,
                'disusun_pada' => now()->toIso8601String(),
                'jadwal' => [],
            ];
        }

        $agregat = $this->agregatAttempt($jadwalList->pluck('id')->all(), $scope);
        $terdaftar = $this->jumlahTerdaftar($jadwalList, $scope);
        $sekarang = now();

        $rows = $jadwalList->map(function (ExamSchedule $schedule) use ($agregat, $terdaftar, $sekarang) {
            $stat = $agregat[$schedule->id] ?? $this->emptyStat();
            $terdaftarUntukJadwal = $terdaftar[$schedule->id] ?? 0;

            $sedang = (int) $stat['sedang'];
            $selesai = (int) $stat['selesai'];
            $total = (int) $stat['total'];

            // Perkiraan sisa waktu terlama: sama seperti CI4, memakai start paling awal.
            $sisaTerlama = null;
            if ($sedang > 0 && $stat['mulai_tercepat'] instanceof Carbon) {
                $durasiDetik = ((int) $schedule->duration_minutes) * 60;
                $sisaTerlama = max(0, $durasiDetik - $sekarang->diffInSeconds($stat['mulai_tercepat'], true));
            }

            return [
                'schedule_id' => $schedule->id,
                'title' => $schedule->title,
                'mapel' => $schedule->questionBank?->subject?->name ?? $schedule->questionBank?->name,
                'duration_minutes' => (int) $schedule->duration_minutes,
                'jam_ke' => (int) ($schedule->jam_ke ?? 1),
                'start_time' => $schedule->start_time?->toIso8601String(),
                'end_time' => $schedule->end_time?->toIso8601String(),
                'status' => $schedule->status,
                // Token tidak boleh ikut ke payload polling.
                'require_token' => (bool) $schedule->require_token,
                'monitor_pelanggaran' => (bool) $schedule->monitor_pelanggaran,
                'terdaftar' => $terdaftarUntukJadwal,
                'total' => $total,
                'sedang' => $sedang,
                'selesai' => $selesai,
                'belum' => max(0, $terdaftarUntukJadwal - $total),
                'diblokir' => (int) $stat['diblokir'],
                'pct_selesai' => $terdaftarUntukJadwal > 0
                    ? (int) round(($selesai / $terdaftarUntukJadwal) * 100)
                    : 0,
                'expired' => $schedule->end_time !== null && $schedule->end_time->lt($sekarang),
                'sisa_waktu_terlama_detik' => $sisaTerlama,
                'selesai_terakhir' => $stat['selesai_terakhir'],
            ];
        })->values()->all();

        return [
            'tanggal' => $tanggal,
            'disusun_pada' => $sekarang->toIso8601String(),
            'jadwal' => $rows,
        ];
    }

    /**
     * @param  array<int, int>  $scheduleIds
     * @return array<int, array<string, mixed>>
     */
    private function agregatAttempt(array $scheduleIds, ProctorScope $scope): array
    {
        $rows = ExamAttempt::query()
            // Nama alias disamakan dengan kolom aslinya supaya cast datetime model tetap berlaku.
            ->selectRaw("exam_schedule_id,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS sedang,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) AS diblokir,
                MIN(CASE WHEN status = 'in_progress' THEN started_at END) AS started_at,
                MAX(completed_at) AS completed_at")
            ->tap(fn ($q) => $scope->constrainAttemptsAcrossSchedules($q, $scheduleIds))
            ->groupBy('exam_schedule_id')
            ->get();

        return $rows->keyBy('exam_schedule_id')->map(fn ($r) => [
            'total' => (int) $r->total,
            'sedang' => (int) $r->sedang,
            'selesai' => (int) $r->selesai,
            'diblokir' => (int) $r->diblokir,
            'mulai_tercepat' => $r->started_at,
            'selesai_terakhir' => $r->completed_at?->toIso8601String(),
        ])->all();
    }

    /**
     * Jumlah peserta yang seharusnya berada pada tiap jadwal hari itu.
     *
     * Admin/panitia: daftar kelas sasaran bank soal. Pengawas/guru: alokasi kursi pada
     * pasangan ruang+sesi yang ditugaskan kepadanya — sama dengan yang dilihatnya di monitor.
     *
     * @param  Collection<int, ExamSchedule>  $jadwalList
     * @return array<int, int>
     */
    private function jumlahTerdaftar(Collection $jadwalList, ProctorScope $scope): array
    {
        if (! $scope->unrestricted) {
            $alokasi = StudentExamAllocation::query()
                ->selectRaw('exam_room_id, exam_session_id, COUNT(*) AS jumlah')
                ->groupBy('exam_room_id', 'exam_session_id')
                ->get()
                ->keyBy(fn ($r) => "{$r->exam_room_id}-{$r->exam_session_id}")
                ->map(fn ($r) => (int) $r->jumlah);

            return $jadwalList->mapWithKeys(function (ExamSchedule $schedule) use ($alokasi, $scope) {
                $jumlah = collect($scope->pairsForSchedule($schedule->id))
                    ->sum(fn ($p) => $alokasi["{$p['room']}-{$p['session']}"] ?? 0);

                return [$schedule->id => $jumlah];
            })->all();
        }

        $kelasPerJadwal = $jadwalList->mapWithKeys(fn (ExamSchedule $s) => [
            $s->id => array_values(array_filter((array) ($s->questionBank?->classrooms_scope ?? []))),
        ]);

        $semuaKelas = collect($kelasPerJadwal)->flatten()->unique()->values()->all();

        $perKelas = $semuaKelas === []
            ? collect()
            : Student::query()
                ->selectRaw('classroom_id, COUNT(*) AS jumlah')
                ->whereIn('classroom_id', $semuaKelas)
                ->groupBy('classroom_id')
                ->pluck('jumlah', 'classroom_id');

        return $kelasPerJadwal->mapWithKeys(fn (array $kelas, int $scheduleId) => [
            $scheduleId => (int) collect($kelas)->sum(fn ($id) => (int) ($perKelas[$id] ?? 0)),
        ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyStat(): array
    {
        return [
            'total' => 0,
            'sedang' => 0,
            'selesai' => 0,
            'diblokir' => 0,
            'mulai_tercepat' => null,
            'selesai_terakhir' => null,
        ];
    }
}
