<?php

namespace App\Services\Kurikulum;

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarPertemuan;
use Illuminate\Support\Collection;

/**
 * Membagi tahap sintaks model pembelajaran ke pertemuan secara berurutan,
 * menghitung anggaran menit (awal, inti, selingan, penutup) di server,
 * serta memvalidasi kelengkapan prinsip Mindful/Meaningful/Joyful.
 */
class SintaksPlanner
{
    /**
     * Bagi tahap sintaks model ke daftar pertemuan secara berurutan.
     *
     * @param  Collection<int, ModulAjarPertemuan>  $pertemuanList
     * @return array<int, array<int, array<string, mixed>>> keyed by pertemuan_id
     */
    public function bagiTahapKePertemuan(Collection $pertemuanList, ModelPembelajaran $model): array
    {
        $sintaks = array_values((array) $model->sintaks);
        $jumlahPertemuan = $pertemuanList->count();
        if ($jumlahPertemuan === 0 || $sintaks === []) {
            return [];
        }

        $sorted = $pertemuanList->sortBy('nomor')->values();
        $totalJp = max(1, (int) $sorted->sum('jp'));
        $totalBobot = max(1, array_sum(array_map(fn ($s) => (int) ($s['bobot_waktu'] ?? 10), $sintaks)));

        $hasil = [];
        $idxTahap = 0;
        $jumlahTahap = count($sintaks);

        foreach ($sorted as $pIdx => $pertemuan) {
            $sisaPertemuan = $jumlahPertemuan - $pIdx;
            if ($sisaPertemuan === 1) {
                $hasil[$pertemuan->id] = array_slice($sintaks, $idxTahap);
                break;
            }

            $targetBobot = ($pertemuan->jp / $totalJp) * $totalBobot;
            $akumulasi = 0;
            $kelompok = [];

            while ($idxTahap < $jumlahTahap) {
                $sisaTahap = $jumlahTahap - $idxTahap;
                // Sisakan minimal 1 tahap untuk setiap pertemuan berikutnya bila memungkinkan
                if ($kelompok !== [] && $sisaTahap <= ($sisaPertemuan - 1)) {
                    break;
                }

                $tahap = $sintaks[$idxTahap];
                $bobot = (int) ($tahap['bobot_waktu'] ?? 10);

                if ($kelompok !== [] && ($akumulasi + $bobot * 0.5) > $targetBobot) {
                    break;
                }

                $kelompok[] = $tahap;
                $akumulasi += $bobot;
                $idxTahap++;
            }

            $hasil[$pertemuan->id] = $kelompok;
        }

        return $hasil;
    }

    /**
     * Hitung rencana slot kegiatan beserta alokasi menit yang jumlahnya
     * selalu persis sama dengan JP × menit_per_jp.
     *
     * @param  array<int, array<string, mixed>>  $tahapPertemuan
     * @return array<int, array{urutan: int, jenis: string, tahap: ?string, pengalaman: ?string, tambah_refleksi: bool, menit: int}>
     */
    public function susunAnggaranMenit(int $jp, int $menitPerJp, array $tahapPertemuan): array
    {
        $totalMenit = max(30, $jp * $menitPerJp);
        $jumlahSelingan = (int) ceil($jp / 2);
        $menitSelingan = $jumlahSelingan * 5;

        $awal = max(10, (int) (round(($totalMenit * 0.10) / 5) * 5));
        $penutup = 10;
        $menitInti = $totalMenit - $awal - $penutup - $menitSelingan;

        if ($menitInti < max(10, count($tahapPertemuan) * 10)) {
            $awal = 10;
            $penutup = 5;
            $menitInti = max(10, $totalMenit - $awal - $penutup - $menitSelingan);
        }

        $slot = [];
        $urutan = 1;
        $slot[] = [
            'urutan' => $urutan++,
            'jenis' => 'awal',
            'tahap' => 'Kegiatan Awal',
            'pengalaman' => 'memahami',
            'tambah_refleksi' => false,
            'menit' => $awal,
        ];

        $jumlahTahap = count($tahapPertemuan);
        if ($jumlahTahap > 0) {
            $menitPerTahap = $this->bagiMenitInti($menitInti, $tahapPertemuan);
            $selinganTerpasang = 0;

            foreach ($tahapPertemuan as $i => $tahap) {
                $pengalamanList = (array) ($tahap['pengalaman'] ?? ['mengaplikasi']);
                $slot[] = [
                    'urutan' => $urutan++,
                    'jenis' => 'inti',
                    'tahap' => (string) ($tahap['nama'] ?? 'Tahap '.($i + 1)),
                    'pengalaman' => implode(',', $pengalamanList),
                    'tambah_refleksi' => (bool) ($tahap['tambah_refleksi'] ?? false),
                    'menit' => $menitPerTahap[$i],
                ];

                // Sisipkan selingan di antara tahap inti
                if ($selinganTerpasang < $jumlahSelingan && ($i < $jumlahTahap - 1 || $jumlahTahap === 1)) {
                    $slot[] = [
                        'urutan' => $urutan++,
                        'jenis' => 'selingan',
                        'tahap' => 'Selingan / Ice Breaking',
                        'pengalaman' => null,
                        'tambah_refleksi' => false,
                        'menit' => 5,
                    ];
                    $selinganTerpasang++;
                }
            }

            while ($selinganTerpasang < $jumlahSelingan) {
                $slot[] = [
                    'urutan' => $urutan++,
                    'jenis' => 'selingan',
                    'tahap' => 'Selingan / Ice Breaking',
                    'pengalaman' => null,
                    'tambah_refleksi' => false,
                    'menit' => 5,
                ];
                $selinganTerpasang++;
            }
        }

        $slot[] = [
            'urutan' => $urutan,
            'jenis' => 'penutup',
            'tahap' => 'Kegiatan Penutup & Refleksi',
            'pengalaman' => 'merefleksi',
            'tambah_refleksi' => true,
            'menit' => $penutup,
        ];

        return $slot;
    }

