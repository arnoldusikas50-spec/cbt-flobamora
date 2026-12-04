<?php

namespace App\Support;

/**
 * Linter lokal untuk rumusan Tujuan Pembelajaran — berjalan di sisi Laravel,
 * bukan AI, supaya peringatan konsisten dan tidak memakan token.
 *
 * Aturannya menyalin kaidah penulisan TP (satu kompetensi + satu lingkup materi,
 * KKO operasional, bahasa ringkas) dari panduan generator CP 046. Hasilnya hanya
 * peringatan untuk ditinjau guru — bukan penolakan otomatis.
 */
class TujuanLinter
{
    /** KKO yang dihindari karena tidak terukur (kaidah penulisan TP). */
    private const KKO_LEMAH = [
        'memahami', 'mengetahui', 'mengerti', 'menyadari', 'menghayati', 'mengenal',
    ];

    /** KKO operasional umum yang diharapkan memulai rumusan TP. */
    private const KKO_AWAL = [
        'menganalisis', 'menjelaskan', 'menyusun', 'membuat', 'mendemonstrasikan',
        'membandingkan', 'mengevaluasi', 'mengidentifikasi', 'mengklasifikasikan',
        'merumuskan', 'merancang', 'melaksanakan', 'menerapkan', 'menggunakan',
        'memecahkan', 'menghitung', 'mendeskripsikan', 'menafsirkan', 'menyimpulkan',
        'menguji', 'menguji coba', 'memverifikasi', 'menelaah', 'menelaahi',
        'menemukan', 'menentukan', 'menyajikan', 'mengomunikasikan', 'berdiskusi',
        'bekerja sama', 'menghargai', 'menunjukkan', 'menyampaikan', 'membaca',
        'menulis', 'berbicara', 'mendengar', 'mengamati', 'mencoba', 'menggambar',
        'menyanyikan', 'menari', 'bermain', 'mengolah', 'memproduksi', 'mempertanggungjawabkan',
    ];

    /**
     * Periksa satu rumusan TP dan kembalikan daftar peringatan (bisa kosong).
     *
     * @return array<int, string>
     */
    public static function periksa(string $tujuan, ?string $levelKognitif = null): array
    {
        $teks = trim(preg_replace('/\s+/u', ' ', strip_tags($tujuan)) ?? '');

        if ($teks === '') {
            return ['Rumusan TP kosong.'];
        }

        $peringatan = [];

        // KKO lemah di mana pun dalam kalimat.
        foreach (self::KKO_LEMAH as $lemah) {
            if (preg_match('/\b'.preg_quote($lemah, '/').'\b/iu', $teks)) {
                $peringatan[] = "Mengandung kata kerja tidak terukur \"{$lemah}\".";
                break;
            }
        }

        // Panjang: TP idealnya satu kalimat ringkas.
        $panjang = mb_strlen($teks);
        if ($panjang > 240) {
            $peringatan[] = "Terlalu panjang ({$panjang} karakter); pertimbangkan memecah atau mempersingkat.";
        }

        // Dua kompetensi: dua KKO operasional yang dihubungkan "dan".
        $jumlahKko = self::hitungKko($teks);
        if ($jumlahKko >= 2 && preg_match('/\bdan\b/iu', $teks)) {
            $peringatan[] = 'Kemungkinan memuat dua kompetensi yang digabung dengan "dan"; satu TP sebaiknya satu kompetensi.';
        }

        // Awalan: idealnya diawali KKO, bukan kata benda/frasa pengantar.
        $awal = mb_strtolower((string) strtok($teks, ' '));
        $awal = preg_replace('/[^a-z\s]/u', '', $awal) ?? $awal;
        $cocokAwal = false;
        foreach (self::KKO_AWAL as $kko) {
            if (str_starts_with($awal, $kko)) {
                $cocokAwal = true;
                break;
            }
        }
        if (! $cocokAwal && ! in_array($awal, ['siswa', 'peserta', 'murid', 'anak'], true)) {
            $peringatan[] = 'Tidak diawali kata kerja operasional (KKO) yang terukur.';
        }

        // Level kognitif vs KKO: heuristik kasar — kata analisis/mengevaluasi → C4+.
        if ($levelKognitif !== null && $levelKognitif !== '') {
            $tinggi = (bool) preg_match('/\b(menganalisis|mengevaluasi|menyimpulkan|menelaah|merumuskan|mengkritik)\b/iu', $teks);
            $rendahSaja = in_array($levelKognitif, ['C1', 'C2'], true);
            if ($tinggi && $rendahSaja) {
                $peringatan[] = "Level {$levelKognitif} tampak rendah untuk KKO analitis pada rumusan ini.";
            }
        }

        return array_values(array_unique($peringatan));
    }

    /**
     * Hitung kemunculan KKO operasional pada awal frasa kerja — dipakai deteksi
     * "dua kompetensi dalam satu TP". Bukan parser; cukup untuk peringatan.
     */
    private static function hitungKko(string $teks): int
    {
        $jumlah = 0;
        foreach (self::KKO_AWAL as $kko) {
            if (preg_match('/\b'.preg_quote($kko, '/').'\b/iu', $teks)) {
                $jumlah++;
            }
        }

        return $jumlah;
    }
}
