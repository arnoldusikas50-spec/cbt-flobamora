<?php

namespace App\Actions\Tujuan;

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Simpan banyak TP sekaligus — padanan CI4 `save_batch()`, jalur yang dipakai hasil
 * daftar massal dan berkas impor.
 *
 * @return array{saved: int, skipped: int, replaced: int, protected: int, message: string}
 */
class BatchSimpanTujuanAction extends AksiTujuan
{
    /** @var array<string, array<int, string>> kode terpakai per "mapel|semester" */
    private array $kodeLingkup = [];

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{saved: int, skipped: int, replaced: int, protected: int, message: string}
     */
    public function execute(Teacher $guru, array $items, bool $skipDuplicates = true, bool $replace = false): array
    {
        $items = array_values(array_filter($items, fn ($item) => is_array($item)));

        if ($items === []) {
            throw new InvalidArgumentException('Tidak ada data untuk disimpan.');
        }

        $first = $items[0];
        $semesterId = (int) ($first['academic_semester_id'] ?? 0) ?: $this->tujuan->periode()['semester'];
        $subjectId = (int) ($first['mapel_id'] ?? 0);
        $tingkat = (int) ($first['tingkat'] ?? 0);
        $fase = mb_strtoupper(trim((string) ($first['fase'] ?? '')));

        $sudahAda = [];
        $terlindungi = 0;
        $timpa = [];
        $this->kodeLingkup = [];

        if ($replace) {
            // Mode semester: TP lama pada mapel+tingkat (atau fase) ini dibuang, kecuali yang
            // sudah dipakai kartu soal/bank soal/buku nilai guru — itu tetap tinggal dan tidak boleh ditimpa.
            foreach ($this->cariTimpa($guru, $semesterId, $subjectId, $tingkat, $fase)->get() as $lama) {
                if ($lama->isUsed()) {
                    $terlindungi++;
                    $sudahAda[] = mb_strtolower(trim((string) $lama->deskripsi));
                } else {
                    $timpa[] = $lama;
                }
            }
        } elseif ($skipDuplicates) {
            $sudahAda = $this->tujuan->teksTujuan($guru, $semesterId, $subjectId ?: null, $tingkat ?: null);
        }

        // Id dipakai siapkanKode() untuk menghitung kursi kode yang akan lowong.
        $idTimpa = array_map(fn (TujuanPembelajaran $tp): int => (int) $tp->id, $timpa);

        $baru = [];
        $dilewati = 0;

        foreach ($items as $item) {
            try {
                $kolom = $this->kolom($guru, $item, $semesterId);
            } catch (InvalidArgumentException) {
                // Baris cacat dilewati, bukan membatalkan seluruh batch (perilaku CI4).
                $dilewati++;

                continue;
            }

            $mapelId = (int) $kolom['mapel_id'];
            $kode = $this->siapkanKode($guru, $mapelId, $semesterId, $kolom['kode'], (int) ($item['tingkat'] ?? 0), $idTimpa);

            if ($kode === null) {
                $dilewati++;

                continue;
            }

            $kolom['kode'] = $kode;
            $teks = mb_strtolower($kolom['deskripsi']);

            // Dalam mode timpa hanya duplikat internal batch yang dicegah; teks lama sudah
            // dihapus jadi tidak perlu dihitung.
            if (($skipDuplicates && ! $replace && $this->tujuan->mirip($teks, $sudahAda))
                || (($replace || ! $skipDuplicates) && in_array($teks, $sudahAda, true))) {
                $dilewati++;

                continue;
            }

            $baru[] = $kolom + ['is_active' => (bool) ($item['is_active'] ?? true)];
            $sudahAda[] = $teks;
        }

        if ($baru === []) {
            if ($dilewati > 0 && ! $replace) {
                throw new InvalidArgumentException('Semua TP sudah ada (duplikat). Tidak ada yang disimpan.');
            }

            throw new InvalidArgumentException('Tidak ada data valid untuk disimpan');
        }

        DB::transaction(function () use ($guru, $timpa, $baru) {
            if ($timpa !== []) {
                // Satu per satu lewat model, bukan `whereIn(...)->delete()`: audit dipasang
                // pada model event `deleted`, dan mass delete lewat query builder tidak
                // memicunya — mode timpa menghapus TP yang sudah ada tanpa jejak apa pun,
                // padahal justru inilah jalur paling destruktif di modul ini.
                foreach ($timpa as $lama) {
                    if ((int) $lama->teacher_id !== $guru->id) {
                        continue;
                    }

                    $lama->delete();
                }
            }

            foreach ($baru as $kolom) {
                TujuanPembelajaran::create($kolom);
            }
        });

        $pesan = count($baru).' TP berhasil disimpan.';

        if ($idTimpa !== []) {
            $pesan = count($idTimpa).' TP lama pada tingkat kelas ini dihapus & diganti. '.$pesan;
        }

        if ($terlindungi > 0) {
            $pesan .= ' ('.$terlindungi.' TP lama yang digunakan di Kartu/Soal tetap dipertahankan)';
        }

        if ($dilewati > 0) {
            $pesan .= ' ('.$dilewati.' baris dilewati)';
        }

        return [
            'saved' => count($baru),
            'skipped' => $dilewati,
            'replaced' => count($idTimpa),
            'protected' => $terlindungi,
            'message' => $pesan,
        ];
    }

