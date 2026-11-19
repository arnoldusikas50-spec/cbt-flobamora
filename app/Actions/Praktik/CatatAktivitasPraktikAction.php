<?php

namespace App\Actions\Praktik;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\PraktikLog;
use App\Models\Student;
use App\Services\PraktikKetersediaanService;
use Carbon\Carbon;
use InvalidArgumentException;

/**
 * Jejak aktivitas pengerjaan dari browser siswa (port CbtPraktikSiswa::logActivity).
 *
 * CI4 menulis tipe apa pun yang dikirim POST ke tabel audit tanpa whitelist dan tanpa
 * mengecek apakah praktik itu mengawasi aktivitas tersebut. Di sini tipe dibatasi, hanya
 * aktivitas yang benar-benar diaktifkan guru yang diterima, dan satu peristiwa tidak bisa
 * dihitung berulang dalam hitungan detik.
 */
class CatatAktivitasPraktikAction
{
    /** Aktivitas yang hanya sah bila saklar pengawasnya menyala pada praktik. */
    private const DIAWASI = [
        'keluar_fullscreen' => 'wajib_fullscreen',
        'buka_tab_baru' => 'batas_tab_browser',
        'copy_paste' => 'batas_copy_paste',
        'screenshot_detected' => 'batas_screenshot',
        'webcam_tidak_aktif' => 'wajib_webcam',
    ];

    public function __construct(private readonly PraktikKetersediaanService $ketersediaan) {}

    /**
     * @param  array<string, mixed>  $detail
     */
    public function execute(
        Praktik $praktik,
        Student $student,
        string $tipe,
        array $detail = [],
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): ?PraktikLog {
        if (! PraktikLog::bolehDicatatSiswa($tipe)) {
            throw new InvalidArgumentException('Aktivitas tidak dikenali.');
        }

        if (isset(self::DIAWASI[$tipe])
            && (! $praktik->aktifkan_anti_cheat || ! $praktik->{self::DIAWASI[$tipe]})) {
            throw new InvalidArgumentException('Aktivitas tersebut tidak diawasi pada ujian ini.');
        }

        $hasil = $this->ketersediaan->hasil($praktik, $student);

        if (! $hasil || $hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            throw new InvalidArgumentException('Aktivitas hanya dicatat selama pengerjaan berlangsung.');
        }

        $dedupe = (int) config('cbt.security.violation_dedupe_seconds', 3);

        if ($dedupe > 0 && PraktikLog::query()
            ->where('hasil_id', $hasil->id)
            ->where('tipe_aktivitas', $tipe)
            ->where('created_at', '>=', Carbon::now()->subSeconds($dedupe))
            ->exists()) {
            return null;
        }

        return $hasil->catatAktivitas($tipe, $detail, $ipAddress, $userAgent);
    }
}
