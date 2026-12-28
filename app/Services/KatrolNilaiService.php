<?php

namespace App\Services;

use App\Models\ExamActivityLog;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Katrol nilai — penyesuaian nilai akhir hasil ujian tanpa mengubah jawaban.
 *
 * Seluruh mode selalu berangkat dari nilai dasar (raw_score), sehingga idempoten:
 * menerapkan katrol dua kali tidak menumpuk poin. Nilai akhir selalu dijepit 0–100
 * dan status lulus dihitung ulang terhadap KKM efektif jadwal.
 *
 * Mode yang didukung:
 *   - linear  : interpolasi rentang [min_asli, max_asli] → [target_min, target_max]
 *               (menjaga urutan peringkat / monotonik, tidak menyamaratakan siswa)
 *   - akar    : kurva sqrt(raw_score) * 10 (mendorong nilai rendah lebih besar, tetap monotonik)
 *   - tambah  : raw_score + poin (bila hanyaBelumTuntas, dijepit ≤ KKM agar tidak terjadi rank inversion)
 *   - minimal : max(raw_score, ambang)
 *   - reset   : kembali ke raw_score (selalu berlaku untuk seluruh lingkup, abaikan hanyaBelumTuntas)
 */
class KatrolNilaiService
{
    public const MODE_LINEAR = 'linear';

    public const MODE_AKAR = 'akar';

    public const MODE_TAMBAH = 'tambah';

    public const MODE_MINIMAL = 'minimal';

    public const MODE_RESET = 'reset';

    public const MODES = [
        self::MODE_LINEAR,
        self::MODE_AKAR,
        self::MODE_TAMBAH,
        self::MODE_MINIMAL,
        self::MODE_RESET,
    ];

    /**
     * Hitung jumlah butir esai/isian (belum cocok kunci) pada attempt selesai
     * yang belum dikoreksi manual. Dipakai sebagai gerbang sebelum katrol.
     */
    public function jumlahBelumDikoreksi(ExamSchedule $schedule, ?int $classroomId = null): int
    {
        return \App\Models\ExamAnswer::query()
            ->whereHas('examAttempt', fn ($q) => $q
                ->where('exam_schedule_id', $schedule->id)
                ->where('status', 'completed')
                ->when($classroomId !== null && $classroomId > 0, fn ($aq) => $aq->whereHas('student', fn ($s) => $s->where('classroom_id', $classroomId))))
            ->where('manually_graded', false)
            ->where(function ($q) {
                $q->whereHas('question', fn ($sub) => $sub->where('question_type', 'esai'))
                    ->orWhere(function ($sub) {
                        $sub->where('is_correct', false)
                            ->whereHas('question', fn ($qq) => $qq->where('question_type', 'isian'));
                    });
            })
            ->count();
    }

    /**
     * Hitung simulasi katrol tanpa menulis ke database.
     *
     * @param  list<int>  $attemptIds
     * @return array{
     *     mode: string,
     *     total: int,
     *     skipped_violations: int,
     *     avg_before: float,
     *     avg_after: float,
     *     min_before: float,
     *     min_after: float,
     *     max_before: float,
     *     max_after: float,
     *     tuntas_before: int,
     *     tuntas_after: int,
     *     samples: list<array{name: string, raw: float, before: float, after: float, poin: float, skipped: bool}>
     * }
     */
    public function pratinjau(
        ExamSchedule $schedule,
        string $mode,
        float $nilai = 0.0,
        array $attemptIds = [],
        bool $hanyaBelumTuntas = false,
        ?int $classroomId = null,
        ?float $targetMin = null,
        ?float $targetMax = null,
        bool $kecualikanPelanggar = false,
    ): array {
        $plan = $this->bangunRencana(
            $schedule,
            $mode,
            $nilai,
            $attemptIds,
            $hanyaBelumTuntas,
            $classroomId,
            $targetMin,
            $targetMax,
            $kecualikanPelanggar
        );

        $rows = $plan['items'];
        $total = count($rows);
        $kkm = $plan['kkm'];

        if ($total === 0) {
            return [
                'mode' => $mode,
                'total' => 0,
                'skipped_violations' => $plan['skipped_violations'],
                'avg_before' => 0.0,
                'avg_after' => 0.0,
                'min_before' => 0.0,
                'min_after' => 0.0,
                'max_before' => 0.0,
                'max_after' => 0.0,
                'tuntas_before' => 0,
                'tuntas_after' => 0,
                'samples' => [],
            ];
        }

        $beforeArr = array_map(fn ($i) => (float) $i['result']->final_score, $rows);
        $afterArr = array_map(fn ($i) => (float) $i['target'], $rows);

        return [
            'mode' => $mode,
            'total' => $total,
            'skipped_violations' => $plan['skipped_violations'],
            'avg_before' => round(array_sum($beforeArr) / $total, 2),
            'avg_after' => round(array_sum($afterArr) / $total, 2),
            'min_before' => round(min($beforeArr), 2),
            'min_after' => round(min($afterArr), 2),
            'max_before' => round(max($beforeArr), 2),
            'max_after' => round(max($afterArr), 2),
            'tuntas_before' => count(array_filter($beforeArr, fn ($v) => $v >= $kkm)),
            'tuntas_after' => count(array_filter($afterArr, fn ($v) => $v >= $kkm)),
            'samples' => array_slice(array_map(fn ($i) => [
                'name' => $i['result']->student?->name ?? ('Peserta #'.$i['result']->student_id),
                'raw' => round((float) $i['result']->raw_score, 2),
                'before' => round((float) $i['result']->final_score, 2),
                'after' => round((float) $i['target'], 2),
                'poin' => round((float) $i['poin'], 2),
                'skipped' => false,
            ], $rows), 0, 8),
        ];
    }

