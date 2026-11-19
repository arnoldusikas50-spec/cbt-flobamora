<?php

namespace App\Actions\Nilai;

use App\Models\NilaiGuru;
use App\Models\Teacher;
use InvalidArgumentException;

/**
 * Simpan nilai sumatif per siswa (STS atau SAS) — padanan Guru\Nilai::saveSts.
 *
 * CI4 memeriksa login dan peran saja, lalu meng-upsert berdasar id_siswa dari POST,
 * sehingga satu guru bisa menimpa nilai STS siswa kelas lain.
 */
class SimpanNilaiSumatifAction extends AksiNilaiGuru
{
    /**
     * @param  array{subject_id?:mixed, classroom_id?:mixed, nilai?:array<int|string, mixed>}  $input
     */
    public function execute(Teacher $guru, string $jenis, array $input): int
    {
        if (! in_array($jenis, ['sts', 'sas'], true)) {
            throw new InvalidArgumentException('Jenis nilai sumatif tidak dikenal.');
        }

        $subjectId = (int) ($input['subject_id'] ?? 0);
        $classroomId = (int) ($input['classroom_id'] ?? 0);

        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        /** @var array<int, mixed> $terima */
        $terima = $this->siswaKelas($classroomId, (array) ($input['nilai'] ?? []));

        if ($terima === []) {
            throw new InvalidArgumentException('Tidak ada nilai yang dikirim.');
        }

        $periode = $this->periode();
        $tersimpan = 0;

        foreach ($terima as $studentId => $mentah) {
            $nilai = $this->angka('Nilai '.strtoupper($jenis), $mentah);

            $key = [
                'student_id' => $studentId,
                'subject_id' => $subjectId,
                'classroom_id' => $classroomId,
                'academic_year_id' => $periode['tahun'],
                'academic_semester_id' => $periode['semester'],
                'jenis' => $jenis,
                'tujuan_pembelajaran_id' => 0,
            ];

            if ($nilai === null) {
                NilaiGuru::query()->where($key)->delete();

                continue;
            }

            NilaiGuru::query()->updateOrCreate($key, [
                'teacher_id' => $guru->id,
                'nilai' => $nilai,
                'sumber' => 'manual',
                'exam_result_id' => null,
            ]);

            $tersimpan++;
        }

        return $tersimpan;
    }
}
