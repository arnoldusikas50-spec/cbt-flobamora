<?php

namespace App\Models\Concerns;

use App\Models\CapaianPembelajaranAudit;
use Illuminate\Database\Eloquent\Model;

/**
 * Jejak audit perubahan CP/TP.
 *
 * Dipakai bersama `CapaianPembelajaran` (baris master CP, tabel
 * `capaian_pembelajaran`) dan `TujuanPembelajaran` (baris TP guru, tabel
 * `tujuan_pembelajaran` sejak fase 4) — audit tetap satu tabel
 * `capaian_pembelajaran_audit` karena id dua tabel disjoint. Sengaja trait,
 * bukan inheritance: model anak yang mewarisi `booted()` akan mendaftarkan
 * hook kedua kalinya sehingga satu penyimpanan menulis dua baris audit.
 */
trait BerjejakAudit
{
    protected static function bootBerjejakAudit(): void
    {
        static::created(function (Model $tp) {
            static::catatAudit($tp, 'CREATE', ['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]);
        });

        static::updated(function (Model $tp) {
            $baru = collect($tp->getChanges())->except(['updated_at'])->all();

            if ($baru === []) {
                return;
            }

            $lama = collect(array_keys($baru))
                ->mapWithKeys(fn (string $kolom) => [$kolom => $tp->getOriginal($kolom)])
                ->all();

            static::catatAudit($tp, 'UPDATE', ['lama' => $lama, 'baru' => $baru]);
        });

        static::deleted(function (Model $tp) {
            static::catatAudit($tp, 'DELETE', ['kode' => $tp->kode, 'deskripsi' => $tp->deskripsi]);
        });
    }

    private static function catatAudit(Model $tp, string $aksi, array $perubahan): void
    {
        try {
            CapaianPembelajaranAudit::create([
                'capaian_pembelajaran_id' => $tp->getKey(),
                'user_id' => auth()->id(),
                'aksi' => $aksi,
                'perubahan' => $perubahan,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'waktu' => now(),
            ]);
        } catch (\Throwable) {
            // Audit tidak boleh menggagalkan penyimpanan.
        }
    }
}
