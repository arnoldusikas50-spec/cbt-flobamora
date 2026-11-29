<?php

namespace App\Imports;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeSheet;
use Maatwebsite\Excel\Events\AfterSheet;

class SiswaImport implements ToModel, WithHeadingRow, WithEvents
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $errors = [];

    public int $rowCount = 0;
    public int $successCount = 0;

    public function model(array $row)
    {
        $this->rowCount++;

        \Illuminate\Support\Facades\Log::debug('SiswaImport model row: '.json_encode($row));

        // Normalisasi kunci header: ganti underscore dengan spasi, huruf kecil
        $r = array_change_key_case($row, CASE_LOWER);
        $r = array_combine(array_map(fn ($k) => str_replace('_', ' ', $k), array_keys($r)), array_values($r));
        $get = function (string ...$keys) use ($r): string {
            foreach ($keys as $key) {
                if (isset($r[$key]) && $r[$key] !== null && $r[$key] !== '') {
                    return (string) $r[$key];
                }
            }
            return '';
        };

        $nama = trim($get('nama', 'nama lengkap', 'nama lengkap siswa', 'nama siswa'));
        $nis = trim($get('nis'));
        \Illuminate\Support\Facades\Log::debug('SiswaImport mapped: nama="'.trim($get('nama', 'nama lengkap', 'nama lengkap siswa', 'nama siswa')).'" nis="'.trim($get('nis')).'"');
        $nisn = trim($get('nisn'));
        $username = trim($get('username') ?: ($nisn ?: $nis ?: ''));
        $password = trim($get('password', 'kata sandi') ?: 'siswa123');
        $gender = strtoupper(trim($get('jenis_kelamin', 'jenis kelamin', 'jk') ?: 'L'));
        $className = trim($get('kelas', 'nama kelas', 'rombel'));

        if ($nama === '' || $nis === '') {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'nama/nis', 'message' => 'Nama dan NIS wajib diisi'];
            return null;
        }

        if (! in_array($gender, ['L', 'P'], true)) {
            $gender = 'L';
        }

        $classId = null;
        if ($className !== '') {
            $classroom = Classroom::where('name', $className)->first();
            if ($classroom) {
                $classId = $classroom->id;
            }
        }
        \Illuminate\Support\Facades\Log::debug('SiswaImport class: name="'.$className.'" classId='.var_export($classId, true));

        $userId = null;
        if ($username !== '') {
            $user = User::where('username', $username)->first();
            if (! $user) {
                $user = User::create([
                    'name' => $nama,
                    'username' => $username,
                    'email' => "{$username}@siswa.sch.id",
                    'password' => Hash::make($password),
                    'role' => 'siswa',
                    'is_active' => true,
                ]);
            }
            $userId = $user->id;
        }

        // Model yang dikembalikan disimpan oleh Laravel Excel (ToModel).
        // (Sebelumnya ada sisipan DB::table manual di sini DAN model juga
        // dikembalikan — setiap baris tersimpan dua kali.)
        $this->successCount++;

        return new Student([
            'user_id' => $userId,
            'classroom_id' => $classId,
            'name' => $nama,
            'nis' => $nis,
            'nisn' => $nisn ?: null,
            'gender' => $gender,
            'participant_number' => 'PES-'.$nis,
            'status' => '1',
            'is_active' => true,
        ]);
    }

    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event) {
                $this->errors = [];
            },
            AfterImport::class => function (AfterImport $event) {
                // Import completed
            },
            BeforeSheet::class => function (BeforeSheet $event) {
                // Before each sheet
            },
            AfterSheet::class => function (AfterSheet $event) {
                // After each sheet
            },
        ];
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
