<?php

namespace App\Actions\Nilai;

use App\Models\Classroom;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\NilaiGuru;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Tarik nilai ujian CBT ke buku nilai — padanan Guru\Nilai::getCbtJadwal + getCbtNilai.
 *
 * Halaman lama hanya menampilkan SweetAlert "berhasil" tanpa memanggil server, jadi tombol
 * "Ambil Nilai Ujian CBT" tidak pernah mengisi apa pun.
 */
class ImporNilaiCbtAction extends AksiNilaiGuru
{
    /**
     * Jadwal milik guru ini pada mapel × kelas terpilih, beserta jumlah hasil yang sudah ada.
     *
     * @return Collection<int, array{id: int, judul: string, mulai: ?string, hasil: int, status: string}>
     */
    public function kandidat(Teacher $guru, int $subjectId, int $classroomId): Collection
    {
        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        $siswa = $this->nilai->siswa($classroomId)->pluck('id');

        return $this->jadwal($guru, $subjectId, $classroomId)
            ->map(function (ExamSchedule $jadwal) use ($siswa) {
                $sudah = ExamResult::query()
                    ->where('exam_schedule_id', $jadwal->id)
                    ->whereIn('student_id', $siswa)
                    ->count();

                return [
                    'id' => (int) $jadwal->id,
                    'judul' => (string) $jadwal->title,
                    'mulai' => $jadwal->start_time?->toDateTimeString(),
                    'status' => (string) $jadwal->status,
                    'hasil' => $sudah,
                ];
            })
            ->values();
    }

    /**
     * Nilai CBT yang akan muncul di kolom "Nilai CBT" sebelum guru menekan tarik:
     * jadwal terbaru yang sudah punya hasil, per siswa.
     *
     * @param  array<int, array<string, mixed>>  $kandidat
     * @return Collection<int, array{nilai: float, jadwal: string}>
     */
    public function pratinjau(array $kandidat, int $classroomId): Collection
    {
        $terpilih = collect($kandidat)->firstWhere('hasil', '>', 0);

        if ($terpilih === null) {
            return collect();
        }

        return ExamResult::query()
            ->where('exam_schedule_id', (int) $terpilih['id'])
            ->whereIn('student_id', $this->nilai->siswa($classroomId)->pluck('id'))
            ->get(['student_id', 'final_score'])
            ->mapWithKeys(fn (ExamResult $r) => [(int) $r->student_id => [
                'nilai' => (float) $r->final_score,
                'jadwal' => (string) $terpilih['judul'],
            ]]);
    }

    /**
     * @return array{diambil: int, tanpa_hasil: int, dilewati: int}
     */
    public function execute(Teacher $guru, string $jenis, int $scheduleId, int $subjectId, int $classroomId, bool $timpa = false): array
    {
        if (! in_array($jenis, ['sts', 'sas'], true)) {
            throw new InvalidArgumentException('Jenis nilai sumatif tidak dikenal.');
        }

        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        $jadwal = $this->jadwal($guru, $subjectId, $classroomId)->firstWhere('id', $scheduleId);

        if ($jadwal === null) {
            throw new InvalidArgumentException('Jadwal ujian itu bukan milik Anda pada mapel/kelas ini.');
        }

        $periode = $this->periode();
        $dilewati = 0;
        $tanpaHasil = 0;
        $diambil = 0;

        foreach ($this->nilai->siswa($classroomId) as $siswa) {
            /** @var Student $siswa */
            $key = [
                'student_id' => (int) $siswa->id,
                'subject_id' => $subjectId,
                'classroom_id' => $classroomId,
                'academic_year_id' => $periode['tahun'],
                'academic_semester_id' => $periode['semester'],
                'jenis' => $jenis,
                'tujuan_pembelajaran_id' => 0,
            ];

            $tertake = NilaiGuru::query()->where($key)->first();

            if ($tertake !== null && $tertake->sumber === 'manual' && ! $timpa) {
                $dilewati++;

                continue;
            }

            $result = ExamResult::query()
                ->where('exam_schedule_id', $scheduleId)
                ->where('student_id', $siswa->id)
                ->first();

            if ($result === null) {
                $tanpaHasil++;

                continue;
            }

            NilaiGuru::query()->updateOrCreate($key, [
                'teacher_id' => $guru->id,
                'nilai' => (float) $result->final_score,
                'sumber' => 'cbt',
                'exam_result_id' => (int) $result->id,
            ]);

            $diambil++;
        }

        return [
            'diambil' => $diambil,
            'tanpa_hasil' => $tanpaHasil,
            'dilewati' => $dilewati,
        ];
    }

    /**
     * Jadwal yang boleh ditarik: bank soalnya milik guru, mapelnya sama, dan kelas ini ada
     * di lingkup bank (bank lama hasil migrasi CI4 tidak punya lingkup — pakai tingkat).
     *
     * @return Collection<int, ExamSchedule>
     */
    private function jadwal(Teacher $guru, int $subjectId, int $classroomId): Collection
    {
        $bank = QuestionBank::query()
            ->where('teacher_id', $guru->id)
            ->where('subject_id', $subjectId)
            ->get(['id', 'level', 'classrooms_scope'])
            ->filter(function (QuestionBank $satu) use ($classroomId) {
                $scope = array_map('intval', (array) ($satu->classrooms_scope ?? []));

                if ($scope !== []) {
                    return in_array($classroomId, $scope, true);
                }

                $level = trim((string) $satu->level);
                $tingkat = (string) Classroom::query()->whereKey($classroomId)->value('level');

                return $level !== '' && $tingkat !== '' && strcasecmp($level, $tingkat) === 0;
            })
            ->pluck('id');

        if ($bank->isEmpty()) {
            return collect();
        }

        $periode = $this->periode();

        return ExamSchedule::query()
            ->whereIn('question_bank_id', $bank)
            ->when($periode['tahun'] > 0, fn (Builder $q) => $q->where('academic_year_id', $periode['tahun']))
            ->when($periode['semester'] > 0, fn (Builder $q) => $q->where('academic_semester_id', $periode['semester']))
            ->whereNotNull('question_bank_id')
            ->orderByDesc('start_time')
            ->get();
    }
}
