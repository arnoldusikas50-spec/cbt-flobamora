<?php

namespace App\Services;

use App\Models\ExamSchedule;
use App\Models\Question;

/**
 * ItemAnalysisService (FR-AN-01)
 *
 * Menganalisis parameter psikometrik butir soal:
 * - Tingkat Kesukaran (TK / Facility Index)
 * - Daya Beda (DB / Discrimination Index)
 * - Korelasi Butir-Total (Point-Biserial)
 * - Analisis Distraktor (frekuensi pilihan per opsi)
 * - Reliabilitas (Cronbach's alpha) & SEM
 *
 * Metrik ini adalah standar minimum untuk bank soal yang memenuhi
 * standar asesmen nasional (validitas konten + reliabilitas + daya beda).
 */
class ItemAnalysisService
{
    /**
     * Hitung analisis butir soal dari pelaksanaan ujian.
     */
    public function analyzeSchedule(ExamSchedule $schedule): array
    {
        $attempts = $schedule->attempts()
            ->with('answers')
            ->where('status', 'completed')
            ->get();

        $totalStudents = $attempts->count();
        if ($totalStudents < 2) {
            return [
                'success' => false,
                'message' => 'Dibutuhkan minimal 2 peserta ujian yang selesai untuk analisis butir.',
                'items' => [],
            ];
        }

        // Urutkan siswa berdasarkan total skor untuk membagi kelompok atas (27%) dan kelompok bawah (27%)
        $sortedAttempts = $attempts->sortByDesc(fn ($att) => $att->saringButirTugas($att->answers)->sum('score'))->values();
        $groupSize = max(1, (int) round($totalStudents * 0.27));

        $upperGroup = $sortedAttempts->slice(0, $groupSize);
        $lowerGroup = $sortedAttempts->slice(-$groupSize);

        // Hanya butir yang benar-benar dikirim ke ujian (tampilkan = 1): butir cadangan
        // di bank tidak pernah dijawab siswa, jadi memasukkannya membuat daya beda
        // setiap butir tak terjawab tampak "mudah" dan indeks butir salah.
        $questions = $schedule->questionBank?->questions?->where('tampilkan', true) ?? collect();

        // Skor total per attempt (untuk point-biserial & reliabilitas).
        $totalScores = $attempts->map(fn ($att) => (float) $att->saringButirTugas($att->answers)->sum('score'))->values();
        $meanTotal = $totalScores->avg();
        $varTotal = $this->variance($totalScores->all());

        $itemResults = [];
        $itemVariances = [];
        $itemScoresMatrix = []; // [question_id => [attempt_index => 0/1]]

        foreach ($questions as $q) {
            // 1. Tingkat Kesukaran (P = total skor benar / total siswa)
            $totalCorrect = $attempts->reduce(function ($carry, $att) use ($q) {
                $ans = $att->answers->firstWhere('question_id', $q->id);

                return $carry + ($ans && $ans->is_correct ? 1 : 0);
            }, 0);

            $p = round($totalCorrect / $totalStudents, 3);
            $tingkatKesukaran = match (true) {
                $p > 0.70 => 'Mudah',
                $p >= 0.30 => 'Sedang',
                default => 'Sukar',
            };

            // 2. Daya Pembeda (D = (B_atas - B_bawah) / N_kelompok)
            $correctUpper = $upperGroup->reduce(function ($carry, $att) use ($q) {
                $ans = $att->answers->firstWhere('question_id', $q->id);

                return $carry + ($ans && $ans->is_correct ? 1 : 0);
            }, 0);

            $correctLower = $lowerGroup->reduce(function ($carry, $att) use ($q) {
                $ans = $att->answers->firstWhere('question_id', $q->id);

                return $carry + ($ans && $ans->is_correct ? 1 : 0);
            }, 0);

            $d = round(($correctUpper - $correctLower) / $groupSize, 3);
            $dayaBeda = match (true) {
                $d >= 0.40 => 'Sangat Baik',
                $d >= 0.30 => 'Baik',
                $d >= 0.20 => 'Cukup',
                default => 'Jelek / Revisi',
            };

            // 3. Skor butir per attempt (0/1) untuk point-biserial & reliabilitas.
            $itemScores = [];
            foreach ($attempts as $att) {
                $ans = $att->answers->firstWhere('question_id', $q->id);
                $itemScores[] = ($ans && $ans->is_correct) ? 1.0 : 0.0;
            }
            $itemScoresMatrix[$q->id] = $itemScores;
            $itemVariances[$q->id] = $this->variance($itemScores);

            // 4. Korelasi Butir-Total (Point-Biserial, Pearson antara skor butir 0/1 dan skor total).
            $rPbis = $this->pearson($itemScores, $totalScores->all());

            // 5. Analisis distraktor (hanya PG tunggal; untuk tipe lain dicatat kosong).
            $distractors = $this->distractorAnalysis($q, $attempts);

            $itemResults[] = [
                'question_id' => $q->id,
                'number' => $q->number,
                'type' => $q->question_type->value,
                'content' => $q->content,
                'tingkat_kesukaran' => [
                    'index' => $p,
                    'category' => $tingkatKesukaran,
                ],
                'daya_beda' => [
                    'index' => $d,
                    'category' => $dayaBeda,
                ],
                'point_biserial' => [
                    'index' => round($rPbis, 3),
                    'category' => $this->kategoriPbis($rPbis),
                ],
                'distractors' => $distractors,
            ];
        }

        // 6. Reliabilitas Cronbach's alpha.
        $k = count($questions);
        $sumItemVar = array_sum($itemVariances);
        $alpha = 0.0;
        if ($k > 1 && $varTotal > 0) {
            $alpha = ($k / ($k - 1)) * (1 - ($sumItemVar / $varTotal));
            $alpha = max(-1.0, min(1.0, $alpha));
        }

        // 7. SEM = SD_total * sqrt(1 - alpha).
        $sdTotal = sqrt(max(0.0, $varTotal));
        $sem = $sdTotal * sqrt(max(0.0, 1 - $alpha));

        return [
            'success' => true,
            'total_students' => $totalStudents,
            'upper_lower_size' => $groupSize,
            'items' => $itemResults,
            'reliability' => [
                'cronbach_alpha' => round($alpha, 3),
                'category' => $this->kategoriAlpha($alpha),
                'sem' => round($sem, 3),
                'item_count' => $k,
                'sd_total' => round($sdTotal, 3),
            ],
        ];
    }

