<?php

namespace App\Services;

use App\Enums\QuestionType;

/**
 * ScoringService — Engine penyekoran soal terpadu CBT.
 *
 * Menjadi sumber kebenaran tunggal untuk evaluasi jawaban per tipe soal,
 * menjamin paritas fungsional dan akurasi 100% dengan sistem eksisting.
 */
class ScoringService
{
    /**
     * Evaluasi satu jawaban siswa terhadap kunci.
     *
     * @param  mixed  $jawab  Jawaban siswa (string raw, JSON, array, atau angka)
     * @param  mixed  $kunci  Kunci jawaban (string raw, JSON, atau array)
     * @return array{skor: float, is_correct: bool}
     */
    public function skorSoal(QuestionType|string|int|null $tipe, mixed $jawab, mixed $kunci, ?string $interactionType = null, mixed $interactionData = null, mixed $opsi = null): array
    {
        $enumTipe = $tipe instanceof QuestionType ? $tipe : QuestionType::fromLegacy($tipe);

        // Jawaban kosong selalu bernilai nol — termasuk butir interaktif.
        // Dulu pengecualian interaktif membuat numberline dengan correct_value = 0
        // menilai jawaban kosong sebagai benar ('' di-cast ke 0.0).
        if ($jawab === null || $jawab === '' || $jawab === [] || $enumTipe === null) {
            return ['skor' => 0.0, 'is_correct' => false];
        }

        // Tipe butir interaktif AKM/STEM (hotspot, number line).
        if ($interactionType === 'hotspot') {
            $data = is_array($interactionData) ? $interactionData : (json_decode((string) $interactionData, true) ?: []);
            $correct = $data['correct_region'] ?? null;
            $selected = is_array($jawab) ? ($jawab['region'] ?? ($jawab[0] ?? null)) : $jawab;
            $benar = ($correct !== null && (string) $selected === (string) $correct);

            return ['skor' => $benar ? 1.0 : 0.0, 'is_correct' => $benar];
        }

        if ($interactionType === 'numberline') {
            $data = is_array($interactionData) ? $interactionData : (json_decode((string) $interactionData, true) ?: []);
            $correct = (float) ($data['correct_value'] ?? 0);
            $tol = (float) ($data['tolerance'] ?? 0);
            $val = null;
            if (is_numeric($jawab)) {
                $val = (float) $jawab;
            } elseif (is_array($jawab)) {
                $kandidat = $jawab['value'] ?? $jawab[0] ?? null;
                if (is_numeric($kandidat)) {
                    $val = (float) $kandidat;
                }
            }

            if ($val === null) {
                return ['skor' => 0.0, 'is_correct' => false];
            }

            $benar = abs($val - $correct) <= $tol;

            return ['skor' => $benar ? 1.0 : 0.0, 'is_correct' => $benar];
        }

        // Butir survei (Likert, Frekuensi, Pilihan Kondisi, Ya/Tidak) tidak pernah
        // dinilai benar/salah dan tidak menyumbang skor ujian kognitif.
        if ($enumTipe->isSurvey()) {
            return ['skor' => 0.0, 'is_correct' => false];
        }

        $jawabStr = is_array($jawab) ? json_encode($jawab) : (string) $jawab;
        $kunciStr = is_array($kunci) ? json_encode($kunci) : ($kunci !== null ? (string) $kunci : null);

        return match ($enumTipe) {
            QuestionType::SINGLE_CHOICE => $this->skorPg($this->satuNilai($jawab), $this->satuNilai($kunci)),
            QuestionType::MULTIPLE_CHOICE => $this->skorPgk($jawabStr, $kunciStr),
            QuestionType::TRUE_FALSE_MATRIX => $this->skorPgkk($jawabStr, $kunciStr, $opsi),
            QuestionType::MATCHING => $this->skorJodohkan($jawabStr, $kunciStr),
            QuestionType::SHORT_ANSWER => $this->skorIsian($this->satuNilai($jawab), $kunciStr),
            QuestionType::ESSAY => $this->skorEsai($jawabStr, $kunciStr),
            default => ['skor' => 0.0, 'is_correct' => false],
        };
    }

