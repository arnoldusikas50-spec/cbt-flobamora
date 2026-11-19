<?php

namespace App\Services;

/**
 * Bentuk data butir Benar/Salah per pernyataan (pgkk), satu sumber kebenaran untuk
 * editor bank soal, layar ujian siswa, remedial, API, dan layar penilaian.
 *
 * Dua bentuk kunci beredar di basis data:
 *  1. Peta huruf — `['A' => 'B', 'B' => 'S']`, ditulis editor dan sesuai `jawaban_pgkk`
 *     CI4. Ini bentuk kanonik karena huruf mengikat kunci ke pernyataan yang tepat.
 *  2. Daftar posisional — `['B', 'S', 'B']`, hasil perpindahan data lama yang kehilangan
 *     hurufnya. Dibaca berurutan mengikuti urutan opsi supaya butir lama masih bisa dinilai.
 *
 * Pernyataan tanpa kunci yang sah tetap ditampilkan, dengan `kunci = null`, supaya
 * layar penilaian melihat butir yang tidak bisa dinilai alih-alih jawaban siswa yang
 * diam-diam bernilai nol.
 */
class KunciBenarSalah
{
    /**
     * @return array<int, array{kode: string, teks: string, kunci: ?string}>
     */
    public static function pernyataan(mixed $opsi, mixed $kunci): array
    {
        $huruf = self::hurufOpsi($opsi);
        $petaKunci = self::petaKunci($kunci, array_keys($huruf));

        $hasil = [];
        foreach ($huruf as $kode => $teks) {
            if (trim(strip_tags((string) $teks)) === '') {
                continue;
            }

            $hasil[] = [
                'kode' => $kode,
                'teks' => (string) $teks,
                'kunci' => $petaKunci[$kode] ?? null,
            ];
        }

        return $hasil;
    }

    /**
     * Bentuk butir untuk layar ujian siswa: pernyataan + jawaban yang sudah tersimpan.
     * Kunci TIDAK ikut terkirim (PRD 9.3).
     *
     * @return array{pernyataan: array<int, array{kode: string, teks: string}>, terpilih: array<string, string>, total: int}
     */
    public static function tampilanSiswa(array $pernyataan, mixed $terjawab): array
    {
        $kodeSah = [];
        foreach ($pernyataan as $satu) {
            $kodeSah[$satu['kode']] = true;
        }

        $terpilih = [];
        foreach (self::petaJawaban($terjawab) as $kode => $nilai) {
            if (isset($kodeSah[$kode])) {
                $terpilih[$kode] = $nilai;
            }
        }

        return [
            'pernyataan' => array_map(static fn (array $satu): array => [
                'kode' => $satu['kode'],
                'teks' => $satu['teks'],
            ], $pernyataan),
            'terpilih' => $terpilih,
            'total' => count($pernyataan),
        ];
    }

    /**
     * Tinjauan per pernyataan untuk layar penilaian: nilai siswa beside kunci.
     *
     * @return array{pernyataan: array<int, array{kode: string, teks: string, dinilai: ?string, kunci: ?string, benar: bool}>, total_benar: int, total: int}
     */
    public static function tinjauan(mixed $opsi, mixed $kunci, mixed $terjawab): array
    {
        $pernyataan = self::pernyataan($opsi, $kunci);
        $terpilih = self::petaJawaban($terjawab);

        $rows = [];
        $benar = 0;

        foreach ($pernyataan as $satu) {
            $dinilai = $terpilih[$satu['kode']] ?? null;
            $cocok = $dinilai !== null && $satu['kunci'] !== null && $dinilai === $satu['kunci'];

            if ($cocok) {
                $benar++;
            }

            $rows[] = [
                'kode' => $satu['kode'],
                'teks' => trim(preg_replace('/\s+/u', ' ', strip_tags($satu['teks']))),
                'dinilai' => $dinilai,
                'kunci' => $satu['kunci'],
                'benar' => $cocok,
            ];
        }

        return [
            'pernyataan' => $rows,
            'total_benar' => $benar,
            'total' => count($rows),
        ];
    }