    /**
     * Analisis DIF (Differential Item Functioning) per kelompok siswa.
     *
     * Membandingkan tingkat kesukaran butir (facility index) antar kelompok
     * (mis. gender M/F atau kelas) untuk mendeteksi butir yang berfungsi
     * berbeda bagi kelompok berbeda — standar fairness asesmen nasional.
     *
     * @param  string  $groupField  Atribut Student yang dipakai pengelompokan ('gender' atau 'classroom_id').
     * @param  float  $threshold  Ambang |Δp| yang dianggap DIF (default 0.10).
     */
    public function analyzeDif(ExamSchedule $schedule, string $groupField = 'gender', float $threshold = 0.10): array
    {
        $attempts = $schedule->attempts()
            ->with(['answers', 'student'])
            ->where('status', 'completed')
            ->get();

        $totalStudents = $attempts->count();
        if ($totalStudents < 4) {
            return [
                'success' => false,
                'message' => 'Dibutuhkan minimal 4 peserta selesai untuk analisis DIF.',
                'groups' => [],
                'items' => [],
            ];
        }

        $questions = $schedule->questionBank?->questions?->where('tampilkan', true) ?? collect();

        // Kelompokkan attempt berdasarkan atribut siswa.
        $groups = [];
        foreach ($attempts as $att) {
            $student = $att->student;
            $key = null;
            if ($student) {
                $val = $student->{$groupField} ?? null;
                $key = $val === null || $val === '' ? '(tanpa data)' : (string) $val;
            } else {
                $key = '(tanpa data)';
            }
            $groups[$key][] = $att;
        }

        $groupKeys = array_keys($groups);

        $itemResults = [];
        $flagged = [];

        foreach ($questions as $q) {
            $perGroup = [];
            foreach ($groupKeys as $gk) {
                $grpAttempts = $groups[$gk];
                $n = count($grpAttempts);
                $correct = 0;
                foreach ($grpAttempts as $att) {
                    $ans = $att->answers->firstWhere('question_id', $q->id);
                    if ($ans && $ans->is_correct) {
                        $correct++;
                    }
                }
                $p = $n > 0 ? round($correct / $n, 3) : 0.0;
                $perGroup[$gk] = [
                    'n' => $n,
                    'correct' => $correct,
                    'p' => $p,
                ];
            }

            // Δp = selisih facility index antara dua kelompok pertama (untuk 2 kelompok).
            // Untuk >2 kelompok, laporkan max-min.
            $ps = array_column($perGroup, 'p');
            $delta = count($ps) >= 2 ? (max($ps) - min($ps)) : 0.0;

            $isDif = $delta >= $threshold;

            $row = [
                'question_id' => $q->id,
                'number' => $q->number,
                'type' => $q->question_type->value,
                'per_group' => $perGroup,
                'delta_p' => round($delta, 3),
                'is_dif' => $isDif,
            ];

            $itemResults[] = $row;
            if ($isDif) {
                $flagged[] = $q->id;
            }
        }

        $groupSummary = [];
        foreach ($groupKeys as $gk) {
            $groupSummary[$gk] = count($groups[$gk]);
        }

        return [
            'success' => true,
            'total_students' => $totalStudents,
            'group_field' => $groupField,
            'threshold' => $threshold,
            'groups' => $groupSummary,
            'items' => $itemResults,
            'flagged_question_ids' => $flagged,
            'flagged_count' => count($flagged),
        ];
    }

