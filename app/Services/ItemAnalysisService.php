<?php

namespace App\Services;

use App\Models\ExamSchedule;

/**
 * ItemAnalysisService (FR-AN-01)
 *
 * Menganalisis parameter psikometrik butir soal:
 * - Tingkat Kesukaran (TK / Facility Index)
 * - Daya Beda (DB / Discrimination Index)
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
        $itemResults = [];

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
            ];
        }

        return [
            'success' => true,
            'total_students' => $totalStudents,
            'upper_lower_size' => $groupSize,
            'items' => $itemResults,
        ];
    }
}
