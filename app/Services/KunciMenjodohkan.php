<?php

namespace App\Services;

/**
 * Bentuk data butir menjodohkan, satu sumber kebenaran untuk layar ujian siswa,
 * editor bank soal, tabel butir, dan penilai.
 *
 * Ada tiga bentuk yang beredar di basis data:
 *  1. Matriks warisan CI4 — `answer_key = ['model','type','jawaban']` dengan baris
 *     pertama = ['#', nama kolom...] dan baris berikutnya = [nama baris, '1'/'0' per kolom].
 *     Dihasilkan oleh impor .docx dan `MigrateLegacyCbtData`.
 *  2. Pasangan editor — `['left' => [...], 'right' => [...]]`, ditulis `saveSoalAjax()`
 *     dan generator AI lama. `right` adalah JAWABAN tiap baris kiri, bukan kumpulan
 *     pilihan, dan boleh berisi beberapa nilai ("Pisau, Spatula").
 *  3. Daftar pasangan — `[['left' => .., 'right' => ..], ...]`, bentuk yang dipakai
 *     test penilai lama.
 *
 * Matriks adalah bentuk kanonik karena hanya ia yang menyimpan kumpulan pilihan dan
 * menandai satu baris boleh menjawab beberapa kolom. Bentuk 2 dan 3 dinormalkan ke
 * matriks saat dibaca sehingga butir lama tetap bisa dinilai tanpa migrasi.
 */
class KunciMenjodohkan
{
    /**
     * @return array{model:string,type:string,match_type:string,display_mode:string,kiri:array<int,string>,kanan:array<int,string>,kunci:array<int,array<int,string>>}
     */
    public static function normalisasi(mixed $kunci): array
    {
        $kosong = [
            'model' => '1',
            'type' => 'radio',
            'match_type' => 'one_to_one',
            'display_mode' => 'line',
            'kiri' => [],
            'kanan' => [],
            'kunci' => [],
        ];

        $arr = self::uraikan($kunci);

        if ($arr === []) {
            return $kosong;
        }

        $displayMode = in_array((string) ($arr['display_mode'] ?? ''), ['line', 'table'], true)
            ? (string) $arr['display_mode']
            : 'line';
        $matchTypeDeklarasi = (string) ($arr['match_type'] ?? '');

        $matriks = $arr['jawaban'] ?? $arr['tabel'] ?? null;

        if (! is_array($matriks) && self::kelihatanMatriks($arr)) {
            $matriks = $arr;
        }

        if (is_array($matriks) && count($matriks) >= 2) {
            $hasil = self::dariMatriks($matriks, (string) ($arr['type'] ?? ''));
            if (in_array($matchTypeDeklarasi, ['one_to_one', 'one_to_many'], true)) {
                $hasil['match_type'] = $matchTypeDeklarasi;
                $hasil['type'] = $matchTypeDeklarasi === 'one_to_many' ? 'checkbox' : 'radio';
            }
            $hasil['display_mode'] = $displayMode;

            return $hasil;
        }

        if (self::adalahDaftarPasangan($arr)) {
            $hasil = self::dariPasanganList($arr);
            $hasil['display_mode'] = $displayMode;

            return $hasil;
        }

        if (array_key_exists('left', $arr) || array_key_exists('right', $arr)) {
            $hasil = self::dariPasangan(
                array_values((array) ($arr['left'] ?? [])),
                array_values((array) ($arr['right'] ?? []))
            );
            $hasil['display_mode'] = $displayMode;

            return $hasil;
        }

        return $kosong;
    }

