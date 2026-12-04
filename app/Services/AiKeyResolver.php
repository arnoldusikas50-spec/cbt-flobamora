<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\User;

/**
 * Kunci Gemini yang dipakai untuk fitur AI interaktif.
 *
 * CI4 menyimpan satu api_key per guru di master_guru dan jatuh ke kunci sistem bila
 * kosong. Port ini baru mengenal kunci sistem (config ai.gemini.api_key); kolom per guru
 * dari portal mandiri dibaca lewat layanan ini supaya keduanya punya satu aturan baku.
 */
class AiKeyResolver
{
    /**
     * Kunci milik guru ini, atau kunci sistem bila guru belum memasang sendiri.
     */
    public function forUser(?User $user): string
    {
        if ($user) {
            $kunci = ($user->role === 'guru' ? optional($user->teacher)->gemini_api_key : null)
                ?? $user->gemini_api_key;

            if (is_string($kunci) && trim($kunci) !== '') {
                return trim($kunci);
            }
        }

        try {
            $kunciAplikasi = AppSetting::instance()->gemini_api_key;
            if (is_string($kunciAplikasi) && trim($kunciAplikasi) !== '') {
                return trim($kunciAplikasi);
            }
        } catch (\Throwable) {
            // Abaikan jika tabel/kolom settings belum dimigrasi; jatuh ke .env.
        }

        return trim((string) config('ai.gemini.api_key', ''));
    }
}
