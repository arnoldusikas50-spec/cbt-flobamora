<?php

namespace App\Services;

/**
 * PengacakOpsi — pengacakan opsi PG/PGK per (attempt, soal).
 *
 * Huruf yang dilihat siswa adalah huruf TAMPILAN (A, B, C, ... mengikuti urutan
 * acak deterministik dari benih attempt–soal), sedangkan jawaban yang disimpan
 * dan dinilai selalu huruf KANONIK milik bank soal. Kunci jawaban, skor, dan
 * rekap tidak perlu tahu permutasinya, dan jawaban lama tetap sah walau
 * acakannya berubah.
 *
 * Pola acakan sama dengan KunciMenjodohkan::tampilanSiswa(): urutan diurutkan
 * lewat md5(benih|indeks) sehingga deterministik — reload halaman tidak
 * memindah-mindahkan opsi yang baru saja dibaca siswa.
 */
class PengacakOpsi
{
    /**
     * Opsi kanonik urut huruf: [['huruf' => 'A', 'teks' => '...', 'urut' => 0], ...].
     * Menerima assoc ('a'..'e' / 'A'..'E'), list berindeks, atau JSON string.
     *
     * @return array<int, array{huruf: string, teks: string, urut: int}>
     */
    public static function kanonik(mixed $opsi): array
    {
        if (! is_array($opsi)) {
            if (! is_string($opsi) || trim($opsi) === '') {
                return [];
            }
            $decoded = json_decode($opsi, true);
            $opsi = is_array($decoded) ? $decoded : [];
        }

        $items = [];
        $i = 0;
        foreach ($opsi as $kode => $teks) {
            $huruf = is_int($kode)
                ? self::hurufPosisi($i)
                : strtoupper(trim((string) $kode));
            $i++;

            if (is_array($teks)) {
                $teks = $teks['label'] ?? $teks['teks'] ?? '';
            }
            $teks = trim(strip_tags((string) $teks));

            if ($teks === '') {
                continue;
            }

            if ($huruf === '') {
                $huruf = self::hurufPosisi(count($items));
            }

            $items[] = ['huruf' => $huruf, 'teks' => $teks, 'urut' => count($items)];
        }

        usort($items, static function (array $a, array $b): int {
            $pa = self::posisiHuruf($a['huruf']);
            $pb = self::posisiHuruf($b['huruf']);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return $a['urut'] <=> $b['urut'];
        });

        // 'urut' dihitung ulang setelah sortir agar indeks array = urutan kanonik.
        return array_values(array_map(
            static fn (array $item, int $idx): array => ['huruf' => $item['huruf'], 'teks' => $item['teks'], 'urut' => $idx],
            $items,
            array_keys($items)
        ));
    }

    /**
     * Payload `options` untuk layar siswa: huruf TAMPILAN A, B, C, ... berurutan
     * mengikuti posisi acak, teks mengikuti huruf kanoniknya. Mengembalikan null
     * bila opsi terlalu sedikit untuk diacak — pemanggil memakai bentuk mentah.
     *
     * @return array<string, string>|null
     */
    public static function opsiTampil(mixed $opsi, string $benih): ?array
    {
        $k = self::kanonik($opsi);

        if (count($k) < 2) {
            return null;
        }

        $tampil = [];
        foreach (self::urutanAcak($k, $benih) as $posisi => $indeks) {
            $tampil[self::hurufPosisi($posisi)] = $k[$indeks]['teks'];
        }

        return $tampil;
    }

    /**
     * Jawaban huruf TAMPILAN -> huruf KANONIK (skalar PG atau daftar PGK).
     */
    public static function keKanonik(mixed $jawab, mixed $opsi, string $benih): mixed
    {
        return self::petakan($jawab, $opsi, $benih, false);
    }

    /**
     * Jawaban huruf KANONIK tersimpan -> huruf TAMPILAN untuk payload siswa.
     */
    public static function keTampilan(mixed $jawab, mixed $opsi, string $benih): mixed
    {
        return self::petakan($jawab, $opsi, $benih, true);
    }

    /**
     * @return array<int, int> indeks kanonik pada tiap posisi tampilan
     */
    private static function urutanAcak(array $kanonik, string $benih): array
    {
        $urutan = array_keys($kanonik);

        if (count($urutan) > 1) {
            usort($urutan, static fn (int $a, int $b): int => strcmp(md5($benih.'|opsi|'.$a), md5($benih.'|opsi|'.$b)));
        }

        return $urutan;
    }

    private static function petakan(mixed $jawab, mixed $opsi, string $benih, bool $keTampilan): mixed
    {
        if (is_string($jawab)) {
            $decoded = json_decode($jawab, true);
            if (is_array($decoded)) {
                return self::petakan($decoded, $opsi, $benih, $keTampilan);
            }

            return self::hurufArah(strtoupper(trim($jawab)), $opsi, $benih, $keTampilan);
        }

        if (is_array($jawab)) {
            $hasil = [];
            foreach ($jawab as $kunci => $nilai) {
                // Hanya nilai satu huruf yang dipetakan — bentuk non-PG (map
                // pgkk/jodohkan, region hotspot) tidak disentuh.
                $hasil[$kunci] = is_string($nilai) && preg_match('/^[A-Za-z]$/', trim($nilai))
                    ? self::hurufArah(strtoupper(trim($nilai)), $opsi, $benih, $keTampilan)
                    : $nilai;
            }

            return $hasil;
        }

        return $jawab;
    }

    /**
     * Satu huruf: TAMPILAN -> KANONIK ($keTampilan = false) atau sebaliknya.
     * Huruf di luar jangkauan opsi dikembalikan apa adanya.
     */
    private static function hurufArah(string $huruf, mixed $opsi, string $benih, bool $keTampilan): string
    {
        $k = self::kanonik($opsi);
        $urutan = self::urutanAcak($k, $benih);
        $posisi = self::posisiHuruf($huruf);

        if ($posisi === null) {
            return $huruf;
        }

        if (! $keTampilan) {
            // huruf tampilan -> indeks kanonik -> huruf kanonik
            $indeks = $urutan[$posisi] ?? null;

            return $indeks === null ? $huruf : $k[$indeks]['huruf'];
        }

        // huruf kanonik -> indeks kanonik -> posisi tampilan -> huruf tampilan
        foreach ($k as $indeks => $item) {
            if ($item['huruf'] === $huruf) {
                $posisiTampil = array_search($indeks, $urutan, true);

                return $posisiTampil === false ? $huruf : self::hurufPosisi($posisiTampil);
            }
        }

        return $huruf;
    }

    private static function posisiHuruf(string $huruf): ?int
    {
        return preg_match('/^[A-Z]$/', $huruf) === 1 ? ord($huruf) - 65 : null;
    }

    private static function hurufPosisi(int $posisi): string
    {
        return $posisi < 26 ? chr(65 + $posisi) : (string) ($posisi + 1);
    }
}
