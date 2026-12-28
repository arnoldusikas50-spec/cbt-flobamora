<?php

namespace App\Services;

use App\Models\AcademicSemester;
use App\Models\NilaiGuru;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pembacaan buku nilai: komponen pembentuk nilai rapor untuk satu mapel × kelas.
 */
class NilaiGuruService
{
    /** Bobot bawaan CI4 (NilaiModel: 40/20/20/20). */
    public const BOBOT_DEFAULT = ['proses' => 40, 'sts' => 20, 'sas' => 20, 'praktik' => 20];

    /**
     * Tahun + semester aktif. 0 berarti belum dipilih — ikut jadi kunci ledger supaya
     * nilai semester lama tidak tertimpa.
     *
     * @return array{tahun: int, semester: int}
     */
    public function periode(): array
    {
        return AcademicSemester::periodeAktif();
    }

    /**
     * @return Collection<string, NilaiGuru> kunci "{siswa}_{tp}"
     */
    public function proses(int $subjectId, int $classroomId, int $tahun, int $smt): Collection
    {
        return $this->baris('proses', $subjectId, $classroomId, $tahun, $smt)
            ->keyBy(fn (NilaiGuru $n) => $n->student_id.'_'.$n->tujuan_pembelajaran_id);
    }

    /**
     * @return Collection<int, NilaiGuru> kunci id siswa
     */
    public function sumatif(string $jenis, int $subjectId, int $classroomId, int $tahun, int $smt): Collection
    {
        return $this->baris($jenis, $subjectId, $classroomId, $tahun, $smt)->keyBy('student_id');
    }

    /**
     * Rerata nilai praktik terpenilaian pada mapel × kelas periode ini.
     *
     * @return Collection<int, float> kunci id siswa
     */
    public function praktikRerata(int $subjectId, int $classroomId, int $tahun, int $smt): Collection
    {
        return PraktikHasil::query()
            ->whereIn('praktik_id', $this->praktikIds($subjectId, $classroomId, $tahun, $smt))
            ->where('status_penilaian', 'sudah_dinilai')
            ->whereNotNull('nilai_akhir')
            ->get(['siswa_id', 'nilai_akhir'])
            ->groupBy('siswa_id')
            ->map(fn (Collection $r) => round((float) $r->avg('nilai_akhir'), 2));
    }

    /**
     * Rerata formatif / sumatif LM per siswa beserta kalimat & nilai TP tertinggi/terendah
     * untuk deskripsi capaian kompetensi e-Rapor Kemendikbud.
     *
     * @return Collection<int, array{rerata: float, tertinggi: ?string, terendah: ?string, nilai_tertinggi: ?float, nilai_terendah: ?float}>
     */
    public function formatifRerata(int $subjectId, int $classroomId, int $tahun, int $smt): Collection
    {
        return $this->tanya('proses', $subjectId, $classroomId, $tahun, $smt)
            ->with('capaian')
            ->get()
            ->groupBy('student_id')
            ->map(function (Collection $baris) {
                $urutan = $baris->sortBy('nilai')->values();
                $rowRendah = $urutan->first();
                $rowTinggi = $urutan->last();
                $terendah = $rowRendah?->capaian?->deskripsi;
                $tertinggi = $rowTinggi?->capaian?->deskripsi;

                return [
                    'rerata' => round((float) $baris->avg('nilai'), 2),
                    'tertinggi' => $tertinggi !== null ? $this->ringkas($tertinggi) : null,
                    'terendah' => $terendah !== null ? $this->ringkas($terendah) : null,
                    'nilai_tertinggi' => $rowTinggi !== null ? round((float) $rowTinggi->nilai, 2) : null,
                    'nilai_terendah' => $rowRendah !== null ? round((float) $rowRendah->nilai, 2) : null,
                ];
            });
    }

