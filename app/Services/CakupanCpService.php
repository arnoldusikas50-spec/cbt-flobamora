<?php

namespace App\Services;

use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use Illuminate\Support\Collection;

/**
 * Ketercakupan TP terhadap Capaian Pembelajaran (CP 046).
 *
 * CP master adalah baris `teacher_id NULL`. Sebuah CP dianggap tercakup bila ada
 * TP guru yang aktif & disetujui yang menunjuk baris itu lewat `cp_id`, atau
 * (data lama) lewat `kode_cp`/`elemen_cp` yang sama.
 */
class CakupanCpService
{
    /**
     * @param  Collection<int, TujuanPembelajaran>|null  $tp  Himpunan TP siap pakai
     *         (mis. hasil TujuanScopeService untuk satu periode). Null = TP approved
     *         aktif guru pada mapel ini tanpa batas periode, perilaku lama.
     * @return array{
     *     total: int,
     *     tercakup: int,
     *     persen: float,
     *     baris: array<int, array{cp: CapaianPembelajaran, tercakup: bool, oleh: array<int, string>, elemen: string}>
     * }
     */
    public function untuk(Teacher $guru, int $mapelId, ?string $fase = null, ?Collection $tp = null): array
    {
        $master = CapaianPembelajaran::query()
            ->master()
            ->where('is_active', true)
            ->where('mapel_id', $mapelId)
            ->when($fase, fn ($q) => $q->untukFase($fase))
            ->with('elemen')
            ->orderBy('kode')
            ->get();

        // Master dibaca lewat CapaianPembelajaran, TP lewat TujuanPembelajaran —
        // satu-satunya tempat dua model bertemu dalam satu perhitungan.
        $tp ??= TujuanPembelajaran::query()
            ->milikGuru($guru->id)
            ->where('mapel_id', $mapelId)
            ->where('is_active', true)
            ->where('status', 'approved')
            // Urutan `oleh` adalah bagian output: kunci eksplisit id agar tidak
            // bergantung pada index yang dipilih optimizer (dulu PK scan
            // `capaian_pembelajaran`, kini `tp_scope_index` bisa menang).
            ->orderBy('id')
            ->get(['id', 'kode', 'cp_id', 'kode_cp', 'elemen_cp', 'elemen_id']);

        $baris = [];
        $tercakup = 0;

        foreach ($master as $cp) {
            // Pencocokan dinormalisasi (case + spasi) supaya variasi penulisan
            // tidak dihitung sebagai CP yang belum tercakup.
            $norm = fn (?string $s): string => mb_strtolower(trim((string) $s));

            $elemenIdsCp = $cp->elemen->pluck('id')->all();

            $oleh = $tp->filter(function (TujuanPembelajaran $satu) use ($cp, $norm, $elemenIdsCp): bool {
                if ($satu->cp_id !== null && (int) $satu->cp_id === (int) $cp->id) {
                    return true;
                }

                if ($satu->kode_cp !== null && $satu->kode_cp !== '' && $norm($satu->kode_cp) === $norm($cp->kode)) {
                    return true;
                }

                if ($satu->elemen_id !== null && in_array((int) $satu->elemen_id, $elemenIdsCp, true)) {
                    return true;
                }

                return $satu->elemen_cp !== null
                    && $satu->elemen_cp !== ''
                    && $cp->elemen_cp !== null
                    && $cp->elemen_cp !== ''
                    && $norm($satu->elemen_cp) === $norm($cp->elemen_cp);
            })->pluck('kode')->filter()->values()->all();

            if ($oleh !== []) {
                $tercakup++;
            }

            // Label elemen dirakit di sini, bukan di Blade: menaruh @php inline
            // tepat sebelum {{ }} membuat placeholder Blade menempel pada kurung
            // kurawal dan seluruh blok tampil mentah di halaman.
            $elemen = $cp->elemen
                ->pluck('nama')
                ->map(fn ($nama) => trim((string) $nama))
                ->filter()
                ->implode(', ');

            if ($elemen === '') {
                $elemen = trim((string) ($cp->elemen_cp ?? ''));
            }

            $baris[] = [
                'cp' => $cp,
                'tercakup' => $oleh !== [],
                'oleh' => $oleh,
                'elemen' => $elemen,
            ];
        }

        $total = count($baris);

        return [
            'total' => $total,
            'tercakup' => $tercakup,
            'persen' => $total > 0 ? round($tercakup / $total * 100, 1) : 0.0,
            'baris' => $baris,
        ];
    }
}
