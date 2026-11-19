<?php

namespace App\Services;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\PraktikRubrik;
use App\Models\PraktikRubrikLevel;

/**
 * Penilaian otomatis rubrik (port app/Libraries/PraktikGrading.php CI4).
 *
 * Dua hal yang sengaja dibetulkan dari aslinya:
 * - ambang KKTP dibuat bersambung; CI4 memakai (nilai >= min && nilai <= max) dengan
 *   batas integer sehingga nilai desimal seperti 65.3 tidak masuk interval mana pun dan
 *   halaman hasil menulis "Tidak Teridentifikasi";
 * - hanya kriteria bertipe otomatis/hybrid yang dinilai, tanpa menjalankan kode siswa
 *   (runTestCases/simulateExecution di CI4 hanya stub).
 */
class PraktikAutoGradeService
{
    /**
     * @return array{nilai: float, rincian: array<int, array<string, mixed>>, kriteria_dinilai: int}
     */
    public function grade(Praktik $praktik, PraktikHasil $hasil): array
    {
        $kriteria = $praktik->rubriks()
            ->whereIn('tipe_penilaian', ['otomatis', 'hybrid'])
            ->with('levels')
            ->get();

        $jawaban = $this->jawabanYangDinilai($hasil);
        $rincian = [];
        $total = 0.0;

        foreach ($kriteria as $rubrik) {
            $tercapai = $this->levelTertinggi($rubrik, $jawaban);
            $nilai = $tercapai === null
                ? 0.0
                : round((float) $tercapai->nilai_max * (float) $rubrik->bobot_persen / 100, 2);

            $total += $nilai;

            $rincian[] = [
                'rubrik_id' => $rubrik->id,
                'kode_kriteria' => $rubrik->kode_kriteria,
                'nama_kriteria' => $rubrik->nama_kriteria,
                'dimensi' => $rubrik->dimensi_penilaian,
                'bobot_persen' => (float) $rubrik->bobot_persen,
                'level' => $tercapai?->level,
                'nama_level' => $tercapai?->nama_level,
                'nilai' => $nilai,
                'sumber' => 'otomatis',
            ];
        }

        return [
            'nilai' => round($total, 2),
            'rincian' => $rincian,
            'kriteria_dinilai' => $kriteria->count(),
        ];
    }

    /**
     * Predikat KKTP bersambung tanpa celah desimal.
     */
    public static function predikat(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        return match (true) {
            $nilai <= 40.0 => 'BB',
            $nilai <= 65.0 => 'L',
            $nilai <= 85.0 => 'C',
            default => 'M',
        };
    }

    /**
     * Tuntas memakai KKM praktik bila mode kkm, mengikuti batas CI4 yang 66 untuk KKTP.
     */
    public static function tuntas(Praktik $praktik, ?float $nilai): bool
    {
        if ($nilai === null) {
            return false;
        }

        return $nilai >= (float) ($praktik->kkm ?: 70);
    }

    private function jawabanYangDinilai(PraktikHasil $hasil): string
    {
        $kode = trim((string) $hasil->kode_jawaban);

        return $kode !== '' ? $kode : trim((string) $hasil->jawaban_teks);
    }

    private function levelTertinggi(PraktikRubrik $rubrik, string $jawaban): ?PraktikRubrikLevel
    {
        if ($jawaban === '') {
            return null;
        }

        foreach ($rubrik->levels->sortByDesc('level') as $level) {
            if ($this->indikatorTerpenuhi($level->indikator_otomatis, $jawaban)) {
                return $level;
            }
        }

        return null;
    }

    /**
     * Level dianggap tercapai bila >= 70% indikator yang terisi pada level itu cocok.
     * Level tanpa indikator tidak dinilai otomatis — guru yang memberi angka.
     *
     * @param  array<string, mixed>|null  $indikator
     */
    private function indikatorTerpenuhi(?array $indikator, string $jawaban): bool
    {
        if (! is_array($indikator) || $indikator === []) {
            return false;
        }

        $periksa = 0;
        $cocok = 0;

        if (($pola = (array) ($indikator['required_patterns'] ?? [])) !== []) {
            $periksa++;
            $kandidat = array_filter($pola, fn ($p) => $this->cocokPola($p, $jawaban));
            if (count($kandidat) / count($pola) >= 0.8) {
                $cocok++;
            }
        }

        if (($terlarang = (array) ($indikator['forbidden_patterns'] ?? [])) !== []) {
            $periksa++;
            if (! $this->cocokPola($terlarang, $jawaban)) {
                $cocok++;
            }
        }

        $baris = preg_split('/\R/', $jawaban) ?: [];

        if (($min = (int) ($indikator['min_lines'] ?? 0)) > 0) {
            $periksa++;
            if (count($baris) >= $min) {
                $cocok++;
            }
        }

        if (($maks = (int) ($indikator['max_lines'] ?? 0)) > 0) {
            $periksa++;
            if (count($baris) <= $maks) {
                $cocok++;
            }
        }

        if (($kata = (array) ($indikator['contains_keywords'] ?? [])) !== []) {
            $periksa++;
            $rendah = mb_strtolower($jawaban);
            $ketemu = array_filter($kata, fn ($k) => mb_strpos($rendah, mb_strtolower(trim((string) $k))) !== false);
            if (count($ketemu) / count($kata) >= 0.7) {
                $cocok++;
            }
        }

        if (($kompleks = $indikator['complexity_score'] ?? null) !== null) {
            $periksa++;
            if ($this->kompleksitas($jawaban) >= (float) $kompleks) {
                $cocok++;
            }
        }

        return $periksa > 0 && $cocok / $periksa >= 0.7;
    }

    /**
     * Pola dibaca sebagai teks biasa, bukan PCRE kiriman siswa: satu pola rusak tidak
     * boleh menggagalkan seluruh proses penilaian.
     */
    private function cocokPola(array|string $pola, string $jawaban): bool
    {
        foreach ((array) $pola as $satu) {
            $satu = trim((string) $satu);

            if ($satu !== '' && mb_stripos($jawaban, $satu) !== false) {
                return true;
            }
        }

        return false;
    }

    /** Heuristik kepadatan kontrol alur, meniru calculateComplexity() CI4. */
    private function kompleksitas(string $jawaban): float
    {
        $kata = ['if', 'else', 'for', 'while', 'function', 'foreach', 'return', 'switch', 'try', 'class'];
        $rendah = mb_strtolower($jawaban);
        $skor = 0.0;

        foreach ($kata as $k) {
            $skor += substr_count($rendah, $k);
        }

        return round($skor * 2, 2);
    }
}
