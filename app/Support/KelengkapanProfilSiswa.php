<?php

namespace App\Support;

use App\Models\Student;

/**
 * Kelengkapan profil siswa — dipakai popup pemaksaan (siswa wajib melengkapi
 * biodata utama di /cbt/siswa/akun sebelum mengikuti ujian atau mengakses menu lain),
 * mengikuti pola KelengkapanProfil untuk pengawas.
 *
 * Seluruh kolom di sini dapat diisi mandiri oleh siswa melalui form Data Pribadi
 * pada AkunSiswaController::updateProfile().
 */
final class KelengkapanProfilSiswa
{
    /**
     * Kolom biodata wajib siswa.
     *
     * @var array<string, string> kunci kolom => label untuk popup & banner
     */
    public const FIELD = [
        'name' => 'Nama lengkap',
        'birth_place' => 'Tempat lahir',
        'birth_date' => 'Tanggal lahir',
        'phone' => 'Nomor HP',
        'gender' => 'Jenis kelamin',
        'child_order' => 'Anak ke-berapa',
        'total_siblings' => 'Jumlah saudara',
        'weight' => 'Berat badan (kg)',
        'height' => 'Tinggi badan (cm)',
        'distance_to_school' => 'Jarak ke sekolah (km)',
        'travel_time' => 'Waktu tempuh (menit)',
    ];

    /**
     * Kunci field yang masih kosong, dalam urutan FIELD.
     *
     * @return list<string>
     */
    public static function kurang(?Student $siswa): array
    {
        if ($siswa === null) {
            return [];
        }

        $kurang = [];

        foreach (self::FIELD as $kolom => $label) {
            if (blank($siswa->{$kolom})) {
                $kurang[] = $kolom;
            }
        }

        return $kurang;
    }

    public static function lengkap(?Student $siswa): bool
    {
        return self::kurang($siswa) === [];
    }

    /**
     * Label Indonesia untuk satu kunci field.
     */
    public static function label(string $kunci): string
    {
        return self::FIELD[$kunci] ?? $kunci;
    }
}
