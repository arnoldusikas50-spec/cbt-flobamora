<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * Daftar tingkat kelas yang sah untuk TP, mengikuti jenjang sekolah
 * (AppSetting::jenjang). Dipakai controller dan Form Request agar aturannya
 * hanya punya satu sumber.
 */
class TingkatKelas
{
    public const TINGKAT = ['7', '8', '9', '10', '11', '12', '13'];

    public const TINGKAT_SMA = ['10', '11', '12'];

    public const TINGKAT_SMP = ['7', '8', '9'];

    /**
     * @return array<int, string>
     */
    public static function daftar(): array
    {
        $jenjang = strtoupper(trim((string) AppSetting::instance()->jenjang));

        if (in_array($jenjang, ['SMA', 'SMK', 'MA'], true)) {
            return self::TINGKAT_SMA;
        }

        if ($jenjang === 'SMP') {
            return self::TINGKAT_SMP;
        }

        return self::TINGKAT;
    }
}
