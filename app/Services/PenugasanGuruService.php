<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Kartusoal;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menurunkan pasangan mapel × kelas yang boleh dinilai seorang guru.
 *
 * CI4 membaca penugasan dari `jabatan_guru`; port ini belum punya tabel itu, jadi sumber
 * kebenaran yang ada adalah lingkup soal yang guru buat sendiri: question_banks.teacher_id
 * (subject_id + classrooms_scope + level) dan cbt_kartu_soal.teacher_id.
 *
 * Ini menutup celah CI4 `Guru\Nilai::saveSts/saveAkhir/deleteSts/saveBobot` yang menerima
 * id_siswa, id_mapel, dan id_kelas langsung dari POST dan hanya memeriksa "yang memanggil
 * adalah guru" — satu guru bisa menulis nilai kelas mapel apa pun.
 */
class PenugasanGuruService
{
    /** @var array<int, Collection<int, int>> */
    private array $mapelMemo = [];

    /** @var array<string, Collection<int, int>> */
    private array $pasanganMemo = [];

    /** @var array<int, Collection<int, object>> */
    private array $sumberMemo = [];

    /**
     * Admin dan panitia melihat seluruh mapel/kelas, sama seperti CI4 yang mengizinkan
     * mereka membuka nilai guru mana pun lewat parameter id_guru.
     */
    public function bebas(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return in_array($user->role, ['admin', 'panitia'], true);
    }

    /**
     * @return Collection<int, int> id mapel
     */
    public function mapelIds(Teacher $guru): Collection
    {
        if (isset($this->mapelMemo[$guru->id])) {
            return $this->mapelMemo[$guru->id];
        }

        $ids = $this->sumber($guru)
            ->pluck('subject_id')
            ->filter()
            ->unique()
            ->values();

        return $this->mapelMemo[$guru->id] = $ids;
    }

    /**
     * @return Collection<int, Subject>
     */
    public function mapel(Teacher $guru): Collection
    {
        $ids = $this->mapelIds($guru);

        if ($ids->isEmpty()) {
            return collect();
        }

        return Subject::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Classroom>
     */
    public function kelas(Teacher $guru, int $subjectId): Collection
    {
        return $this->kelasDicapai($guru, $subjectId)
            ->pipe(fn (Collection $ids) => $ids->isEmpty()
                ? collect()
                : Classroom::query()->whereIn('id', $ids)->orderBy('name')->get());
    }

    /**
     * @return Collection<int, int>
     */
    public function kelasIds(Teacher $guru, int $subjectId): Collection
    {
        return $this->kelasDicapai($guru, $subjectId);
    }

    /**
     * Semua pasangan (mapel, kelas) milik guru — dipakai daftar penugasan di halaman utama.
     *
     * @return Collection<int, array{subject_id: int, classroom_id: int}>
     */
    public function pasangan(Teacher $guru): Collection
    {
        if (isset($this->pasanganMemo[$guru->id])) {
            return $this->pasanganMemo[$guru->id];
        }

        $pasangan = collect();

        foreach ($this->mapelIds($guru) as $subjectId) {
            foreach ($this->kelasDicapai($guru, $subjectId) as $classroomId) {
                $pasangan->push(['subject_id' => $subjectId, 'classroom_id' => $classroomId]);
            }
        }

        return $this->pasanganMemo[$guru->id] = $pasangan;
    }

    public function boleh(Teacher $guru, int $subjectId, int $classroomId): bool
    {
        return $this->mapelIds($guru)->contains($subjectId)
            && $this->kelasDicapai($guru, $subjectId)->contains($classroomId);
    }

    /**
     * Kelas yang tersentuh guru pada satu mapel: scope eksplisit bank soal, ditambah kelas
     * setingkat dengan level bank/kartu soalnya (bank lama dari migrasi CI4 tidak punya scope).
     *
     * @return Collection<int, int>
     */
    private function kelasDicapai(Teacher $guru, int $subjectId): Collection
    {
        $eksplisit = collect();
        $tingkat = collect();

        foreach ($this->sumber($guru) as $baris) {
            if ((int) $baris->subject_id !== $subjectId) {
                continue;
            }

            foreach ((array) ($baris->classrooms_scope ?? []) as $classroomId) {
                if ((int) $classroomId > 0) {
                    $eksplisit->push((int) $classroomId);
                }
            }

            $level = trim((string) ($baris->level ?? ''));
            if ($level !== '') {
                $tingkat->push($level);
            }
        }

        $dariLevel = $tingkat->isEmpty()
            ? collect()
            : Classroom::query()->whereIn('level', $tingkat->unique())->pluck('id');

        return $eksplisit->merge($dariLevel)->unique()->values();
    }

    /**
     * Sumber penugasan: bank soal + kartu soal milik guru, kolom yang dibutuhkan saja.
     *
     * @return Collection<int, object>
     */
    private function sumber(Teacher $guru): Collection
    {
        // kelasDicapai() memanggil sumber() per mapel — memo mencegah query
        // bank+kartu berulang untuk guru dengan banyak mapel (badge menu ikut).
        if (isset($this->sumberMemo[$guru->id])) {
            return $this->sumberMemo[$guru->id];
        }

        $banks = QuestionBank::query()
            ->where('teacher_id', $guru->id)
            ->get(['id', 'subject_id', 'level', 'classrooms_scope']);

        $kartus = Kartusoal::query()
            ->where('teacher_id', $guru->id)
            ->get(['id', 'subject_id', 'level'])
            ->map(fn (Kartusoal $k) => (object) ['id' => $k->id, 'subject_id' => $k->subject_id, 'level' => $k->level, 'classrooms_scope' => null]);

        return $this->sumberMemo[$guru->id] = $banks->concat($kartus)->values();
    }
}
