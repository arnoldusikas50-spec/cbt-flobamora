<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Cast string terenkripsi yang tidak meledak bila nilai di database tidak
 * bisa didekripsi dengan APP_KEY lingkungan ini ("The MAC is invalid").
 *
 * Nilai semacam itu muncul bila APP_KEY pernah berganti, atau bila satu
 * database dipakai oleh dua lingkungan dengan APP_KEY berbeda (mis. .env
 * lokal menunjuk database production). Cast bawaan `encrypted` melempar
 * DecryptException pada pembacaan pertama, sehingga satu baris kunci lama
 * bisa menggagalkan halaman yang hanya membaca atribut lain lewat isset.
 *
 * Di sini dekripsi yang gagal dianggap "belum terisi" (null): pemanggil
 * tinggal memakai fallback yang sudah ada (mis. AI_GEMINI_API_KEY dari
 * .env). Ciphertext mentahnya tidak diubah, jadi menyelaraskan APP_KEY
 * kembali ke kunci semula membuat nilai itu terbaca lagi tanpa reset.
 */
class EncryptedNullable implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decrypt((string) $value, false);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return string|null
     */
    public function set(Model $model, string $key, mixed $value, array $attributes)
    {
        if ($value === null) {
            return null;
        }

        return Crypt::encrypt((string) $value, false);
    }
}