    /**
     * Matriks kanonik dari pasangan kiri-kanan versi editor, untuk ditulis ke
     * `answer_key`. Kumpulan kanannya adalah teks jawaban yang unik, jadi butir
     * buatan guru bisa dinilai dengan aturan yang sama dengan butir impor.
     *
     * @param  array<int, string>  $kiri
     * @param  array<int, string>  $kanan
     * @param  array<int, string>  $poolKananOpsional  Daftar seluruh pilihan kanan (termasuk pengecoh)
     * @param  array<int, array<int, string>>  $kunciPerBarisOpsional  Peta 0-based baris -> daftar teks jawaban benar
     * @return array{model:string,type:string,match_type:string,display_mode:string,jawaban:array<int, array<int, string>>}
     */
    public static function matriks(
        array $kiri,
        array $kanan,
        string $matchType = '',
        string $displayMode = 'line',
        array $poolKananOpsional = [],
        array $kunciPerBarisOpsional = [],
    ): array {
        $displayMode = in_array($displayMode, ['line', 'table'], true) ? $displayMode : 'line';

        if ($poolKananOpsional !== [] && $kunciPerBarisOpsional !== []) {
            $poolBersih = [];
            foreach ($poolKananOpsional as $teks) {
                $t = self::bersihkan($teks);
                if ($t !== '' && ! in_array($t, $poolBersih, true)) {
                    $poolBersih[] = $t;
                }
            }

            $header = array_merge(['#'], $poolBersih);
            $baris = [];
            $perluCheckbox = $matchType === 'one_to_many';

            foreach (array_values($kiri) as $idx => $teksBaris) {
                $teksBaris = self::bersihkan($teksBaris);
                if ($teksBaris === '') {
                    continue;
                }

                $kunciBaris = array_map(
                    static fn ($v) => self::bersihkan($v),
                    (array) ($kunciPerBarisOpsional[$idx] ?? [])
                );
                if (count(array_filter($kunciBaris, fn ($v) => $v !== '')) > 1) {
                    $perluCheckbox = true;
                }

                $sel = [$teksBaris];
                foreach ($poolBersih as $kolomTeks) {
                    $sel[] = in_array($kolomTeks, $kunciBaris, true) ? '1' : '0';
                }
                $baris[] = $sel;
            }

            $finalMatchType = in_array($matchType, ['one_to_one', 'one_to_many'], true)
                ? $matchType
                : ($perluCheckbox ? 'one_to_many' : 'one_to_one');

            return [
                'model' => count($baris) === count($poolBersih) ? '1' : '2',
                'type' => $finalMatchType === 'one_to_many' ? 'checkbox' : 'radio',
                'match_type' => $finalMatchType,
                'display_mode' => $displayMode,
                'jawaban' => array_merge([$header], $baris),
            ];
        }

        $normal = self::dariPasangan(array_values($kiri), array_values($kanan));

        $header = ['#'];
        foreach (array_values($normal['kanan']) as $teks) {
            $header[] = $teks;
        }

        $jumlahKolom = count($header) - 1;
        $baris = [];
        $perluCheckbox = $matchType === 'one_to_many';

        foreach ($normal['kunci'] as $no => $kodeList) {
            $sel = [(string) ($normal['kiri'][$no] ?? '')];

            foreach ($normal['kanan'] as $kode) {
                $terpilih = in_array((string) $kode, $kodeList, true);
                $sel[] = $terpilih ? '1' : '0';
            }

            if (count($kodeList) > 1) {
                $perluCheckbox = true;
            }

            $baris[] = $sel;
        }

        $finalMatchType = in_array($matchType, ['one_to_one', 'one_to_many'], true)
            ? $matchType
            : ($perluCheckbox ? 'one_to_many' : 'one_to_one');

        return [
            'model' => count($baris) === $jumlahKolom ? '1' : '2',
            'type' => $finalMatchType === 'one_to_many' ? 'checkbox' : 'radio',
            'match_type' => $finalMatchType,
            'display_mode' => $displayMode,
            'jawaban' => array_merge([$header], $baris),
        ];
    }

