<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class DatabaseBackupService
{
    protected string $backupDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/backups');
        if (! File::exists($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true);
        }
    }

    /**
     * Get list of all backup files.
     */
    public function getBackupsList(): array
    {
        if (! File::exists($this->backupDir)) {
            return [];
        }

        $files = File::files($this->backupDir);
        $list = [];

        foreach ($files as $file) {
            $list[] = [
                'filename' => $file->getFilename(),
                'size' => $this->formatBytes($file->getSize()),
                'size_bytes' => $file->getSize(),
                'created_at' => Carbon::createFromTimestamp($file->getMTime())->format('d-m-Y H:i:s'),
                'extension' => $file->getExtension(),
            ];
        }

        // Sort latest first
        usort($list, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return $list;
    }

    /**
     * Create a full database dump and save as ZIP / SQL.
     */
    public function createBackup(): string
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        $driver = DB::connection()->getDriverName();
        $timestamp = Carbon::now()->format('Y-m-d-His');
        $sqlContent = "-- CBT Database Backup\n-- Generated at: " . Carbon::now()->toDateTimeString() . "\n\n";

        if ($driver === 'sqlite') {
            $sqlContent .= $this->dumpSqlite();
        } else {
            $sqlContent .= $this->dumpMySql();
        }

        if (class_exists(ZipArchive::class)) {
            $zipFilename = "backup-db-{$timestamp}.sql.zip";
            $zipPath = $this->backupDir . DIRECTORY_SEPARATOR . $zipFilename;

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFromString("backup-{$timestamp}.sql", $sqlContent);
                $zip->close();

                return $zipFilename;
            }
        }

        $rawFilename = "backup-db-{$timestamp}.sql";
        $rawPath = $this->backupDir . DIRECTORY_SEPARATOR . $rawFilename;
        File::put($rawPath, $sqlContent);

        return $rawFilename;
    }

    /**
     * Restore database from uploaded file (.sql or .zip).
     */
    public function restoreBackup(UploadedFile $file): bool
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        $ext = strtolower($file->getClientOriginalExtension());
        $sql = '';

        if ($ext === 'zip') {
            if (! class_exists(ZipArchive::class)) {
                throw new Exception('PHP Zip extension tidak tersedia untuk membaca file ZIP.');
            }

            $zip = new ZipArchive();
            if ($zip->open($file->getRealPath()) === true) {
                // Find first .sql file in zip
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if (str_ends_with(strtolower($entryName), '.sql')) {
                        $sql = $zip->getFromIndex($i);
                        break;
                    }
                }
                $zip->close();
            }

            if (empty($sql)) {
                throw new Exception('Tidak ditemukan file .sql di dalam berkas ZIP.');
            }
        } elseif ($ext === 'sql') {
            $sql = File::get($file->getRealPath());
        } else {
            throw new Exception('Format file harus berupa .sql atau .zip.');
        }

        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::unprepared($sql);
            return true;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::unprepared($sql);
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        return true;
    }

    /**
     * Delete a backup file.
     */
    public function deleteBackup(string $filename): bool
    {
        $path = $this->backupDir . DIRECTORY_SEPARATOR . basename($filename);
        if (File::exists($path)) {
            return File::delete($path);
        }

        return false;
    }

    /**
     * Dump MariaDB / MySQL.
     */
    protected function dumpMySql(): string
    {
        $sql = "SET FOREIGN_KEY_CHECKS=0;\n\n";
        $tables = Schema::getTableListing();

        foreach ($tables as $table) {
            // Remove schema prefix if present (e.g. sts_laravel.users)
            $cleanTable = str_contains($table, '.') ? explode('.', $table)[1] : $table;

            $createTableQuery = DB::select("SHOW CREATE TABLE `{$cleanTable}`");
            if (! empty($createTableQuery)) {
                $createRow = (array) $createTableQuery[0];
                $createSql = $createRow['Create Table'] ?? null;

                if ($createSql) {
                    $sql .= "DROP TABLE IF EXISTS `{$cleanTable}`;\n";
                    $sql .= $createSql . ";\n\n";

                    $rows = DB::table($cleanTable)->get();
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array) $row as $val) {
                            if (is_null($val)) {
                                $values[] = 'NULL';
                            } else {
                                $escaped = addslashes((string) $val);
                                $values[] = "'{$escaped}'";
                            }
                        }
                        $sql .= "INSERT INTO `{$cleanTable}` VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $sql .= "\n";
                }
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $sql;
    }

    /**
     * Dump SQLite for testing environment.
     */
    protected function dumpSqlite(): string
    {
        $sql = "PRAGMA foreign_keys = OFF;\n\n";
        $tables = DB::select("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");

        foreach ($tables as $t) {
            $tableName = $t->name;
            $createSql = $t->sql;

            $sql .= "DROP TABLE IF EXISTS \"{$tableName}\";\n";
            $sql .= $createSql . ";\n\n";

            $rows = DB::table($tableName)->get();
            foreach ($rows as $row) {
                $values = [];
                foreach ((array) $row as $val) {
                    if (is_null($val)) {
                        $values[] = 'NULL';
                    } else {
                        $escaped = str_replace("'", "''", (string) $val);
                        $values[] = "'{$escaped}'";
                    }
                }
                $sql .= "INSERT INTO \"{$tableName}\" VALUES (" . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }

        $sql .= "PRAGMA foreign_keys = ON;\n";

        return $sql;
    }

    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
