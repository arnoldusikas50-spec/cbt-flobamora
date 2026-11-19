<?php

namespace App\Services;

/**
 * BloomValidatorService (FR-QB-06)
 *
 * Memvalidasi sebaran Taksonomi Bloom Revisi (C1-C6) pada paket bank soal.
 * Menghitung proporsi HOTS (Higher-Order Thinking Skills: C4-C6) vs LOTS (C1-C3).
 */
class BloomValidatorService
{
    private array $targets = [
        'ulangan_harian' => ['C1' => 10, 'C2' => 20, 'C3' => 30, 'C4' => 25, 'C5' => 10, 'C6' => 5],
        'uts' => ['C1' => 5, 'C2' => 15, 'C3' => 25, 'C4' => 30, 'C5' => 15, 'C6' => 10],
        'uas' => ['C1' => 5, 'C2' => 10, 'C3' => 20, 'C4' => 35, 'C5' => 20, 'C6' => 10],
        'anbk' => ['C1' => 0, 'C2' => 5, 'C3' => 15, 'C4' => 35, 'C5' => 30, 'C6' => 15],
    ];

    private int $toleransi = 10;

    /**
     * Validasi sebaran level kognitif dari daftar butir soal.
     */
    public function validate(array $items, string $tipeUjian = 'uts'): array
    {
        $target = $this->targets[$tipeUjian] ?? $this->targets['uts'];
        $total = count($items);

        if ($total === 0) {
            return [
                'valid' => false,
                'total_items' => 0,
                'distribusi' => [],
                'rekomendasi' => ['Belum ada butir soal untuk divalidasi'],
            ];
        }

        $distribusi = ['C1' => 0, 'C2' => 0, 'C3' => 0, 'C4' => 0, 'C5' => 0, 'C6' => 0];
        foreach ($items as $item) {
            $level = strtoupper(trim(is_array($item) ? ($item['bloom_level'] ?? 'C3') : ($item->bloom_level ?? 'C3')));
            if (! isset($distribusi[$level])) {
                $level = 'C3'; // default fallback
            }
            $distribusi[$level]++;
        }

        $persen = [];
        foreach ($distribusi as $lvl => $count) {
            $persen[$lvl] = round(($count / $total) * 100, 1);
        }

        // HOTS: C4, C5, C6
        $hotsPct = $persen['C4'] + $persen['C5'] + $persen['C6'];
        $hotsTarget = $target['C4'] + $target['C5'] + $target['C6'];

        $rekomendasi = [];
        if ($hotsPct < ($hotsTarget - $this->toleransi)) {
            $rekomendasi[] = sprintf(
                'Proporsi HOTS (C4–C6) hanya %.1f%%, disarankan minimal %.1f%% untuk %s.',
                $hotsPct,
                $hotsTarget,
                strtoupper($tipeUjian)
            );
        }

        return [
            'valid' => empty($rekomendasi),
            'total_items' => $total,
            'distribusi' => $distribusi,
            'persentase' => $persen,
            'target' => $target,
            'skor_hots' => round($hotsPct, 1),
            'target_hots' => $hotsTarget,
            'rekomendasi' => $rekomendasi,
        ];
    }
}
