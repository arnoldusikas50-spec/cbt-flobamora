<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use Illuminate\Support\Collection;

/**
 * Agregasi nilai dua tingkat berdasarkan pengaturan Bank Soal:
 *   1. Bobot per jenis soal (`question_banks.quota_config`: bobot_pg,
 *      bobot_kompleks, bobot_jodohkan, bobot_isian, bobot_esai);
 *   2. Bobot per butir soal (`questions.weight`) di dalam masing-masing jenis.
 *
 * `quota_config` dibaca mentah — BUKAN `getPlannedQuotas()` yang mengisi default
 * `bobot_pg = weight_pg ?? 100`. Dengan default itu bank campuran tanpa bobot
 * terkonfigurasi akan menolkan semua kelompok non-PG. Jika seluruh bobot jenis
 * yang tampil bernilai 0,
 * agregasi jatuh kembali ke rata-rata tertimbang `questions.weight` lintas
 * semua butir attempt (jika seluruh weight = 1, identik dengan rata-rata biasa).
 */
class AgregasiNilaiService
{
    /** @var array<string, string> */
    private const KELOMPOK_JENIS = [
        'pg' => 'pg',
        'pgk' => 'kompleks',
        'pgkk' => 'kompleks',
        'jodohkan' => 'jodohkan',
        'isian' => 'isian',
        'esai' => 'esai',
    ];

