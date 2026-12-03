<?php

namespace App\Imports;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeImport;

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

        // Normalisasi kunci header: ganti underscore dengan spasi, buang keterangan
        // dalam kurung ("Jenis Kelamin (L/P)" -> "jenis kelamin", "ID Siswa
        // (Opsional)" -> "id siswa"), lalu huruf kecil.
        $r = array_change_key_case($row, CASE_LOWER);
        $r = array_combine(
            array_map(fn ($k) => trim(str_replace('_', ' ', preg_replace('/\s*\([^)]*\)\s*$/', '', (string) $k))), array_keys($r)),
            array_values($r)
        );

        // Baris dengan sel lebih banyak daripada baris header membuat Laravel Excel
        // memberi kunci numerik untuk sel yang tidak punya judul. Bila dibiarkan,
        // semua nilai bergeser satu kolom (nama berisi nomor urut, NIS berisi nama,
        // kelas berisi jenis kelamin). Tolak baris seperti itu, jangan simpan data
        // yang kolomnya tertukar.
        foreach ($r as $key => $value) {
            $unheaded = is_int($key) || ctype_digit((string) $key);
            if ($unheaded && trim((string) $value) !== '') {
                $this->errors[] = [
                    'row' => $this->rowCount,
                    'field' => 'header',
                    'message' => 'Jumlah kolom baris melebihi jumlah judul kolom; periksa kolom tanpa header (mis. "No").',
                ];

                return null;
            }
        }

        $get = function (string ...$keys) use ($r): string {
            foreach ($keys as $key) {
                if (isset($r[$key]) && $r[$key] !== null && $r[$key] !== '') {
                    return (string) $r[$key];
                }
            }

            // Fallback: header seperti "Jenis Kelamin (L/P)" menjadi kunci
            // "jenis kelamin l p" setelah slug Laravel Excel, sehingga tidak
            // pernah sama persis dengan alias di atas. Cocokkan sebagai kata
            // utuh di awal kunci (\b mencegah "nis" menangkap "nisn").
            foreach ($keys as $key) {
                foreach ($r as $header => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }
                    if (preg_match('/^'.preg_quote($key, '/').'\b/', (string) $header) === 1) {
                        return (string) $value;
                    }
                }
            }

            return '';
        };

        $nama = trim($get('nama', 'nama lengkap', 'nama lengkap siswa', 'nama siswa'));
        $nis = trim($get('nis'));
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
        // Impor ulang NIS yang sama harus memperbarui baris yang ada, bukan
        // menambah siswa duplikat — sama seperti Master\StudentController::import.
        // Siswa yang sudah di-soft-delete ikut dicari (withTrashed) dan dipulihkan,
        // sebab indeks unik students.nis juga mencakup baris yang terhapus.
        // Baris disimpan di sini dan ToModel mengembalikan null supaya Laravel
        // Excel tidak menyimpannya sekali lagi.
        $student = Student::withTrashed()->firstOrNew(['nis' => $nis]);

        // Nomor peserta otomatis 'PES-<nis>' juga unik dan baris ter-soft-delete
        // tetap menempatinya. Nomor itu bisa sudah dipasang manual ke siswa lain,
        // dan tanpa pemeriksaan ini seluruh impor gagal sebagai QueryException.
        // Tolak barisnya saja sebelum akun login dibuat, seperti jalur tambah
        // manual yang menolak nomor peserta yang sudah dipakai.
        $participantNumber = 'PES-'.$nis;
        $participantConflict = Student::identityConflictMessage('participant_number', $participantNumber, $student->id);

        if ($participantConflict !== null) {
            $this->errors[] = [
                'row' => $this->rowCount,
                'field' => 'participant_number',
                'message' => 'NIS '.$nis.' tidak diimpor: '.$participantConflict,
            ];

            return null;
        }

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

        $student->fill([
            'user_id' => $userId,
            'classroom_id' => $classId,
            'name' => $nama,
            'nisn' => $nisn ?: null,
            'gender' => $gender,
            'participant_number' => $participantNumber,
            'status' => '1',
            'is_active' => true,
        ]);

        $student->saveOrRestore();

        $this->successCount++;

        return null;
    }

    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event) {
                $this->errors = [];
            },
        ];
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