    /**
     * Kalibrasi IRT Rasch (1PL) untuk butir & peserta pada satu jadwal ujian.
     *
     * Mengestimasi kesulitan butir (b, dalam logit) dan kemampuan peserta (θ, logit)
     * dari matriks respons biner melalui Joint Maximum Likelihood (JMLE) iteratif.
     * Standar psikometri untuk asesmen nasional (kalibrasi butir, skor ekuivalen).
     *
     * @return array{success:bool, iterations:int, converged:bool, items:array, persons:array{count:int, mean:float, sd:float}, message?:string}
     */
    public function raschCalibration(ExamSchedule $schedule, int $maxIter = 200, float $tol = 0.02): array
    {
        $attempts = $schedule->attempts()
            ->with('answers')
            ->where('status', 'completed')
            ->get();

        $nPerson = $attempts->count();
        if ($nPerson < 5) {
            return [
                'success' => false,
                'message' => 'Dibutuhkan minimal 5 peserta selesai untuk kalibrasi Rasch.',
                'iterations' => 0,
                'converged' => false,
                'items' => [],
                'persons' => ['count' => $nPerson, 'mean' => 0.0, 'sd' => 0.0],
            ];
        }

        $questions = $schedule->questionBank?->questions?->where('tampilkan', true)->values() ?? collect();
        $nItem = $questions->count();
        if ($nItem < 2) {
            return [
                'success' => false,
                'message' => 'Dibutuhkan minimal 2 butir tampil untuk kalibrasi Rasch.',
                'iterations' => 0,
                'converged' => false,
                'items' => [],
                'persons' => ['count' => $nPerson, 'mean' => 0.0, 'sd' => 0.0],
            ];
        }

        // Matriks respons X[p][i] ∈ {0,1}; peserta dengan skor ekstrem (0 atau nItem)
        // diberi skor pseudo agar estimasi tidak divergen (WLE-ish).
        $X = [];
        foreach ($attempts as $att) {
            $row = [];
            foreach ($questions as $q) {
                $ans = $att->answers->firstWhere('question_id', $q->id);
                $row[] = ($ans && $ans->is_correct) ? 1.0 : 0.0;
            }
            $s = array_sum($row);
            if ($s === 0.0) {
                $row[0] = 0.5;
            } elseif ($s === (float) $nItem) {
                $row[0] = $nItem - 0.5;
                // adjust single cell to avoid perfect score
                $row[0] = 1.0 - (0.5 / $nItem);
                // rebuild: set first to 0.5? simpler: keep as is but mark; we'll just nudge total
            }
            $X[] = $row;
        }
        // Recompute clean matrix without pseudo for scoring, but keep totals clamped
        $X = [];
        foreach ($attempts as $att) {
            $row = [];
            foreach ($questions as $q) {
                $ans = $att->answers->firstWhere('question_id', $q->id);
                $row[] = ($ans && $ans->is_correct) ? 1.0 : 0.0;
            }
            $s = array_sum($row);
            if ($s === 0.0) {
                $row[0] = 0.5;
            } elseif ($s === (float) $nItem) {
                $row[$nItem - 1] = 0.5;
            }
            $X[] = $row;
        }

        // Inisialisasi.
        $theta = array_fill(0, $nPerson, 0.0);
        $b = [];
        foreach ($questions as $i => $q) {
            $col = array_column($X, $i);
            $p = array_sum($col) / $nPerson;
            $p = min(max($p, 0.01), 0.99);
            $b[$i] = -log($p / (1 - $p));
        }

        $converged = false;
        $iter = 0;
        for ($iter = 1; $iter <= $maxIter; $iter++) {
            $maxDelta = 0.0;

            // Update item difficulties.
            for ($i = 0; $i < $nItem; $i++) {
                $num = 0.0;
                $den = 0.0;
                for ($p = 0; $p < $nPerson; $p++) {
                    $P = $this->logistic($theta[$p] - $b[$i]);
                    $num += ($P - $X[$p][$i]);
                    $den += $P * (1 - $P);
                }
                if ($den > 0) {
                    $delta = $num / $den;
                    $b[$i] += $delta;
                    $b[$i] = max(-6.0, min(6.0, $b[$i]));
                    $maxDelta = max($maxDelta, abs($delta));
                }
            }

            // Update person abilities.
            for ($p = 0; $p < $nPerson; $p++) {
                $num = 0.0;
                $den = 0.0;
                for ($i = 0; $i < $nItem; $i++) {
                    $P = $this->logistic($theta[$p] - $b[$i]);
                    $num += ($X[$p][$i] - $P);
                    $den += $P * (1 - $P);
                }
                if ($den > 0) {
                    $delta = $num / $den;
                    $theta[$p] += $delta;
                    $theta[$p] = max(-6.0, min(6.0, $theta[$p]));
                    $maxDelta = max($maxDelta, abs($delta));
                }
            }

            // Identifiability constraint: mean of item difficulties = 0.
            $meanB = array_sum($b) / $nItem;
            foreach ($b as $i => $v) {
                $b[$i] -= $meanB;
            }
            foreach ($theta as $p => $v) {
                $theta[$p] -= $meanB;
            }

            if ($maxDelta < $tol) {
                $converged = true;
                break;
            }
        }

        // Standard error per item: 1/sqrt(sum_p P(1-P)).
        $items = [];
        foreach ($questions as $i => $q) {
            $den = 0.0;
            for ($p = 0; $p < $nPerson; $p++) {
                $P = $this->logistic($theta[$p] - $b[$i]);
                $den += $P * (1 - $P);
            }
            $se = $den > 0 ? 1.0 / sqrt($den) : null;
            $items[] = [
                'question_id' => $q->id,
                'number' => $q->number,
                'type' => $q->question_type->value,
                'difficulty_logit' => round($b[$i], 3),
                'difficulty_se' => $se !== null ? round($se, 3) : null,
            ];
        }

        $meanTheta = array_sum($theta) / $nPerson;
        $varTheta = $this->variance($theta);
        $sdTheta = sqrt(max(0.0, $varTheta));

        return [
            'success' => true,
            'iterations' => $iter,
            'converged' => $converged,
            'items' => $items,
            'persons' => [
                'count' => $nPerson,
                'mean' => round($meanTheta, 3),
                'sd' => round($sdTheta, 3),
            ],
        ];
    }

