<?php

namespace App\Services\Kurikulum;

use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarPertemuan;
use App\Models\Kurikulum\ModulAjarUnitMateri;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung alokasi JP unit materi berdasarkan kompleksitas & jenis materi,
 * lalu mengemas unit materi ke pertemuan mengikuti blok jadwal guru.
 */
class AlokasiWaktuService
{
    public const FAKTOR_JENIS_DEFAULT = [
        'konsep' => 1.0,
        'keterampilan' => 1.2,
        'praktik' => 1.3,
        'proyek' => 1.5,
    ];

    /**
     * Hitung JP per unit materi menggunakan pembobotan kompleksitas × faktor jenis
     * dan metode largest remainder. Unit dengan `dikunci_guru = true` tidak diubah.
     *
     * @param  array<string, float>  $faktorJenis
     * @return array{total_acuan: int, total_ai: float, selisih_ai: float, peringatan: list<string>}
     */
    public function hitungJpUnit(ModulAjar $modul, array $faktorJenis = []): array
    {
        $faktor = $faktorJenis + self::FAKTOR_JENIS_DEFAULT;
        $modul->loadMissing(['modulTp', 'unitMateri']);

        $totalAcuan = (int) $modul->modulTp->sum(fn ($tp) => (int) ($tp->jp_usulan ?? $tp->jp_atp ?? 0));
        if ($totalAcuan <= 0) {
            $totalAcuan = max(1, (int) round((float) $modul->total_jp));
        }

        $units = $modul->unitMateri->sortBy('urutan')->values();
        if ($units->isEmpty()) {
            return [
                'total_acuan' => $totalAcuan,
                'total_ai' => 0.0,
                'selisih_ai' => (float) -$totalAcuan,
                'peringatan' => ['Belum ada unit materi pada modul ini.'],
            ];
        }

        $totalAi = (float) $units->sum(fn ($u) => (float) ($u->estimasi_jp_ai ?? 0));
        $jpDikunci = (int) $units->where('dikunci_guru', true)->sum('jp');
        $sisaJp = max(0, $totalAcuan - $jpDikunci);
        $bebas = $units->where('dikunci_guru', false)->values();

        if ($bebas->isNotEmpty()) {
            $alokasi = $this->distribusiLargestRemainder($bebas, $sisaJp, $faktor);

            DB::transaction(function () use ($bebas, $alokasi, $modul, $totalAcuan) {
                foreach ($bebas as $idx => $unit) {
                    $unit->update(['jp' => $alokasi[$idx]]);
                }
                $modul->update(['total_jp' => $totalAcuan]);
            });
        }

        $peringatan = [];
        if ($totalAi > 0 && abs($totalAi - $totalAcuan) >= 0.5) {
            $selisih = round($totalAi - $totalAcuan, 1);
            $tanda = $selisih > 0 ? '+' : '';
            $peringatan[] = "Estimasi beban materi AI ({$totalAi} JP) berbeda {$tanda}{$selisih} JP dari acuan ATP ({$totalAcuan} JP).";
        }

        return [
            'total_acuan' => $totalAcuan,
            'total_ai' => $totalAi,
            'selisih_ai' => round($totalAi - $totalAcuan, 1),
            'peringatan' => $peringatan,
        ];
    }

