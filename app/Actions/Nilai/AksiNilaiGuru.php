<?php

namespace App\Actions\Nilai;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\NilaiGuruService;
use App\Services\PenugasanGuruService;
use InvalidArgumentException;

/**
 * Dasar aksi buku nilai: satu gerbang penugasan dan satu parser rentang nilai.
 */
abstract class AksiNilaiGuru
{
    public function __construct(
        protected PenugasanGuruService $penugasan,
        protected NilaiGuruService $nilai
    ) {}

    /**
     * Nilai boleh kosong (artinya hapus), tapi kalau terisi wajib 0–100.
     */
    protected function angka(string $label, mixed $mentah): ?float
    {
        if ($mentah === null || $mentah === '') {
            return null;
        }

        if (! is_numeric($mentah)) {
            throw new InvalidArgumentException("{$label} bukan angka.");
        }

        $nilai = (float) $mentah;

        if ($nilai < 0 || $nilai > 100) {
            throw new InvalidArgumentException("{$label} harus di antara 0 dan 100.");
        }

        return round($nilai, 2);
    }

    /**
     * @return array{tahun: int, semester: int}
     */
    protected function periode(): array
    {
        return $this->nilai->periode();
    }

    /**
     * Guru target harus benar-benar memegang mapel × kelas ini. Tanpa gerbang ini guru
     * mana pun bisa menulis nilai kelas lain hanya dengan mengganti id_mapel/id_kelas di POST.
     */
    protected function pastikanPenugasan(Teacher $guru, int $subjectId, int $classroomId): void
    {
        if (Subject::query()->whereKey($subjectId)->doesntExist()) {
            throw new InvalidArgumentException('Mata pelajaran tidak ditemukan.');
        }

        if (Classroom::query()->whereKey($classroomId)->doesntExist()) {
            throw new InvalidArgumentException('Kelas tidak ditemukan.');
        }

        if (! $this->penugasan->boleh($guru, $subjectId, $classroomId, $this->periode())) {
            throw new InvalidArgumentException(
                'Anda tidak memegang mapel ini pada kelas tersebut — nilai tidak dapat disimpan.'
            );
        }
    }

    /**
     * Hanya siswa yang benar-benar duduk di kelas itu yang boleh dapat nilai.
     *
     * @param  array<int|string, mixed>  $input
     * @return array<int, mixed>
     */
    protected function siswaKelas(int $classroomId, array $input): array
    {
        $ids = array_values(array_filter(array_map('intval', array_keys($input))));

        if ($ids === []) {
            return [];
        }

        $known = Student::query()
            ->where('classroom_id', $classroomId)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->all();

        $asing = array_diff($ids, $known);

        if ($asing !== []) {
            throw new InvalidArgumentException(
                'Ada siswa yang bukan anggota kelas ini (id '.implode(', ', $asing).').'
            );
        }

        return array_combine($known, array_map(fn (int $id) => $input[$id] ?? $input[(string) $id] ?? null, $known));
    }
}
