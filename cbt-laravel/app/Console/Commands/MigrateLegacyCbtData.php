<?php

namespace App\Console\Commands;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MigrateLegacyCbtData extends Command
{
    protected $signature = 'cbt:migrate-legacy 
                            {--sql-file= : Path to SQL dump file containing legacy data}
                            {--dry-run : Run ETL without committing changes to database}
                            {--limit= : Limit the number of records to process}';

    protected $description = 'ETL migration script to migrate CI4 CBT database into normalized Laravel MariaDB tables';

    protected ScoringService $scoring;

    public function __construct(ScoringService $scoring)
    {
        parent::__construct();
        $this->scoring = $scoring;
    }

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $sqlFile = $this->option('sql-file');
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;

        $this->info('====================================================');
        $this->info('       CBT ETL Migration: CodeIgniter 4 -> Laravel  ');
        $this->info('====================================================');

        if ($dryRun) {
            $this->warn('MODE: DRY RUN (No database changes will be written)');
        }

        $stats = [
            'banks_migrated' => 0,
            'questions_migrated' => 0,
            'questions_quarantined' => 0,
            'started_at' => Carbon::now()->toIso8601String(),
            'errors' => [],
        ];

        if ($sqlFile) {
            if (! file_exists($sqlFile)) {
                $this->error("File SQL tidak ditemukan: {$sqlFile}");

                return Command::FAILURE;
            }

            $this->line("Reading SQL dump: {$sqlFile}...");
            $stats = $this->importFromSqlFile($sqlFile, $dryRun, $limit, $stats);
        } else {
            $this->info('No --sql-file provided. To import production dump, run:');
            $this->line('php artisan cbt:migrate-legacy --sql-file="path/to/backup.sql"');
        }

        $stats['finished_at'] = Carbon::now()->toIso8601String();

