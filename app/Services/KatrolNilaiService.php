<?php

namespace App\Services;

use App\Models\ExamActivityLog;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Katrol nilai — penyesuaian nilai akhir hasil ujian tanpa mengubah jawaban.
 *
 * Semua mode berangkat dari nilai dasar (raw_score), jadi idempoten: tambah 5
 * dua kali tetap menambah 5, bukan 10. Nilai akhir selalu dijepit 0–100 dan
 * status lulus dihitung ulang terhadap KKM efektif jadwal.
 *   - tambah  : nilai akhir = nilai dasar + poin;
 *   - minimal : nilai akhir = maksimum(nilai dasar, ambang);
 *   - reset   : nilai akhir = nilai dasar (katrol dihapus).
 */
class KatrolNilaiService
{
    public const MODE_TAMBAH = 'tambah';

    public const MODE_MINIMAL = 'minimal';

    public const MODE_RESET = 'reset';

    public const MODES = [self::MODE_TAMBAH, self::MODE_MINIMAL, self::MODE_RESET];

    /**
     * @param  list<int>  $attemptIds  batasi ke attempt tertentu; kosong = semua
     * @return array{updated:int, mode:string, nilai:float}
     */
    public function terapkan(
        ExamSchedule $schedule,
        ?User $oleh,
        string $mode,
        float $nilai = 0.0,
        array $attemptIds = [],
        bool $hanyaBelumTuntas = false,
        ?int $classroomId = null,
    ): array {
        if (! in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException('Mode katrol harus tambah, minimal, atau reset.');
        }

        $nilai = $mode === self::MODE_RESET ? 0.0 : round(min(100.0, max(0.0, $nilai)), 2);
        $kkm = $schedule->kkmEfektif();

        $results = ExamResult::query()
            ->where('exam_schedule_id', $schedule->id)
            ->when($attemptIds !== [], fn ($q) => $q->whereIn('exam_attempt_id', $attemptIds))
            ->when($hanyaBelumTuntas, fn ($q) => $q->where('is_passed', false))
            ->when($classroomId !== null && $classroomId > 0, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('classroom_id', $classroomId)))
            ->get();

        $updated = 0;

        DB::transaction(function () use ($results, $schedule, $mode, $nilai, $kkm, $oleh, &$updated) {
            foreach ($results as $result) {
                $dasar = (float) $result->raw_score;

                $target = match ($mode) {
                    self::MODE_TAMBAH => $dasar + $nilai,
                    self::MODE_MINIMAL => max($dasar, $nilai),
                    default => $dasar,
                };
                $target = ExamResult::gabungKatrol($target, 0.0);
                $poin = round($target - $dasar, 2);

                $result->fill([
                    'katrol_points' => $poin,
                    'final_score' => $target,
                    'is_passed' => $target >= $kkm,
                    'katrol_note' => $this->catatan($mode, $nilai, $poin),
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
                        'nilai' => $nilai,
                        'poin' => $poin,
                        'nilai_dasar' => $dasar,
                        'nilai_akhir' => $target,
                        'oleh' => $oleh?->id,
                    ],
                    'ip_address' => request()->ip(),
                    'occurred_at' => Carbon::now(),
                ]);

                $updated++;
            }
        });

        return ['updated' => $updated, 'mode' => $mode, 'nilai' => $nilai];
    }

    /**
     * Tetapkan nilai akhir langsung (batch-score). Poin katrol dihitung dari
     * selisihnya terhadap nilai dasar — baris jawaban tidak pernah ditimpa.
     */
    public function aturNilaiAkhir(ExamResult $result, ExamSchedule $schedule, float $target, ?User $oleh, ?string $catatan = null): ExamResult
    {
        $dasar = (float) $result->raw_score;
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

        return $result;
    }

    private function catatan(string $mode, float $nilai, float $poin): string
    {
        $angka = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');

        $awal = match ($mode) {
            self::MODE_TAMBAH => 'Katrol +'.$angka($nilai),
            self::MODE_MINIMAL => 'Nilai minimal '.$angka($nilai),
            default => 'Katrol dihapus',
        };

        return mb_substr($awal.' (poin '.($poin >= 0 ? '+' : '').$angka($poin).')', 0, 255);
    }
}
