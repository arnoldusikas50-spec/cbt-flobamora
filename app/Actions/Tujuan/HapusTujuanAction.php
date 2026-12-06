<?php

namespace App\Actions\Tujuan;

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Hapus satu atau banyak Tujuan Pembelajaran — padanan CI4 `Tujuan::delete()`.
 *
 * CI4 menghapus lewat `whereIn(...)->where('id_guru', ...)` sehingga id milik guru lain
 * ikut terhitung "berhasil" pada pesan. Di sini tiap id diperiksa dan sisanya dilaporkan
 * apa adanya.
 *
 * @return array{deleted: int, used: int, not_owned: int, message: string}
 */
class HapusTujuanAction extends AksiTujuan
{
    /**
     * @param  array<int, mixed>  $ids
     * @return array{deleted: int, used: int, not_owned: int, message: string}
     */
    public function execute(Teacher $guru, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            throw new InvalidArgumentException('Gagal menghapus atau tidak ada data dipilih.');
        }

        $bolehHapus = [];
        $dipakai = 0;
        $bukanMilik = 0;

        foreach (TujuanPembelajaran::query()->tp()->whereIn('id', $ids)->get() as $tp) {
            if ((int) $tp->teacher_id !== $guru->id) {
                $bukanMilik++;

                continue;
            }

            if ($tp->isUsed()) {
                $dipakai++;

                continue;
            }

            $bolehHapus[] = $tp;
        }

        if ($bolehHapus === []) {
            if ($bukanMilik > 0 && $dipakai === 0) {
                throw new InvalidArgumentException('Tidak dapat menghapus TP milik guru lain.');
            }

            throw new InvalidArgumentException('Semua TP yang dipilih sedang digunakan dan tidak dapat dihapus');
        }

        // Satu per satu lewat model, bukan `whereIn(...)->delete()`: audit dipasang pada
        // model event `deleted`, dan operasi massal lewat query builder tidak memicunya —
        // akibatnya penghapusan TP tidak pernah tercatat di capaian_pembelajaran_audit.
        // Transaksi menjaga agar penggantian satu DELETE massal menjadi N delete tetap atomik.
        DB::transaction(function () use ($bolehHapus, $guru): void {
            foreach ($bolehHapus as $tp) {
                if ((int) $tp->teacher_id !== $guru->id) {
                    continue;
                }

                $tp->delete();
            }
        });

        $pesan = count($bolehHapus).' data berhasil dihapus';

        if ($dipakai > 0) {
            $pesan .= ", {$dipakai} data lainnya gagal dihapus karena sudah digunakan";
        }

        if ($bukanMilik > 0) {
            $pesan .= ", {$bukanMilik} data bukan milik Anda";
        }

        return [
            'deleted' => count($bolehHapus),
            'used' => $dipakai,
            'not_owned' => $bukanMilik,
            'message' => $pesan,
        ];
    }
}
