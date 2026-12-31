<?php

namespace App\Services;

use App\Models\Kepanitiaan;
use App\Models\KepanitiaanPengawas;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Menjaga agar setiap pengawas yang didaftarkan di modul Kepanitiaan
 * otomatis memiliki (atau terhubung ke) akun login dengan peran `pengawas`
 * yang muncul di halaman /cbt/admin/users/panitia.
 *
 * Sengaja tidak mengubah peran akun guru/admin/panitia yang sudah ada
 * supaya hak akses utama mereka tidak terganggu.
 */
class KepanitiaanPengawasAccountService
{
    public const DEFAULT_PASSWORD = 'pengawas123';

    /**
     * Pastikan baris pengawas memiliki akun `users` dengan peran `pengawas`.
     *
     * @return array{user: User, created: bool, linked: bool, password: ?string}
     */
    public function ensureAccountForPengawas(KepanitiaanPengawas $pengawas, ?string $plainPassword = null): array
    {
        if ($pengawas->user_id) {
            $linked = User::find($pengawas->user_id);
            if ($linked && $linked->role === 'pengawas') {
                return [
                    'user' => $linked,
                    'created' => false,
                    'linked' => false,
                    'password' => null,
                ];
            }
        }

        $namaTrim = trim((string) $pengawas->nama);
        $existing = User::where('role', 'pengawas')
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($namaTrim)])
            ->first();

        if ($existing) {
            $pengawas->update(['user_id' => $existing->id]);

            return [
                'user' => $existing,
                'created' => false,
                'linked' => true,
                'password' => null,
            ];
        }

        $username = $this->generateUniqueUsername($namaTrim, $pengawas->id);
        $email = $this->generateUniqueEmail($username);
        $password = $plainPassword ?: self::DEFAULT_PASSWORD;

        $user = User::create([
            'name' => $namaTrim,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'pengawas',
            'is_active' => true,
        ]);

        $pengawas->update(['user_id' => $user->id]);

        return [
            'user' => $user,
            'created' => true,
            'linked' => false,
            'password' => $password,
        ];
    }

    /**
     * Sinkronkan akun pengawas untuk seluruh baris Lampiran III pada satu SK.
     *
     * @return array{created: int, linked: int, existing: int}
     */
    public function syncAllForKepanitiaan(Kepanitiaan $sk): array
    {
        $sk->loadMissing('pengawas');

        $created = 0;
        $linked = 0;
        $existing = 0;

        foreach ($sk->pengawas as $pengawas) {
            $res = $this->ensureAccountForPengawas($pengawas);
            if ($res['created']) {
                $created++;
            } elseif ($res['linked']) {
                $linked++;
            } else {
                $existing++;
            }
        }

        return [
            'created' => $created,
            'linked' => $linked,
            'existing' => $existing,
        ];
    }

    private function generateUniqueUsername(string $nama, ?int $fallbackId = null): string
    {
        // Buang gelar umum di depan/belakang koma dan titik gelar akademik.
        $clean = explode(',', $nama)[0] ?? $nama;
        $clean = preg_replace('/\b(dr|drs|dra|ir|prof|h|hj|gr|s\.pd|m\.pd|s\.kom|s\.ag|s\.si|s\.e|s\.h|s\.sos|s\.t|s\.sn|m\.si|m\.m|m\.t|m\.hum|a\.md)\.?\b/iu', ' ', $clean) ?? $clean;
        $tokens = array_values(array_filter(preg_split('/\s+/u', trim($clean)) ?: []));
        $shortName = implode(' ', array_slice($tokens, 0, 2));
        $slug = Str::slug($shortName, '.');

        if ($slug === '') {
            $slug = $fallbackId ? "ruang.{$fallbackId}" : 'ruang';
        }

        $base = Str::limit('pengawas.'.$slug, 44, '');
        $base = rtrim($base, '.');
        $candidate = $base;
        $counter = 2;

        while (User::where('username', $candidate)->exists()) {
            $candidate = Str::limit($base, 42 - strlen((string) $counter), '').$counter;
            $counter++;
        }

        return strtolower($candidate);
    }

    private function generateUniqueEmail(string $username): string
    {
        $candidate = "{$username}@cbt.local";
        $counter = 2;

        while (User::where('email', $candidate)->exists()) {
            $candidate = "{$username}{$counter}@cbt.local";
            $counter++;
        }

        return $candidate;
    }
}