    private function cariTimpa(Teacher $guru, int $semesterId, int $subjectId, int $tingkat, string $fase): Builder
    {
        return TujuanPembelajaran::query()
            ->tp()
            ->where('teacher_id', $guru->id)
            ->where('academic_semester_id', $semesterId)
            ->when($subjectId > 0, fn ($q) => $q->where('mapel_id', $subjectId))
            ->when($tingkat > 0,
                fn ($q) => $q->where('tingkat', (string) $tingkat),
                fn ($q) => $q->when($fase !== '', fn ($f) => $f->where('fase', $fase)));
    }

    /**
     * Kode harus unik dalam lingkup guru × mapel × semester (indeks `tp_kode_unik`).
     * Kode kosong diisi nomor berikutnya; kode bentrok dinaikkan angka ekornya. Baris yang
     * akan dihapus pada mode timpa tidak dihitung karena kursinya akan lowong.
     * Mengembalikan null bila barisnya memang tidak bisa disimpan.
     *
     * @param  array<int, int>  $akanDihapus
     */
    private function siapkanKode(Teacher $guru, int $subjectId, int $semesterId, string $kode, int $tingkat, array $akanDihapus = []): ?string
    {
        $kunci = $subjectId.'|'.$semesterId;

        if (! isset($this->kodeLingkup[$kunci])) {
            $this->kodeLingkup[$kunci] = TujuanPembelajaran::query()
                ->tp()
                ->where('teacher_id', $guru->id)
                ->where('mapel_id', $subjectId)
                ->where('academic_semester_id', $semesterId)
                ->when($akanDihapus !== [], fn ($q) => $q->whereNotIn('id', $akanDihapus))
                ->pluck('kode')
                ->filter()
                ->map(fn ($k) => mb_strtoupper(trim((string) $k)))
                ->all();
        }

        $prefix = $tingkat > 0 ? (string) $tingkat : 'TP';
        $uji = mb_strtoupper(trim($kode));
        $langkah = 0;

        while (($uji === '' || in_array($uji, $this->kodeLingkup[$kunci], true)) && $langkah++ < 200) {
            if ($uji === '') {
                $uji = $prefix.'.1';

                continue;
            }

            $uji = preg_match('/^(.*?)(\d+)$/', $uji, $m) === 1
                ? $m[1].((int) $m[2] + 1)
                : $prefix.'.'.count($this->kodeLingkup[$kunci]);
        }

        if ($langkah >= 200) {
            return null;
        }

        $this->kodeLingkup[$kunci][] = $uji;

        return mb_substr($uji, 0, 20);
    }
}
