<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * MaintenanceService - manages the application-wide maintenance mode.
 *
 * Port dari CI4 App\Services\MaintenanceService. Status disimpan pada
 * satu baris `app_settings` dan di-cache singkat sehingga setiap request
 * tidak selalu menghit database.
 */
class MaintenanceService
{
    public const CACHE_TTL = 60;

    public const CACHE_KEY = 'maintenance_status';

    protected const DEFAULT_MESSAGE = 'Aplikasi sedang dalam pemeliharaan (maintenance). Mohon tunggu hingga maintenance selesai.';

    /**
     * Roles that keep full access while maintenance mode is active.
     */
    protected const ALLOWED_ROLES = ['admin', 'guru', 'panitia', 'pengawas'];

    /**
     * Read the raw maintenance settings (cached).
     *
     * @return array{aktif: int, pesan: string, sampai: string|null, expired: bool}
     */
    public function getStatus(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);

            if ($cached !== null) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // Cache memakai store database: saat database mati pembacaan cache
            // ikut gagal. Jangan biarkan itu menjatuhkan request — lanjut ke
            // pembacaan langsung di bawah, yang punya fallback fail-open.
            Log::warning('MaintenanceService: gagal membaca cache status maintenance - '.$e->getMessage());
        }

        try {
            $setting = AppSetting::instance();

            $statusAktif = (int) ($setting->maintenance_aktif ?? 0);
            $sampai = $setting->maintenance_sampai;

            $status = [
                'aktif' => $statusAktif,
                'pesan' => (string) ($setting->maintenance_pesan ?? ''),
                'sampai' => $sampai,
                'expired' => $this->isExpired([
                    'aktif' => $statusAktif,
                    'sampai' => $sampai,
                ]),
            ];
        } catch (\Throwable $e) {
            // Database tidak bisa dibaca: jangan kunci semua orang di luar.
            Log::error('MaintenanceService: gagal membaca status maintenance - '.$e->getMessage());

            return [
                'aktif' => 0,
                'pesan' => self::DEFAULT_MESSAGE,
                'sampai' => null,
                'expired' => true,
            ];
        }

        try {
            Cache::put(self::CACHE_KEY, $status, self::CACHE_TTL);
        } catch (\Throwable $e) {
            // Status tetap dikembalikan walau cache tidak bisa ditulis.
            Log::warning('MaintenanceService: gagal menyimpan cache status maintenance - '.$e->getMessage());
        }

        return $status;
    }

    /**
     * Is maintenance mode currently blocking the site?
     */
    public function isActive(): bool
    {
        $status = $this->getStatus();

        if ((int) $status['aktif'] !== 1) {
            return false;
        }

        return ! $this->isExpired($status);
    }

    /**
     * Maintenance message shown to blocked users.
     */
    public function getMessage(): string
    {
        $status = $this->getStatus();
        $message = trim((string) $status['pesan']);

        return $message !== '' ? $message : self::DEFAULT_MESSAGE;
    }

    /**
     * Scheduled end time as stored in the database (Y-m-d H:i:s), or null when
     * maintenance has no end time.
     */
    public function getEndTime(): ?string
    {
        $status = $this->getStatus();
        $sampai = trim((string) ($status['sampai'] ?? ''));

        if ($sampai === '' || str_starts_with($sampai, '0000-00-00')) {
            return null;
        }

        $time = strtotime($sampai);

        return $time === false ? null : date('Y-m-d H:i:s', $time);
    }

    /**
     * Scheduled end time formatted for display. Null when there is none.
     */
    public function getEndTimeDisplay(): ?string
    {
        $sampai = $this->getEndTime();

        return $sampai === null ? null : date('d/m/Y H:i', strtotime($sampai));
    }

    /**
     * Has the scheduled maintenance window already passed?
     */
    public function isExpired(?array $status = null): bool
    {
        $status = $status ?? $this->getStatus();
        $sampai = trim((string) ($status['sampai'] ?? ''));

        if ($sampai === '' || str_starts_with($sampai, '0000-00-00')) {
            return false;
        }

        $time = strtotime($sampai);

        return $time !== false && $time < time();
    }

    /**
     * May the given role bypass maintenance mode?
     */
    public function roleCanBypass(?string $role): bool
    {
        if ($role === null) {
            return false;
        }

        return in_array(strtolower((string) $role), self::ALLOWED_ROLES, true);
    }

    /**
     * Drop the cached status so the next request sees the latest value.
     */
    public function clearCache(): void
    {
        Cache::delete(self::CACHE_KEY);
    }
}
