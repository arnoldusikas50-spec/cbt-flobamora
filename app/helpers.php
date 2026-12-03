<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('zona_waktu_id')) {
    /**
     * Label zona waktu Indonesia (WIB / WITA / WIT) berdasarkan timezone aplikasi.
     */
    function zona_waktu_id(?string $timezone = null): string
    {
        $tz = $timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return match ($tz) {
            'Asia/Makassar', 'Asia/Ujung_Pandang' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => 'WIB',
        };
    }
}

if (! function_exists('parse_tanggal_id')) {
    /**
     * Parse nilai tanggal/waktu menjadi instance Carbon ber-locale Indonesia.
     */
    function parse_tanggal_id(mixed $nilai = null): ?CarbonInterface
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        try {
            if ($nilai instanceof CarbonInterface) {
                return $nilai->copy()->locale('id');
            }

            if ($nilai instanceof DateTimeInterface) {
                return Carbon::instance($nilai)->locale('id');
            }

            if (is_numeric($nilai)) {
                return Carbon::createFromTimestamp((int) $nilai)->locale('id');
            }

            return Carbon::parse((string) $nilai)->locale('id');
        } catch (Throwable) {
            return null;
        }
    }
}

if (! function_exists('format_tanggal_id')) {
    /**
     * Format tanggal ke bahasa Indonesia (default: "02 Desember 2026").
     */
    function format_tanggal_id(mixed $tanggal = null, string $format = 'd F Y', string $fallback = '-'): string
    {
        $carbon = parse_tanggal_id($tanggal);

        return $carbon ? $carbon->translatedFormat($format) : $fallback;
    }
}

if (! function_exists('format_hari_tanggal_id')) {
    /**
     * Format hari dan tanggal ke bahasa Indonesia (contoh: "Rabu, 02 Desember 2026").
     */
    function format_hari_tanggal_id(mixed $tanggal = null, string $fallback = '-'): string
    {
        return format_tanggal_id($tanggal, 'l, d F Y', $fallback);
    }
}

if (! function_exists('format_waktu_id')) {
    /**
     * Format waktu ke format 24 jam dengan label zona waktu Indonesia (contoh: "08:00 WIB").
     */
    function format_waktu_id(mixed $waktu = null, bool $denganZona = true, string $format = 'H:i', string $fallback = '-'): string
    {
        $carbon = parse_tanggal_id($waktu);
        if (! $carbon) {
            return $fallback;
        }

        $formatted = $carbon->format($format);

        return $denganZona ? $formatted.' '.zona_waktu_id() : $formatted;
    }
}

if (! function_exists('format_tanggal_waktu_id')) {
    /**
     * Format tanggal dan waktu ke bahasa Indonesia (contoh: "02 Desember 2026, 08:00 WIB").
     */
    function format_tanggal_waktu_id(
        mixed $tanggalWaktu = null,
        string $format = 'd F Y, H:i',
        bool $denganZona = true,
        string $fallback = '-'
    ): string {
        $carbon = parse_tanggal_id($tanggalWaktu);
        if (! $carbon) {
            return $fallback;
        }

        $formatted = $carbon->translatedFormat($format);

        return $denganZona ? $formatted.' '.zona_waktu_id() : $formatted;
    }
}
