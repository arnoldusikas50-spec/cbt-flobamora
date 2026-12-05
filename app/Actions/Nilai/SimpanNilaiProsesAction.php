<?php

namespace App\Actions\Nilai;

use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\NilaiGuru;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Simpan matriks nilai formatif (per Tujuan Pembelajaran) — padanan Guru\Nilai::saveProses.
 *
 * Kolom `nilai[siswa][tp]` dibaca apa adanya oleh CI4 dan nilai siswa di luar kelas yang
 * diampu ikut tertulis; di sini siswa dan penugasan diperiksa lebih dulu.
 */
class SimpanNilaiProsesAction extends AksiNilaiGuru
{
    /**
     * @param  array{subject_id?:mixed, classroom_id?:mixed, nilai?:array<int|string, array<int|string, mixed>>}  $input
     */
    public function execute(Teacher $guru, array $input): int
    {
        $subjectId = (int) ($input['subject_id'] ?? 0);
        $classroomId = (int) ($input['classroom_id'] ?? 0);

        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        /** @var array<int, array<int, mixed>> $matriks */
        $matriks = $this->siswaKelas($classroomId, (array) ($input['nilai'] ?? []));

        if ($matriks === []) {
            throw new InvalidArgumentException('Tidak ada nilai yang dikirim.');
        }

        $tpBoleh = $this->tpMapel($subjectId, $guru->id, $classroomId);
        $periode = $this->periode();
        $tersimpan = 0;

        foreach ($matriks as $studentId => $perTp) {
            foreach ((array) $perTp as $tpId => $mentah) {
                $tpId = (int) $tpId;

                if ($tpId <= 0 || ! $tpBoleh->contains($tpId)) {
                    throw new InvalidArgumentException('Tujuan Pembelajaran tidak terdaftar pada mapel ini.');
                }

                $nilai = $this->angka('Nilai formatif', $mentah);

                $key = [
                    'student_id' => $studentId,
                    'subject_id' => $subjectId,
                    'classroom_id' => $classroomId,
                    'academic_year_id' => $periode['tahun'],
                    'academic_semester_id' => $periode['semester'],
                    'jenis' => 'proses',
                    'tujuan_pembelajaran_id' => $tpId,
                ];

                if ($nilai === null) {
                    NilaiGuru::query()->where($key)->delete();

                    continue;
                }

                NilaiGuru::query()->updateOrCreate($key, [
                    'teacher_id' => $guru->id,
                    'nilai' => $nilai,
                    'sumber' => 'manual',
                ]);

                $tersimpan++;
            }
        }

        return $tersimpan;
    }

    /**
     * TP yang boleh dinilai: punya guru ini atau master sekolah, pada mapel ini,
     * berlaku pada periode aktif, aktif, dan cocok tingkat kelas — harus sama
     * persis dengan kolom yang dirender NilaiController::tpUntuk().
     *
     * @return Collection<int, int>
     */
    private function tpMapel(int $subjectId, int $teacherId, int $classroomId): Collection
    {
        $periode = $this->periode();
        $levelKelas = (string) (Classroom::query()->whereKey($classroomId)->value('level') ?? '');

        return CapaianPembelajaran::query()
            ->dipakaiOleh($teacherId)
            ->berlakuPada($periode['tahun'], $periode['semester'])
            ->where('is_active', true)
            ->where('mapel_id', $subjectId)
            ->get(['id', 'tingkat', 'fase'])
            ->filter(fn (CapaianPembelajaran $tp) => CapaianPembelajaran::cocokUntukKelas($tp->tingkat, $tp->fase, $levelKelas))
            ->map->id
            ->values();
    }
}
