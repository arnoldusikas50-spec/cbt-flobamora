<?php

namespace App\Services;

use App\Models\ExamResult;
use App\Models\User;
use App\Support\StaffRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Rekap nilai per mata pelajaran × kelas.
 *
 * Satu sumber untuk tabel rekap di /cbt/admin/nilai dan unduhan Excel-nya,
 * dengan lingkup yang sama seperti Beranda:
 *   - admin/panitia : seluruh sekolah;
 *   - guru          : hanya jadwal dengan bank soal miliknya;
 *   - pengawas      : hanya jadwal pada penugasan pengawasannya.
 */
class RekapNilaiService
{
    /**
     * @param  array{q?: string, mapel?: int|string|null, kelas?: int|string|null, schedule_id?: int|string|null}  $filter
     */
    public function kueri(?User $user, array $filter = []): Builder
    {
        $peran = StaffRole::of($user);

        $query = ExamResult::query()
            ->join('exam_schedules as es', 'es.id', '=', 'exam_results.exam_schedule_id')
            ->join('question_banks as qb', 'qb.id', '=', 'es.question_bank_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'qb.subject_id')
            ->join('students as st', 'st.id', '=', 'exam_results.student_id')
            ->leftJoin('classrooms as cl', 'cl.id', '=', 'st.classroom_id')
            ->whereNull('st.deleted_at')
            ->whereNull('es.deleted_at')
            ->selectRaw("COALESCE(sub.name, qb.name) AS mapel, COALESCE(cl.name, '—') AS kelas,
                COUNT(DISTINCT es.id) AS jadwal,
                COUNT(DISTINCT exam_results.student_id) AS peserta,
                COUNT(*) AS hasil,
                AVG(exam_results.final_score) AS rata,
                MAX(exam_results.final_score) AS tertinggi,
                MIN(exam_results.final_score) AS terendah,
                SUM(CASE WHEN exam_results.is_passed THEN 1 ELSE 0 END) AS tuntas,
                SUM(CASE WHEN exam_results.is_passed THEN 0 ELSE 1 END) AS belum")
            ->groupBy('mapel', 'kelas');

        if ($peran === 'guru') {
            $query->where('qb.teacher_id', (int) ($user?->teacher?->id ?? 0));
        } elseif ($peran === 'pengawas') {
            $ids = ProctorScope::resolve($user)->scheduleIds();
            $ids === []
                ? $query->whereRaw('1 = 0')
                : $query->whereIn('exam_results.exam_schedule_id', $ids);
        }

        if ($this->terisi($filter['schedule_id'] ?? null)) {
            $query->where('exam_results.exam_schedule_id', (int) $filter['schedule_id']);
        }
        if ($this->terisi($filter['mapel'] ?? null)) {
            $query->where('qb.subject_id', (int) $filter['mapel']);
        }
        if ($this->terisi($filter['kelas'] ?? null)) {
            $query->where('st.classroom_id', (int) $filter['kelas']);
        }

        return $query->orderBy('mapel')->orderBy('kelas');
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, object>
     */
    public function baris(?User $user, array $filter = []): Collection
    {
        return $this->kueri($user, $filter)->get()->map(function ($row) {
            $peserta = (int) $row->peserta;
            $hasil = (int) $row->hasil;
            $tuntas = (int) $row->tuntas;

            return (object) [
                'mapel' => (string) ($row->mapel ?? '—'),
                'kelas' => (string) ($row->kelas ?? '—'),
                'jadwal' => (int) $row->jadwal,
                'peserta' => $peserta,
                'hasil' => $hasil,
                'rata' => round((float) $row->rata, 1),
                'tertinggi' => round((float) $row->tertinggi, 1),
                'terendah' => round((float) $row->terendah, 1),
                'tuntas' => $tuntas,
                'belum' => (int) $row->belum,
                // Penyebut persen = jumlah baris hasil (bukan siswa unik), sama
                // dengan penyebut rata-rata dan hitungan tuntas/belum.
                'persen_tuntas' => $hasil > 0 ? (int) round($tuntas / $hasil * 100) : 0,
            ];
        })->values();
    }

    private function terisi(mixed $nilai): bool
    {
        return $nilai !== null && $nilai !== '';
    }
}