    /**
     * @param  list<int>  $attemptIds  batasi ke attempt tertentu; kosong = semua
     * @return array{updated:int, skipped_violations:int, mode:string, nilai:float}
     */
    public function terapkan(
        ExamSchedule $schedule,
        ?User $oleh,
        string $mode,
        float $nilai = 0.0,
        array $attemptIds = [],
        bool $hanyaBelumTuntas = false,
        ?int $classroomId = null,
        ?float $targetMin = null,
        ?float $targetMax = null,
        bool $kecualikanPelanggar = false,
        ?string $alasan = null,
    ): array {
        $plan = $this->bangunRencana(
            $schedule,
            $mode,
            $nilai,
            $attemptIds,
            $hanyaBelumTuntas,
            $classroomId,
            $targetMin,
            $targetMax,
            $kecualikanPelanggar
        );

        $kkm = $plan['kkm'];
        $nilaiNorm = $plan['nilai'];
        $alasanBersih = $alasan !== null && trim($alasan) !== '' ? mb_substr(trim($alasan), 0, 140) : null;
        $updated = 0;

        DB::transaction(function () use ($plan, $schedule, $mode, $nilaiNorm, $kkm, $oleh, $alasanBersih, $targetMin, $targetMax, &$updated) {
            foreach ($plan['items'] as $item) {
                /** @var ExamResult $result */
                $result = $item['result'];
                $dasar = (float) $result->raw_score;
                $target = (float) $item['target'];
                $poin = (float) $item['poin'];
                $note = $this->catatan($mode, $nilaiNorm, $poin, $targetMin, $targetMax, $alasanBersih);

                $result->fill([
                    'katrol_points' => $poin,
                    'final_score' => $target,
                    'is_passed' => $target >= $kkm,
                    'katrol_note' => $note,
                    'katrol_by' => $oleh?->id,
                    'katrol_at' => Carbon::now(),
                ])->save();

                ExamActivityLog::create([
                    'exam_attempt_id' => $result->exam_attempt_id,
                    'student_id' => $result->student_id,
                    'event_type' => 'KATROL_NILAI',
                    'payload' => [
                        'schedule_id' => $schedule->id,
                        'mode' => $mode,
                        'nilai' => $nilaiNorm,
                        'target_min' => $targetMin,
                        'target_max' => $targetMax,
                        'poin' => $poin,
                        'nilai_dasar' => $dasar,
                        'nilai_akhir' => $target,
                        'alasan' => $alasanBersih,
                        'oleh' => $oleh?->id,
                    ],
                    'ip_address' => request()?->ip(),
                    'occurred_at' => Carbon::now(),
                ]);

                $updated++;
            }
        });

        return [
            'updated' => $updated,
            'skipped_violations' => $plan['skipped_violations'],
            'mode' => $mode,
            'nilai' => $nilaiNorm,
        ];
    }

    /**
     * Tetapkan nilai akhir langsung (batch-score). Poin katrol dihitung dari
     * selisihnya terhadap nilai dasar — baris jawaban tidak pernah ditimpa.
     */
    public function aturNilaiAkhir(ExamResult $result, ExamSchedule $schedule, float $target, ?User $oleh, ?string $catatan = null): ExamResult
    {
        $dasar = (float) $result->raw_score;
        $oldFinal = (float) $result->final_score;
        $oldPoin = (float) $result->katrol_points;
        $target = ExamResult::gabungKatrol($target, 0.0);
        $poin = round($target - $dasar, 2);

        $catatan = $catatan !== null && trim($catatan) !== ''
            ? mb_substr(trim($catatan), 0, 255)
            : $this->catatan(self::MODE_TAMBAH, max(0.0, $poin), $poin);

        $result->fill([
            'katrol_points' => $poin,
            'final_score' => $target,
            'is_passed' => $target >= $schedule->kkmEfektif(),
            'katrol_note' => $catatan,
            'katrol_by' => $oleh?->id,
            'katrol_at' => Carbon::now(),
        ])->save();

        ExamActivityLog::create([
            'exam_attempt_id' => $result->exam_attempt_id,
            'student_id' => $result->student_id,
            'event_type' => 'KATROL_NILAI_AKHIR',
            'payload' => [
                'schedule_id' => $schedule->id,
                'old_final_score' => $oldFinal,
                'new_final_score' => $target,
                'old_katrol_points' => $oldPoin,
                'new_katrol_points' => $poin,
                'nilai_dasar' => $dasar,
                'catatan' => $catatan,
                'oleh' => $oleh?->id,
            ],
            'ip_address' => request()?->ip(),
            'occurred_at' => Carbon::now(),
        ]);

        return $result;
    }

