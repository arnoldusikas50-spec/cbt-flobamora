<?php

namespace App\Services;

use App\Models\PraktikHasil;

/**
 * Kemiripan jawaban antar siswa (port checkPlagiarism CI4).
 *
 * CI4 memuat seluruh jawaban kelas lalu menghitung similar_text secara sinkron di
 * request submit, sehingga kelas besar membuat pengumpulan terakhir siswa menggantung.
 * Di sini jumlah perbandingan dibatasi dan hanya jawaban yang sudah dikumpulkan yang
 * dipakai sebagai pembanding.
 */
class PraktikPlagiasiService
{
    /**
     * @return array{status: string, persentase: float}
     */
    public function periksa(PraktikHasil $hasil): array
    {
        $teks = $this->normalisasi((string) $hasil->jawaban_teks);
        $minimum = (int) config('cbt.praktik.plagiasi_min_karakter', 40);

        if (mb_strlen($teks) < $minimum) {
            return ['status' => 'belum_diperiksa', 'persentase' => 0.0];
        }

        $pembanding = PraktikHasil::query()
            ->where('praktik_id', $hasil->praktik_id)
            ->where('id', '!=', $hasil->id)
            ->where('status_pengerjaan', 'selesai')
            ->whereNotNull('jawaban_teks')
            ->orderByDesc('waktu_submit')
            ->limit((int) config('cbt.praktik.plagiasi_banding', 25))
            ->pluck('jawaban_teks');

        $tertinggi = 0.0;

        foreach ($pembanding as $lain) {
            $lain = $this->normalisasi((string) $lain);

            if (mb_strlen($lain) < $minimum) {
                continue;
            }

            similar_text($teks, $lain, $persen);
            $tertinggi = max($tertinggi, (float) $persen);
        }

        return [
            'status' => match (true) {
                $tertinggi > 80.0 => 'terindikasi',
                $tertinggi > 50.0 => 'dicurigai',
                default => 'aman',
            },
            'persentase' => round($tertinggi, 2),
        ];
    }

    private function normalisasi(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($teks)));
    }
}
