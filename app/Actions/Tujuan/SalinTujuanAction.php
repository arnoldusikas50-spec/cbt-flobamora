<?php

namespace App\Actions\Tujuan;

use App\Models\AcademicSemester;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Salin seluruh TP satu mapel dari semester lain — padanan CI4 `copyFrom()`.
 *
 * Rumusan yang sudah ada di semester tujuan dilewati (pencocokan teks, bukan kode) supaya
 * menekan tombol "Salin" dua kali tidak menggandakan seluruh daftar.
 *
 * @return array{copied: int, skipped: int, message: string}
 */
class SalinTujuanAction extends AksiTujuan
{
    /**
     * @return array{copied: int, skipped: int, message: string}
     */
    public function execute(Teacher $guru, int $subjectId, int $semesterAsal): array
    {
        if ($subjectId <= 0 || $semesterAsal <= 0) {
            throw new InvalidArgumentException('Mapel dan Semester asal wajib dipilih.');
        }

        $target = $this->tujuan->periode()['semester'];

        if ($target === $semesterAsal) {
            throw new InvalidArgumentException('Semester asal dan semester tujuan sama.');
        }

        $asal = TujuanPembelajaran::query()
            ->tp()
            ->where('teacher_id', $guru->id)
            ->where('mapel_id', $subjectId)
            ->semesterEfektif($semesterAsal)
            ->orderBy('kode')
            ->get();

        if ($asal->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada TP ditemukan pada semester asal.');
        }

        $sudahAda = $this->tujuan->teksTujuan($guru, $target, $subjectId, null);

        $tersalin = 0;
        $dilewati = 0;

        // Tahun mengikuti semester tujuan, bukan tahun baris asal: menyalin lintas tahun
        // tanpa ini menulis pasangan tahun–semester yang tidak ada di master.
        $tahunTarget = AcademicSemester::tahunDariSemester($target);

        DB::transaction(function () use ($guru, $asal, &$sudahAda, $subjectId, $target, $tahunTarget, &$tersalin, &$dilewati) {
            foreach ($asal as $sumber) {
                $teks = mb_strtolower(trim((string) $sumber->deskripsi));

                if (in_array($teks, $sudahAda, true)) {
                    $dilewati++;

                    continue;
                }

                // Kode boleh sama di semester lain, tapi tidak di semester yang sama:
                // bila sudah terpakai, ambil nomor berikutnya daripada menabrak indeks unik.
                $kode = $this->pakaiKode($guru, $sumber, $target);

                TujuanPembelajaran::create([
                    'teacher_id' => $guru->id,
                    'mapel_id' => $subjectId,
                    'cp_id' => $sumber->cp_id,
                    'academic_year_id' => $tahunTarget ?? $sumber->academic_year_id,
                    'academic_semester_id' => $target,
                    'tingkat' => $sumber->tingkat,
                    'fase' => $sumber->fase,
                    'kode' => $kode,
                    'kode_cp' => $sumber->kode_cp,
                    'elemen_cp' => $sumber->elemen_cp,
                    'deskripsi' => $sumber->deskripsi,
                    'tp_sikap' => $sumber->tp_sikap,
                    'tp_keterampilan' => $sumber->tp_keterampilan,
                    'level_kognitif' => $sumber->level_kognitif,
                    'materi_pokok' => $sumber->materi_pokok,
                    'dimensi_profil' => $sumber->dimensi_profil,
                    'kriteria_ketercapaian' => $sumber->kriteria_ketercapaian,
                    'kktp_rubrik' => $sumber->kktp_rubrik,
                    'pengalaman_belajar' => $sumber->pengalaman_belajar,
                    'is_active' => true,
                    // Salinan ke semester lain diperlakukan sebagai TP baru:
                    // kembali ke draft agar tidak membawa status approved
                    // tanpa peninjauan ulang (konsisten dengan duplikasi).
                    'status' => 'draft',
                    'atp_semester_id' => null,
                    'urutan' => null,
                    'jp' => null,
                ]);

                $sudahAda[] = $teks;
                $tersalin++;
            }
        });

        $pesan = "{$tersalin} TP berhasil disalin ke semester aktif";

        if ($dilewati > 0) {
            $pesan .= " ({$dilewati} duplikat dilewati)";
        }

        return ['copied' => $tersalin, 'skipped' => $dilewati, 'message' => $pesan];
    }

    private function pakaiKode(Teacher $guru, TujuanPembelajaran $sumber, int $target): string
    {
        $kode = trim((string) $sumber->kode);
        $tingkat = (int) ($sumber->tingkat ?? 0);

        if ($kode === '') {
            return $this->tujuan->kodeBerikut($guru, (int) $sumber->mapel_id, $target, $tingkat);
        }

        $terpakai = TujuanPembelajaran::query()
            ->tp()
            ->where('teacher_id', $guru->id)
            ->semesterEfektif($target)
            ->where('mapel_id', (int) $sumber->mapel_id)
            ->where('kode', $kode)
            ->exists();

        return $terpakai
            ? $this->tujuan->kodeBerikut($guru, (int) $sumber->mapel_id, $target, $tingkat)
            : $kode;
    }
}
