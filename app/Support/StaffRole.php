<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu sumber kebenaran untuk peran staf portal CBT.
 *
 * Sisi Laravel menyimpan peran di kolom `users.role` (enum: admin, guru, panitia,
 * pengawas, siswa). CI4 menyimpannya di session sebagai angka (`role` 1/2/3/4) dan
 * `role_name`, dan kolom itu tidak pernah ditulis oleh port ini — jadi pembacaan
 * `session('role')` selalu null dan semua staf jatuh ke cabang menu Administrator.
 */
final class StaffRole
{
    public static function of(?User $user): string
    {
        return strtolower(trim((string) ($user?->role ?? '')));
    }

    /**
     * Label peran untuk ditampilkan — padanan `role_name` CI4, tapi dari sumber nyata.
     */
    public static function label(?User $user): string
    {
        return match (self::of($user)) {
            'admin' => 'Administrator',
            'guru' => 'Guru',
            'panitia' => 'Panitia',
            'pengawas' => 'Pengawas',
            'siswa' => 'Siswa',
            default => 'Pengguna',
        };
    }

    public static function isTeacher(?User $user): bool
    {
        return self::of($user) === 'guru';
    }

    /**
     * Pengawas diidentifikasi oleh perannya sendiri.
     *
     * CI4 tidak membedakan panitia dan pengawas di level peran (keduanya memakai angka
     * 4) sehingga sistem lama membaca `jabatan` di tabel master_panitia. Port ini tidak
     * pernah mengimpor tabel itu — `users.role` sudah berisi 'pengawas' — jadi pencarian
     * jejak warisan hanya menambah query dan risiko exception di tiap render menu.
     */
    public static function isSupervisor(?User $user): bool
    {
        return self::of($user) === 'pengawas';
    }

    /**
     * Peran yang memakai portal staf (bukan portal siswa).
     */
    public static function isStaff(?User $user): bool
    {
        return in_array(self::of($user), ['admin', 'guru', 'panitia', 'pengawas'], true);
    }
}
