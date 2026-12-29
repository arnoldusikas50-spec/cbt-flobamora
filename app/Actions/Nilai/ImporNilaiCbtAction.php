<?php

namespace App\Actions\Nilai;

use App\Models\Classroom;
use App\Models\ExamAnswer;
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
    public const SUMBER_ASLI = 'asli';

    public const SUMBER_KATROL = 'katrol';

    /**
     * Jadwal milik guru ini pada mapel × kelas terpilih, beserta jumlah hasil
     * dan status koreksi / katrol yang sudah ada.
     *
     * Bila $jenis === 'sts', hanya jadwal ujian berjenis STS yang dikembalikan.
     *
     * @return Collection<int, array{id: int, judul: string, mulai: ?string, hasil: int, sudah_koreksi: int, belum_koreksi: int, ada_katrol: int, status: string, exam_type_code: ?string}>
     */
    public function kandidat(Teacher $guru, int $subjectId, int $classroomId, ?string $jenis = null): Collection
    {
        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        $siswa = $this->nilai->siswa($classroomId)->pluck('id');

        return $this->jadwal($guru, $subjectId, $classroomId, $jenis)
            ->map(function (ExamSchedule $jadwal) use ($siswa) {
                $hasil = ExamResult::query()
                    ->where('exam_schedule_id', $jadwal->id)
                    ->whereIn('student_id', $siswa)
                    ->get(['id', 'exam_attempt_id', 'graded_at', 'katrol_points']);

                $total = $hasil->count();
                $pendingMap = $this->pendingManualPerAttempt($hasil->pluck('exam_attempt_id')->filter()->all());

                $sudahKoreksi = $hasil->filter(
                    fn (ExamResult $r) => $this->sudahDikoreksi($r, $pendingMap)
                )->count();

                $adaKatrol = $hasil->filter(
                    fn (ExamResult $r) => (float) $r->katrol_points !== 0.0
                )->count();

                return [
                    'id' => (int) $jadwal->id,
                    'judul' => (string) $jadwal->title,
                    'mulai' => $jadwal->start_time?->toDateTimeString(),
                    'status' => (string) $jadwal->status,
                    'hasil' => $total,
                    'sudah_koreksi' => $sudahKoreksi,
                    'belum_koreksi' => $total - $sudahKoreksi,
                    'ada_katrol' => $adaKatrol,
                    'exam_type_code' => $jadwal->examType?->code ? strtoupper((string) $jadwal->examType->code) : null,
                ];
            })
            ->values();
    }

    /**
     * Nilai CBT yang akan muncul di kolom "Nilai CBT" sebelum guru menekan tarik:
     * jadwal terbaru yang sudah punya hasil, per siswa.
     *
     * @param  array<int, array<string, mixed>>  $kandidat
     * @return Collection<int, array{nilai: float, nilai_asli: float, nilai_katrol: float, katrol_points: float, sudah_koreksi: bool, pending_manual: int, jadwal: string}>
     */
    public function pratinjau(array $kandidat, int $classroomId, string $sumberNilai = self::SUMBER_KATROL): Collection
    {
        $sumberNilai = $this->normalisasiSumber($sumberNilai);
        $terpilih = collect($kandidat)->firstWhere('hasil', '>', 0);

        if ($terpilih === null) {
            return collect();
        }

        $hasil = ExamResult::query()
            ->where('exam_schedule_id', (int) $terpilih['id'])
            ->whereIn('student_id', $this->nilai->siswa($classroomId)->pluck('id'))
            ->get(['student_id', 'exam_attempt_id', 'raw_score', 'final_score', 'katrol_points', 'graded_at']);

        $pendingMap = $this->pendingManualPerAttempt($hasil->pluck('exam_attempt_id')->filter()->all());

        return $hasil->mapWithKeys(function (ExamResult $r) use ($sumberNilai, $pendingMap, $terpilih) {
            $asli = (float) $r->raw_score;
            $katrol = (float) $r->final_score;
            $pending = (int) ($pendingMap[(int) $r->exam_attempt_id] ?? 0);

            return [(int) $r->student_id => [
                'nilai' => $sumberNilai === self::SUMBER_ASLI ? $asli : $katrol,
                'nilai_asli' => $asli,
                'nilai_katrol' => $katrol,
                'katrol_points' => (float) $r->katrol_points,
                'sudah_koreksi' => $this->sudahDikoreksi($r, $pendingMap),
                'pending_manual' => $pending,
                'jadwal' => (string) $terpilih['judul'],
            ]];
        });
    }

    /**
     * @return array{diambil: int, tanpa_hasil: int, dilewati: int, belum_koreksi: int, sumber_nilai: string}
     */
    public function execute(
        Teacher $guru,
        string $jenis,
        int $scheduleId,
        int $subjectId,
        int $classroomId,
        bool $timpa = false,
        string $sumberNilai = self::SUMBER_KATROL
    ): array {
        if (! in_array($jenis, ['sts', 'sas'], true)) {
            throw new InvalidArgumentException('Jenis nilai sumatif tidak dikenal.');
        }

        $sumberNilai = $this->normalisasiSumber($sumberNilai);

        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        $jadwal = $this->jadwal($guru, $subjectId, $classroomId)->firstWhere('id', $scheduleId);

        if ($jadwal === null) {
            throw new InvalidArgumentException('Jadwal ujian itu bukan milik Anda pada mapel/kelas ini.');
        }

        if (in_array($jenis, ['sts', 'sas'], true)) {
            $kodeWajib = strtoupper($jenis);
            if (strtoupper((string) ($jadwal->examType?->code ?? '')) !== $kodeWajib) {
                throw new InvalidArgumentException("Untuk nilai {$kodeWajib}, hanya jadwal ujian berjenis {$kodeWajib} yang dapat ditarik.");
            }
        }

        $periode = $this->periode();
        $siswaList = $this->nilai->siswa($classroomId);

        $hasilMap = ExamResult::query()
            ->where('exam_schedule_id', $scheduleId)
            ->whereIn('student_id', $siswaList->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $pendingMap = $this->pendingManualPerAttempt($hasilMap->pluck('exam_attempt_id')->filter()->all());

        $dilewati = 0;
        $tanpaHasil = 0;
        $belumKoreksi = 0;
        $diambil = 0;

        foreach ($siswaList as $siswa) {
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

            /** @var ExamResult|null $result */
            $result = $hasilMap->get((int) $siswa->id);

            if ($result === null) {
                $tanpaHasil++;

                continue;
            }

            if (! $this->sudahDikoreksi($result, $pendingMap)) {
                $belumKoreksi++;

                continue;
            }

            $nilai = $sumberNilai === self::SUMBER_ASLI
                ? (float) $result->raw_score
                : (float) $result->final_score;

            NilaiGuru::query()->updateOrCreate($key, [
                'teacher_id' => $guru->id,
                'nilai' => $nilai,
                'sumber' => 'cbt',
                'exam_result_id' => (int) $result->id,
            ]);

            $diambil++;
        }

        return [
            'diambil' => $diambil,
            'tanpa_hasil' => $tanpaHasil,
            'dilewati' => $dilewati,
            'belum_koreksi' => $belumKoreksi,
            'sumber_nilai' => $sumberNilai,
        ];
    }

    /**
     * Hasil ujian dianggap sudah dikoreksi apabila penanda graded_at terisi dan
     * tidak ada butir esai/isian (belum cocok kunci) yang masih menunggu koreksi manual.
     *
     * @param  array<int, int>  $pendingMap
     */
    private function sudahDikoreksi(ExamResult $result, array $pendingMap): bool
    {
        if ($result->graded_at === null) {
            return false;
        }

        return (int) ($pendingMap[(int) $result->exam_attempt_id] ?? 0) === 0;
    }

    /**
     * Hitung jumlah jawaban esai atau isian singkat yang masih perlu koreksi manual
     * per attempt (aturan yang sama dengan KatrolNilaiService & AdminCbtController).
     *
     * @param  array<int, int|string>  $attemptIds
     * @return array<int, int>
     */
    private function pendingManualPerAttempt(array $attemptIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $attemptIds))));

        if ($ids === []) {
            return [];
        }

        return ExamAnswer::query()
            ->whereIn('exam_attempt_id', $ids)
            ->where('manually_graded', false)
            ->where(function (Builder $q) {
                $q->whereHas('question', fn (Builder $sub) => $sub->where('question_type', 'esai'))
                    ->orWhere(function (Builder $sub) {
                        $sub->where('is_correct', false)
                            ->whereHas('question', fn (Builder $qq) => $qq->where('question_type', 'isian'));
                    });
            })
            ->selectRaw('exam_attempt_id, COUNT(*) as cnt')
            ->groupBy('exam_attempt_id')
            ->pluck('cnt', 'exam_attempt_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function normalisasiSumber(string $sumberNilai): string
    {
        $nilai = strtolower(trim($sumberNilai));

        if (! in_array($nilai, [self::SUMBER_ASLI, self::SUMBER_KATROL], true)) {
            throw new InvalidArgumentException('Pilihan sumber nilai CBT tidak valid. Gunakan "asli" atau "katrol".');
        }

        return $nilai;
    }

    /**
     * Jadwal yang boleh ditarik: bank soalnya milik guru, mapelnya sama, dan kelas ini ada
     * di lingkup bank (bank lama hasil migrasi CI4 tidak punya lingkup — pakai tingkat).
     * Bila $jenis === 'sts', hanya jadwal berjenis ujian STS.
     *
     * @return Collection<int, ExamSchedule>
     */
    private function jadwal(Teacher $guru, int $subjectId, int $classroomId, ?string $jenis = null): Collection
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
            ->with('examType:id,code,name')
            ->whereIn('question_bank_id', $bank)
            ->when($periode['tahun'] > 0, fn (Builder $q) => $q->where('academic_year_id', $periode['tahun']))
            ->when($periode['semester'] > 0, fn (Builder $q) => $q->where('academic_semester_id', $periode['semester']))
            ->when(in_array($jenis, ['sts', 'sas'], true), fn (Builder $q) => $q->whereHas(
                'examType',
                fn (Builder $t) => $t->whereRaw('UPPER(code) = ?', [strtoupper((string) $jenis)])
            ))
            ->whereNotNull('question_bank_id')
            ->orderByDesc('start_time')
            ->get();
    }
}
