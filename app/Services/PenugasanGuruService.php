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
 * Dua sumber digabung:
 *  1. `teachers.assignments.mapel_kelas` — pembagian mengajar resmi yang diisi
 *     admin/Dapodik (sumber yang sama dengan modul Tujuan Pembelajaran). Tanpa
 *     ini guru yang mengajar tapi belum membuat bank soal tidak bisa input nilai.
 *  2. `question_banks` + `cbt_kartu_soal` milik guru — jejak pemakaian CBT nyata;
 *     barisnya difilter ke periode aktif supaya bank semester lalu tidak
 *     membuka penugasan di semester baru (kolom periode 0/null = lintas periode,
 *     konvensi yang sama dengan CapaianPembelajaran::scopeCocokUntuk).
 *
 * Gabungan ini menutup celah CI4 `Guru\Nilai::saveSts/saveAkhir/deleteSts/saveBobot`
 * yang menerima id_siswa, id_mapel, dan id_kelas langsung dari POST dan hanya
 * memeriksa "yang memanggil adalah guru" — satu guru bisa menulis nilai kelas
 * mapel apa pun.
 */
class PenugasanGuruService
{
    /** @var array<string, Collection<int, int>> */
    private array $mapelMemo = [];

    /** @var array<string, Collection<int, array{subject_id: int, classroom_id: int}>> */
    private array $pasanganMemo = [];

    /** @var array<string, Collection<int, object>> */
    private array $sumberMemo = [];

    /** @var array<int, array<int, array<int, int>>> guru => mapel => [classroom_id] */
    private array $tugasMemo = [];

    /** @var Collection<int, int>|null */
    private ?Collection $idsKelasMemo = null;

    /** @var array<string, int>|null nama kelas (lowercase) => id */
    private ?array $petaNamaKelas = null;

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
    public function mapelIds(Teacher $guru, ?array $periode = null): Collection
    {
        $kunci = $this->kunci($guru->id, $periode);

        if (isset($this->mapelMemo[$kunci])) {
            return $this->mapelMemo[$kunci];
        }

        $ids = $this->sumber($guru, $periode)
            ->pluck('subject_id')
            ->filter()
            ->merge(array_keys($this->kelasPerTugas($guru)))
            ->unique()
            ->values();

        return $this->mapelMemo[$kunci] = $ids;
    }