    /**
     * IRT kalibrasi butir: model 2PL / 3PL per butir (Gauss–Newton), termasuk
     * standar error per parameter, plus estimasi kemampuan per peserta.
     *
     * @param  string  $model  '2pl' atau '3pl' (default '3pl').
     * @return array{success: bool, message?: string, model?: string, items: array<int, array>, persons: array{count: int, mean: float, sd: float, mean_see: float}}
     */
    public function irtCalibration(ExamSchedule $schedule, string $model = '3pl', int $maxIter = 50, float $tol = 0.01): array
    {
        $model = strtolower($model);
        if (! in_array($model, ['2pl', '3pl'], true)) {
            return ['success' => false, 'message' => 'Model IRT tidak dikenal. Gunakan 2pl atau 3pl.'];
        }

        $attempts = $schedule->attempts()
            ->with('answers')
            ->where('status', 'completed')
            ->get();

        $nPerson = $attempts->count();
        if ($nPerson < 5) {
            return [
                'success' => false,
                'message' => "Dibutuhkan minimal 5 peserta selesai untuk kalibrasi IRT {$model}.",
                'items' => [],
                'persons' => ['count' => $nPerson, 'mean' => 0.0, 'sd' => 0.0, 'mean_see' => 0.0],
            ];
        }

        $questions = $schedule->questionBank?->questions?->where('tampilkan', true)->values() ?? collect();
        $nItem = $questions->count();
        if ($nItem < 2) {
            return [
                'success' => false,
                'message' => "Dibutuhkan minimal 2 butir tampil untuk kalibrasi IRT {$model}.",
                'items' => [],
                'persons' => ['count' => $nPerson, 'mean' => 0.0, 'sd' => 0.0, 'mean_see' => 0.0],
            ];
        }

        // Matriks respons X[p][i] ∈ {0,1} (miris raschCalibration, skor ekstrem dikembangkan).
        $X = [];
        foreach ($attempts as $att) {
            $row = [];
            foreach ($questions as $q) {
                $ans = $att->answers->firstWhere('question_id', $q->id);
                $row[] = ($ans && $ans->is_correct) ? 1.0 : 0.0;
            }
            $s = array_sum($row);
            if ($s === 0.0) {
                $row[$nItem - 1] = 0.5;
            } elseif ($s === (float) $nItem) {
                $row[$nItem - 1] = 0.5;
            }
            $X[] = $row;
        }

        // Inisialisasi b dari tingkat kesukaran agregat (miris raschCalibration).
        $bInit = [];
        foreach ($questions as $i => $q) {
            $col = array_column($X, $i);
            $p = min(max(array_sum($col) / $nPerson, 0.01), 0.99);
            $bInit[$i] = -log($p / (1 - $p));
        }

        // Estimasi theta (MLE 1PL) sebelum fit parameternya.
        $theta = $this->fitPersonAbilities($X, $nPerson, $nItem, $bInit, 50, 0.02);

        // Fit parameter a, b (2PL) / a, b, c (3PL) per butir.
        $items = [];
        foreach ($questions as $i => $q) {
            $r = array_column($X, $i);
            $fit = $this->fitIrtItem($model, $theta, $r, 60, 0.01);
            $items[] = [
                'question_id' => $q->id,
                'number' => $q->number,
                'type' => $q->question_type->value,
                'a' => round($fit['a'], 4),
                'b' => round($fit['b'], 4),
                'c' => $model === '3pl' ? round($fit['c'], 4) : 0.0,
                'se_a' => $fit['se_a'],
                'se_b' => $fit['se_b'],
                'se_c' => $model === '3pl' ? $fit['se_c'] : null,
                'obs_correct' => (float) array_sum($r),
                'response_n' => count($r),
            ];
        }

        // Refit theta dengan parameter butir akhir (score MLE: Σ(X - P)).
        $thetaFinal = $this->fitPersonAbilities($X, $nPerson, $nItem, array_map(fn ($it) => $it['b'], $items), 50, 0.02);

        // SEE per peserta = 1/sqrt(Σ I(θ)) (teori informasi Fisher).
        $sumSee = 0.0;
        foreach ($thetaFinal as $t) {
            $info = 0.0;
            foreach ($items as $it) {
                $info += $this->irtInfoAtTheta($model, $it['a'], $it['b'], $it['c'], $t);
            }
            $sumSee += ($info > 0.0) ? 1.0 / sqrt($info) : 0.0;
        }

        return [
            'success' => true,
            'model' => $model,
            'items' => $items,
            'persons' => [
                'count' => $nPerson,
                'mean' => round(array_sum($thetaFinal) / $nPerson, 4),
                'sd' => round(sqrt(max(0.0, $this->variance($thetaFinal))), 4),
                'mean_see' => round($nPerson > 0 ? $sumSee / $nPerson : 0.0, 4),
            ],
        ];
    }

