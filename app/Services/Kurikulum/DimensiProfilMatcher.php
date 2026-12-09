<?php

namespace App\Services\Kurikulum;

/**
 * Menyamakan nama dimensi profil hasil AI dengan daftar dimensi resmi template.
 *
 * AI sering menulis nama yang mirip tetapi tidak persis ("Penalar Kritis",
 * "Berpikir Kritis"). Nama yang mirip dipetakan ke nama resmi. Bila tidak ada
 * yang cocok sama sekali, dipakai dimensi resmi pertama agar bagian identifikasi
 * tidak kosong dan finalisasi tidak gagal.
 */
class DimensiProfilMatcher
{
    /**
     * @param  array<int, mixed>  $mentah  daftar dimensi keluaran AI
     * @param  array<int, array{nama: string, deskripsi?: string}>  $sah  dimensi resmi kerangka profil
     * @return array<int, array<string, mixed>>
     */
    public function saring(array $mentah, array $sah, string $judulModul = ''): array
    {
        if ($sah === []) {
            return array_slice(array_values(array_filter($mentah, 'is_array')), 0, 5);
        }

        $hasil = [];
        foreach ($mentah as $d) {
            if (! is_array($d)) {
                continue;
            }

            $nama = trim((string) ($d['dimensi'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $resmi = $this->cocok($nama, $sah);
            if ($resmi === null) {
                continue;
            }

            $d['dimensi'] = $resmi['nama'];
            $hasil[] = $d;

            if (count($hasil) >= 5) {
                break;
            }
        }

        if ($hasil !== []) {
            return $hasil;
        }

        return $this->cadangan($sah, $judulModul);
    }

    /**
     * @param  array<int, array{nama: string, deskripsi?: string}>  $sah
     * @return array{nama: string, deskripsi?: string}|null
     */
    public function cocok(string $nama, array $sah): ?array
    {
        $target = $this->normal($nama);
        if ($target === '') {
            return null;
        }

        foreach ($sah as $d) {
            $resmi = $this->normal((string) ($d['nama'] ?? ''));
            if ($resmi === '') {
                continue;
            }

            if ($resmi === $target || str_contains($resmi, $target) || str_contains($target, $resmi)) {
                return $d;
            }
        }

        $terbaik = null;
        $skor = 0.0;
        foreach ($sah as $d) {
            similar_text($target, $this->normal((string) ($d['nama'] ?? '')), $persen);
            if ($persen > $skor) {
                $skor = $persen;
                $terbaik = $d;
            }
        }

        // Ambang 55 mencegah pemetaan salah (mis. "Wirausaha Mandiri" 50% ke
        // "Kemandirian"), tetapi masih menerima variasi ejaan yang dekat.
        return $skor >= 55.0 ? $terbaik : null;
    }

    /**
     * Cadangan aman: tiga dimensi resmi pertama, dengan indikator umum.
     *
     * @param  array<int, array{nama: string, deskripsi?: string}>  $sah
     * @return array<int, array<string, string>>
     */
    private function cadangan(array $sah, string $judulModul): array
    {
        $judul = $judulModul !== '' ? $judulModul : 'modul ini';

        return collect($sah)
            ->take(3)
            ->map(fn ($d) => [
                'dimensi' => (string) $d['nama'],
                'indikator_pemilihan' => "Tampak pada aktivitas pembelajaran {$judul}.",
                'alasan' => (string) ($d['deskripsi'] ?? $d['nama']),
            ])
            ->values()
            ->all();
    }

    private function normal(string $teks): string
    {
        $teks = mb_strtolower(trim($teks));
        $teks = preg_replace('/[^\p{L}\p{N} ]+/u', ' ', $teks) ?? $teks;

        return trim(preg_replace('/\s+/u', ' ', $teks) ?? $teks);
    }
}