    /**
     * Nilai Benar/Salah dalam segala ejaan yang pernah dipakai sistem lama.
     * Mengembalikan huruf besar 'B'/'S', atau null bila bukan keduanya.
     */
    public static function normalisasi(mixed $nilai): ?string
    {
        if (is_bool($nilai)) {
            return $nilai ? 'B' : 'S';
        }

        $v = strtolower(trim(strip_tags((string) $nilai)));

        if (in_array($v, ['1', 'true', 'benar', 'b', 'ya', 'y'], true)) {
            return 'B';
        }

        if (in_array($v, ['0', 'false', 'salah', 's', 'tidak', 'n', 'no'], true)) {
            return 'S';
        }

        return null;
    }

    /**
     * Opsi per huruf A–E, termasuk opsi impor lama yang tersimpan sebagai daftar.
     *
     * @return array<string, string>
     */
    private static function hurufOpsi(mixed $opsi): array
    {
        if (! is_array($opsi)) {
            $decoded = self::uraikan($opsi);
            $opsi = $decoded;
        }

        $huruf = [];
        $i = 0;

        foreach ((array) $opsi as $kode => $teks) {
            if (is_int($kode)) {
                $kode = self::kodeHuruf($i);
                $i++;
            } else {
                $kode = strtoupper(trim((string) $kode));
                $i++;
            }

            if ($kode === '') {
                continue;
            }

            $huruf[$kode] = is_array($teks) ? json_encode($teks, JSON_UNESCAPED_UNICODE) : (string) $teks;
        }

        return $huruf;
    }

    /**
     * Kunci → peta huruf, menerima bentuk peta maupun daftar posisional.
     *
     * @param  array<int, string>  $hurufTerurut
     * @return array<string, string>
     */
    private static function petaKunci(mixed $kunci, array $hurufTerurut): array
    {
        $arr = self::uraikan($kunci);

        if ($arr === []) {
            return [];
        }

        if (isset($arr['jawaban']) && is_array($arr['jawaban'])) {
            $arr = $arr['jawaban'];
        }

        $peta = [];

        if (array_is_list($arr)) {
            foreach ($arr as $i => $nilai) {
                $kode = $hurufTerurut[$i] ?? self::kodeHuruf($i);
                $normal = self::normalisasi($nilai);

                if ($normal !== null) {
                    $peta[$kode] = $normal;
                }
            }

            return $peta;
        }

        foreach ($arr as $kode => $nilai) {
            $kode = strtoupper(trim((string) $kode));
            $normal = self::normalisasi($nilai);

            if ($kode !== '' && $normal !== null) {
                $peta[$kode] = $normal;
            }
        }

        return $peta;
    }

    /**
     * Jawaban siswa → peta huruf. Kunci dinormalkan ke 'B'/'S' supaya penilaian tidak
     * bergantung pada bagaimana klien menuliskan nilainya.
     *
     * @return array<string, string>
     */
    public static function petaJawaban(mixed $jawab): array
    {
        return self::petaKunci($jawab, []);
    }

    /**
     * @return array<int|string, mixed>
     */
    private static function uraikan(mixed $nilai): array
    {
        if (is_array($nilai)) {
            return $nilai;
        }

        if (is_string($nilai) && $nilai !== '') {
            $decoded = json_decode($nilai, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            // Kunci lama ada yang disimpan sebagai CSV "B,S,B".
            $pecah = preg_split('/[,\s]+/', trim($nilai), -1, PREG_SPLIT_NO_EMPTY);

            return $pecah === false ? [] : $pecah;
        }

        return [];
    }

    private static function kodeHuruf(int $posisi): string
    {
        return $posisi < 26 ? chr(65 + $posisi) : (string) ($posisi + 1);
    }
}