    /**
     * Bentuk butir untuk layar ujian siswa: daftar baris kiri + kumpulan pilihan
     * kanan berkode huruf, TANPA kunci per baris.
     *
     * Kode huruf hanya dipakai antarmuka — jawaban yang dikirim dan disimpan tetap
     * teks pilihan, sehingga urutan acakan tidak ikut menentukan nilai dan jawaban
     * lama tetap terbaca walau acakannya berubah.
     *
     * @param  array{model:string,type:string,kiri:array<int,string>,kanan:array<int,string>,kunci:array<int,array<int,string>>}  $normal
     * @return array{type:string,model:string,rows:array<int, array{no:int, text:string}>,pool:array<int, array{kode:string, text:string}>,terpilih:array<string, array<int, string>>}
     */
    public static function tampilanSiswa(array $normal, mixed $terjawab, bool $acak, string $benih): array
    {
        $urutan = range(0, max(count($normal['kanan']) - 1, 0));

        if ($acak && count($urutan) > 1) {
            // Acakan deterministik per (percobaan, soal): reload halaman tidak boleh
            // memindah-mindahkan pilihan yang baru saja dibaca siswa.
            usort($urutan, static fn ($a, $b) => strcmp(md5($benih.'|'.$a), md5($benih.'|'.$b)));
        }

        $pool = [];
        foreach ($urutan as $i) {
            $pool[] = ['kode' => self::kodeHuruf(count($pool)), 'text' => $normal['kanan'][$i]];
        }

        $rows = [];
        foreach ($normal['kiri'] as $no => $teks) {
            $rows[] = ['no' => $no, 'text' => $teks];
        }

        $kodePerTeks = [];
        foreach ($pool as $satu) {
            $kodePerTeks[$satu['text']] = $satu['kode'];
        }

        $terpilih = [];
        foreach (self::petakanJawaban($terjawab, $normal) as $penanda => $daftarTeks) {
            $no = is_int($penanda) ? $penanda : array_search($penanda, $normal['kiri'], true);

            if ($no === false || $daftarTeks === []) {
                continue;
            }

            $kode = array_values(array_filter(array_map(
                static fn ($teks) => $kodePerTeks[$teks] ?? null,
                $daftarTeks
            )));

            if ($kode !== []) {
                $terpilih[(string) $no] = $kode;
            }
        }

        return [
            'type' => $normal['type'],
            'model' => $normal['model'],
            'match_type' => $normal['match_type'] ?? ($normal['type'] === 'checkbox' ? 'one_to_many' : 'one_to_one'),
            'display_mode' => $normal['display_mode'] ?? 'line',
            'rows' => $rows,
            'pool' => $pool,
            'terpilih' => $terpilih,
        ];
    }

    /**
     * @param  array<int, mixed>  $matriks
     * @return array{model:string,type:string,kiri:array<int,string>,kanan:array<int,string>,kunci:array<int,array<int,string>>}
     */
    private static function dariMatriks(array $matriks, string $typeDeklarasi): array
    {
        $barisMatriks = array_map(static fn ($b) => array_values((array) $b), array_values($matriks));
        $header = array_shift($barisMatriks);

        $kanan = [];
        foreach (array_slice($header, 1) as $sel) {
            $teks = self::bersihkan($sel);

            if ($teks !== '' && ! in_array($teks, $kanan, true)) {
                $kanan[] = $teks;
            }
        }

        $kiri = [];
        $kunci = [];
        $perluCheckbox = false;

        foreach ($barisMatriks as $baris) {
            $teksBaris = self::bersihkan($baris[0] ?? '');

            if ($teksBaris === '') {
                continue;
            }

            $no = count($kiri) + 1;
            $kiri[$no] = $teksBaris;

            $terpilih = [];
            foreach (array_slice($baris, 1, null, true) as $posisiKolom => $sel) {
                if (self::tercentang($sel)) {
                    // Kunci lama menunjuk kolom; kode jawaban = nama kolomnya.
                    $kode = $kanan[$posisiKolom - 1] ?? null;

                    if ($kode !== null && ! in_array($kode, $terpilih, true)) {
                        $terpilih[] = $kode;
                    }
                }
            }

            if (count($terpilih) > 1) {
                $perluCheckbox = true;
            }

            $kunci[$no] = $terpilih;
            unset($indeks);
        }

        $resolvedType = $perluCheckbox ? 'checkbox' : ($typeDeklarasi === 'checkbox' ? 'checkbox' : 'radio');

        return [
            'model' => count($kiri) === count($kanan) ? '1' : '2',
            'type' => $resolvedType,
            'match_type' => $resolvedType === 'checkbox' ? 'one_to_many' : 'one_to_one',
            'display_mode' => 'line',
            'kiri' => $kiri,
            'kanan' => $kanan,
            'kunci' => $kunci,
        ];
    }