    /**
     * Nilai satu butir bernilai tunggal (PG, isian) tersimpan dalam lebih dari satu
     * bentuk: 'A' dari API klien dan alur remedial, ['A'] dari SimpanJawabanAction
     * yang membungkus scalar, serta '["A"]' dari baris hasil migrasi. Tanpa dibuka,
     * normalizeAnswer() menghasilkan "[a]" dan jawaban yang tadinya benar jatuh ke
     * nol setiap kali nilai dihitung ulang (recalculate-jadwal, rekap guru, remedial).
     */
    private function satuNilai(mixed $nilai): string
    {
        $arr = $this->parseArrayAnswer($nilai);

        if (count($arr) === 1) {
            return (string) $arr[0];
        }

        return is_array($nilai) ? json_encode($nilai) : (string) ($nilai ?? '');
    }

    private function skorPg(string $jawab, ?string $kunci): array
    {
        $correct = $this->normalizeAnswer($jawab) === $this->normalizeAnswer($kunci);

        return [
            'skor' => $correct ? 1.0 : 0.0,
            'is_correct' => $correct,
        ];
    }

    private function skorPgk(string $jawab, ?string $kunci): array
    {
        $kunciArr = array_values(array_unique(array_filter(
            array_map([$this, 'normalizeAnswer'], $this->parseArrayAnswer($kunci)),
            static fn (string $v): bool => $v !== ''
        )));
        $jawabArr = array_values(array_unique(array_filter(
            array_map([$this, 'normalizeAnswer'], $this->parseArrayAnswer($jawab)),
            static fn (string $v): bool => $v !== ''
        )));

        $totalExpected = count($kunciArr);
        if ($totalExpected === 0) {
            return ['skor' => 0.0, 'is_correct' => false];
        }

        $correctCount = count(array_intersect($jawabArr, $kunciArr));
        $wrongCount = count(array_diff($jawabArr, $kunciArr));
        $skor = max(0.0, ($correctCount - $wrongCount) / $totalExpected);

        return [
            'skor' => round($skor, 4),
            'is_correct' => $skor >= 0.99,
        ];
    }

    private function skorPgkk(string $jawab, ?string $kunci, mixed $opsi = null): array
    {
        // Bila opsi ikut diberikan, pakai aturan yang sama dengan layar penilaian:
        // kunci posisional mengikuti huruf opsi apa adanya (mis. A, B, D), bukan
        // huruf A, B, C berurutan seperti parseMapAnswer().
        if ($opsi !== null) {
            $pernyataan = KunciBenarSalah::pernyataan($opsi, $kunci);
            $jawaban = KunciBenarSalah::petaJawaban($jawab);

            $total = 0;
            $correct = 0;
            foreach ($pernyataan as $satu) {
                if ($satu['kunci'] === null) {
                    continue;
                }
                $total++;
                if (($jawaban[$satu['kode']] ?? null) === $satu['kunci']) {
                    $correct++;
                }
            }

            if ($total === 0) {
                return ['skor' => 0.0, 'is_correct' => false];
            }

            $skor = $correct / $total;

            return [
                'skor' => round($skor, 4),
                'is_correct' => $skor >= 0.99,
            ];
        }

        $kObj = $this->parseMapAnswer($kunci);
        $jObj = $this->parseMapAnswer($jawab);

        $kMap = [];
        foreach ($kObj as $key => $val) {
            $kMap[strtolower(trim((string) $key))] = $this->normalizeBs($val);
        }

        $jMap = [];
        foreach ($jObj as $key => $val) {
            $jMap[strtolower(trim((string) $key))] = $this->normalizeBs($val);
        }

        $total = count($kMap);
        if ($total === 0) {
            return ['skor' => 0.0, 'is_correct' => false];
        }

        $correct = 0;
        foreach ($kMap as $key => $expected) {
            if (isset($jMap[$key]) && $jMap[$key] === $expected) {
                $correct++;
            }
        }

        $skor = $correct / $total;

        return [
            'skor' => round($skor, 4),
            'is_correct' => $skor >= 0.99,
        ];
    }

    private function skorJodohkan(string $jawab, ?string $kunci): array
    {
        // Bandingkan per baris lewat aturan yang sama dengan layar tinjauan, supaya
        // penilai dan guru tidak pernah berbeda memutuskan satu baris benar atau salah.
        // Untuk one_to_many, skor_total sudah menghitung penilaian parsial + anti-tebak.
        $dinilai = KunciMenjodohkan::tinjauan($kunci, $jawab);

        if ($dinilai['total'] === 0) {
            return ['skor' => 0.0, 'is_correct' => false];
        }

        $skor = (float) ($dinilai['skor_total'] ?? ($dinilai['total_benar'] / $dinilai['total']));

        return [
            'skor' => round($skor, 4),
            'is_correct' => $skor >= 0.99,
        ];
    }