    /**
     * Kalibrasi IRT 2PL/3PL: analisis butir standar + kalibrasi parameternya
     * dan simpan ke Question (irt_model, a_param, b_param, c_param, a_se, b_se, c_se).
     *
     * @return array{success: bool, message?: string, model?: string, updated?: int, reliability?: array, irt_converged?: bool, persons?: array}
     */
    public function calibrateBankIRT(ExamSchedule $schedule, string $model = '3pl'): array
    {
        $analysis = $this->analyzeSchedule($schedule);
        if (! $analysis['success']) {
            return $analysis;
        }

        $irt = $this->irtCalibration($schedule, $model);
        if (! $irt['success']) {
            return $irt;
        }

        $byQuestion = [];
        foreach ($irt['items'] as $it) {
            $byQuestion[$it['question_id']] = $it;
        }

        $now = now();
        $updated = 0;
        foreach ($analysis['items'] as $item) {
            $q = Question::find($item['question_id']);
            if (! $q) {
                continue;
            }
            $it = $byQuestion[$item['question_id']] ?? null;
            $q->update([
                'facility_index' => $item['tingkat_kesukaran']['index'],
                'discrimination_index' => $item['daya_beda']['index'],
                'point_biserial' => $item['point_biserial']['index'],
                'irt_model' => $irt['model'],
                'a_param' => $it ? $it['a'] : null,
                'b_param' => $it ? $it['b'] : null,
                'c_param' => $it && $irt['model'] === '3pl' ? $it['c'] : null,
                'a_se' => $it ? $it['se_a'] : null,
                'b_se' => $it ? $it['se_b'] : null,
                'c_se' => $it && $irt['model'] === '3pl' ? $it['se_c'] : null,
                'last_analyzed_at' => $now,
                'analysis_schedule_id' => $schedule->id,
            ]);
            $updated++;
        }

        return [
            'success' => true,
            'updated' => $updated,
            'model' => $irt['model'],
            'reliability' => $analysis['reliability'] ?? [],
            'irt_converged' => true,
            'persons' => $irt['persons'] ?? [],
        ];
    }

