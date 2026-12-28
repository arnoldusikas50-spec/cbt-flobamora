<?php

namespace App\Support;

use App\Models\User;

/**
 * Kelengkapan profil staf — dipakai popup pemaksaan (pengawas wajib melengkapi
 * biodata, foto, dan tanda tangan digital sebelum memakai portal).
 *
 * Sumber datanya `users` apa adanya: peran non-guru (termasuk pengawas) memang
 * menyimpan profilnya di tabel users — sama seperti yang dibaca ProfilController
 * dan form /cbt/profil.
 */
final class KelengkapanProfil
{
    /**
     * Kolom biodata wajib — padanan FIELD_MANDIRI yang bisa diisi mandiri,
     * ditambah berkas. `name` ikut dicek walau jarang kosong.
     *
     * @var array<string, string> kunci kolom => label untuk popup
     */
    public const FIELD = [
        'name' => 'Nama lengkap',
        'email' => 'Email',
        'phone' => 'Nomor telepon',
        'gender' => 'Jenis kelamin',
        'religion' => 'Agama',
        'birth_place' => 'Tempat lahir',
        'birth_date' => 'Tanggal lahir',
        'address' => 'Alamat',
        'photo' => 'Foto profil',
        'signature' => 'Tanda tangan digital',
    ];

    /**
     * Kunci field yang masih kosong, dalam urutan FIELD.
     *
     * @return list<string>
     */
    public static function kurang(User $user): array
    {
        $kurang = [];

        foreach (self::FIELD as $kolom => $label) {
            if (blank($user->{$kolom})) {
                $kurang[] = $kolom;
            }
        }

        return $kurang;
    }

    public static function lengkap(User $user): bool
    {
        return self::kurang($user) === [];
    }

    /**
     * Label Indonesia untuk satu kunci field (kolom atau berkas).
     */
    public static function label(string $kunci): string
    {
        return self::FIELD[$kunci] ?? $kunci;
    }
}