    private function skorIsian(string $jawab, ?string $kunci): array
    {
        $acceptableAnswers = $this->parseAcceptableAnswers($kunci);
        $userAnswer = $this->normalizeAnswer($jawab);

        foreach ($acceptableAnswers as $acceptable) {
            if ($this->normalizeAnswer($acceptable) === $userAnswer) {
                return ['skor' => 1.0, 'is_correct' => true];
            }
        }

        return ['skor' => 0.0, 'is_correct' => false];
    }

    private function skorEsai(string $jawab, ?string $kunci): array
    {
        // Esai tidak pernah diskor otomatis dari input siswa (mencegah kecocokan
        // teks terhadap rubrik atau jawaban pendek bernilai penuh tanpa koreksi).
        // Koreksi resmi hanya lewat ExamGradeController / AiGradingService yang
        // menulis score + manually_graded langsung.
        return [
            'skor' => 0.0,
            'is_correct' => false,
        ];
    }

    public function normalizeAnswer(mixed $answer): string
    {
        if (! is_string($answer)) {
            $answer = (string) ($answer ?? '');
        }

        $answer = strip_tags($answer);
        $answer = html_entity_decode($answer, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $answer = mb_strtolower($answer, 'UTF-8');

        $accents = ['á', 'é', 'í', 'ó', 'ú', 'à', 'è', 'ì', 'ò', 'ù', 'â', 'ê', 'î', 'ô', 'û', 'ä', 'ë', 'ï', 'ö', 'ü', 'ñ', 'ç'];
        $noAccents = ['a', 'e', 'i', 'o', 'u', 'a', 'e', 'i', 'o', 'u', 'a', 'e', 'i', 'o', 'u', 'a', 'e', 'i', 'o', 'u', 'n', 'c'];
        $answer = str_replace($accents, $noAccents, $answer);

        $quotes = ['"', "'", "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{201E}", "\u{201A}", "\u{00AB}", "\u{00BB}", '`'];
        $answer = str_replace($quotes, '', $answer);

        $answer = trim(preg_replace('/\s+/u', ' ', $answer));
        $answer = rtrim($answer, '.,;:!?');

        return $answer;
    }

    public function parseArrayAnswer(mixed $answer): array
    {
        if (empty($answer)) {
            return [];
        }

        if (is_array($answer)) {
            return $answer;
        }

        if (is_string($answer)) {
            $decoded = json_decode($answer, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            if (preg_match('/^[aOsbidN]:/', $answer)) {
                $unserialized = @unserialize($answer);
                if ($unserialized !== false && is_array($unserialized)) {
                    return $unserialized;
                }
            }

            return [$answer];
        }

        return [$answer];
    }

    private function parseMapAnswer(mixed $answer): array
    {
        $arr = $this->parseArrayAnswer($answer);
        if (empty($arr)) {
            return [];
        }

        if (! array_is_list($arr)) {
            return $arr;
        }

        $map = [];
        foreach ($arr as $i => $val) {
            $map[chr(65 + $i)] = $val;
        }

        return $map;
    }

    private function parseAcceptableAnswers(mixed $kunci): array
    {
        if (empty($kunci)) {
            return [];
        }

        $arr = $this->parseArrayAnswer($kunci);
        $results = [];

        foreach ($arr as $item) {
            if (is_string($item) && str_contains($item, '|')) {
                $split = explode('|', $item);
                $results = array_merge($results, array_map('trim', $split));
            } else {
                $results[] = is_string($item) ? trim((string) $item) : $item;
            }
        }

        return $results;
    }

    private function normalizeBs(mixed $val): string
    {
        // Satu aturan Benar/Salah bersama editor, layar ujian, dan layar penilaian.
        // Nilai tak dikenal dikembalikan apa adanya seperti sebelumnya, supaya
        // pembanding kunci dan jawaban tetap memakai bentuk yang sama.
        $normal = KunciBenarSalah::normalisasi($val);

        if ($normal !== null) {
            return strtolower($normal);
        }

        return strtolower(trim((string) $val));
    }
}