    /**
     * @param  array<int, string>  $kiri
     * @param  array<int, string>  $kanan
     * @return array{model:string,type:string,kiri:array<int,string>,kanan:array<int,string>,kunci:array<int,array<int,string>>}
     */
    private static function dariPasangan(array $kiri, array $kanan): array
    {
        $kiriBersih = [];
        $kunci = [];
        $pool = [];

        foreach ($kiri as $i => $teksBaris) {
            $teksBaris = self::bersihkan($teksBaris);

            if ($teksBaris === '') {
                continue;
            }

            $no = count($kiriBersih) + 1;
            $kiriBersih[$no] = $teksBaris;

            $nilai = self::pecah(self::bersihkan($kanan[$i] ?? ''));

            foreach ($nilai as $kode) {
                if (! in_array($kode, $pool, true)) {
                    $pool[] = $kode;
                }
            }

            $kunci[$no] = $nilai;
        }

        $maksimal = 0;
        foreach ($kunci as $nilai) {
            $maksimal = max($maksimal, count($nilai));
        }

        $resolvedType = $maksimal > 1 ? 'checkbox' : 'radio';

        return [
            'model' => count($kiriBersih) === count($pool) ? '1' : '2',
            'type' => $resolvedType,
            'match_type' => $resolvedType === 'checkbox' ? 'one_to_many' : 'one_to_one',
            'display_mode' => 'line',
            'kiri' => $kiriBersih,
            'kanan' => $pool,
            'kunci' => $kunci,
        ];
    }

    /**
     * @param  array<int, mixed>  $arr
     * @return array{model:string,type:string,kiri:array<int,string>,kanan:array<int,string>,kunci:array<int,array<int,string>>}
     */
    private static function dariPasanganList(array $arr): array
    {
        $kiri = [];
        $kanan = [];

        foreach ($arr as $pasangan) {
            if (! is_array($pasangan)) {
                continue;
            }

            $kiri[] = self::bersihkan($pasangan['left'] ?? $pasangan['kiri'] ?? '');
            $kanan[] = self::bersihkan($pasangan['right'] ?? $pasangan['kanan'] ?? '');
        }

        return self::dariPasangan($kiri, $kanan);
    }

    /**
     * Peta jawaban siswa: { nomorBaris: kodeKanan | [kodeKanan, ...] }, boleh juga
     * dibungkus {jawaban: {...}, model, type} seperti yang dikirim CI4, atau daftar
     * pasangan {left, right}. Kunci per baris dicari lewat nomor lalu teks kirinya,
     * karena UI lama belum tentu mengirim nomor yang sama dengan urutan kunci.
     *
     * Bentuk id UI CI4 (`{"L1":"R0"}`, kiri 1-based, kanan indeks kumpulan) ikut
     * diterjemahkan bila `$normal` diberikan — kolom jawaban sudah tersimpan di basis
     * data lama, jadi menolaknya berarti menghapus kredit yang sudah didapat siswa.
     *
     * @param  array{kanan?:array<int,string>,kiri?:array<int,string>}  $normal
     * @return array<string|int, array<int, string>>
     */
    public static function petakanJawaban(mixed $jawab, array $normal = []): array
    {
        $arr = self::uraikan($jawab);

        if ($arr === []) {
            return [];
        }

        if (isset($arr['jawaban']) && is_array($arr['jawaban'])) {
            $arr = $arr['jawaban'];
        }

        $pool = array_values((array) ($normal['kanan'] ?? []));
        $kiri = (array) ($normal['kiri'] ?? []);
        $peta = [];

        foreach ($arr as $kode => $nilai) {
            if (is_array($nilai) && (array_key_exists('left', $nilai) || array_key_exists('right', $nilai))) {
                $teksKiri = self::bersihkan($nilai['left'] ?? $nilai['kiri'] ?? '');
                $kode = is_string($teksKiri) && $teksKiri !== '' ? $teksKiri : $kode;
                $nilai = $nilai['right'] ?? $nilai['kanan'] ?? [];
            }

            if ($kiri !== [] && is_string($kode) && preg_match('/^L(\d+)$/', $kode, $c)) {
                // Layar CI4 lama menomori baris mulai L0; penilai dan layar hasil mulai L1.
                $nomor = (int) $c[1] > 0 ? (int) $c[1] : 1;
                $kode = $kiri[$nomor] ?? $nomor;
            }

            $isi = $pool === [] ? self::pecah($nilai) : self::sesuaikanDenganKumpulan($nilai, $pool);

            $peta[$kode] = $isi;
        }

        return $peta;
    }

