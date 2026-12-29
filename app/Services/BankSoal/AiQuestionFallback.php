<?php

namespace App\Services\BankSoal;

/**
 * Generator template cadangan butir AI saat Gemini belum siap atau gagal.
 */
class AiQuestionFallback
{
    public function __construct(private AiQuestionNormalizer $normalizer)
    {
    }

    /**
     * Generator template cadangan: dipakai saat AI belum siap / gagal, agar
     * editor tetap terisi dengan format yang sesuai tipe soal yang dipilih.
     */
    public function fallbackAiItems(
        string $mapel,
        string $topik,
        int $tipe,
        int $jumlah,
        int $kesulitan,
        string $subtipePg2 = 'pgk',
        string $interactionType = '',
        string $hotspotImageUrl = '',
        string $stimulusType = ''
    ): array {
        $label = [1 => 'Mudah', 2 => 'Sedang', 3 => 'Sukar'][$kesulitan] ?? 'Sedang';
        $materi = $topik !== '' ? $topik : ($mapel !== '' ? $mapel : 'Materi Pembelajaran');
        $items = [];
        $pakaiSvg = strtolower(trim($stimulusType)) === 'grafik_diagram_svg';

        for ($i = 1; $i <= $jumlah; $i++) {
            if ($pakaiSvg) {
                $svgJudul = e(mb_substr($materi, 0, 48));
                $stimulus = "<p><strong>Diagram {$label} &mdash; {$svgJudul} (butir {$i})</strong></p>"
                    .'<svg viewBox="0 0 600 240" width="100%" style="max-width:600px;height:auto;display:block;margin:8px auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;" xmlns="http://www.w3.org/2000/svg">'
                    .'<text x="300" y="28" text-anchor="middle" font-size="14" font-weight="bold" fill="#0f172a">Contoh Diagram Data (Ganti sesuai materi)</text>'
                    .'<line x1="70" y1="190" x2="540" y2="190" stroke="#64748b" stroke-width="2"/>'
                    .'<line x1="70" y1="50" x2="70" y2="190" stroke="#64748b" stroke-width="2"/>'
                    .'<rect x="120" y="130" width="60" height="60" fill="#3b82f6" rx="4"/><text x="150" y="122" text-anchor="middle" font-size="12" fill="#0f172a">30</text><text x="150" y="210" text-anchor="middle" font-size="12" fill="#475569">A</text>'
                    .'<rect x="230" y="90" width="60" height="100" fill="#10b981" rx="4"/><text x="260" y="82" text-anchor="middle" font-size="12" fill="#0f172a">50</text><text x="260" y="210" text-anchor="middle" font-size="12" fill="#475569">B</text>'
                    .'<rect x="340" y="110" width="60" height="80" fill="#f59e0b" rx="4"/><text x="370" y="102" text-anchor="middle" font-size="12" fill="#0f172a">40</text><text x="370" y="210" text-anchor="middle" font-size="12" fill="#475569">C</text>'
                    .'<rect x="450" y="70" width="60" height="120" fill="#6366f1" rx="4"/><text x="480" y="62" text-anchor="middle" font-size="12" fill="#0f172a">60</text><text x="480" y="210" text-anchor="middle" font-size="12" fill="#475569">D</text>'
                    .'</svg>';
            } else {
                $stimulus = "<p><strong>Stimulus {$label} &mdash; ".e($materi)." (butir {$i})</strong></p>"
                    .'<p>Gantikan paragraf ini dengan kasus, teks, atau data kontekstual yang relevan.</p>';
            }
            $soal = "<p>Pertanyaan {$i}: tuliskan pertanyaan {$label} terkait <em>".e($materi).'</em>.</p>';

            $entry = match (true) {
                $tipe === 2 && $subtipePg2 === 'pgkk' => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi' => [
                        'a' => 'Pernyataan benar 1',
                        'b' => 'Pernyataan salah 1',
                        'c' => 'Pernyataan benar 2',
                        'd' => 'Pernyataan salah 2',
                        'e' => 'Pernyataan benar 3',
                    ],
                    'jawaban' => ['a' => 'B', 'b' => 'S', 'c' => 'B', 'd' => 'S', 'e' => 'B'],
                ],
                $tipe === 2 => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi' => [
                        'a' => 'Pernyataan benar 1',
                        'b' => 'Pernyataan salah 1',
                        'c' => 'Pernyataan benar 2',
                        'd' => 'Pernyataan salah 2',
                        'e' => 'Pernyataan benar 3',
                    ],
                    'jawaban' => ['a', 'c', 'e'],
                ],
                $tipe === 3 => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'pairs' => [
                        ['kiri' => 'Istilah 1', 'kanan' => 'Pasangan 1'],
                        ['kiri' => 'Istilah 2', 'kanan' => 'Pasangan 2'],
                        ['kiri' => 'Istilah 3', 'kanan' => 'Pasangan 3'],
                        ['kiri' => 'Istilah 4', 'kanan' => 'Pasangan 4'],
                    ],
                ],
                $tipe === 4 => ['stimulus' => $stimulus, 'soal' => $soal, 'jawaban' => 'jawaban'],
                $tipe === 5 => ['stimulus' => $stimulus, 'soal' => $soal, 'jawaban' => '<p>Tuliskan uraian jawaban lengkap di sini.</p>'],
                default => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi_a' => 'Pilihan jawaban A',
                    'opsi_b' => 'Pilihan jawaban B',
                    'opsi_c' => 'Pilihan jawaban C',
                    'opsi_d' => 'Pilihan jawaban D',
                    'opsi_e' => 'Pilihan jawaban E',
                    'jawaban' => 'a',
                ],
            };

            if (in_array($interactionType, ['numberline', 'hotspot'], true)) {
                $entry['interaction_type'] = $interactionType;
                $entry['interaction_data'] = $this->normalizer->normalizeAiInteractionData($interactionType, [], $hotspotImageUrl);
            }

            $items[] = $entry;
        }

        return $items;
    }
}