    /**
     * Tandai seluruh kegiatan pada modul ajar sebagai usang saat guru mengganti model pembelajaran.
     */
    public function tandaiUsangSaatGantiModel(ModulAjar $modul): int
    {
        $pertemuanIds = $modul->pertemuan()->pluck('id');
        if ($pertemuanIds->isEmpty()) {
            return 0;
        }

        return \App\Models\Kurikulum\ModulAjarKegiatan::query()
            ->whereIn('pertemuan_id', $pertemuanIds)
            ->update(['usang' => true]);
    }

    /**
     * Validasi konsistensi kegiatan satu pertemuan terhadap aturan server.
     *
     * @return list<string> daftar pelanggaran (kosong = valid)
     */
    public function validasiPertemuan(ModulAjarPertemuan $pertemuan, int $menitPerJp): array
    {
        $pertemuan->loadMissing('kegiatan');
        $kegiatan = $pertemuan->kegiatan->sortBy('urutan')->values();
        $masalah = [];

        if ($kegiatan->isEmpty()) {
            return ["Pertemuan {$pertemuan->nomor} belum memiliki kegiatan."];
        }

        $targetMenit = $pertemuan->jp * $menitPerJp;
        $totalMenit = (int) $kegiatan->sum('menit');
        if ($totalMenit !== $targetMenit) {
            $masalah[] = "Pertemuan {$pertemuan->nomor}: total menit ({$totalMenit}) tidak sama dengan target ({$targetMenit} menit).";
        }

        if ($kegiatan->where('jenis', 'awal')->isEmpty()) {
            $masalah[] = "Pertemuan {$pertemuan->nomor}: belum memiliki kegiatan awal.";
        }

        if ($kegiatan->where('jenis', 'penutup')->isEmpty()) {
            $masalah[] = "Pertemuan {$pertemuan->nomor}: belum memiliki kegiatan penutup.";
        }

        $targetSelingan = (int) ceil($pertemuan->jp / 2);
        $jumlahSelingan = $kegiatan->where('jenis', 'selingan')->count();
        if ($jumlahSelingan < $targetSelingan) {
            $masalah[] = "Pertemuan {$pertemuan->nomor}: jumlah selingan ({$jumlahSelingan}) kurang dari ketentuan ({$targetSelingan}).";
        }

        $prinsip = $kegiatan
            ->flatMap(fn ($k) => (array) ($k->isi['prinsip'] ?? []))
            ->unique()
            ->values()
            ->all();

        foreach (['mindful', 'meaningful', 'joyful'] as $wajib) {
            if (! in_array($wajib, $prinsip, true)) {
                $masalah[] = "Pertemuan {$pertemuan->nomor}: prinsip '{$wajib}' belum terwakili.";
            }
        }

        return $masalah;
    }

    /**
     * @param  array<int, array<string, mixed>>  $tahapPertemuan
     * @return array<int, int>
     */
    private function bagiMenitInti(int $totalMenitInti, array $tahapPertemuan): array
    {
        $totalBobot = max(1, array_sum(array_map(fn ($t) => (int) ($t['bobot_waktu'] ?? 10), $tahapPertemuan)));
        $hasil = [];
        $sisa = $totalMenitInti;
        $lastIdx = count($tahapPertemuan) - 1;

        foreach ($tahapPertemuan as $i => $tahap) {
            if ($i === $lastIdx) {
                $hasil[$i] = max(5, $sisa);
                break;
            }
            $bobot = (int) ($tahap['bobot_waktu'] ?? 10);
            $alokasi = max(5, (int) (round((($totalMenitInti * $bobot) / $totalBobot) / 5) * 5));
            $alokasi = min($alokasi, max(5, $sisa - 5 * ($lastIdx - $i)));
            $hasil[$i] = $alokasi;
            $sisa -= $alokasi;
        }

        return $hasil;
    }
}