    /**
     * Tinjauan per baris untuk layar penilaian: pasangan yang dijawab siswa beside
     * kunci. Menampilkan `answer_key` mentah akan menghasilkan "Array" di Blade,
     * jadi pembandingannya dibaca dari aturan yang sama dengan penilai.
     *
     * @return array{type:string,model:string,match_type:string,display_mode:string,rows:array<int, array{no:int,text:string,dipilih:array<int,string>,kunci:array<int,string>,benar:bool,skor:float}>,total_benar:int,total:int,skor_total:float}
     */
    public static function tinjauan(mixed $kunci, mixed $terjawab): array
    {
        $normal = self::normalisasi($kunci);
        $peta = self::petakanJawaban($terjawab, $normal);

        $isOneToMany = ($normal['match_type'] ?? '') === 'one_to_many' || $normal['type'] === 'checkbox';
        $normFn = static function (array $nilai): array {
            $nilai = array_map(
                static fn ($satu) => preg_replace('/\s+/u', ' ', trim(strtolower(strip_tags((string) $satu)))),
                $nilai
            );

            return array_values(array_unique(array_filter($nilai, fn ($satu) => $satu !== '')));
        };

        $rows = [];
        $benar = 0;
        $akumulasiSkor = 0.0;
        $totalPool = count($normal['kanan']);

        foreach ($normal['kiri'] as $no => $teks) {
            $dipilih = $peta[$no] ?? $peta[$teks] ?? [];
            $harap = $normal['kunci'][$no] ?? [];
            $cocok = self::setSama($harap, $dipilih);

            if ($cocok) {
                $benar++;
            }

            if (! $isOneToMany) {
                $skorBaris = $cocok ? 1.0 : 0.0;
            } else {
                $harapNorm = $normFn($harap);
                $dipilihNorm = $normFn($dipilih);
                $kunciCount = count($harapNorm);

                if ($kunciCount === 0) {
                    $skorBaris = 0.0;
                } elseif ($cocok) {
                    $skorBaris = 1.0;
                } else {
                    $benarDipilih = count(array_intersect($dipilihNorm, $harapNorm));
                    $salahDipilih = count(array_diff($dipilihNorm, $harapNorm));
                    $jumlahPengecoh = max(1, $totalPool - $kunciCount);
                    $skorBaris = max(0.0, ($benarDipilih / $kunciCount) - ($salahDipilih / $jumlahPengecoh));
                }
            }

            $akumulasiSkor += $skorBaris;

            $rows[] = [
                'no' => $no,
                'text' => $teks,
                'dipilih' => array_values($dipilih),
                'kunci' => array_values($harap),
                'benar' => $cocok,
                'skor' => round($skorBaris, 4),
            ];
        }

        $totalRows = count($rows);

        return [
            'type' => $normal['type'],
            'model' => $normal['model'],
            'match_type' => $normal['match_type'] ?? ($isOneToMany ? 'one_to_many' : 'one_to_one'),
            'display_mode' => $normal['display_mode'] ?? 'line',
            'rows' => $rows,
            'total_benar' => $benar,
            'total' => $totalRows,
            'skor_total' => $totalRows > 0 ? round($akumulasiSkor / $totalRows, 4) : 0.0,
        ];
    }

