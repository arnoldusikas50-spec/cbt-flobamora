<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DataCleanupService
{
    /**
     * Tabel yang DILINDUNGI secara ketat (tidak boleh dihapus oleh cleanup).
     */
    protected array $protectedTables = [
        'users',
        'schools',
        'majors',
        'subjects',
        'classrooms',
        'teachers',
        'students',
        'academic_years',
        'academic_semesters',
        'exam_types',
        'exam_rooms',
        'exam_sessions',
        'migrations',
        'cache',
        'sessions',
        'jobs',
        'failed_jobs',
        'app_settings',
        'dapodik_settings',
    ];

    /**
     * Kategori cakupan pembersihan.
     */
    protected array $cleanupScopes = [
        'hasil_ujian' => [
            'name' => 'Data Hasil & Jawaban Siswa',
            'description' => 'Menghapus seluruh jawaban peserta, sesi attempt ujian, rekap nilai hasil, dan log aktivitas siswa.',
            'tables' => [
                'exam_answers',
                'exam_results',
                'exam_activity_logs',
                'exam_attempts',
            ],
        ],
        'jadwal_alokasi' => [
            'name' => 'Data Jadwal & Alokasi Ruang/Sesi',
            'description' => 'Menghapus jadwal pelaksanaan ujian, alokasi pengawas ruang, pembagian sesi peserta, dan berita acara.',
            'tables' => [
                'exam_proctor_allocations',
                'student_exam_allocations',
                'exam_official_reports',
                'exam_schedules',
            ],
        ],
        'bank_soal' => [
            'name' => 'Bank Soal & Butir Pertanyaan',
            'description' => 'Menghapus seluruh butir soal (PG, Kompleks, Esai, dll) dan paket bank soal.',
            'tables' => [
                'questions',
                'question_banks',
            ],
        ],
        'audit_logs' => [
            'name' => 'Catatan Log Audit & Sistem',
            'description' => 'Menghapus jejak audit intervensi pengawas (reset login, tambah waktu) dan log sinkronisasi Dapodik.',
            'tables' => [
                'exam_proctor_actions',
                'dapodik_logs',
            ],
        ],
    ];

    /**
     * Get statistics of records across scopes.
     */
    public function getScopeStats(): array
    {
        $stats = [];

        foreach ($this->cleanupScopes as $key => $scope) {
            $tableCounts = [];
            $totalRecords = 0;

            foreach ($scope['tables'] as $table) {
                if (Schema::hasTable($table)) {
                    $count = DB::table($table)->count();
                    $tableCounts[$table] = $count;
                    $totalRecords += $count;
                } else {
                    $tableCounts[$table] = 0;
                }
            }

            $stats[$key] = [
                'key' => $key,
                'name' => $scope['name'],
                'description' => $scope['description'],
                'tables' => $tableCounts,
                'total_records' => $totalRecords,
            ];
        }

        return $stats;
    }

    /**
     * Execute cleanup for a specific scope.
     */
    public function executeCleanup(string $scopeKey, string $adminPassword, User $user): array
    {
        // 1. Verify admin password
        if (! Hash::check($adminPassword, $user->password)) {
            throw new Exception('Kata sandi administrator salah. Pembersihan data dibatalkan.');
        }

        if (! isset($this->cleanupScopes[$scopeKey])) {
            throw new Exception("Kategori pembersihan '{$scopeKey}' tidak valid.");
        }

        $scope = $this->cleanupScopes[$scopeKey];
        $clearedDetails = [];

        $driver = DB::connection()->getDriverName();

        if ($driver !== 'sqlite') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        try {
            foreach ($scope['tables'] as $table) {
                // Ensure table is not in protected list
                if (in_array($table, $this->protectedTables, true)) {
                    continue;
                }

                if (Schema::hasTable($table)) {
                    $count = DB::table($table)->count();
                    DB::table($table)->delete();
                    $clearedDetails[$table] = $count;
                }
            }
        } finally {
            if ($driver !== 'sqlite') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            }
        }

        return [
            'scope' => $scopeKey,
            'name' => $scope['name'],
            'cleared' => $clearedDetails,
            'total_cleared' => array_sum($clearedDetails),
        ];
    }
}
