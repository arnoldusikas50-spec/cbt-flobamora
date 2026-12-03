<?php

namespace App\Console\Commands;

use App\Models\Question;
use App\Services\DuplicateDetectorService;
use App\Support\TeksKunci;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Port dari CI4 `Cron::quality_maintenance` (FR-QB-05, bagian dari G10).
 *
 * Tiga pekerjaan pemeliharaan kualitas bank soal:
 *  1. Rehash — memvalidasi ulang fingerprint seluruh butir soal (integritas
 *     konten; fingerprint dihitung on-the-fly di Laravel, tidak disimpan).
 *  2. Perapian kunci — menghapus sisa dokumen HTML warisan CI4 pada
 *     `answer_key` esai/isian supaya layar koreksi mencetak teks polos.
 *     Idempoten: putaran berikutnya tidak menemukan kunci kotor lagi.
 *  3. Laporan duplikasi — mengelompokkan butir dengan fingerprint sama
 *     lintas bank dan menulis laporan JSON ke storage/logs.
 */
class QualityMaintenance extends Command
{
    protected $signature = 'cbt:quality-maintenance
                            {--report= : Path laporan JSON duplikasi (default storage/logs/cbt_duplicate_report.json)}';

    protected $description = 'Pemeliharaan kualitas bank soal: rehash fingerprint + perapian kunci esai/isian + laporan duplikasi lintas bank (FR-QB-05)';

    public function handle(DuplicateDetectorService $detector): int
    {
        $reportPath = $this->option('report')
            ?: storage_path('logs/cbt_duplicate_report.json');

        $total = 0;
        $invalid = 0;
        $byFingerprint = [];

        Question::query()
            ->whereNotNull('content')
            ->with('questionBank')
            ->select(['id', 'number', 'content', 'question_bank_id'])
            ->chunkById(500, function ($questions) use ($detector, &$total, &$invalid, &$byFingerprint) {
                foreach ($questions as $question) {
                    $total++;

                    $hash = $detector->fingerprint($question->content);

                    // Rehash = validasi: konten yang hanya berisi stopword/kosong
                    // menghasilkan hash lintas-soal generik — tandai tidak sah.
                    if ($hash === $detector->fingerprint('')) {
                        $invalid++;

                        continue;
                    }

                    $byFingerprint[$hash][] = [
                        'question_id' => $question->id,
                        'number' => $question->number,
                        'bank_code' => $question->questionBank?->code,
                        'bank_name' => $question->questionBank?->name,
                    ];
                }
            });

        // Kunci esai/isian warisan CI4 masih berupa dokumen HTML utuh, sedangkan
        // layar koreksi mencetaknya sebagai teks. Perapian ini idempoten —
        // putaran berikutnya tidak menemukan kunci kotor lagi.
        $kunciDirapikan = 0;

        Question::query()
            ->whereIn('question_type', ['esai', 'isian'])
            ->select(['id', 'answer_key', 'question_type'])
            ->chunkById(500, function ($questions) use (&$kunciDirapikan) {
                foreach ($questions as $question) {
                    if (! TeksKunci::perluRapikan($question->answer_key)) {
                        continue;
                    }

                    $question->answer_key = TeksKunci::rapikan($question->answer_key);
                    $question->save();
                    $kunciDirapikan++;
                }
            });

        $duplicateGroups = array_values(array_filter(
            $byFingerprint,
            fn (array $group) => count($group) > 1
        ));

        $duplicateItems = array_sum(array_map('count', $duplicateGroups));

        $report = [
            'generated_at' => now()->toIso8601String(),
            'total_questions' => $total,
            'invalid_fingerprint' => $invalid,
            'answer_key_cleaned' => $kunciDirapikan,
            'duplicate_groups' => count($duplicateGroups),
            'duplicate_items' => $duplicateItems,
            'groups' => $duplicateGroups,
        ];

        File::ensureDirectoryExists(dirname($reportPath));
        File::put($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info(sprintf(
            'Rehash selesai: %d butir diperiksa, %d fingerprint tidak sah (konten minim).',
            $total,
            $invalid
        ));
        $this->info(sprintf(
            'Kunci jawaban dirapikan: %d butir (dokumen HTML warisan).',
            $kunciDirapikan
        ));
        $this->info(sprintf(
            'Duplikasi: %d kelompok berisi %d butir — laporan: %s',
            count($duplicateGroups),
            $duplicateItems,
            $reportPath
        ));

        foreach (array_slice($duplicateGroups, 0, 10) as $group) {
            $codes = collect($group)
                ->map(fn (array $item) => "{$item['bank_code']}#{$item['number']}")
                ->implode(', ');
            $this->line("  - {$codes}");
        }

        if (count($duplicateGroups) > 10) {
            $this->line('  ... kelompok lainnya ada di laporan JSON.');
        }

        return self::SUCCESS;
    }
}
