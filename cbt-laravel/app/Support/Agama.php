<?php

namespace App\Support;

/**
 * Normalisasi nama agama menjadi kode yang dipakai question_banks.soal_agama.
 *
 * Dapodik mengirim "Katholik", form master menyimpan "Katolik", sedangkan bank
 * soal memakai kode "KATOLIK". Tanpa satu titik normalisasi, perbandingan
 * dilakukan dengan ejaan yang berbeda dan soal agama tidak pernah cocok.
 */
final class Agama
{
    /** @var array<string, string> */
    private const ALIASES = [
        'ISLAM' => 'ISLAM',
        'KRISTEN' => 'KRISTEN',
        'PROTESTAN' => 'KRISTEN',
        'KATOLIK' => 'KATOLIK',
        'KATHOLIK' => 'KATOLIK',
        'HINDU' => 'HINDU',
        'BUDDHA' => 'BUDDHA',
        'BUDHA' => 'BUDDHA',
        'KONGHUCU' => 'KONGHUCU',
        'KHONGHUCU' => 'KONGHUCU',
    ];

    /**
     * Kode kanonik, atau null bila nilai kosong/tidak dikenal.
     */
    public static function kode(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $kunci = preg_replace('/[^A-Z]/', '', strtoupper(trim($nilai))) ?? '';

        return self::ALIASES[$kunci] ?? null;
    }

    /**
     * Bank tanpa agama (kosong, '-', '0', 'umum') berlaku untuk semua siswa.
     */
    public static function umum(?string $nilai): bool
    {
        return in_array(strtoupper(trim((string) $nilai)), ['', '-', '0', 'UMUM', 'SEMUA'], true);
    }

    /**
     * Apakah bank untuk agama tertentu boleh diberikan kepada siswa ini?
     */
    public static function cocok(?string $agamaBank, ?string $agamaSiswa): bool
    {
        if (self::umum($agamaBank)) {
            return true;
        }

        $bank = self::kode($agamaBank);

        return $bank !== null && self::kode($agamaSiswa) === $bank;
    }

    /**
     * Nilai yang aman dikirim ke klien: kode kanonik, '-' untuk bank umum, atau
     * teks asli bila agamanya tidak dikenal (agar tidak dianggap umum).
     */
    public static function nilai(?string $nilai): string
    {
        return self::kode($nilai) ?? (self::umum($nilai) ? '-' : strtoupper(trim((string) $nilai)));
    }
}
