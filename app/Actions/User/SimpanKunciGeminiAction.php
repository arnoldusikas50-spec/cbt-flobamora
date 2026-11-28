<?php

namespace App\Actions\User;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * Simpan, uji, atau hapus kunci Gemini milik guru (port Guru::saveApiKey + testApiKey).
 *
 * CI4 menjalankan `ALTER TABLE master_guru ADD COLUMN api_key` di dalam controller saat
 * halaman profil dibuka, menyimpan kunci apa adanya, dan mengujinya dengan cURL yang
 * mematikan verifikasi sertifikat (CURLOPT_SSL_VERIFYPEER = false). Di sini kolom sudah
 * ada sejak migrasi, nilai dienkripsi saat disimpan, dan uji memakai HTTP client Laravel
 * yang memverifikasi TLS.
 */
class SimpanKunciGeminiAction
{
    public function execute(User $user, ?Teacher $teacher, ?string $kunci, bool $uji = false): User|Teacher
    {
        if ($teacher !== null && $teacher->user_id !== $user->id) {
            throw new InvalidArgumentException('Data guru ini bukan milik akun Anda.');
        }

        $kunci = trim((string) $kunci);

        if ($kunci === '') {
            $user->update(['gemini_api_key' => null]);

            if ($teacher !== null) {
                $teacher->update(['gemini_api_key' => null]);

                return $teacher->refresh();
            }

            return $user->refresh();
        }

        $minimal = (int) config('cbt.profile.api_key_min_length', 20);

        if (strlen($kunci) < $minimal) {
            throw new InvalidArgumentException("Kunci API terlalu pendek (minimal {$minimal} karakter).");
        }

        if ($uji) {
            $this->uji($kunci);
        }

        $user->update(['gemini_api_key' => $kunci]);

        if ($teacher !== null) {
            $teacher->update(['gemini_api_key' => $kunci]);

            return $teacher->refresh();
        }

        return $user->refresh();
    }

    /**
     * Kunci tidak pernah dikembalikan ke klien; hanya samarannya yang boleh ditampilkan.
     */
    public function samaran(?string $kunci): ?string
    {
        if (! $kunci) {
            return null;
        }

        return str_repeat('*', max(0, strlen($kunci) - 8)).substr($kunci, -8);
    }

    private function uji(string $kunci): void
    {
        $uri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        try {
            $respons = Http::timeout((int) config('cbt.profile.api_key_test_timeout', 10))
                ->withQueryParameters(['key' => $kunci])
                ->get($uri.'/models');
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Tidak dapat menghubungi layanan Gemini: '.$e->getMessage());
        }

        if ($respons->failed()) {
            $pesan = (string) $respons->json('error.message', 'HTTP '.$respons->status());

            throw new InvalidArgumentException('Kunci API ditolak layanan: '.$pesan);
        }
    }
}