    /**
     * @return Collection<int, Subject>
     */
    public function mapel(Teacher $guru, ?array $periode = null): Collection
    {
        $ids = $this->mapelIds($guru, $periode);

        if ($ids->isEmpty()) {
            return collect();
        }

        return Subject::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Classroom>
     */
    public function kelas(Teacher $guru, int $subjectId, ?array $periode = null): Collection
    {
        return $this->kelasDicapai($guru, $subjectId, $periode)
            ->pipe(fn (Collection $ids) => $ids->isEmpty()
                ? collect()
                : Classroom::query()->whereIn('id', $ids)->orderBy('name')->get());
    }

    /**
     * @return Collection<int, int>
     */
    public function kelasIds(Teacher $guru, int $subjectId, ?array $periode = null): Collection
    {
        return $this->kelasDicapai($guru, $subjectId, $periode);
    }

    /**
     * Semua pasangan (mapel, kelas) milik guru — dipakai daftar penugasan di halaman utama.
     *
     * @return Collection<int, array{subject_id: int, classroom_id: int}>
     */
    public function pasangan(Teacher $guru, ?array $periode = null): Collection
    {
        $kunci = $this->kunci($guru->id, $periode);

        if (isset($this->pasanganMemo[$kunci])) {
            return $this->pasanganMemo[$kunci];
        }

        $pasangan = collect();

        foreach ($this->mapelIds($guru, $periode) as $subjectId) {
            foreach ($this->kelasDicapai($guru, $subjectId, $periode) as $classroomId) {
                $pasangan->push(['subject_id' => $subjectId, 'classroom_id' => $classroomId]);
            }
        }

        return $this->pasanganMemo[$kunci] = $pasangan;
    }

    public function boleh(Teacher $guru, int $subjectId, int $classroomId, ?array $periode = null): bool
    {
        return $this->mapelIds($guru, $periode)->contains($subjectId)
            && $this->kelasDicapai($guru, $subjectId, $periode)->contains($classroomId);
    }

    /**
     * Kelas yang tersentuh guru pada satu mapel: scope eksplisit bank soal, ditambah kelas
     * setingkat dengan level bank/kartu soalnya (bank lama dari migrasi CI4 tidak punya
     * scope), ditambah kelas dari penugasan `assignments.mapel_kelas`.
     *
     * @return Collection<int, int>
     */
    private function kelasDicapai(Teacher $guru, int $subjectId, ?array $periode): Collection
    {
        $eksplisit = collect();
        $tingkat = collect();

        foreach ($this->sumber($guru, $periode) as $baris) {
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

        $dariTugas = collect($this->kelasPerTugas($guru)[$subjectId] ?? [])
            ->filter(fn (int $id) => $this->idsKelas()->contains($id))
            ->values();

        // Perluasan level hanya untuk mapel tanpa penugasan eksplisit — bank
        // lama dari migrasi CI4. Kalau guru sudah ditugaskan kelas tertentu,
        // level bank tidak boleh menyeret semua kelas setingkat ikut muncul.
        $dariLevel = $tingkat->isEmpty() || $dariTugas->isNotEmpty()
            ? collect()
            : Classroom::query()->whereIn('level', $tingkat->unique())->pluck('id');

        $eksplisit = $eksplisit
            ->filter(fn (int $id) => $this->idsKelas()->contains($id))
            ->values();

        return $eksplisit->merge($dariLevel)->merge($dariTugas)->unique()->values();
    }

    /**
     * Penugasan mengajar dari `teachers.assignments.mapel_kelas` — struktur JSON-nya
     * longgar (form admin menyimpan nama kelas, sync Dapodik menyimpan pasangan
     * nama+kelas_id), jadi setiap referensi kelas diterima sebagai id numerik
     * atau nama yang dipetakan balik ke id.
     *
     * @return array<int, array<int, int>> mapel_id => [classroom_id]
     */
    private function kelasPerTugas(Teacher $guru): array
    {
        if (isset($this->tugasMemo[$guru->id])) {
            return $this->tugasMemo[$guru->id];
        }

        $hasil = [];

        foreach ((array) $guru->mapels as $m) {
            if (! is_array($m)) {
                continue;
            }

            $subjectId = (int) ($m['id_mapel'] ?? $m['mapel_id'] ?? 0);

            if ($subjectId <= 0) {
                continue;
            }

            $ids = [];

            foreach ((array) ($m['kelas_id'] ?? []) as $v) {
                $this->tambahKelas($ids, $v);
            }

            foreach ((array) ($m['kelas_mapel'] ?? []) as $km) {
                if (is_array($km)) {
                    $this->tambahKelas($ids, $km['kelas_id'] ?? $km['id_kelas'] ?? null);
                    $this->tambahKelas($ids, $km['kelas'] ?? null);
                } else {
                    $this->tambahKelas($ids, $km);
                }
            }

            foreach ((array) ($m['kelas'] ?? []) as $v) {
                $this->tambahKelas($ids, $v);
            }

            $hasil[$subjectId] = array_values(array_unique($ids));
        }

        return $this->tugasMemo[$guru->id] = $hasil;
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function tambahKelas(array &$ids, mixed $ref): void
    {
        if (is_numeric($ref) && (int) $ref > 0) {
            $ids[] = (int) $ref;

            return;
        }

        $nama = mb_strtolower(trim((string) $ref));

        if ($nama === '') {
            return;
        }

        $id = $this->idKelasPerNama()[$nama] ?? null;

        if ($id !== null) {
            $ids[] = $id;
        }
    }

    /**
     * Id kelas yang benar-benar ada — membuang referensi kelas_id lama yang
     * sudah dihapus/diganti nama (mis. hasil migrasi atau sync Dapodik basi).
     *
     * @return Collection<int, int>
     */
    private function idsKelas(): Collection
    {
        return $this->idsKelasMemo ??= Classroom::query()->pluck('id');
    }

    /**
     * @return array<string, int>
     */
    private function idKelasPerNama(): array
    {
        return $this->petaNamaKelas ??= Classroom::query()
            ->pluck('id', 'name')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower((string) $nama) => (int) $id])
            ->all();
    }

    /**
     * Sumber penugasan: bank soal + kartu soal milik guru, kolom yang dibutuhkan saja.
     * Baris ber-periode harus cocok dengan periode aktif; baris tanpa periode
     * (data lama/impor) berlaku di semua periode.
     *
     * @return Collection<int, object>
     */
    private function sumber(Teacher $guru, ?array $periode): Collection
    {
        // kelasDicapai() memanggil sumber() per mapel — memo mencegah query
        // bank+kartu berulang untuk guru dengan banyak mapel (badge menu ikut).
        $kunci = $this->kunci($guru->id, $periode);

        if (isset($this->sumberMemo[$kunci])) {
            return $this->sumberMemo[$kunci];
        }

        $banks = QuestionBank::query()
            ->where('teacher_id', $guru->id)
            ->get(['id', 'subject_id', 'level', 'classrooms_scope', 'academic_year_id', 'academic_semester_id']);

        $kartus = Kartusoal::query()
            ->where('teacher_id', $guru->id)
            ->get(['id', 'subject_id', 'level', 'academic_year_id', 'academic_semester_id'])
            ->map(fn (Kartusoal $k) => (object) [
                'id' => $k->id,
                'subject_id' => $k->subject_id,
                'level' => $k->level,
                'classrooms_scope' => null,
                'academic_year_id' => $k->academic_year_id,
                'academic_semester_id' => $k->academic_semester_id,
            ]);

        return $this->sumberMemo[$kunci] = $banks
            ->concat($kartus)
            ->filter(fn (object $baris) => $this->dalamPeriode($baris, $periode))
            ->values();
    }

    /**
     * Periode null = tanpa batas (dipakai pemanggil yang belum tahu periode aktif).
     * Periode bernilai 0 berarti "belum ada periode aktif" — hanya baris tanpa
     * periode yang dianggap berlaku.
     */
    private function dalamPeriode(object $baris, ?array $periode): bool
    {
        if ($periode === null) {
            return true;
        }

        foreach ([['academic_year_id', (int) $periode['tahun']], ['academic_semester_id', (int) $periode['semester']]] as [$kolom, $nilai]) {
            $punya = (int) ($baris->{$kolom} ?? 0);

            if ($nilai > 0) {
                if ($punya !== 0 && $punya !== $nilai) {
                    return false;
                }
            } elseif ($punya !== 0) {
                return false;
            }
        }

        return true;
    }

    private function kunci(int $teacherId, ?array $periode): string
    {
        if ($periode === null) {
            return (string) $teacherId;
        }

        return $teacherId.'|'.(int) $periode['tahun'].'|'.(int) $periode['semester'];
    }
}
