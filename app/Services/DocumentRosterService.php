<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use Illuminate\Database\Eloquent\Collection;

/**
 * Roster peserta untuk dokumen cetak (kaskade kelas → siswa, ruang/sesi → siswa).
 *
 * Port Cbtcetak::getKelas/getSiswaKelas/getSiswaRuang (CI4). Di CI4 kaskade ini
 * bersandar pada tahun/semester aktif; di port ini sumbernya alokasi ruang-sesi siswa
 * dan cakupan kelas bank soal pada jadwal, sehingga yang tercetak benar-benar peserta
 * ujian yang bersangkutan.
 *
 * Kartu peserta pernah dicetak dari `Student::limit(50)` tanpa filter: 50 siswa acak
 * (urut id) masuk ke dokumen resmi dan sisanya tidak dapat. Sekarang setiap set peserta
 * harus dapat direproduksi dari URL — lewat id eksplisit, kelas, atau ruang+sesi.
 */
class DocumentRosterService
{
    /**
     * Kelas yang dipakai pada sebuah jadwal (cakupan bank soal) atau seluruh kelas
     * yang punya siswa. `withCount` memakai subquery berkorelasi, bukan GROUP BY,
     * jadi aman pada MariaDB ONLY_FULL_GROUP_BY.
     *
     * @return Collection<int, Classroom>
     */
    public function kelas(?ExamSchedule $schedule = null): Collection
    {
        $cakupan = array_values(array_filter((array) ($schedule?->questionBank?->classrooms_scope ?? [])));

        return Classroom::query()
            ->withCount('students')
            ->when($cakupan !== [], fn ($q) => $q->whereIn('id', $cakupan))
            ->orderBy('level')
            ->orderBy('name')
            ->get()
            ->filter(fn (Classroom $c) => $c->students_count > 0)
            ->values();
    }

    /**
     * @return array<int, array{student: Student, room: ?ExamRoom, session: ?ExamSession, seat_number: string|null}>
     */
    public function peserta(array $filter = []): array
    {
        $f = $this->normalisasi($filter);

        if (! $f['lengkap']) {
            return [];
        }

        $siswa = Student::query()
            ->with(['classroom', 'user:id,username', 'studentExamAllocations.examRoom', 'studentExamAllocations.examSession'])
            ->when($f['ids'] !== [], fn ($q) => $q->whereIn('id', $f['ids']))
            ->when($f['kelas'], fn ($q) => $q->where('classroom_id', $f['kelas']))
            ->when($f['ruang'] || $f['sesi'], function ($q) use ($f) {
                // Ruang dan sesi disaring dalam satu subquery: pasangan yang tercetak
                // harus alokasi yang benar-benar ada, bukan ruang dari satu sesi dan
                // sesi dari sesi lain.
                $q->whereHas('studentExamAllocations', function ($a) use ($f) {
                    $a->when($f['ruang'], fn ($x) => $x->where('exam_room_id', $f['ruang']->id))
                        ->when($f['sesi'], fn ($x) => $x->where('exam_session_id', $f['sesi']->id));
                });
            })
            ->orderBy('name')
            ->get();

        return $siswa
            ->map(fn (Student $s) => array_merge($this->alokasi($s, $f['ruang'], $f['sesi']), ['student' => $s]))
            ->values()
            ->all();
    }

    /**
     * Resolusi penyaring sekali jalan (id kelas/ruang/sesi asing tidak boleh membuat
     * seluruh siswa ikut tercetak).
     *
     * @return array{ids: array<int, int>, kelas: int|null, ruang: ?ExamRoom, sesi: ?ExamSession, lengkap: bool}
     */
    protected function normalisasi(array $filter): array
    {
        $pilih = fn (string $param) => (int) ($filter[$param] ?? 0) > 0;

        $kelas = $pilih('kelas_id') ? $this->kelasId($filter) : null;
        $ruang = $pilih('room_id') ? $this->ruang($filter) : null;
        $sesi = $pilih('session_id') ? $this->sesi($filter) : null;

        return [
            'ids' => $this->angkaPositif($filter['ids'] ?? []),
            'kelas' => $kelas,
            'ruang' => $ruang,
            'sesi' => $sesi,
            'lengkap' => ! ($pilih('kelas_id') && $kelas === null)
                && ! ($pilih('room_id') && $ruang === null)
                && ! ($pilih('session_id') && $sesi === null),
        ];
    }

    /**
     * Alokasi yang ditampilkan pada kartu: pada pasangan ruang/sesi yang disaring, atau
     * penempatan terbaru siswa bila penyaringnya hanya kelas/id.
     *
     * @return array{room: ?ExamRoom, session: ?ExamSession, seat_number: string|null}
     */
    protected function alokasi(Student $student, ?ExamRoom $ruang, ?ExamSession $sesi): array
    {
        $alokasi = $student->studentExamAllocations;

        // Tanpa penyaring, `first()` atas closure yang selalu benar akan mengembalikan
        // alokasi terlama — meja yang tercetak bukan tempat duduk siswa hari ini.
        $terpilih = ($ruang || $sesi)
            ? $alokasi->first(fn (StudentExamAllocation $a) => (! $ruang || $a->exam_room_id === $ruang->id)
                && (! $sesi || $a->exam_session_id === $sesi->id))
            : $alokasi->sortByDesc('id')->first();

        return [
            'room' => $terpilih?->examRoom,
            'session' => $terpilih?->examSession,
            'seat_number' => $terpilih?->seat_number,
        ];
    }

    /**
     * True bila permintaan menyebut paling tidak satu penyaring; tanpa itu tidak ada
     * set peserta yang bisa dipertanggungjawabkan. Id asing tetap dihitung sebagai
     * penyaring — hasilnya roster kosong, bukan dokumen tanpa batas.
     */
    public function punyaPenyaring(array $filter): bool
    {
        return $this->angkaPositif($filter['ids'] ?? []) !== []
            || (int) ($filter['kelas_id'] ?? 0) > 0
            || (int) ($filter['room_id'] ?? 0) > 0
            || (int) ($filter['session_id'] ?? 0) > 0;
    }

    /** @return array<int, int> */
    protected function angkaPositif(mixed $nilai): array
    {
        return collect(is_array($nilai) ? $nilai : [$nilai])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();
    }

    protected function kelasId(array $filter): ?int
    {
        $id = (int) ($filter['kelas_id'] ?? 0);

        return $id > 0 && Classroom::whereKey($id)->exists() ? $id : null;
    }

    protected function ruang(array $filter): ?ExamRoom
    {
        $id = (int) ($filter['room_id'] ?? 0);

        return $id > 0 ? ExamRoom::find($id) : null;
    }

    protected function sesi(array $filter): ?ExamSession
    {
        $id = (int) ($filter['session_id'] ?? 0);

        return $id > 0 ? ExamSession::find($id) : null;
    }
}
