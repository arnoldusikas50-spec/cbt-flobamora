<?php

namespace App\Imports;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeImport;

class GuruImport implements ToModel, WithHeadingRow, WithEvents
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

        $r = array_change_key_case($row, CASE_LOWER);
        $get = function (string ...$keys) use ($r): string {
            foreach ($keys as $key) {
                if (isset($r[$key]) && $r[$key] !== null && $r[$key] !== '') {
                    return (string) $r[$key];
                }
            }
            return '';
        };

        $nama = trim($get('nama', 'nama lengkap', 'nama guru'));
        $nip = trim($get('nip', 'nip nik'));
        $username = trim($get('username') ?: ($nip ?: ''));
        $password = trim($get('password', 'kata sandi') ?: 'guru123');
        $email = trim($get('email'));
        $mapel = trim($get('mapel', 'mata pelajaran'));
        $jabatan = trim($get('jabatan', 'jabatan guru') ?: '1');

        if ($nama === '' || $nip === '') {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'nama/nip', 'message' => 'Nama dan NIP wajib diisi'];
            return null;
        }

        $userId = null;
        if ($username !== '') {
            $user = User::where('username', $username)->first();
            if (! $user) {
                $user = User::create([
                    'name' => $nama,
                    'username' => $username,
                    'email' => $email ?: "{$username}@sekolah.sch.id",
                    'password' => Hash::make($password),
                    'role' => 'guru',
                    'is_active' => true,
                ]);
            }
            $userId = $user->id;
        }

        $this->successCount++;

        $teacher = new Teacher([
            'user_id' => $userId,
            'nip' => $nip,
            'name' => $nama,
            'email' => $email ?: null,
            'mapel' => $mapel ?: null,
            'jabatan' => $jabatan ?: '1',
            'is_active' => true,
        ]);
        $teacher->save();

        return $teacher;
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