        $reportPath = storage_path('logs/cbt_migration_report.json');
        file_put_contents($reportPath, json_encode($stats, JSON_PRETTY_PRINT));
        $this->info("Reconciliation report saved to: {$reportPath}");

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Bank Soal Berhasil Diproses', $stats['banks_migrated']],
                ['Butir Soal Berhasil Dinormalisasi', $stats['questions_migrated']],
                ['Butir Soal Dikarantina (Error/Format Tidak Valid)', $stats['questions_quarantined']],
            ]
        );

        $this->info('ETL Migration Finished Successfully.');

        return Command::SUCCESS;
    }

    /**
     * Parse SQL file line by line with low memory footprint.
     */
    protected function importFromSqlFile(string $filePath, bool $dryRun, ?int $limit, array $stats): array
    {
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            $this->error("Gagal membuka file {$filePath}");

            return $stats;
        }

        $this->output->progressStart($limit ?? 1000);

        while (($line = fgets($handle)) !== false) {
            $line = trim($line);

            // Process cbt_bank_soal
            if (str_starts_with($line, 'INSERT INTO `cbt_bank_soal`')) {
                $bankData = $this->parseInsertValues($line);
                if ($bankData && isset($bankData[0])) {
                    $stats['banks_migrated']++;
                    if (! $dryRun) {
                        $this->saveQuestionBank($bankData[0]);
                    }
                }
            }

            // Process cbt_soal
            if (str_starts_with($line, 'INSERT INTO `cbt_soal`')) {
                $soalData = $this->parseInsertValues($line);
                if ($soalData && isset($soalData[0])) {
                    try {
                        $transformed = $this->transformQuestionFromValues($soalData[0]);
                        $stats['questions_migrated']++;
                        if (! $dryRun) {
                            Question::updateOrCreate(
                                [
                                    'question_bank_id' => $transformed['question_bank_id'],
                                    'number' => $transformed['number'],
                                ],
                                $transformed
                            );
                        }
                    } catch (\Throwable $e) {
                        $stats['questions_quarantined']++;
                        $stats['errors'][] = [
                            'line' => substr($line, 0, 100),
                            'error' => $e->getMessage(),
                        ];
                    }

                    $this->output->progressAdvance();
                    if ($limit && $stats['questions_migrated'] >= $limit) {
                        break;
                    }
                }
            }
        }

        fclose($handle);
        $this->output->progressFinish();

        return $stats;
    }

    /**
     * Extract tuples from VALUES(...) SQL syntax safely.
     */
    public function parseInsertValues(string $insertSql): array
    {
        if (! preg_match('/VALUES\s*\((.+)\);?$/is', $insertSql, $matches)) {
            return [];
        }

        // Split SQL values by comma outside quotes
        $rawValues = str_getcsv($matches[1], ',', "'");

        return [array_map(fn ($v) => trim((string) $v, " '\""), $rawValues)];
    }

    /**
     * Map raw array of columns from cbt_bank_soal into structured Model.
     */
    protected function saveQuestionBank(array $cols): void
    {
        $code = ! empty($cols[2]) ? $cols[2] : 'BANK-'.($cols[0] ?? uniqid());

        // Decode serialized bank_kelas if present
        $classrooms = [];
        if (! empty($cols[4])) {
            $unserialized = @unserialize($cols[4]);
            if (is_array($unserialized)) {
                foreach ($unserialized as $item) {
                    if (! empty($item['kelas_id'])) {
                        $classrooms[] = (int) $item['kelas_id'];
                    }
                }
            }
        }

        QuestionBank::updateOrCreate(
            ['id' => (int) ($cols[0] ?? 0)],
            [
                'code' => $code,
                'name' => $code,
                'level' => $cols[3] ?? null,
                'classrooms_scope' => ! empty($classrooms) ? $classrooms : null,
                'total_questions' => (int) ($cols[11] ?? 0),
                'total_displayed' => (int) ($cols[12] ?? 0),
                'weight_pg' => (int) ($cols[13] ?? 100),
                'options_count' => (int) ($cols[14] ?? 5),
                'is_active' => true,
            ]
        );
    }

    /**
     * Transform positional columns from legacy cbt_soal row.
     */
    public function transformQuestionFromValues(array $cols): array
    {
        // Positional schema in cbt_soal:
        // 0: id_soal, 1: bank_id, 2: mapel_id, 3: jenis, 4: nomor_soal, ...
        // 8: soal, 9: opsi, 10: jawaban (or depending on column offset)
        $bankId = (int) ($cols[1] ?? 1);
        $jenis = (int) ($cols[3] ?? 1);
        $nomor = (int) ($cols[4] ?? 1);
        $content = $cols[8] ?? ($cols[5] ?? '');

        $type = QuestionType::fromLegacy($jenis) ?? QuestionType::SINGLE_CHOICE;

        // Parse options (could be serialized array in cols[9])
        $options = null;
        if (! empty($cols[9])) {
            $parsedOpsi = @unserialize($cols[9]);
            if (is_array($parsedOpsi)) {
                $options = [];
                foreach ($parsedOpsi as $k => $val) {
                    $options[strtoupper((string) $k)] = $val;
                }
            }
        }

        $rawJawaban = $cols[10] ?? ($cols[9] ?? '');
        $answerKey = match ($type) {
            QuestionType::SINGLE_CHOICE => strtoupper(trim((string) $rawJawaban)),
            QuestionType::MULTIPLE_CHOICE => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::TRUE_FALSE_MATRIX => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::MATCHING => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::SHORT_ANSWER => array_map('trim', explode('|', (string) $rawJawaban)),
            QuestionType::ESSAY => $rawJawaban,
        };

        return [
            'question_bank_id' => $bankId,
            'question_type' => $type->value,
            'number' => $nomor,
            'content' => $content,
            'options' => $options,
            'answer_key' => $answerKey,
            'weight' => 1.00,
            'sync_uuid' => (string) Str::uuid(),
        ];
    }

    /**
     * Convert legacy question row from assoc array.
     */
    public function transformQuestion(array $legacyRow): array
    {
        $rawJenis = $legacyRow['jenis'] ?? 1;
        $type = QuestionType::fromLegacy($rawJenis) ?? QuestionType::SINGLE_CHOICE;
        $rawJawaban = $legacyRow['jawaban'] ?? '';

        $options = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $opt) {
            $col = 'opsi_'.$opt;
            if (! empty($legacyRow[$col])) {
                $options[strtoupper($opt)] = $legacyRow[$col];
            }
        }

        $answerKey = match ($type) {
            QuestionType::SINGLE_CHOICE => strtoupper(trim((string) $rawJawaban)),
            QuestionType::MULTIPLE_CHOICE => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::TRUE_FALSE_MATRIX => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::MATCHING => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::SHORT_ANSWER => array_map('trim', explode('|', (string) $rawJawaban)),
            QuestionType::ESSAY => $rawJawaban,
        };

        return [
            'question_bank_id' => $legacyRow['bank_id'] ?? null,
            'question_type' => $type->value,
            'number' => (int) ($legacyRow['nomor_soal'] ?? 1),
            'content' => $legacyRow['soal'] ?? '',
            'options' => ! empty($options) ? $options : null,
            'answer_key' => $answerKey,
            'weight' => 1.00,
            'sync_uuid' => $legacyRow['sync_uuid'] ?? (string) Str::uuid(),
        ];
    }
}
