<?php

namespace App\Support;

/**
 * Sumber kebenaran tunggal untuk kategori bank survei, dimensi Profil Lulusan 2026
 * (Survei Karakter), aspek Sulingjar, serta preset skala jawaban reflektif.
 */
final class SurveiDimensi
{
    public const KATEGORI_REGULER = 'reguler';

    public const KATEGORI_KARAKTER = 'survei_karakter';

    public const KATEGORI_SULINGJAR = 'sulingjar';

    /**
     * Daftar kategori bank soal.
     *
     * @return array<string, string>
     */
    public static function kategoriOptions(): array
    {
        return [
            self::KATEGORI_REGULER => 'Ujian Reguler (Kognitif / Benar-Salah)',
            self::KATEGORI_KARAKTER => 'Survei Karakter (Profil Lulusan 2026)',
            self::KATEGORI_SULINGJAR => 'Survei Lingkungan Belajar (Sulingjar)',
        ];
    }

    public static function isSurveyKategori(?string $kategori): bool
    {
        return in_array(strtolower(trim((string) $kategori)), [self::KATEGORI_KARAKTER, self::KATEGORI_SULINGJAR], true);
    }

    public static function labelKategori(?string $kategori): string
    {
        return self::kategoriOptions()[strtolower(trim((string) $kategori))] ?? 'Ujian Reguler';
    }

    /**
     * 8 Dimensi Profil Lulusan (Juknis TKA & AN 2026) untuk Survei Karakter.
     *
     * @return array<string, string>
     */
    public static function dimensiKarakter(): array
    {
        return [
            'keimanan_ketakwaan' => 'Keimanan dan Ketakwaan kepada Tuhan YME',
            'kewargaan' => 'Kewargaan',
            'penalaran_kritis' => 'Penalaran Kritis',
            'kreativitas' => 'Kreativitas',
            'kolaborasi' => 'Kolaborasi',
            'kemandirian' => 'Kemandirian',
            'kesehatan' => 'Kesehatan',
            'komunikasi' => 'Komunikasi',
        ];
    }

    /**
     * Aspek Survei Lingkungan Belajar (Sulingjar) mengacu Juknis AN 2026.
     *
     * @return array<string, string>
     */
    public static function dimensiSulingjar(): array
    {
        return [
            'kualitas_pembelajaran' => 'Kualitas Pembelajaran',
            'refleksi_pembelajaran' => 'Refleksi Pembelajaran',
            'kepemimpinan_instruksional' => 'Kepemimpinan Instruksional',
            'dukungan_guru' => 'Dukungan Guru',
            'iklim_keamanan' => 'Iklim Keamanan Sekolah',
            'kesetaraan_gender' => 'Kesetaraan Gender',
            'kebinekaan_inklusivitas' => 'Iklim Kebinekaan dan Inklusivitas',
            'lingkungan_fasilitas' => 'Lingkungan dan Fasilitas Belajar',
            'dukungan_orang_tua' => 'Dukungan Orang Tua dan Murid',
        ];
    }

    /**
     * Ambil daftar dimensi berdasarkan kategori bank.
     *
     * @return array<string, string>
     */
    public static function dimensiUntuk(string $kategori): array
    {
        return match (strtolower(trim($kategori))) {
            self::KATEGORI_KARAKTER => self::dimensiKarakter(),
            self::KATEGORI_SULINGJAR => self::dimensiSulingjar(),
            default => [],
        };
    }

    /**
     * Label satu dimensi lintas kategori.
     */
    public static function labelDimensi(?string $kode, ?string $kategori = null): string
    {
        if (! $kode) {
            return 'Umum';
        }

        $peta = $kategori
            ? self::dimensiUntuk($kategori)
            : (self::dimensiKarakter() + self::dimensiSulingjar());

        return $peta[$kode] ?? ucwords(str_replace('_', ' ', $kode));
    }

    /**
     * Preset skala jawaban standar (tanpa kunci benar/salah).
     * Nilai `indeks` dipakai hanya untuk pemetaan kecenderungan profil (1–4).
     *
     * @return array<string, array<string, array{label: string, indeks: int}>>
     */
    public static function presetOpsi(): array
    {
        return [
            'likert' => [
                'A' => ['label' => 'Sangat Tidak Setuju', 'indeks' => 1],
                'B' => ['label' => 'Tidak Setuju', 'indeks' => 2],
                'C' => ['label' => 'Setuju', 'indeks' => 3],
                'D' => ['label' => 'Sangat Setuju', 'indeks' => 4],
            ],
            'frekuensi' => [
                'A' => ['label' => 'Tidak Pernah', 'indeks' => 1],
                'B' => ['label' => 'Jarang', 'indeks' => 2],
                'C' => ['label' => 'Sering', 'indeks' => 3],
                'D' => ['label' => 'Selalu', 'indeks' => 4],
            ],
            'ya_tidak' => [
                'A' => ['label' => 'Tidak', 'indeks' => 1],
                'B' => ['label' => 'Ya', 'indeks' => 4],
            ],
        ];
    }

    /**
     * Kategori deskriptif profil berdasarkan rata-rata indeks (1.00 – 4.00).
     * Tidak memakai istilah Lulus / Tidak Lulus.
     *
     * @return array{kode: string, label: string, warna: string}
     */
    public static function kategoriProfil(float $rataRata): array
    {
        return match (true) {
            $rataRata >= 3.25 => ['kode' => 'membudaya', 'label' => 'Membudaya / Sangat Baik', 'warna' => 'emerald'],
            $rataRata >= 2.50 => ['kode' => 'berkembang', 'label' => 'Berkembang / Baik', 'warna' => 'sky'],
            $rataRata >= 1.75 => ['kode' => 'mulai_tampak', 'label' => 'Mulai Berkembang / Cukup', 'warna' => 'amber'],
            default => ['kode' => 'perlu_pendampingan', 'label' => 'Perlu Pendampingan', 'warna' => 'rose'],
        };
    }
}