    /**
     * Hitung nilai dasar (0–100) serta kontribusi per tipe soal untuk satu attempt.
     *
     * @param  Collection<int, ExamAnswer>|null  $answers  jawaban tersaring butir tugas (opsional)
     * @param  Collection<int, Question>|null  $questionsById  preload questions keyed by id (opsional)
     * @return array{
     *     raw_score: float,
     *     per_type: array{pg: float, pgk: float, pgkk: float, jodohkan: float, isian: float, esai: float},
     *     multiple_choice_score: float,
     *     essay_score: float,
     *     short_answer_score: float,
     * }
     */
    public function hitung(
        ExamAttempt $attempt,
        ?Collection $answers = null,
        ?Collection $questionsById = null,
    ): array {
        $answers = $answers ?? $attempt->jawabanDinilai();
        $butirIds = $attempt->idButir();

        if ($butirIds === []) {
            $butirIds = $answers->pluck('question_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        }

        if ($butirIds === []) {
            return $this->hasilKosong();
        }

        if ($questionsById === null) {
            $questionsById = Question::query()
                ->whereIn('id', $butirIds)
                ->get(['id', 'question_type', 'weight'])
                ->keyBy('id');
        }

        $skorPerButir = [];
        foreach ($answers as $ans) {
            $qid = (int) $ans->question_id;
            $skorPerButir[$qid] = ($skorPerButir[$qid] ?? 0.0) + (float) ($ans->score ?? 0.0);
        }

        // Kumpulkan skor & bobot tiap butir dalam kelompok jenis dan tipe spesifik.
        $kelompokData = []; // kelompok => ['weighted_score' => float, 'total_weight' => float]
        $tipeData = [];     // tipe (pg/pgk/pgkk/jodohkan/isian/esai) => ['weighted_score' => float, 'total_weight' => float, 'kelompok' => string]

        foreach ($butirIds as $qid) {
            /** @var Question|null $question */
            $question = $questionsById->get($qid);
            if (! $question) {
                continue;
            }

            // Butir survei (non-kognitif) selalu dikecualikan dari agregasi nilai ujian.
            if ($question->question_type instanceof QuestionType && $question->question_type->isSurvey()) {
                continue;
            }

            $tipe = $question->question_type instanceof QuestionType
                ? $question->question_type->value
                : (string) $question->question_type;
            $kelompok = self::KELOMPOK_JENIS[$tipe] ?? 'pg';
            $bobotButir = max(0.0, (float) ($question->weight ?? 1.0));
            $skor = min(1.0, max(0.0, (float) ($skorPerButir[$qid] ?? 0.0)));

            if (! isset($kelompokData[$kelompok])) {
                $kelompokData[$kelompok] = ['weighted_score' => 0.0, 'total_weight' => 0.0, 'raw_sum' => 0.0, 'count' => 0];
            }
            $kelompokData[$kelompok]['weighted_score'] += $skor * $bobotButir;
            $kelompokData[$kelompok]['total_weight'] += $bobotButir;
            $kelompokData[$kelompok]['raw_sum'] += $skor;
            $kelompokData[$kelompok]['count']++;

            if (! isset($tipeData[$tipe])) {
                $tipeData[$tipe] = ['weighted_score' => 0.0, 'total_weight' => 0.0, 'raw_sum' => 0.0, 'count' => 0, 'kelompok' => $kelompok];
            }
            $tipeData[$tipe]['weighted_score'] += $skor * $bobotButir;
            $tipeData[$tipe]['total_weight'] += $bobotButir;
            $tipeData[$tipe]['raw_sum'] += $skor;
            $tipeData[$tipe]['count']++;
        }

        if ($kelompokData === []) {
            return $this->hasilKosong();
        }

        $quotas = (array) ($attempt->examSchedule?->questionBank?->quota_config ?? []);
        $bobotKelompok = [];
        $totalBobotKelompok = 0.0;

        foreach (array_keys($kelompokData) as $kelompok) {
            $b = $this->bobotJenisDariQuotas($quotas, $kelompok);
            $bobotKelompok[$kelompok] = $b;
            $totalBobotKelompok += $b;
        }

        $perType = ['pg' => 0.0, 'pgk' => 0.0, 'pgkk' => 0.0, 'jodohkan' => 0.0, 'isian' => 0.0, 'esai' => 0.0];
        $totalNilai = 0.0;

        if ($totalBobotKelompok > 0.0) {
            // Mode 2 tingkat: bobot jenis soal (quota_config) -> bobot per butir (questions.weight).
            foreach ($kelompokData as $kelompok => $data) {
                $porsiJenis = ($bobotKelompok[$kelompok] / $totalBobotKelompok) * 100.0;
                $penyebutKelompok = $data['total_weight'] > 0.0 ? $data['total_weight'] : max(1, $data['count']);
                $capaianKelompok = $data['total_weight'] > 0.0
                    ? ($data['weighted_score'] / $penyebutKelompok)
                    : ($data['raw_sum'] / $penyebutKelompok);

                $totalNilai += $capaianKelompok * $porsiJenis;
            }

            foreach ($tipeData as $tipe => $data) {
                $kelompok = $data['kelompok'];
                $porsiJenis = ($bobotKelompok[$kelompok] / $totalBobotKelompok) * 100.0;
                $kData = $kelompokData[$kelompok];
                $penyebutKelompok = $kData['total_weight'] > 0.0 ? $kData['total_weight'] : max(1, $kData['count']);
                $pembilangTipe = $kData['total_weight'] > 0.0 ? $data['weighted_score'] : $data['raw_sum'];
                $perType[$tipe] = round(($pembilangTipe / $penyebutKelompok) * $porsiJenis, 2);
            }
        } else {
            // Fallback: bobot jenis belum diisi -> gunakan bobot per butir (questions.weight) lintas semua butir.
            $totalBobotSemua = array_sum(array_column($kelompokData, 'total_weight'));
            $gunakanWeight = $totalBobotSemua > 0.0;
            $penyebutSemua = $gunakanWeight
                ? $totalBobotSemua
                : max(1, (int) array_sum(array_column($kelompokData, 'count')));

            $totalSkorSemua = $gunakanWeight
                ? array_sum(array_column($kelompokData, 'weighted_score'))
                : array_sum(array_column($kelompokData, 'raw_sum'));

            $totalNilai = ($totalSkorSemua / $penyebutSemua) * 100.0;

            foreach ($tipeData as $tipe => $data) {
                $pembilang = $gunakanWeight ? $data['weighted_score'] : $data['raw_sum'];
                $perType[$tipe] = round(($pembilang / $penyebutSemua) * 100.0, 2);
            }
        }

        return [
            'raw_score' => round(min(100.0, max(0.0, $totalNilai)), 2),
            'per_type' => $perType,
            'multiple_choice_score' => round($perType['pg'] + $perType['pgk'] + $perType['pgkk'] + $perType['jodohkan'], 2),
            'essay_score' => $perType['esai'],
            'short_answer_score' => $perType['isian'],
        ];
    }

    /**
     * @param  array<string, mixed>  $quotas
     */
    private function bobotJenisDariQuotas(array $quotas, string $kelompok): float
    {
        $kandidat = match ($kelompok) {
            'pg' => [$quotas['bobot_pg'] ?? null, $quotas['pg']['bobot'] ?? null],
            'kompleks' => [$quotas['bobot_kompleks'] ?? null, $quotas['kompleks']['bobot'] ?? null, $quotas['pgk']['bobot'] ?? null],
            'jodohkan' => [$quotas['bobot_jodohkan'] ?? null, $quotas['jodohkan']['bobot'] ?? null],
            'isian' => [$quotas['bobot_isian'] ?? null, $quotas['isian']['bobot'] ?? null],
            'esai' => [$quotas['bobot_esai'] ?? null, $quotas['esai']['bobot'] ?? null],
            default => [],
        };

        foreach ($kandidat as $val) {
            if ($val !== null && $val !== '') {
                return max(0.0, (float) $val);
            }
        }

        return 0.0;
    }

    /**
     * @return array{
     *     raw_score: float,
     *     per_type: array{pg: float, pgk: float, pgkk: float, jodohkan: float, isian: float, esai: float},
     *     multiple_choice_score: float,
     *     essay_score: float,
     *     short_answer_score: float,
     * }
     */
    private function hasilKosong(): array
    {
        return [
            'raw_score' => 0.0,
            'per_type' => ['pg' => 0.0, 'pgk' => 0.0, 'pgkk' => 0.0, 'jodohkan' => 0.0, 'isian' => 0.0, 'esai' => 0.0],
            'multiple_choice_score' => 0.0,
            'essay_score' => 0.0,
            'short_answer_score' => 0.0,
        ];
    }
}
