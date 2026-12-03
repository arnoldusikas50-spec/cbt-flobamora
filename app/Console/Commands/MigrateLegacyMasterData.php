<?php

namespace App\Console\Commands;

use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MigrateLegacyMasterData extends Command
{
    protected $signature = 'cbt:migrate-master-legacy
                            {--sql-file= : Path to SQL dump file containing legacy master data}
                            {--dry-run : Run ETL without committing changes to database}
                            {--create-users : Auto create user login credentials for teachers and students}';

    protected $description = 'ETL migration script to migrate CI4 Master Data (Teachers, Students, Classes, Majors, Subjects) into Laravel MariaDB tables';

    public function handle(): int
    {
        $sqlFile = $this->option('sql-file') ?: base_path('../backup.sql');
        $dryRun = $this->option('dry-run');
        $createUsers = $this->option('create-users') ?? true;

        if (! file_exists($sqlFile)) {
            // Coba di direktori sekarang
            $sqlFile = base_path('backup.sql');
            if (! file_exists($sqlFile)) {
                $this->error("File SQL tidak ditemukan di: {$sqlFile}");

                return Command::FAILURE;
            }
        }

        $this->info('====================================================');
        $this->info('   CBT MASTER DATA ETL: CodeIgniter 4 -> Laravel    ');
        $this->info('====================================================');
        $this->line("Sumber File: {$sqlFile}");
        if ($dryRun) {
            $this->warn('MODE: DRY RUN (Database tidak akan diubah)');
        }

        $handle = fopen($sqlFile, 'r');
        if (! $handle) {
            $this->error('Gagal membuka file SQL.');

            return Command::FAILURE;
        }

        $majorsLegacy = [];
        $subjectsLegacy = [];
        $classesLegacy = [];
        $teachersLegacy = [];
        $studentsLegacy = [];
        $nomorPesertaLegacy = [];
        $kelasSiswaLegacy = [];

        $this->line('1/3 Mengekstrak tabel master dari SQL dump...');

        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);
            if (! str_starts_with($trimmed, 'INSERT INTO')) {
                continue;
            }

            if (str_starts_with($trimmed, 'INSERT INTO `master_jurusan`')) {
                $this->parseInsertValues($trimmed, $majorsLegacy);
            } elseif (str_starts_with($trimmed, 'INSERT INTO `master_mapel`')) {
                $this->parseInsertValues($trimmed, $subjectsLegacy);
            } elseif (str_starts_with($trimmed, 'INSERT INTO `master_kelas`')) {
                $this->parseInsertValues($trimmed, $classesLegacy);
            } elseif (str_starts_with($trimmed, 'INSERT INTO `master_guru`')) {
                $this->parseInsertValues($trimmed, $teachersLegacy);
            } elseif (str_starts_with($trimmed, 'INSERT INTO `master_siswa`')) {
                $this->parseInsertValues($trimmed, $studentsLegacy);
            } elseif (str_starts_with($trimmed, 'INSERT INTO `cbt_nomor_peserta`')) {
                $this->parseInsertValues($trimmed, $nomorPesertaLegacy);
            } elseif (str_starts_with($trimmed, 'INSERT INTO `kelas_siswa`')) {
                $this->parseInsertValues($trimmed, $kelasSiswaLegacy);
            }
        }
        fclose($handle);

        $this->info(sprintf(
            'Ditemukan: %d Jurusan, %d Mapel, %d Kelas, %d Guru, %d Siswa, %d Nomor Peserta, %d Relasi Rombel',
            count($majorsLegacy),
            count($subjectsLegacy),
            count($classesLegacy),
            count($teachersLegacy),
            count($studentsLegacy),
            count($nomorPesertaLegacy),
            count($kelasSiswaLegacy)
        ));

        if ($dryRun) {
            $this->info('Dry run selesai.');

            return Command::SUCCESS;
        }

        $this->line('2/3 Mentransformasikan & Memasukkan data ke MariaDB...');

        // Map id lama ke id baru
        $majorMap = [];
        $subjectMap = [];
        $classMap = [];
        $studentNomorMap = [];
        $studentClassMap = [];

        // Buat mapping nomor peserta: id_siswa => nomor_peserta
        foreach ($nomorPesertaLegacy as $row) {
            $idSiswa = $row[1] ?? null;
            $nomor = $row[4] ?? null;
            if ($idSiswa && $nomor && ! isset($studentNomorMap[$idSiswa])) {
                $studentNomorMap[$idSiswa] = $nomor;
            }
        }

        // Buat mapping kelas siswa: id_siswa => id_kelas
        foreach ($kelasSiswaLegacy as $row) {
            // format kelas_siswa: (id_kelas_siswa, id_tp, id_smt, id_siswa, id_kelas)
            $idSiswa = $row[3] ?? null;
            $idKelas = $row[4] ?? null;
            if ($idSiswa && $idKelas) {
                $studentClassMap[$idSiswa] = $idKelas;
            }
        }

        DB::beginTransaction();
        try {
            // A. Import Jurusan (Majors)
            $migratedMajors = 0;
            foreach ($majorsLegacy as $row) {
                $idLegacy = $row[0] ?? null;
                $name = $row[2] ?? 'Umum';
                $code = $row[3] ?: Str::slug($name);

                $major = Major::updateOrCreate(
                    ['code' => $code],
                    [
                        'name' => $name,
                        'short_name' => $code,
                        'sync_uuid' => $row[1] ?? null,
                    ]
                );
                $majorMap[$idLegacy] = $major->id;
                $migratedMajors++;
            }

            // B. Import Mata Pelajaran (Subjects)
            $migratedSubjects = 0;
            foreach ($subjectsLegacy as $row) {
                $idLegacy = $row[0] ?? null;
                $name = $row[2] ?? 'Mapel';
                $code = $row[3] ?: ('MAPEL_'.$idLegacy);

                $subject = Subject::updateOrCreate(
                    ['code' => $code],
                    [
                        'name' => $name,
                        'short_name' => $code,
                        'sync_uuid' => $row[12] ?? null,
                    ]
                );
                $subjectMap[$idLegacy] = $subject->id;
                $migratedSubjects++;
            }

            // C. Import Kelas / Rombel (Classrooms)
            $migratedClasses = 0;
            foreach ($classesLegacy as $row) {
                $idLegacy = $row[0] ?? null;
                $name = $row[4] ?? 'Kelas';
                $jurusanIdLegacy = $row[6] ?? null;
                $level = (string) ($row[7] ?? '10');

                $majorId = $majorMap[$jurusanIdLegacy] ?? null;
                $majorName = $majorId ? Major::find($majorId)?->name : null;

                $classroom = Classroom::updateOrCreate(
                    ['name' => $name],
                    [
                        'level' => $level,
                        'major_id' => $majorId,
                        'major' => $majorName,
                        'sync_uuid' => $row[12] ?? null,
                    ]
                );
                $classMap[$idLegacy] = $classroom->id;
                $migratedClasses++;
            }

            // D. Import Guru (Teachers) & User
            $migratedTeachers = 0;
            $defaultPasswordHash = Hash::make('password123');

            foreach ($teachersLegacy as $row) {
                $idLegacy = $row[0] ?? null;
                $nip = trim($row[4] ?? '') ?: null;
                $name = $row[5] ?? 'Guru';
                $email = $row[6] ?: null;
                $username = $row[8] ?: ($nip ?: Str::slug($name, '_'));

                $userId = null;
                if ($createUsers) {
                    $user = User::updateOrCreate(
                        ['username' => $username],
                        [
                            'name' => $name,
                            'email' => $email ?: "{$username}@sekolah.sch.id",
                            'password' => $defaultPasswordHash,
                            'role' => 'guru',
                            'is_active' => true,
                        ]
                    );
                    $userId = $user->id;
                }

                Teacher::updateOrCreate(
                    ['nip' => $nip ?: ('TMP_'.$idLegacy)],
                    [
                        'user_id' => $userId,
                        'name' => $name,
                        'email' => $email,
                    ]
                );
                $migratedTeachers++;
            }

            // E. Import Siswa (Students) & User
            $migratedStudents = 0;
            $usedParticipantNumbers = [];

            foreach ($studentsLegacy as $row) {
                $idLegacy = $row[0] ?? null;
                $nisn = trim($row[3] ?? '') ?: null;
                $nis = trim($row[4] ?? '') ?: ('SISWA_'.$idLegacy);
                $name = $row[5] ?? 'Siswa';
                $gender = ($row[6] ?? 'L') === 'P' ? 'P' : 'L';
                $username = $row[7] ?: ($nisn ?: $nis);

                $nomorPeserta = $studentNomorMap[$idLegacy] ?? null;
                if (! $nomorPeserta || isset($usedParticipantNumbers[$nomorPeserta])) {
                    $nomorPeserta = 'PES-'.$nis;
                    if (isset($usedParticipantNumbers[$nomorPeserta])) {
                        $nomorPeserta = 'PES-'.$nis.'-'.$idLegacy;
                    }
                }

                // Nomor peserta unik dan tetap ditempati baris ter-soft-delete
                // (atau baris lain yang sudah ada). Cari varian bebas agar
                // migrasi tidak gagal di indeks unik.
                $nomorDasar = $nomorPeserta;
                $nomorSuffix = 1;
                while (Student::withTrashed()
                    ->where('participant_number', $nomorPeserta)
                    ->where('nis', '!=', $nis)
                    ->exists()) {
                    $nomorPeserta = $nomorDasar.'-'.$nomorSuffix++;
                }

                $usedParticipantNumbers[$nomorPeserta] = true;

                $legacyClassId = $studentClassMap[$idLegacy] ?? null;
                $classroomId = $classMap[$legacyClassId] ?? null;

                $userId = null;
                if ($createUsers) {
                    $user = User::updateOrCreate(
                        ['username' => $username],
                        [
                            'name' => $name,
                            'email' => "{$username}@siswa.sch.id",
                            'password' => $defaultPasswordHash,
                            'role' => 'siswa',
                            'is_active' => true,
                        ]
                    );
                    $userId = $user->id;
                }

                // Adopsi baris siswa yang sudah ada, termasuk yang ter-soft-delete:
                // NIS mereka masih menempati indeks unik, jadi baris itu dipulihkan
                // dan diperbarui, bukan disisipkan sebagai baris baru.
                $student = Student::withTrashed()->firstOrNew(['nis' => $nis]);
                $student->fill([
                    'user_id' => $userId,
                    'classroom_id' => $classroomId,
                    'nisn' => $nisn,
                    'participant_number' => $nomorPeserta,
                    'name' => $name,
                    'gender' => $gender,
                    'birth_place' => $row[12] ?? null,
                ]);
                $student->saveOrRestore();

                $migratedStudents++;
            }

            DB::commit();

            $this->info('====================================================');
            $this->info('            HASIL MIGRASI DATA MASTER               ');
            $this->info('====================================================');
            $this->info("✓ Jurusan Berhasil      : {$migratedMajors}");
            $this->info("✓ Mapel Berhasil        : {$migratedSubjects}");
            $this->info("✓ Kelas Berhasil        : {$migratedClasses}");
            $this->info("✓ Guru Berhasil         : {$migratedTeachers}");
            $this->info("✓ Siswa Berhasil        : {$migratedStudents}");
            $this->info('====================================================');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Gagal memigrasikan data master: '.$e->getMessage());

            return Command::FAILURE;
        }
    }

    /**
     * Parse baris SQL VALUES ke dalam array kolom.
     */
    protected function parseInsertValues(string $sqlLine, array &$targetArray): void
    {
        $pos = stripos($sqlLine, 'VALUES');
        if ($pos === false) {
            return;
        }

        $valuesPart = trim(substr($sqlLine, $pos + 6));
        $len = strlen($valuesPart);

        $inQuotes = false;
        $quoteChar = '';
        $currentField = '';
        $currentRow = [];

        for ($i = 0; $i < $len; $i++) {
            $char = $valuesPart[$i];

            if ($inQuotes) {
                if ($char === '\\') {
                    $i++;
                    if ($i < $len) {
                        $currentField .= $valuesPart[$i];
                    }

                    continue;
                }

                if ($char === $quoteChar) {
                    $inQuotes = false;
                } else {
                    $currentField .= $char;
                }
            } else {
                if ($char === "'" || $char === '"') {
                    $inQuotes = true;
                    $quoteChar = $char;
                } elseif ($char === ',') {
                    $trimmed = trim($currentField);
                    $currentRow[] = (strtoupper($trimmed) === 'NULL') ? null : $trimmed;
                    $currentField = '';
                } elseif ($char === ')') {
                    $trimmed = trim($currentField);
                    $currentRow[] = (strtoupper($trimmed) === 'NULL') ? null : $trimmed;
                    $currentField = '';
                    $targetArray[] = $currentRow;
                    $currentRow = [];
                } elseif ($char === '(') {
                    $currentField = '';
                    $currentRow = [];
                } else {
                    $currentField .= $char;
                }
            }
        }
    }
}
