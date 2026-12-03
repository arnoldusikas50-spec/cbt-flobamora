<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CbtUserSeeder extends Seeder
{
    /**
     * Jalankan seeder akun CBT standar.
     */
    public function run(): void
    {
        // 1. Administrator
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator CBT',
                'email' => 'admin@sekolah.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 2. Guru Mata Pelajaran
        $guruUser = User::updateOrCreate(
            ['username' => 'guru'],
            [
                'name' => 'Bambang Sudarsono, M.Pd.',
                'email' => 'guru@sekolah.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'guru',
                'is_active' => true,
            ]
        );

        Teacher::updateOrCreate(
            ['nip' => '198501152010011005'],
            [
                'user_id' => $guruUser->id,
                'name' => $guruUser->name,
                'email' => $guruUser->email,
            ]
        );

        // 3. Pengawas Ruang Ujian
        User::updateOrCreate(
            ['username' => 'pengawas'],
            [
                'name' => 'Pengawas Ruang 01',
                'email' => 'pengawas@sekolah.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'pengawas',
                'is_active' => true,
            ]
        );

        // 4. Siswa Peserta Ujian
        $siswaUser = User::updateOrCreate(
            ['username' => '10001'],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@siswa.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'siswa',
                'is_active' => true,
            ]
        );

        // Siswa contoh ini bisa sudah ada sebagai baris ter-soft-delete; NIS-nya
        // tetap menempati indeks unik, jadi pulihkan baris lama alih-alih
        // menyisipkan baris baru yang akan ditolak indeks.
        $siswa = Student::withTrashed()->firstOrNew(['nis' => '10001']);
        $siswa->fill([
            'user_id' => $siswaUser->id,
            'participant_number' => 'PES-10001',
            'name' => $siswaUser->name,
            'gender' => 'L',
        ]);
        $siswa->saveOrRestore();
    }
}
