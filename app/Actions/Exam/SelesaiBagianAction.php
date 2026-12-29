<?php

namespace App\Actions\Exam;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptSection;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menutup satu bagian attempt multi-bagian (mis. Sulingjar 20 menit atau Ekonomi 60 menit)
 * dan secara otomatis mengaktifkan bagian berikutnya dengan timer baru yang penuh.
 * Jika bagian yang ditutup adalah bagian terakhir, attempt diselesaikan lewat SelesaiUjianAction.
 */
class SelesaiBagianAction
{
    /**
     * @return array{finished_exam: bool, next_section: ?ExamAttemptSection, result: ?\App\Models\ExamResult}
     */
    public function execute(ExamAttempt $attempt, ?ExamAttemptSection $section = null): array
    {
        return DB::transaction(function () use ($attempt, $section) {
            $current = $section ?: $attempt->activeSection();

            if (! $current) {
                $nextPending = $attempt->sections()
                    ->where('status', 'not_started')
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->first();

                if ($nextPending) {
                    $nextPending->update([
                        'status' => 'in_progress',
                        'started_at' => Carbon::now(),
                    ]);

                    return [
                        'finished_exam' => false,
                        'next_section' => $nextPending->fresh('questionBank'),
                        'result' => null,
                    ];
                }

                $result = (new SelesaiUjianAction)->execute($attempt);

                return [
                    'finished_exam' => true,
                    'next_section' => null,
                    'result' => $result,
                ];
            }

            if ($current->status !== 'completed') {
                $current->status = 'completed';
                $current->completed_at = $current->completed_at ?? Carbon::now();
                $current->save();
            }

            $nextSection = $attempt->sections()
                ->where('status', 'not_started')
                ->where('id', '!=', $current->id)
                ->orderBy('urutan')
                ->orderBy('id')
                ->first();

            if ($nextSection) {
                $nextSection->status = 'in_progress';
                $nextSection->started_at = Carbon::now();
                $nextSection->save();

                return [
                    'finished_exam' => false,
                    'next_section' => $nextSection->fresh('questionBank'),
                    'result' => null,
                ];
            }

            $result = (new SelesaiUjianAction)->execute($attempt);

            return [
                'finished_exam' => true,
                'next_section' => null,
                'result' => $result,
            ];
        });
    }
}