    /**
     * Ringkasan lengkap satu mapel × kelas: komponen, nilai akhir, predikat, deskripsi.
     * Bobot rapor dibaca dari baris 'akhir' yang tersimpan, kecuali pemanggil memberikannya
     * — saat menyimpan, bobot pilihan guru belum ada di ledger.
     *
     * @param  array<string, int>|null  $bobot
     * @return Collection<int, array<string, mixed>> kunci id siswa
     */
    public function rekap(int $subjectId, int $classroomId, int $tahun, int $smt, ?array $bobot = null): Collection
    {
        $proses = $this->formatifRerata($subjectId, $classroomId, $tahun, $smt);
        $sts = $this->sumatif('sts', $subjectId, $classroomId, $tahun, $smt);
        $sas = $this->sumatif('sas', $subjectId, $classroomId, $tahun, $smt);
        $akhir = $this->sumatif('akhir', $subjectId, $classroomId, $tahun, $smt);
        $praktik = $this->praktikRerata($subjectId, $classroomId, $tahun, $smt);

        return $this->siswa($classroomId)
            ->keyBy('id')
            ->map(function ($siswa) use ($proses, $sts, $sas, $akhir, $praktik, $bobot) {
                $bobotSiswa = $bobot ?? $this->bobot((int) $siswa->id, $akhir);

                $komponen = [
                    'proses' => $proses[$siswa->id]['rerata'] ?? null,
                    'sts' => isset($sts[$siswa->id]) ? (float) $sts[$siswa->id]->nilai : null,
                    'sas' => isset($sas[$siswa->id]) ? (float) $sas[$siswa->id]->nilai : null,
                    'praktik' => $praktik[$siswa->id] ?? null,
                ];

                $na = $this->hitungNilaiAkhir($komponen, $bobotSiswa);
                $tpTinggi = $proses[$siswa->id]['tertinggi'] ?? null;
                $tpRendah = $proses[$siswa->id]['terendah'] ?? null;
                $nilaiTinggi = $proses[$siswa->id]['nilai_tertinggi'] ?? null;
                $nilaiRendah = $proses[$siswa->id]['nilai_terendah'] ?? null;
                $desk = NilaiGuru::deskripsiTerpisah($tpTinggi, $tpRendah, $nilaiTinggi, $nilaiRendah);

                return [
                    'siswa' => $siswa,
                    'bobot' => $bobotSiswa,
                    'komponen' => $komponen,
                    'tertinggi' => $tpTinggi,
                    'terendah' => $tpRendah,
                    'nilai_tertinggi' => $nilaiTinggi,
                    'nilai_terendah' => $nilaiRendah,
                    'deskripsi_tinggi' => $desk['tinggi'],
                    'deskripsi_rendah' => $desk['rendah'],
                    'sts_row' => $sts[$siswa->id] ?? null,
                    'sas_row' => $sas[$siswa->id] ?? null,
                    'akhir_row' => $akhir[$siswa->id] ?? null,
                    'nilai_akhir' => $na,
                    'nilai_rapor' => $na === null ? null : (int) round($na, 0),
                    'predikat' => $na === null ? null : NilaiGuru::predikat($na),
                ];
            });
    }

    /**
     * Nilai akhir dari pembobotan. Komponen yang tidak ada datanya mengeluarkan bobotnya
     * juga — siswa yang kelasnya tidak punya praktik tidak boleh dihukum 0 pada 20% bobot.
     *
     * @param  array<string, float|null>  $komponen
     * @param  array<string, int>  $bobot
     */
    public function hitungNilaiAkhir(array $komponen, array $bobot): ?float
    {
        $total = 0.0;
        $bobotPakai = 0;

        foreach (['proses', 'sts', 'sas', 'praktik'] as $jenis) {
            $nilai = $komponen[$jenis] ?? null;

            if ($nilai === null || (int) ($bobot[$jenis] ?? 0) <= 0) {
                continue;
            }

            $total += $nilai * (int) $bobot[$jenis];
            $bobotPakai += (int) $bobot[$jenis];
        }

        if ($bobotPakai === 0) {
            return null;
        }

        return round($total / $bobotPakai, 2);
    }

    /**
     * @return array<string, int>
     */
    public function bobot(int $studentId, Collection $akhirRow): array
    {
        $tersimpan = $akhirRow[$studentId] ?? null;

        if ($tersimpan === null) {
            return self::BOBOT_DEFAULT;
        }

        return [
            'proses' => (int) $tersimpan->bobot_proses,
            'sts' => (int) $tersimpan->bobot_sts,
            'sas' => (int) $tersimpan->bobot_sas,
            'praktik' => (int) $tersimpan->bobot_praktik,
        ];
    }

    /**
     * @return Collection<int, Student>
     */
    public function siswa(int $classroomId): Collection
    {
        return Student::query()
            ->where('classroom_id', $classroomId)
            ->orderBy('name')
            ->get();
    }

    /**
     * Jumlah siswa yang sudah punya nilai pada jenis tertentu — dipakai persen progres.
     */
    public function terisi(string $jenis, int $subjectId, int $classroomId, int $tahun, int $smt): int
    {
        return $this->baris($jenis, $subjectId, $classroomId, $tahun, $smt)
            ->pluck('student_id')
            ->unique()
            ->count();
    }

    /**
     * @return Builder<NilaiGuru>
     */
    private function tanya(string $jenis, int $subjectId, int $classroomId, int $tahun, int $smt): Builder
    {
        return NilaiGuru::query()
            ->where('jenis', $jenis)
            ->where('subject_id', $subjectId)
            ->where('classroom_id', $classroomId)
            ->where('academic_year_id', $tahun)
            ->where('academic_semester_id', $smt);
    }

    /**
     * @return Collection<int, NilaiGuru>
     */
    private function baris(string $jenis, int $subjectId, int $classroomId, int $tahun, int $smt): Collection
    {
        return $this->tanya($jenis, $subjectId, $classroomId, $tahun, $smt)->get();
    }

    /**
     * @return Collection<int, int>
     */
    private function praktikIds(int $subjectId, int $classroomId, int $tahun, int $smt): Collection
    {
        return Praktik::query()
            ->where('mapel_id', $subjectId)
            ->where('kelas_id', $classroomId)
            ->when($tahun > 0, fn ($q) => $q->where('academic_year_id', $tahun))
            ->when($smt > 0, fn ($q) => $q->where('academic_semester_id', $smt))
            ->pluck('id');
    }

    private function ringkas(string $teks): string
    {
        $teks = trim(preg_replace('/\s+/u', ' ', $teks) ?? $teks);

        return mb_strlen($teks) > 260 ? rtrim(mb_substr($teks, 0, 260)) : $teks;
    }
}
