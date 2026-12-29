<?php

namespace App\Services\BankSoal;

use App\Services\KunciBenarSalah;
use App\Services\KunciMenjodohkan;

/**
 * Normalisasi keluaran AI bank soal: uraian JSON, bentuk butir per tipe,
 * pembersihan HTML/SVG, data interaksi, dan pemetaan ke struktur simpan.
 */
class AiQuestionNormalizer
{
    /**
     * Normalisasi tingkat kesulitan AI menjadi skala 1..3.
     * Menerima angka, kata (mudah/sedang/sulit), maupun kode Bloom (C1..C6).
     */
    public function normalizeAiDifficulty(mixed $value): int
    {
        if (is_numeric($value)) {
            return max(1, min(3, (int) $value));
        }

        return match (strtolower(trim((string) $value))) {
            'mudah', 'rendah', 'dasar', 'low', 'c1', 'c2' => 1,
            'sulit', 'sukar', 'tinggi', 'hots', 'high', 'c5', 'c6' => 3,
            default => 2,
        };
    }

    /**
     * Uraikan teks JSON dari AI (toleran terhadap markdown fence & pembungkus objek).
     */
    public function parseAiJson(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text) ?? $text;

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            $start = strpos($text, '[');
            $end = strrpos($text, ']');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            return [];
        }

        if (isset($decoded['items']) && is_array($decoded['items'])) {
            return $decoded['items'];
        }
        if (isset($decoded['preview']) && is_array($decoded['preview'])) {
            return $decoded['preview'];
        }
        if (isset($decoded['soal'])) {
            return [$decoded];
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /**
     * Normalisasi keluaran AI ke format baku per tipe (kontrak sama dengan view editor).
     */
    public function normalizeAiItems(
        array $items,
        int $tipe,
        int $jumlah,
        string $subtipePg2 = 'pgk',
        string $interactionType = '',
        string $hotspotImageUrl = ''
    ): array {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $stimulus = $this->sanitizeAiHtml(trim((string) ($item['stimulus'] ?? $item['wacana'] ?? '')));
            $soal = $this->sanitizeAiHtml(trim((string) ($item['soal'] ?? $item['question'] ?? '')));
            if ($soal === '') {
                continue;
            }

            // Fallback jika model membungkus stimulus di awal 'soal' dengan <div class="stimulus">...</div>
            if ($stimulus === '' && preg_match('/^\s*<div[^>]*class=["\'][^"\']*stimulus[^"\']*["\'][^>]*>(.*?)<\/div>\s*(.*)$/is', $soal, $m)) {
                $stimulus = trim($m[1]);
                $remainingSoal = trim($m[2]);
                if ($remainingSoal !== '') {
                    $soal = $remainingSoal;
                }
            }

            $entry = match (true) {
                $tipe === 2 && $subtipePg2 === 'pgkk' => $this->normalizeAiPgkkItem($item, $soal),
                $tipe === 2 => $this->normalizeAiPgkItem($item, $soal),
                $tipe === 3 => $this->normalizeAiMatchingItem($item, $soal),
                $tipe === 4 => ['soal' => $soal, 'jawaban' => $this->firstWord((string) ($item['jawaban'] ?? ''))],
                $tipe === 5 => ['soal' => $soal, 'jawaban' => (string) ($item['jawaban'] ?? '')],
                default => $this->normalizeAiPgItem($item, $soal),
            };
            // Butir yang kuncinya tidak cocok dengan opsi tidak dibawa ke pratinjau.
            if ($entry === null) {
                continue;
            }
            $entry['stimulus'] = $stimulus;

            $imgPrompt = trim((string) ($item['image_prompt'] ?? ''));
            if ($imgPrompt !== '') {
                $entry['image_prompt'] = mb_substr($imgPrompt, 0, 500);
                $entry['image_alt'] = mb_substr(trim(strip_tags((string) ($item['image_alt'] ?? 'Ilustrasi soal'))), 0, 160);
            }

            $effInteractionType = $interactionType !== ''
                ? $interactionType
                : strtolower(trim((string) ($item['interaction_type'] ?? '')));
            if (in_array($effInteractionType, ['numberline', 'hotspot'], true)) {
                $rawInteractionData = is_array($item['interaction_data'] ?? null) ? $item['interaction_data'] : [];
                $entry['interaction_type'] = $effInteractionType;
                $entry['interaction_data'] = $this->normalizeAiInteractionData($effInteractionType, $rawInteractionData, $hotspotImageUrl);
            }

            $normalized[] = $entry;

            if (count($normalized) >= $jumlah) {
                break;
            }
        }

        return $normalized;
    }

    /**
     * Bersihkan HTML/SVG hasil AI dari tag & atribut berbahaya sambil tetap
     * mengizinkan elemen vektor inline SVG aman (<svg>, <rect>, <circle>, <path>, <text>, dsb.).
     */
    public function sanitizeAiHtml(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $clean = preg_replace('/<\s*(script|iframe|object|embed|foreignObject)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html) ?? $html;
        $clean = preg_replace('/<\s*(script|iframe|object|embed|foreignObject)\b[^>]*\/?>/is', '', $clean) ?? $clean;
        // Hapus event handler inline seperti onclick=..., onload=...
        $clean = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        // Hapus skema javascript: atau vbscript: pada href/src/xlink:href
        $clean = preg_replace('/\s+(href|src|xlink:href)\s*=\s*(["\']?)\s*(?:javascript|vbscript):[^"\'>\s]*\2/i', '', $clean) ?? $clean;

        // Rapikan tampilan inline SVG (font konsisten, responsif, dan halo putih pada label agar tidak terpotong garis).
        if (stripos($clean, '<svg') !== false) {
            $clean = $this->polishAiSvg($clean);
        }

        return trim($clean);
    }

    /**
     * Post-processing ringan pada SVG hasil AI agar lebih rapi dan teks tidak terpotong garis.
     */
    public function polishAiSvg(string $html): string
    {
        return preg_replace_callback('/<svg\b([^>]*)>(.*?)<\/svg>/is', function (array $m): string {
            $attrs = $m[1];
            $inner = $m[2];

            // Pastikan font modern & lebar responsif tanpa menimpa style khusus yang sudah ada.
            if (preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/i', $attrs, $sm)) {
                $style = rtrim(trim($sm[2]), ';');
                if (! str_contains(strtolower($style), 'font-family')) {
                    $style .= ';font-family:system-ui,-apple-system,Segoe UI,sans-serif';
                }
                if (! str_contains(strtolower($style), 'max-width')) {
                    $style .= ';max-width:100%';
                }
                if (! str_contains(strtolower($style), 'height:')) {
                    $style .= ';height:auto';
                }
                $attrs = str_replace($sm[0], 'style="'.$style.'"', $attrs);
            } else {
                $attrs .= ' style="max-width:100%;height:auto;display:block;margin:10px auto;font-family:system-ui,-apple-system,Segoe UI,sans-serif;"';
            }

            // Beri halo putih halus pada <text> berwarna gelap yang belum memiliki stroke
            // sehingga label tetap jelas walaupun berdekatan dengan garis atau kurva.
            $inner = preg_replace_callback('/<text\b([^>]*)>/i', function (array $tm): string {
                $tAttrs = $tm[1];
                if (preg_match('/\bstroke\s*=/i', $tAttrs)) {
                    return $tm[0];
                }
                if (preg_match('/\bfill\s*=\s*["\']\s*(#fff(?:fff)?|white|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\))\s*["\']/i', $tAttrs)) {
                    return $tm[0];
                }

                return '<text'.$tAttrs.' paint-order="stroke" stroke="#ffffff" stroke-width="4" stroke-linejoin="round">';
            }, $inner) ?? $inner;

            return '<svg'.$attrs.'>'.$inner.'</svg>';
        }, $html) ?? $html;
    }

    public function normalizeAiInteractionData(string $type, array $raw, string $hotspotImageUrl = ''): array
    {
        if ($type === 'numberline') {
            $min = (float) ($raw['min'] ?? 0);
            $max = (float) ($raw['max'] ?? 100);
            if ($max <= $min) {
                $max = $min + 100;
            }
            $step = max(0.01, (float) ($raw['step'] ?? 1));
            $correct = (float) ($raw['correct_value'] ?? (($min + $max) / 2));
            $tolerance = max(0.0, (float) ($raw['tolerance'] ?? 0));

            return [
                'min' => $min,
                'max' => $max,
                'step' => $step,
                'correct_value' => $correct,
                'tolerance' => $tolerance,
            ];
        }

        $imageUrl = trim((string) ($hotspotImageUrl !== '' ? $hotspotImageUrl : ($raw['image_url'] ?? '')));
        $regions = [];
        foreach ((array) ($raw['regions'] ?? []) as $idx => $r) {
            if (! is_array($r)) {
                continue;
            }
            $coords = is_array($r['coords'] ?? null) ? $r['coords'] : [20 + ($idx * 120), 20, 110 + ($idx * 120), 100];
            $regions[] = [
                'id' => trim((string) ($r['id'] ?? ('r'.($idx + 1)))) ?: ('r'.($idx + 1)),
                'shape' => 'rect',
                'coords' => [
                    (int) ($coords[0] ?? 20),
                    (int) ($coords[1] ?? 20),
                    (int) ($coords[2] ?? 120),
                    (int) ($coords[3] ?? 100),
                ],
            ];
        }
        if (empty($regions)) {
            $regions = [
                ['id' => 'r1', 'shape' => 'rect', 'coords' => [30, 30, 130, 110]],
                ['id' => 'r2', 'shape' => 'rect', 'coords' => [170, 30, 270, 110]],
                ['id' => 'r3', 'shape' => 'rect', 'coords' => [310, 30, 410, 110]],
            ];
        }
        $correctRegion = trim((string) ($raw['correct_region'] ?? ($regions[0]['id'] ?? 'r1')));

        return [
            'image_url' => $imageUrl,
            'regions' => $regions,
            'correct_region' => $correctRegion,
        ];
    }

    /**
     * Opsi huruf A–E yang benar-benar terisi (teksnya tidak kosong).
     *
     * @return array<string, string> huruf besar => teks
     */
    public function opsiTerisi(array $opsi): array
    {
        $terisi = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $L) {
            $teks = trim(strip_tags((string) ($opsi[$L] ?? $opsi[strtolower($L)] ?? '')));
            if ($teks !== '') {
                $terisi[$L] = $teks;
            }
        }

        return $terisi;
    }

    /**
     * Kunci PG tunggal wajib menunjuk opsi yang terisi. Huruf kosong atau di luar
     * A–E menghasilkan null supaya butir tidak tersimpan dengan kunci tanpa opsi.
     */
    public function kunciPgSah(array $opsi, mixed $kunci): ?string
    {
        $huruf = strtoupper(substr((string) preg_replace('/[^a-eA-E]/', '', (string) $kunci), 0, 1));

        return isset($this->opsiTerisi($opsi)[$huruf]) ? $huruf : null;
    }

    /**
     * Kunci PGK: hanya huruf yang opsinya terisi, tanpa duplikat. Null bila
     * tersisa kurang dari dua kunci sah, karena PGK butuh minimal dua jawaban.
     */
    public function kunciPgkSah(array $opsi, mixed $keys): ?array
    {
        $terisi = $this->opsiTerisi($opsi);
        $diminta = is_string($keys) ? (preg_split('/[^a-eA-E]+/', $keys) ?: []) : (array) $keys;

        $sah = [];
        foreach ($diminta as $k) {
            $huruf = strtoupper(trim((string) $k));
            if (isset($terisi[$huruf]) && ! in_array($huruf, $sah, true)) {
                $sah[] = $huruf;
            }
        }

        return count($sah) >= 2 ? $sah : null;
    }

    public function normalizeAiPgItem(array $item, string $soal): ?array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($item['opsi_'.$k] ?? $source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $kunci = $this->kunciPgSah($opsi, $item['jawaban'] ?? '');

        return $kunci === null ? null : [
            'soal' => $soal,
            'opsi_a' => $opsi['a'],
            'opsi_b' => $opsi['b'],
            'opsi_c' => $opsi['c'],
            'opsi_d' => $opsi['d'],
            'opsi_e' => $opsi['e'],
            'jawaban' => strtolower($kunci),
        ];
    }

    /**
     * Butir AI bentuk Benar/Salah: status B/S untuk setiap pernyataan yang terisi.
     * Kunci dikembalikan sebagai peta huruf → B/S supaya pratinjau editor dan
     * mapAiItemForStorage memakai bentuk yang sama dengan simpan manual.
     */
    public function normalizeAiPgkkItem(array $item, string $soal): array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $raw = $item['jawaban'] ?? $item['kunci'] ?? [];
        $raw = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;

        $jawaban = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $nilai = is_array($raw) ? ($raw[$k] ?? $raw[strtoupper($k)] ?? null) : null;
            $normal = KunciBenarSalah::normalisasi($nilai);
            $jawaban[$k] = $normal ?? 'B';
        }

        return ['soal' => $soal, 'opsi' => $opsi, 'jawaban' => $jawaban];
    }

    public function normalizeAiPgkItem(array $item, string $soal): ?array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $keys = $this->kunciPgkSah($opsi, $item['jawaban'] ?? $item['kunci'] ?? []);

        return $keys === null ? null : ['soal' => $soal, 'opsi' => $opsi, 'jawaban' => array_map('strtolower', $keys)];
    }

    public function normalizeAiMatchingItem(array $item, string $soal): array
    {
        $pairs = [];
        $raw = $item['pairs'] ?? $item['pasangan'] ?? [];

        if (is_array($raw)) {
            foreach ($raw as $pair) {
                if (! is_array($pair)) {
                    continue;
                }
                $kiri = trim((string) ($pair['kiri'] ?? $pair['left'] ?? ''));
                $kanan = trim((string) ($pair['kanan'] ?? $pair['right'] ?? ''));
                if ($kiri !== '' && $kanan !== '') {
                    $pairs[] = ['kiri' => $kiri, 'kanan' => $kanan];
                }
            }
        }

        if (empty($pairs)) {
            $pairs = [
                ['kiri' => 'Istilah 1', 'kanan' => 'Pasangan 1'],
                ['kiri' => 'Istilah 2', 'kanan' => 'Pasangan 2'],
                ['kiri' => 'Istilah 3', 'kanan' => 'Pasangan 3'],
                ['kiri' => 'Istilah 4', 'kanan' => 'Pasangan 4'],
            ];
        }

        return ['soal' => $soal, 'pairs' => $pairs];
    }

    public function firstWord(string $value): string
    {
        $clean = trim(strip_tags($value));
        if ($clean === '') {
            return '';
        }

        $parts = preg_split('/\s+/', $clean) ?: [];

        return (string) ($parts[0] ?? '');
    }

    /**
     * Petakan satu butir AI ke struktur options & answer_key yang disimpan model.
     * Null berarti kunci jawaban AI tidak cocok dengan opsi yang ada, jadi butir
     * tidak layak disimpan.
     *
     * @return array{0: array, 1: array}|null
     */
    public function mapAiItemForStorage(int $tipe, array $item, string $subtipePg2 = 'pgk'): ?array
    {
        $letters = ['A', 'B', 'C', 'D', 'E'];

        switch ($tipe) {
            case 2: // PG Kompleks
                $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
                $options = [];
                foreach ($letters as $L) {
                    $options[$L] = (string) ($source[strtolower($L)] ?? $source[$L] ?? '');
                }

                if ($subtipePg2 === 'pgkk') {
                    $rawBs = $item['jawaban'] ?? [];
                    $rawBs = is_string($rawBs) ? (json_decode($rawBs, true) ?: []) : (array) $rawBs;

                    $kunciBs = [];
                    foreach ($letters as $L) {
                        if (trim($options[$L]) === '') {
                            continue;
                        }
                        $nilai = $rawBs[strtolower($L)] ?? $rawBs[$L] ?? null;
                        $kunciBs[$L] = KunciBenarSalah::normalisasi($nilai) ?? 'B';
                    }

                    return count($kunciBs) >= 2 ? [$options, $kunciBs] : null;
                }

                $keys = $this->kunciPgkSah($options, $item['jawaban'] ?? []);

                return $keys === null ? null : [$options, $keys];

            case 3: // Menjodohkan
                $left = [];
                $right = [];
                foreach ((array) ($item['pairs'] ?? []) as $pair) {
                    if (! is_array($pair)) {
                        continue;
                    }
                    $kiri = trim((string) ($pair['kiri'] ?? ''));
                    $kanan = trim((string) ($pair['kanan'] ?? ''));
                    if ($kiri === '' || $kanan === '') {
                        continue;
                    }
                    $left[] = $kiri;
                    $right[] = $kanan;
                }

                $pairs = ['left' => $left, 'right' => $right];

                return [$pairs, KunciMenjodohkan::matriks($left, $right)];

            case 4: // Isian Singkat
            case 5: // Esai / Uraian
                return [[], [(string) ($item['jawaban'] ?? '')]];

            default: // Pilihan Ganda
                $options = [];
                foreach ($letters as $L) {
                    $options[$L] = (string) ($item['opsi_'.strtolower($L)] ?? '');
                }

                $key = $this->kunciPgSah($options, $item['jawaban'] ?? '');

                return $key === null ? null : [$options, [$key]];
        }
    }
}
