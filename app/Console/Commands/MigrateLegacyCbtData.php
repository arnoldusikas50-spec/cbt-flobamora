<?php

namespace App\Console\Commands;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Services\ScoringService;
use App\Support\TeksKunci;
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

        // PERBAIKAN S7: dump phpMyAdmin menulis INSERT multi-baris — satu
        // pernyataan berisi banyak tuple, satu tuple per baris, diakhiri ';'
        // di baris terakhir. Parser lama membaca per baris dan hanya tuple
        // pertama, sehingga terhadap dump produksi hasilnya 0 bank/0 soal.
        // Kini pernyataan diakumulasi sampai ';' lalu seluruh tuple diurai
        // dan dipetakan menurut DAFTAR KOLOM eksplisit pada pernyataan itu.
        $buffer = '';
        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);
            if ($buffer === '' && ! str_starts_with($trimmed, 'INSERT INTO')) {
                continue;
            }
            $buffer .= $line;
            if (! str_ends_with($trimmed, ';')) {
                continue;
            }
            $statement = $buffer;
            $buffer = '';

            if (! preg_match('/INSERT INTO `(cbt_bank_soal|cbt_soal)`\s*\(([^)]*)\)\s*VALUES\s*(.+);\s*$/is', $statement, $m)) {
                continue;
            }
            [, $table, $columnList, $valuesPart] = $m;
            $columns = array_map(fn ($c) => trim($c, " \t`"), explode(',', $columnList));
            $rows = $this->parseSqlTuples($valuesPart);

            foreach ($rows as $values) {
                $row = array_combine($columns, array_pad($values, count($columns), null));
                if ($row === false) {
                    continue;
                }

                if ($table === 'cbt_bank_soal') {
                    $stats['banks_migrated']++;
                    if (! $dryRun) {
                        $this->saveQuestionBank($row);
                    }
                    continue;
                }

                try {
                    $transformed = $this->transformQuestion($row);
                    $stats['questions_migrated']++;
                    if (! $dryRun) {
                        // Kunci WAJIB id_soal lama: nomor_soal di produksi
                        // MENGULANG per jenis dalam satu bank (PG 1–15,
                        // PGK 1–12, jodohkan 1–8), jadi kunci (bank, nomor)
                        // lama saling menimpa antar-jenis — 3.819 baris
                        // menyusut jadi 2.516. 'id' tidak fillable → unguarded.
                        Question::unguarded(fn () => Question::updateOrCreate(
                            ['id' => (int) ($row['id_soal'] ?? 0)],
                            $transformed + ['id' => (int) ($row['id_soal'] ?? 0)]
                        ));
                    }
                } catch (\Throwable $e) {
                    $stats['questions_quarantined']++;
                    if (count($stats['errors']) < 50) {
                        $stats['errors'][] = [
                            'soal_id' => $row['id_soal'] ?? null,
                            'error' => $e->getMessage(),
                        ];
                    }
                }

                $this->output->progressAdvance();
                if ($limit && $stats['questions_migrated'] >= $limit) {
                    break 2;
                }
            }
        }

        fclose($handle);
        $this->output->progressFinish();

        return $stats;
    }

    /**
     * Urai daftar tuple VALUES menjadi baris-baris nilai.
     * Menangani string berpetik tunggal dengan escape backslash dan petik
     * ganda (''), NULL, serta angka polos.
     *
     * @return array<int, array<int, string|null>>
     */
    public function parseSqlTuples(string $valuesPart): array
    {
        $rows = [];
        $len = strlen($valuesPart);
        $i = 0;
        while ($i < $len) {
            // Lewati pemisah antar tuple
            while ($i < $len && (ctype_space($valuesPart[$i]) || $valuesPart[$i] === ',')) {
                $i++;
            }
            if ($i >= $len || $valuesPart[$i] !== '(') {
                break;
            }
            $i++; // '('
            $row = [];
            while ($i < $len) {
                while ($i < $len && ctype_space($valuesPart[$i])) {
                    $i++;
                }
                if ($i < $len && $valuesPart[$i] === "'") {
                    $i++;
                    $val = '';
                    while ($i < $len) {
                        $ch = $valuesPart[$i];
                        if ($ch === '\\' && $i + 1 < $len) {
                            $val .= match ($valuesPart[$i + 1]) {
                                'n' => "\n",
                                'r' => "\r",
                                't' => "\t",
                                '0' => "\0",
                                default => $valuesPart[$i + 1],
                            };
                            $i += 2;
                            continue;
                        }
                        if ($ch === "'") {
                            if ($i + 1 < $len && $valuesPart[$i + 1] === "'") {
                                $val .= "'";
                                $i += 2;
                                continue;
                            }
                            $i++;
                            break;
                        }
                        $val .= $ch;
                        $i++;
                    }
                    $row[] = $val;
                } else {
                    $start = $i;
                    while ($i < $len && $valuesPart[$i] !== ',' && $valuesPart[$i] !== ')') {
                        $i++;
                    }
                    $token = trim(substr($valuesPart, $start, $i - $start));
                    $row[] = strcasecmp($token, 'NULL') === 0 ? null : $token;
                }
                while ($i < $len && ctype_space($valuesPart[$i])) {
                    $i++;
                }
                if ($i < $len && $valuesPart[$i] === ',') {
                    $i++;
                    continue;
                }
                if ($i < $len && $valuesPart[$i] === ')') {
                    $i++;
                    break;
                }
                break;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Petakan baris asosiatif cbt_bank_soal (berdasarkan nama kolom pada
     * dump produksi) ke QuestionBank. PERBAIKAN S7: pemetaan posisional
     * lama bergeser dari skema produksi (mis. total_displayed terbaca dari
     * jml_esai, nama bank diisi kode) — kini semua dibaca dari namanya.
     */
    protected function saveQuestionBank(array $row): void
    {
        $code = ! empty($row['bank_kode']) ? $row['bank_kode'] : 'BANK-'.($row['id_bank'] ?? uniqid());

        // bank_kelas tersimpan sebagai array terserialisasi (atau JSON)
        $classrooms = [];
        if (! empty($row['bank_kelas'])) {
            $decoded = @unserialize((string) $row['bank_kelas']);
            if (! is_array($decoded)) {
                $json = json_decode((string) $row['bank_kelas'], true);
                $decoded = is_array($json) ? $json : [];
            }
            foreach ($decoded as $item) {
                if (is_array($item) && ! empty($item['kelas_id'])) {
                    $classrooms[] = (int) $item['kelas_id'];
                } elseif (is_numeric($item)) {
                    $classrooms[] = (int) $item;
                }
            }
        }

        // opsi: jumlah opsi per soal pada bank (angka polos di produksi)
        $optionsCount = is_numeric($row['opsi'] ?? null) ? (int) $row['opsi'] : 5;

        // ID lama WAJIB dipertahankan: cbt_soal.bank_id menunjuk ke sini.
        // 'id' tidak ada di $fillable QuestionBank sehingga updateOrCreate
        // biasa membuangnya dan bank mendapat id urut baru — akibatnya
        // soal-soal ber-bank_id besar (1387, 999800, ...) gagal FK dan soal
        // ber-bank_id kecil menempel ke bank yang salah. Pakai unguarded.
        QuestionBank::unguarded(fn () => QuestionBank::updateOrCreate(
            ['id' => (int) ($row['id_bank'] ?? 0)],
            [
                'code' => $code,
                'name' => ! empty($row['bank_nama']) ? $row['bank_nama'] : $code,
                'level' => isset($row['bank_level']) && $row['bank_level'] !== '' ? (int) $row['bank_level'] : null,
                'classrooms_scope' => ! empty($classrooms) ? $classrooms : null,
                'total_questions' => (int) ($row['jml_soal'] ?? 0),
                'total_displayed' => (int) ($row['tampil_pg'] ?? 0) + (int) ($row['tampil_esai'] ?? 0),
                'weight_pg' => (int) ($row['bobot_pg'] ?? 100),
                'options_count' => $optionsCount,
                'kkm' => isset($row['kkm']) && $row['kkm'] !== '' ? (float) $row['kkm'] : null,
                'is_active' => true,
            ]
        ));
    }

    /**
     * Convert legacy question row from assoc array.
     */
    public function transformQuestion(array $legacyRow): array
    {
        // PERBAIKAN S7 lanjutan: di produksi, kolom `jenis` yang berwenang
        // (1=PG, 2=PG kompleks, 3=menjodohkan, 4=isian, 5=esai) — kolom
        // tipe_soal mayoritas berisi bawaan 'pg' apa pun jenisnya, sehingga
        // memakai tipe_soal sebagai penentu utama membuat 253 menjodohkan,
        // 381 isian, dan 449 esai ikut menjadi PG. tipe_soal hanya
        // memurnikan jenis 2 menjadi pgk vs pgkk. Jenis 6 (urutan) dan 7
        // (isian rumpang) belum punya padanan di Laravel → karantina
        // terang-terangan, bukan diam-diam dijadikan PG.
        $jenis = (int) ($legacyRow['jenis'] ?? 1);
        $rawJenis = $jenis;
        if ($jenis === 2 && in_array($legacyRow['tipe_soal'] ?? '', ['pgk', 'pgkk'], true)) {
            $rawJenis = $legacyRow['tipe_soal'];
        }
        $type = QuestionType::fromLegacy($rawJenis);
        if ($type === null) {
            throw new \RuntimeException("Jenis soal legacy {$jenis} belum didukung di Laravel");
        }
        $rawJawaban = $legacyRow['jawaban'] ?? '';

        $options = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $opt) {
            $col = 'opsi_'.$opt;
            if (! empty($legacyRow[$col])) {
                $options[strtoupper($opt)] = $legacyRow[$col];
            }
        }

        // Legacy CI4 PGK/PGKK menyimpan seluruh peta opsi sebagai JSON di opsi_a.
        if (in_array($type, [QuestionType::MULTIPLE_CHOICE, QuestionType::TRUE_FALSE_MATRIX], true)
            && count($options) === 1
            && isset($options['A'])
            && is_string($options['A'])
            && str_starts_with(trim($options['A']), '{')
        ) {
            $decodedPgk = json_decode(trim($options['A']), true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedPgk)) {
                $options = [];
                foreach ($decodedPgk as $k => $v) {
                    $upper = strtoupper(trim((string) $k));
                    if ($upper !== '') {
                        $html = (string) $v;
                        if (stripos($html, '<body') === false && stripos($html, '<html') === false) {
                            $html = preg_replace('/(?:\s*<\/(?:body|html)>)+$/i', '', $html) ?? $html;
                        }
                        $options[$upper] = trim($html);
                    }
                }
            }
        }

        $answerKey = match ($type) {
            QuestionType::SINGLE_CHOICE => strtoupper(trim((string) $rawJawaban)),
            QuestionType::MULTIPLE_CHOICE => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::TRUE_FALSE_MATRIX => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::MATCHING => $this->scoring->parseArrayAnswer($rawJawaban),
            QuestionType::SHORT_ANSWER => array_map('trim', explode('|', (string) $rawJawaban)),
            // Esai lama menyimpan rambu-rambu sebagai dokumen HTML utuh; kunci
            // disimpan polos supaya layar koreksi tidak mencetak tag ter-escape.
            QuestionType::ESSAY => TeksKunci::rapikan($rawJawaban),
        };

        return [
            'question_bank_id' => $legacyRow['bank_id'] ?? null,
            'question_type' => $type->value,
            'number' => (int) ($legacyRow['nomor_soal'] ?? 1),
            'content' => $legacyRow['soal'] ?? '',
            'options' => ! empty($options) ? $options : null,
            'answer_key' => $answerKey,
            'weight' => 1.00,
            // Kolom produksi yang sebelumnya terbuang percuma:
            'tampilkan' => ! empty($legacyRow['tampilkan']),
            'difficulty' => isset($legacyRow['kesulitan']) && $legacyRow['kesulitan'] !== '' ? (int) $legacyRow['kesulitan'] : null,
            'soal_hash' => $legacyRow['soal_hash'] ?? null,
            'sync_uuid' => $legacyRow['sync_uuid'] ?? (string) Str::uuid(),
        ];
    }
}