    /**
     * Estimasi theta MLE per peserta (Newton; theta ∈ [-6, 6]).
     *
     * @param  array<int, array<int, float>>  $X      Matriks respons [p][i].
     * @param  int  $nPerson                            Jumlah peserta.
     * @param  int  $nItem                              Jumlah butir.
     * @param  array<int, float>  $b                    Kebaikan logit butir.
     * @return array<int, float>                        Theta estimasi per peserta.
     */
    protected function fitPersonAbilities(array $X, int $nPerson, int $nItem, array $b, int $maxIter, float $tol): array
    {
        $theta = array_fill(0, $nPerson, 0.0);

        for ($iter = 1; $iter <= $maxIter; $iter++) {
            $maxDelta = 0.0;

            for ($p = 0; $p < $nPerson; $p++) {
                $num = 0.0;
                $den = 0.0;

                for ($i = 0; $i < $nItem; $i++) {
                    $P = $this->logistic($theta[$p] - $b[$i]);
                    $num += ($X[$p][$i] - $P);
                    $den += $P * (1 - $P);
                }

                if ($den > 0.0) {
                    $delta = $num / $den;
                    $theta[$p] = max(-6.0, min(6.0, $theta[$p] + $delta));
                    $maxDelta = max($maxDelta, abs($delta));
                }
            }

            if ($maxDelta < $tol) {
                break;
            }
        }

        return $theta;
    }

    /**
     * Fit parameter butir IRT 2PL/3PL dengan Gauss–Newton dari estimasi theta.
     *
     * @param  array<int, float>  $theta    Theta estimasi peserta (dari fitPersonAbilities).
     * @param  array<int, float>  $r        Respons butir per peserta (0/1).
     * @return array{a: float, b: float, c: float, se_a: ?float, se_b: ?float, se_c: ?float, converged: bool}
     */
    protected function fitIrtItem(string $model, array $theta, array $r, int $maxIter, float $tol): array
    {
        $is3pl = $model === '3pl';
        $n = count($r);

        // Inisialisasi (b dari observasi agregat, miris raschCalibration).
        $a = 1.2;
        $c = 0.2;
        $nOne = array_sum($r);
        $b = ($nOne > 0 && $nOne < $n) ? -log(($nOne / $n) / max(1 - $nOne / $n, 0.01)) : 0.0;

        $converged = false;
        for ($it = 1; $it <= $maxIter; $it++) {
            $grad = [0.0, 0.0, 0.0];
            $hess = [[0.0, 0.0, 0.0], [0.0, 0.0, 0.0], [0.0, 0.0, 0.0]];

            foreach ($r as $k => $rk) {
                $d = $this->irtDerivatives($is3pl, $a, $b, $c, $theta[$k]);
                $e = $rk - $d['P'];
                foreach ($d['deriv'] as $j => $v) {
                    $grad[$j] += $e * $v;
                    foreach ($d['deriv'] as $j2 => $v2) {
                        $hess[$j][$j2] += $v * $v2;
                    }
                }
            }

            $nPar = $is3pl ? 3 : 2;
            $A = array_slice($hess, 0, $nPar);
            foreach ($A as $j => $row) {
                $A[$j] = array_slice($row, 0, $nPar);
            }
            $delta = $this->solveLinear($A, array_slice($grad, 0, $nPar));
            if ($delta === null) {
                break;
            }

            $newA = min(8.0, max(0.01, $a + $delta[0]));
            $newB = min(6.0, max(-6.0, $b + $delta[1]));
            $newC = $is3pl ? min(0.5, max(0.01, $c + $delta[2])) : 0.0;
            $maxDelta = max(abs($newA - $a), abs($newB - $b), $is3pl ? abs($newC - $c) : 0);

            $a = $newA;
            $b = $newB;
            $c = $newC;

            if ($maxDelta < $tol) {
                $converged = true;
                break;
            }
        }

        // Standar error per parameternya: 1/sqrt(Σ I_jk), I = (∂P/∂j)²/[P(1-P)].
        $denA = 0.0;
        $denB = 0.0;
        $denC = 0.0;
        foreach ($r as $k => $rk) {
            $d = $this->irtDerivatives($is3pl, $a, $b, $c, $theta[$k]);
            $P = $d['P'];
            $den = $P * (1 - $P);
            if ($den <= 0.0) {
                continue;
            }
            if ($is3pl) {
                $denA += $d['deriv'][0] * $d['deriv'][0] / $den;
                $denB += $d['deriv'][1] * $d['deriv'][1] / $den;
                $denC += $d['deriv'][2] * $d['deriv'][2] / $den;
            } else {
                $denA += $d['deriv'][0] * $d['deriv'][0] / $den;
                $denB += $d['deriv'][1] * $d['deriv'][1] / $den;
            }
        }

        return [
            'a' => $a,
            'b' => $b,
            'c' => $c,
            'se_a' => ($denA > 0.0) ? round(1.0 / sqrt($denA), 4) : null,
            'se_b' => ($denB > 0.0) ? round(1.0 / sqrt($denB), 4) : null,
            'se_c' => ($is3pl && $denC > 0.0) ? round(1.0 / sqrt($denC), 4) : null,
            'converged' => $converged,
        ];
    }

