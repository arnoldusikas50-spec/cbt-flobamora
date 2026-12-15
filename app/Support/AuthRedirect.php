<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Menentukan ke mana pengunjung yang sesinya sudah habis (atau memang tamu)
 * harus diarahkan, berdasarkan portal login yang relevan dengan perannya:
 * portal siswa (/login) atau portal staf admin/guru/panitia/pengawas (/auth).
 *
 * Sesi yang sudah kedaluwarsa tidak bisa lagi menjawab "siapa peran user ini"
 * dari database, maka redirect tamu ditetapkan dari, berurutan:
 *   1. user yang masih terautentikasi pada request ini (pencabutan sesi/akun);
 *   2. bagian URL yang dituju (prefix portal siswa vs prefix area staf);
 *   3. cookie `cbt_login_portal` yang ditanam saat login terakhir;
 *   4. default portal siswa (perilaku historis route bernama `login`).
 */
class AuthRedirect
{
    /**
     * Nama cookie (terenkripsi oleh EncryptCookies) yang mengingat portal
     * login terakhir browser ini. Dipakai setelah sesi asli habis.
     */
    public const PORTAL_COOKIE = 'cbt_login_portal';

    /**
     * Peran yang dilayani portal staf (admin/guru/panitia/pengawas).
     * Didelegasikan ke StaffRole agar daftar ini tidak hidup dua kali.
     *
     * @var list<string>
     */
    public const STAFF_ROLES = StaffRole::STAFF_ROLES;

    /** URL login yang tepat untuk tamu pada request ini. */
    public static function guestUrl(Request $request): string
    {
        $user = $request->user();

        if ($user instanceof User) {
            return static::urlForRole((string) $user->role);
        }

        $path = trim($request->path(), '/');

        if (static::pathIsStudentPortal($path)) {
            return route('login');
        }

        if (static::pathIsStaffArea($path)) {
            return route('login.admin');
        }

        // Bagian netral (/, /pengumuman, dst.): ikuti portal terakhir yang dipakai browser.
        $portal = static::portalFromCookie($request->cookie(static::PORTAL_COOKIE));

        return $portal === 'staff' ? route('login.admin') : route('login');
    }

    /** URL login untuk sebuah peran (string `role` dari tabel users). */
    public static function urlForRole(string $role): string
    {
        return StaffRole::isStaffRole($role)
            ? route('login.admin')
            : route('login');
    }

    /** Nilai portal ('staff'|'student') untuk disimpan ke cookie saat login. */
    public static function portalForRole(string $role): string
    {
        return StaffRole::isStaffRole($role) ? 'staff' : 'student';
    }

    /** Prefix path yang secara eksklusif milik portal ujian siswa. */
    protected static function pathIsStudentPortal(string $path): bool
    {
        static $prefixes = [
            'cbt/siswa',
            'cbt/konfirmasi',
            'cbt/ujian',
            'cbt/hasil',
            'cbt/absensi',
            'cbt/attempts',
            'cbt/start',
            'cbt/save-answer',
            'cbt/toggle-ragu',
            'cbt/log-violation',
            'cbt/leavecbt',
            'cbt/save-signature',
            'cbt/remedial',
            'cbt/praktik-siswa',
        ];

        if (in_array($path, ['cbt', 'cbtsiswa', 'cbtsiswa/cbt', 'cbtsiswa/praktik', 'siswa/profil', 'cbt/siswa/profil'], true)) {
            return true;
        }

        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /** Prefix path yang secara eksklusif milik area staf (admin/guru/panitia/pengawas). */
    protected static function pathIsStaffArea(string $path): bool
    {
        static $prefixes = [
            'admin',
            'dashboard',
            'kpi',
            'cbt/admin',
            'cbt/status',
            'cbt/proctor',
            'cbt/documents',
            'cbt/laporan',
            'cbt/question-banks',
            'cbt/quality',
            'cbt/activation',
            'cbt/kartu-soal',
            'cbt/praktik',
            'cbt/profil',
            'cbt/panduan',
            'cbt/kpi',
            // Legacy CI4 aliases untuk staf
            'cbtjadwal',
            'cbtstatus',
            'cbtnilai',
            'cbtcetak',
            'cbtkartusoal',
            'cbtbanksoal',
            'cbt-quality',
            'cbtanalysis',
            'cbtanalisis',
            'cbtpraktik',
            'cbtpengawas',
            'cbtactivate',
            'dataguru',
            'datasiswa',
            'datakelas',
            'datajurusan',
            'datamapel',
            'datalogs',
            'datatahun',
            'useradmin',
            'userguru',
            'usersiswa',
            'userpanitia',
            'settings',
            'dbmanager',
            'dbclear',
        ];

        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /** Normalisasi isi cookie portal; abaikan nilai yang tidak dikenal. */
    protected static function portalFromCookie(mixed $cookie): ?string
    {
        return in_array($cookie, ['staff', 'student'], true) ? $cookie : null;
    }
}