    /**
     * Bangun daftar target nilai baru untuk semua peserta terdampak.
     *
     * @param  list<int>  $attemptIds
     * @return array{kkm: float, nilai: float, skipped_violations: int, items: list<array{result: ExamResult, target: float, poin: float}>}
     */
    private function bangunRencana(
        ExamSchedule $schedule,
        string $mode,
        float $nilai,
        array $attemptIds,
        bool $hanyaBelumTuntas,
        ?int $classroomId,
        ?float $targetMin,
        ?float $targetMax,
        bool $kecualikanPelanggar,
    ): array {
        if (! in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException('Mode katrol tidak dikenali.');
        }

        $kkm = $schedule->kkmEfektif();
        $nilai = $mode === self::MODE_RESET ? 0.0 : round(min(100.0, max(0.0, $nilai)), 2);

        // Mode reset selalu berlaku ke seluruh lingkup jadwal/kelas agar tidak ada
        // peserta yang tertinggal dengan katrol lama.
        $pakaiFilterBelumTuntas = $hanyaBelumTuntas && $mode !== self::MODE_RESET;

        /** @var Collection<int, ExamResult> $results */
        $results = ExamResult::query()
            ->with(['student:id,name,classroom_id', 'examAttempt:id,violations_count'])
            ->where('exam_schedule_id', $schedule->id)
            ->when($attemptIds !== [], fn ($q) => $q->whereIn('exam_attempt_id', $attemptIds))
            // Selalu evaluasi dari nilai dasar (raw_score), bukan is_passed hasil katrol lama.
            ->when($pakaiFilterBelumTuntas, fn ($q) => $q->where('raw_score', '<', $kkm))
            ->when($classroomId !== null && $classroomId > 0, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('classroom_id', $classroomId)))
            ->orderByDesc('raw_score')
            ->get();

        $skippedViolations = 0;
        $eligible = [];
        foreach ($results as $result) {
            if ($kecualikanPelanggar && $mode !== self::MODE_RESET && (int) ($result->examAttempt?->violations_count ?? 0) > 0) {
                $skippedViolations++;

                continue;
            }
            $eligible[] = $result;
        }

        // Untuk mode linear, hitung rentang min & max dari raw_score peserta yang diproses.
        $minAsli = 0.0;
        $maxAsli = 0.0;
        $tMin = round(min(100.0, max(0.0, $targetMin ?? $kkm)), 2);
        $tMax = round(min(100.0, max($tMin, $targetMax ?? max($tMin, 92.0))), 2);

        if ($mode === self::MODE_LINEAR && $eligible !== []) {
            $raws = array_map(fn (ExamResult $r) => (float) $r->raw_score, $eligible);
            $minAsli = min($raws);
            $maxAsli = max($raws);
        }

        $items = [];
        foreach ($eligible as $result) {
            $dasar = (float) $result->raw_score;

            $target = match ($mode) {
                self::MODE_LINEAR => ($maxAsli - $minAsli) > 0.0
                    ? $tMin + (($dasar - $minAsli) / ($maxAsli - $minAsli)) * ($tMax - $tMin)
                    : max($dasar, $tMin),
                self::MODE_AKAR => $dasar > 0.0 ? sqrt($dasar) * 10.0 : 0.0,
                self::MODE_TAMBAH => $pakaiFilterBelumTuntas
                    // Cap di KKM agar siswa belum tuntas tidak menyalip siswa yang sudah lulus murni.
                    ? min($kkm, $dasar + $nilai)
                    : $dasar + $nilai,
                self::MODE_MINIMAL => max($dasar, $nilai),
                default => $dasar,
            };

            $target = ExamResult::gabungKatrol($target, 0.0);
            $poin = round($target - $dasar, 2);

            $items[] = [
                'result' => $result,
                'target' => $target,
                'poin' => $poin,
            ];
        }

        return [
            'kkm' => $kkm,
            'nilai' => $nilai,
            'skipped_violations' => $skippedViolations,
            'items' => $items,
        ];
    }

    private function catatan(
        string $mode,
        float $nilai,
        float $poin,
        ?float $targetMin = null,
        ?float $targetMax = null,
        ?string $alasan = null,
    ): string {
        $angka = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');

        $awal = match ($mode) {
            self::MODE_LINEAR => 'Katrol linear '.$angka($targetMin ?? 0).'–'.$angka($targetMax ?? 0),
            self::MODE_AKAR => 'Katrol kurva akar',
            self::MODE_TAMBAH => 'Katrol +'.$angka($nilai),
            self::MODE_MINIMAL => 'Nilai minimal '.$angka($nilai),
            default => 'Katrol dihapus',
        };

        $teks = $awal.' (poin '.($poin >= 0 ? '+' : '').$angka($poin).')';
        if ($alasan !== null && $alasan !== '') {
            $teks .= ' — '.$alasan;
        }

        return mb_substr($teks, 0, 255);
    }
}