    /**
     * Dua daftar dianggap sama bila berisi nilai yang sama, apa pun urutannya dan
     * apa pun salah satunya ditulis sebagai teks gabungan "a, b".
     *
     * @param  array<int, string>  $harap
     * @param  array<int, string>  $isi
     */
    public static function setSama(array $harap, array $isi): bool
    {
        $normal = static function (array $nilai): array {
            $nilai = array_map(
                static fn ($satu) => preg_replace('/\s+/u', ' ', trim(strtolower(strip_tags((string) $satu)))),
                $nilai
            );

            sort($nilai);

            return array_values(array_filter($nilai, fn ($satu) => $satu !== ''));
        };

        return $normal($harap) !== [] && $normal($harap) === $normal($isi);
    }

    /**
     * Cocokkan satu nilai jawaban dengan kumpulan pilihan yang tampil di layar:
     * teks yang sudah persis sama dipakai apa adanya — nama seperti "PT. X, Tbk"
     * tidak boleh dipecah koma — id kumpulan gaya CI4 ("R0") diterjemahkan ke
     * teksnya, dan sisanya tetap dimisah dengan koma.
     *
     * @param  array<int, string>  $pool
     * @return array<int, string>
     */
    private static function sesuaikanDenganKumpulan(mixed $nilai, array $pool): array
    {
        $hasil = [];

        foreach ((is_array($nilai) ? $nilai : [$nilai]) as $satu) {
            if (is_string($satu) && in_array($satu, $pool, true)) {
                $hasil[] = $satu;

                continue;
            }

            foreach (self::pecah($satu) as $potong) {
                $hasil[] = preg_match('/^R(\d+)$/', $potong, $c) ? ($pool[(int) $c[1]] ?? '') : $potong;
            }
        }

        return array_values(array_unique(array_filter($hasil, fn ($s) => is_string($s) && $s !== '')));
    }

    private static function kodeHuruf(int $posisi): string
    {
        return $posisi < 26 ? chr(65 + $posisi) : (string) ($posisi + 1);
    }

    /**
     * @return array<int, string>
     */
    private static function pecah(mixed $nilai): array
    {
        if (is_array($nilai)) {
            $hasil = [];

            foreach ($nilai as $satu) {
                $hasil = array_merge($hasil, self::pecah($satu));
            }

            return array_values(array_unique($hasil));
        }

        $teks = self::bersihkan($nilai);

        if ($teks === '') {
            return [];
        }

        $pecah = preg_split('/,\s*/', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: [$teks];

        return array_values(array_unique(array_map('strval', $pecah)));
    }

    private static function bersihkan(mixed $nilai): string
    {
        if (is_bool($nilai)) {
            return $nilai ? '1' : '0';
        }

        if (is_array($nilai)) {
            $nilai = json_encode($nilai, JSON_UNESCAPED_UNICODE);
        }

        return trim(strip_tags((string) $nilai));
    }

    private static function tercentang(mixed $sel): bool
    {
        return in_array(strtolower(self::bersihkan($sel)), ['1', 'true', 'v', 'ya'], true);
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
        }

        return [];
    }

    /**
     * @param  array<int, mixed>  $arr
     */
    private static function kelihatanMatriks(array $arr): bool
    {
        if (! array_is_list($arr) || count($arr) < 2) {
            return false;
        }

        foreach ($arr as $i => $baris) {
            if (! is_array($baris) || ! array_is_list($baris) || count($baris) < 2) {
                return false;
            }

            if ($i === 0) {
                continue;
            }

            foreach (array_slice($baris, 1) as $sel) {
                if (! in_array(self::bersihkan($sel), ['0', '1'], true)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $arr
     */
    private static function adalahDaftarPasangan(array $arr): bool
    {
        if (! array_is_list($arr) || $arr === []) {
            return false;
        }

        foreach ($arr as $pasangan) {
            if (! is_array($pasangan)) {
                return false;
            }

            $punyaKiri = array_key_exists('left', $pasangan) || array_key_exists('kiri', $pasangan);
            $punyaKanan = array_key_exists('right', $pasangan) || array_key_exists('kanan', $pasangan);

            if (! $punyaKiri || ! $punyaKanan) {
                return false;
            }
        }

        return true;
    }
}