    /**
     * Kemas unit materi ke pertemuan mengikuti `blok_jadwal` guru secara berputar.
     *
     * @return Collection<int, ModulAjarPertemuan>
     */
    public function kemasKePertemuan(ModulAjar $modul, int $maksJpPerPertemuan = 5): Collection
    {
        $modul->load(['unitMateri' => fn ($q) => $q->orderBy('urutan')]);
        $units = $modul->unitMateri;

        $blok = array_values(array_filter(
            array_map('intval', (array) ($modul->blok_jadwal ?? [])),
            fn (int $j) => $j > 0
        ));
        if ($blok === []) {
            $blok = [2];
        }

        return DB::transaction(function () use ($modul, $units, $blok, $maksJpPerPertemuan) {
            $modul->pertemuan()->delete();

            if ($units->isEmpty()) {
                return collect();
            }

            $rencana = [];
            $slotIdx = 0;
            $kapasitas = min($maksJpPerPertemuan, $blok[0]);
            $terpakai = 0;
            $unitPertemuanIni = [];

            foreach ($units as $unit) {
                $sisaUnit = max(1, (int) ($unit->jp ?? 1));
                $bolehPecah = in_array($unit->jenis, ['proyek', 'praktik'], true);

                while ($sisaUnit > 0) {
                    $ruang = $kapasitas - $terpakai;

                    // Jika unit tidak boleh dipecah dan tidak muat di pertemuan ini (padahal sudah ada isi),
                    // tutup pertemuan ini dan buka pertemuan baru.
                    if (! $bolehPecah && $sisaUnit > $ruang && $terpakai > 0) {
                        $rencana[] = ['jp' => $kapasitas, 'units' => $unitPertemuanIni];
                        $slotIdx++;
                        $kapasitas = min($maksJpPerPertemuan, $blok[$slotIdx % count($blok)]);
                        $terpakai = 0;
                        $unitPertemuanIni = [];
                        $ruang = $kapasitas;
                    }

                    $ambil = min($sisaUnit, max(1, $ruang));
                    $unitPertemuanIni[] = $unit->id;
                    $terpakai += $ambil;
                    $sisaUnit -= $ambil;

                    if ($terpakai >= $kapasitas) {
                        $rencana[] = ['jp' => $kapasitas, 'units' => array_values(array_unique($unitPertemuanIni))];
                        $slotIdx++;
                        $kapasitas = min($maksJpPerPertemuan, $blok[$slotIdx % count($blok)]);
                        $terpakai = 0;
                        $unitPertemuanIni = [];
                    }
                }
            }

            if ($terpakai > 0 || $unitPertemuanIni !== []) {
                $rencana[] = [
                    'jp' => max(1, $terpakai),
                    'units' => array_values(array_unique($unitPertemuanIni)),
                ];
            }

            $hasil = collect();
            foreach ($rencana as $idx => $item) {
                $pertemuan = $modul->pertemuan()->create([
                    'nomor' => $idx + 1,
                    'judul' => 'Pertemuan '.($idx + 1),
                    'jp' => $item['jp'],
                ]);
                $pertemuan->unitMateri()->sync($item['units']);
                $hasil->push($pertemuan);
            }

            return $hasil;
        });
    }

    /**
     * Format ringkasan alokasi untuk bagian Identitas modul,
     * mis. "4 JP × 45 menit (2 pertemuan: 2 JP + 2 JP)".
     */
    public function formatIdentitasAlokasi(ModulAjar $modul): string
    {
        // Jangan panggil loadMissing bila relasi sudah dimuat: loadMissing tetap
        // membangun query dan butuh koneksi DB, padahal datanya sudah ada.
        if (! $modul->relationLoaded('pertemuan')) {
            $modul->loadMissing('pertemuan');
        }
        $menit = (int) ($modul->menit_per_jp ?: 45);
        $pertemuan = $modul->pertemuan->sortBy('nomor')->values();

        if ($pertemuan->isEmpty()) {
            $total = (int) round((float) $modul->total_jp);

            return "{$total} JP × {$menit} menit";
        }

        $totalJp = (int) $pertemuan->sum('jp');
        $rincian = $pertemuan->map(fn (ModulAjarPertemuan $p) => "{$p->jp} JP")->implode(' + ');

        return "{$totalJp} JP × {$menit} menit ({$pertemuan->count()} pertemuan: {$rincian})";
    }

    /**
     * @param  Collection<int, ModulAjarUnitMateri>  $units
     * @param  array<string, float>  $faktor
     * @return array<int, int>
     */
    private function distribusiLargestRemainder(Collection $units, int $targetJp, array $faktor): array
    {
        $count = $units->count();
        if ($targetJp <= $count) {
            return array_fill(0, $count, 1);
        }

        $bobot = $units->map(function (ModulAjarUnitMateri $u) use ($faktor): float {
            $f = (float) ($faktor[$u->jenis] ?? 1.0);

            return max(1, (int) $u->kompleksitas) * $f;
        });

        $totalBobot = max(0.0001, (float) $bobot->sum());
        $hasil = [];
        $sisaPecahan = [];

        foreach ($bobot as $idx => $b) {
            $eksak = ($targetJp * $b) / $totalBobot;
            $lantai = max(1, (int) floor($eksak));
            $hasil[$idx] = $lantai;
            $sisaPecahan[$idx] = $eksak - floor($eksak);
        }

        $selisih = $targetJp - array_sum($hasil);
        if ($selisih > 0) {
            arsort($sisaPecahan);
            foreach (array_keys($sisaPecahan) as $idx) {
                if ($selisih <= 0) {
                    break;
                }
                $hasil[$idx]++;
                $selisih--;
            }
        } elseif ($selisih < 0) {
            asort($sisaPecahan);
            foreach (array_keys($sisaPecahan) as $idx) {
                if ($selisih >= 0) {
                    break;
                }
                if ($hasil[$idx] > 1) {
                    $hasil[$idx]--;
                    $selisih++;
                }
            }
        }

        return $hasil;
    }
}
