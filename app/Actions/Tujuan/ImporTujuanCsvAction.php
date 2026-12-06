<?php

namespace App\Actions\Tujuan;

use App\Models\CapaianPembelajaran;
use App\Models\Teacher;
use App\Services\TujuanGuruService;
use InvalidArgumentException;

/**
 * Baca berkas CSV Tujuan Pembelajaran lalu simpan — padanan CI4 `importExcel()`.
 *
 * CI4 memakai PhpSpreadsheet (.xlsx). Port ini tidak memiliki dependensi itu, jadi format
 * berkasnya CSV dengan kolom yang sama persis: tiga kolom sederhana (Kode | Rumusan TP |
 * Tingkat) atau sebelas kolom lengkap versi lama. Header menentukan formatnya.
 *
 * Batas baris ada di config karena satu berkas besar akan menulis ribuan TP sinkron.
 */
class ImporTujuanCsvAction extends AksiTujuan
{
    public function __construct(
        TujuanGuruService $tujuan,
        private BatchSimpanTujuanAction $batch
    ) {
        parent::__construct($tujuan);
    }

    /**
     * @param  'draft'|null  $status  Status awal baris impor; null = default DB.
     * @return array{saved: int, skipped: int, replaced: int, protected: int, message: string}
     */
    public function execute(Teacher $guru, int $subjectId, string $isi, ?string $status = null): array
    {
        if ($subjectId <= 0) {
            throw new InvalidArgumentException('Pilih Mata Pelajaran terlebih dahulu');
        }

        $baris = $this->urai($isi);

        if ($baris === []) {
            throw new InvalidArgumentException('Berkas CSV kosong.');
        }

        $header = $baris[0];
        // Dua format CI4: tiga kolom ringkas (kode | rumusan | tingkat) atau sebelas kolom
        // lengkap. Kolom keduanya sama-sama bernama "Rumusan TP", jadi yang membedakan
        // adalah jumlah kolom header, bukan namanya.
        $jumlahKolom = count($header);

        if ($jumlahKolom <= 3) {
            $sederhana = true;
            $this->pastikanHeader($header, ['kode', 'rumusan', 'tingkat'], 'format ringkas 3 kolom (Kode TP | Rumusan TP | Tingkat)');
        } elseif ($jumlahKolom >= 11) {
            $sederhana = false;
            $this->pastikanHeader($header, [
                'kode', 'rumusan', 'level', 'tingkat', 'fase', 'materi',
                'kode', 'elemen', 'sikap', 'keterampilan', 'kktp',
            ], 'format lengkap 11 kolom');
        } else {
            throw new InvalidArgumentException(
                'Format berkas tidak dikenal: header memiliki '.$jumlahKolom.' kolom. Gunakan template unduhan (3 kolom ringkas atau 11 kolom lengkap).'
            );
        }

        $maks = (int) config('cbt.import.max_tp_rows', 500);
        $data = array_slice(array_slice($baris, 1), 0, $maks);

        if ($data === []) {
            throw new InvalidArgumentException('Tidak ada data valid untuk di-import');
        }

        $items = [];

        foreach ($data as $row) {
            $kolom = array_values((array) $row);

            if ($sederhana) {
                $tujuanTeks = trim((string) ($kolom[1] ?? ''));

                if ($tujuanTeks === '') {
                    continue;
                }

                $tingkat = (int) ($kolom[2] ?? 0);

                $items[] = [
                    'kode' => trim((string) ($kolom[0] ?? '')),
                    'deskripsi' => $tujuanTeks,
                    'tingkat' => $tingkat,
                    'fase' => CapaianPembelajaran::faseDariTingkat($tingkat),
                    'mapel_id' => $subjectId,
                    'status' => $status,
                ];

                continue;
            }

            $tujuanTeks = trim((string) ($kolom[1] ?? ''));

            if ($tujuanTeks === '') {
                continue;
            }

            $items[] = [
                'kode' => trim((string) ($kolom[0] ?? '')),
                'deskripsi' => $tujuanTeks,
                'level_kognitif' => trim((string) ($kolom[2] ?? '')),
                'tingkat' => (int) ($kolom[3] ?? 0),
                'fase' => trim((string) ($kolom[4] ?? '')),
                'materi_pokok' => trim((string) ($kolom[5] ?? '')),
                'kode_cp' => trim((string) ($kolom[6] ?? '')),
                'elemen_cp' => trim((string) ($kolom[7] ?? '')),
                'tp_sikap' => trim((string) ($kolom[8] ?? '')),
                'tp_keterampilan' => trim((string) ($kolom[9] ?? '')),
                'kriteria_ketercapaian' => trim((string) ($kolom[10] ?? '')),
                'mapel_id' => $subjectId,
                'status' => $status,
            ];
        }

        if ($items === []) {
            throw new InvalidArgumentException('Tidak ada data valid untuk di-import');
        }

        // Impor CI4 tidak memeriksa duplikat; hasil yang sama dipertahankan.
        $hasil = $this->batch->execute($guru, $items, skipDuplicates: false);

        $dikosongkan = count($data) - count($items);

        if ($dikosongkan > 0) {
            $hasil['message'] .= " ({$dikosongkan} baris kosong diabaikan)";
        }

        return $hasil;
    }

    /**
     * Header menentukan posisi kolom data; berkas dengan kolom tertukar akan menulis
     * nilai ke field yang salah tanpa terlihat. Kata kunci diperiksa longgar
     * (huruf kecil, substring) karena judul header boleh berlabel panjang.
     *
     * @param  array<int, mixed>  $header
     * @param  array<int, string>  $kataKunci
     */
    private function pastikanHeader(array $header, array $kataKunci, string $format): void
    {
        foreach ($kataKunci as $i => $kata) {
            $judul = mb_strtolower(trim((string) ($header[$i] ?? '')));

            if ($judul === '' || ! str_contains($judul, $kata)) {
                throw new InvalidArgumentException(
                    'Header berkas tidak sesuai '.$format
                    .' (kolom ke-'.($i + 1).' seharusnya mengandung "'.$kata.'", ditemukan "'.trim((string) ($header[$i] ?? '')).'"). Unduh template terbaru.'
                );
            }
        }
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function urai(string $isi): array
    {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi) ?? $isi;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $isi);
        rewind($handle);

        $baris = [];

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || $row === false) {
                continue;
            }

            $baris[] = $row;
        }

        fclose($handle);

        // Baris pertama selalu header; tanpa isi di bawahnya tidak ada yang bisa diimpor.
        return count($baris) <= 1 ? [] : $baris;
    }
}