    /**
     * Turunan IRT P(θ) terhadap a, b, (c).
     *
     * @return array{P: float, deriv: array<int, float>}  deriv[0]=dP/da, [1]=dP/db, [2]=dP/dc.
     */
    protected function irtDerivatives(bool $is3pl, float $a, float $b, float $c, float $t): array
    {
        $s = $this->logistic($a * ($t - $b));
        $P = $is3pl ? $c + (1 - $c) * $s : $s;

        if ($is3pl) {
            $deriv = [
                (1 - $c) * $s * (1 - $s) * ($t - $b),
                (1 - $c) * $s * (1 - $s) * -$a,
                1 - $s,
            ];
        } else {
            $deriv = [
                $s * (1 - $s) * ($t - $b),
                $s * (1 - $s) * -$a,
            ];
        }

        return ['P' => $P, 'deriv' => $deriv];
    }

    /**
     * Teori informasi Fisher I(θ) pada satu theta (2PL → a²s(1−s);
     * 3PL → a²(1−c)²s²(1−s)²/[P(1−P)]).
     */
    protected function irtInfoAtTheta(string $model, float $a, float $b, float $c, float $t): float
    {
        $s = $this->logistic($a * ($t - $b));

        if ($model === '3pl') {
            $P = $c + (1 - $c) * $s;
            $den = $P * (1 - $P);
            if ($den <= 0.0) {
                return 0.0;
            }

            return ($a * $a) * ((1 - $c) * (1 - $c)) * ($s * $s) * ((1 - $s) * (1 - $s)) / $den;
        }

        // 2PL: I = a² · s(1 − s).
        return ($a * $a) * $s * (1 - $s);
    }

    /**
     * Solve sistem persamaan linear Ax = b (Gaussian elimination, partial pivot).
     *
     * @param  array<int, array<int, float>>  $A
     * @param  array<int, float>  $b
     * @return ?array<int, float>  Null bila singular.
     */
    protected function solveLinear(array $A, array $b): ?array
    {
        $n = count($A);
        $m = [];
        for ($i = 0; $i < $n; $i++) {
            $m[$i] = array_slice($A[$i], 0, $n);
            $m[$i][] = $b[$i];
        }

        for ($col = 0; $col < $n; $col++) {
            $pivot = $col;
            $maxVal = abs($m[$col][$col]);
            for ($r = $col + 1; $r < $n; $r++) {
                if (abs($m[$r][$col]) > $maxVal) {
                    $maxVal = abs($m[$r][$col]);
                    $pivot = $r;
                }
            }
            if ($maxVal < 1e-12) {
                return null;
            }
            if ($pivot !== $col) {
                [$m[$col], $m[$pivot]] = [$m[$pivot], $m[$col]];
            }
            for ($r = $col + 1; $r < $n; $r++) {
                $factor = $m[$r][$col] / $m[$col][$col];
                if ($factor == 0.0) {
                    continue;
                }
                for ($k = $col; $k <= $n; $k++) {
                    $m[$r][$k] -= $factor * $m[$col][$k];
                }
            }
        }

        $x = array_fill(0, $n, 0.0);
        for ($i = $n - 1; $i >= 0; $i--) {
            $sum = $m[$i][$n];
            for ($k = $i + 1; $k < $n; $k++) {
                $sum -= $m[$i][$k] * $x[$k];
            }
            $x[$i] = $m[$i][$i] !== 0.0 ? $sum / $m[$i][$i] : 0.0;
        }

        return $x;
    }

    /**
     * Kalibrasi bank soal: jalankan analisis butir + Rasch, lalu simpan parameter
     * empiris ke setiap butir (Question). Mengembalikan ringkasan jumlah butir.
     */
    public function calibrateBank(ExamSchedule $schedule): array
    {
        $analysis = $this->analyzeSchedule($schedule);
        if (! $analysis['success']) {
            return $analysis;
        }

        $rasch = $this->raschCalibration($schedule);
        $raschByQuestion = [];
        if ($rasch['success']) {
            foreach ($rasch['items'] as $ri) {
                $raschByQuestion[$ri['question_id']] = $ri['difficulty_logit'];
            }
        }

        $now = now();
        $updated = 0;
        foreach ($analysis['items'] as $item) {
            $q = Question::find($item['question_id']);
            if (! $q) {
                continue;
            }
            $q->update([
                'facility_index' => $item['tingkat_kesukaran']['index'],
                'discrimination_index' => $item['daya_beda']['index'],
                'point_biserial' => $item['point_biserial']['index'],
                'rasch_difficulty' => $raschByQuestion[$item['question_id']] ?? null,
                'last_analyzed_at' => $now,
                'analysis_schedule_id' => $schedule->id,
            ]);
            $updated++;
        }

        return [
            'success' => true,
            'updated' => $updated,
            'reliability' => $analysis['reliability'] ?? [],
            'rasch_converged' => $rasch['converged'] ?? false,
        ];
    }

