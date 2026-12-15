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
    /**
     * Peran yang memakai portal staf (/auth). Satu-satunya definisi daftar
     * ini — AuthRedirect, rute, dan controller auth membaca dari sini.
     *
     * @var list<string>
     */
    public const STAFF_ROLES = ['admin', 'guru', 'panitia', 'pengawas'];

    /**
     * Peran yang berwenang sebagai pengawas ruang (User::isProctor).
     *
     * @var list<string>
     */
    public const PROCTOR_ROLES = ['pengawas', 'panitia', 'admin'];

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
        return self::isStaffRole(self::of($user));
    }

    public static function isStaffRole(string $role): bool
    {
        return in_array(strtolower(trim($role)), self::STAFF_ROLES, true);
    }
}
