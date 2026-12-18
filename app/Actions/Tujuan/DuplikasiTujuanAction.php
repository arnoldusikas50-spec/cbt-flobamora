<?php

namespace App\Actions\Tujuan;

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;

/**
 * Gandakan satu TP — padanan CI4 `duplicate()`.
 */
class DuplikasiTujuanAction extends AksiTujuan
{
    public function execute(Teacher $guru, int $tujuanId): TujuanPembelajaran
    {
        $asal = $this->milikGuru($guru, $tujuanId);

        $kode = $asal->kode !== null && $asal->kode !== '' ? $asal->kode.'-COPY' : 'TP-COPY';

        // Kolom kode hanya 20 karakter; kode hasil duplikasi dipangkas, bukan dibiarkan
        // menembus batas dan melempar error ke pengguna.
        $kode = $this->kodeKosong(mb_substr($kode, 0, 20), $asal);

        $baru = TujuanPembelajaran::create([
            'teacher_id' => $guru->id,
            'mapel_id' => $asal->mapel_id,
            'cp_id' => $asal->cp_id,
            'academic_year_id' => $asal->academic_year_id,
            'academic_semester_id' => $asal->academic_semester_id,
            'tingkat' => $asal->tingkat,
            'fase' => $asal->fase,
            'kode' => $kode,
            'kode_cp' => $asal->kode_cp,
            'elemen_cp' => $asal->elemen_cp,
            'deskripsi' => $asal->deskripsi.' (Salinan)',
            'tp_sikap' => $asal->tp_sikap,
            'tp_keterampilan' => $asal->tp_keterampilan,
            'level_kognitif' => $asal->level_kognitif,
            'materi_pokok' => $asal->materi_pokok,
            'dimensi_profil' => $asal->dimensi_profil,
            'kriteria_ketercapaian' => $asal->kriteria_ketercapaian,
            'kktp_rubrik' => $asal->kktp_rubrik,
            'pengalaman_belajar' => $asal->pengalaman_belajar,
            'is_active' => true,
            // Salinan bukan TP baru yang siap dipakai: kembalikan ke draft dan
            // lepaskan alokasi ATP agar tidak menggelembungkan cakupan/ATP.
            'status' => 'draft',
            'urutan' => null,
            'jp' => null,
            'atp_semester_id' => null,
        ]);

        return $baru;
    }

    /**
     * Menekan tombol "Gandakan" dua kali pada TP yang sama menghasilkan baris kedua, jadi
     * kode dipanggil ulang dengan angka buntut sampai bebas (CI4 menabrak dirinya sendiri
     * dengan dua "10.1-COPY").
     */
    private function kodeKosong(string $kode, TujuanPembelajaran $asal): string
    {
        $uji = $kode;

        for ($nomor = 2; $nomor <= 999; $nomor++) {
            $ada = TujuanPembelajaran::query()
                ->milikGuru((int) $asal->teacher_id)
                ->semesterEfektif((int) $asal->academic_semester_id)
                ->where('mapel_id', (int) $asal->mapel_id)
                ->where('kode', $uji)
                ->exists();

            if (! $ada) {
                break;
            }

            $suffix = (string) $nomor;
            $uji = mb_substr($kode, 0, max(1, 20 - mb_strlen($suffix))).$suffix;
        }

        return $uji;
    }
}