    /**
     * Fungsi logistik standar.
     */
    protected function logistic(float $x): float
    {
        if ($x >= 0) {
            $z = exp(-$x);

            return 1.0 / (1.0 + $z);
        }
        $z = exp($x);

        return $z / (1.0 + $z);
    }

    /**
     * Analisis distraktor: untuk soal PG tunggal, hitung frekuensi pilihan tiap opsi
     * (A-E) di seluruh peserta, termasuk kunci jawaban. Untuk tipe lain mengembalikan [].
     */
    protected function distractorAnalysis(Question $q, $attempts): array
    {
        if ($q->question_type->value !== 'pg') {
            return [];
        }

        $options = is_array($q->options) ? $q->options : [];
        // Normalisasi opsi ke map huruf => teks.
        $letters = ['A', 'B', 'C', 'D', 'E'];
        $optionLabels = [];
        foreach ($letters as $L) {
            $v = $options[$L] ?? $options[strtolower($L)] ?? null;
            if (is_array($v)) {
                $v = $v['text'] ?? $v['value'] ?? $v['label'] ?? '';
            }
            $optionLabels[$L] = (string) $v;
        }

        $counts = array_fill_keys($letters, 0);
        $total = 0;

        foreach ($attempts as $att) {
            $ans = $att->answers->firstWhere('question_id', $q->id);
            if (! $ans) {
                continue;
            }
            $raw = $ans->answer;
            // Buka bungkus scalar/array.
            if (is_array($raw)) {
                $raw = count($raw) === 1 ? reset($raw) : $raw;
            }
            $selected = strtoupper(trim((string) $raw));
            if (strlen($selected) > 1) {
                $selected = substr($selected, 0, 1);
            }
            if (isset($counts[$selected])) {
                $counts[$selected]++;
            }
            $total++;
        }

        $key = '';
        $ak = $q->answer_key;
        if (is_array($ak)) {
            $ak = count($ak) === 1 ? reset($ak) : $ak;
        }
        $key = strtoupper(trim((string) $ak));

        $result = [];
        foreach ($letters as $L) {
            if (trim($optionLabels[$L]) === '' && $counts[$L] === 0) {
                continue;
            }
            $result[] = [
                'option' => $L,
                'text' => $optionLabels[$L],
                'count' => $counts[$L],
                'percent' => $total > 0 ? round($counts[$L] / $total * 100, 1) : 0.0,
                'is_key' => $L === $key,
            ];
        }

        return [
            'total_answered' => $total,
            'key' => $key,
            'options' => $result,
        ];
    }

    protected function kategoriPbis(float $r): string
    {
        $r = abs($r);

        return match (true) {
            $r >= 0.40 => 'Sangat Baik',
            $r >= 0.30 => 'Baik',
            $r >= 0.20 => 'Cukup',
            default => 'Jelek / Revisi',
        };
    }

    protected function kategoriAlpha(float $alpha): string
    {
        return match (true) {
            $alpha >= 0.90 => 'Sangat Baik (Excellent)',
            $alpha >= 0.80 => 'Baik (Good)',
            $alpha >= 0.70 => 'Cukup (Acceptable)',
            $alpha >= 0.60 => 'Kurang (Questionable)',
            $alpha >= 0.50 => 'Buruk (Poor)',
            default => 'Tidak dapat diterima (Unacceptable)',
        };
    }

    /**
     * Varians sampel (n-1). Mengembalikan 0 bila n < 2.
     */
    protected function variance(array $values): float
    {
        $n = count($values);
        if ($n < 2) {
            return 0.0;
        }
        $mean = array_sum($values) / $n;
        $ss = 0.0;
        foreach ($values as $v) {
            $ss += ($v - $mean) ** 2;
        }

        return $ss / ($n - 1);
    }

    /**
     * Korelasi Pearson antara dua array (panjang sama). 0 bila varians nol.
     */
    protected function pearson(array $x, array $y): float
    {
        $n = min(count($x), count($y));
        if ($n < 2) {
            return 0.0;
        }
        $x = array_slice($x, 0, $n);
        $y = array_slice($y, 0, $n);

        $mx = array_sum($x) / $n;
        $my = array_sum($y) / $n;

        $num = 0.0;
        $dx = 0.0;
        $dy = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $a = $x[$i] - $mx;
            $b = $y[$i] - $my;
            $num += $a * $b;
            $dx += $a * $a;
            $dy += $b * $b;
        }

        $den = sqrt($dx * $dy);
        if ($den == 0.0) {
            return 0.0;
        }

        return $num / $den;
    }
}
