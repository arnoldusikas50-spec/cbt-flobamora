<?php

namespace App\Actions\Tujuan;

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Aktif/nonaktifkan TP, satu per satu atau massal — padanan CI4 `toggleStatus()` dan
 * `bulkToggleStatus()`.
 *
 * Menonaktifkan TP yang sudah dipakai kartu soal/bank soal/buku nilai guru ditolak: butir
 * dan baris nilai yang sudah dirujuk tidak boleh kehilangan tujuannya.
 *
 * @return array{affected: int, used: int, message: string}
 */
class StatusTujuanAction extends AksiTujuan
{
    /**
     * @param  array<int, mixed>  $ids
     * @return array{affected: int, used: int, message: string}
     */
    public function execute(Teacher $guru, array $ids, bool $aktif): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            throw new InvalidArgumentException('Tidak ada data dipilih.');
        }

        $baris = TujuanPembelajaran::query()->tp()->whereIn('id', $ids)->get()->keyBy('id');

        $boleh = [];
        $dipakai = 0;
        $bukanMilik = 0;

        foreach ($ids as $id) {
            $tp = $baris[$id] ?? null;

            if ($tp === null || (int) $tp->teacher_id !== $guru->id) {
                $bukanMilik++;

                continue;
            }

            if (! $aktif && $tp->isUsed()) {
                $dipakai++;

                continue;
            }

            $boleh[] = $id;
        }

        if ($boleh === []) {
            if ($dipakai > 0) {
                throw new InvalidArgumentException('Semua TP yang dipilih sedang digunakan dan tidak dapat dinonaktifkan');
            }

            throw new InvalidArgumentException('Data tidak ditemukan atau bukan milik Anda.');
        }

        // Satu per satu lewat model, bukan `whereIn(...)->update()`: audit dipasang pada
        // model event `updated`, dan mass update lewat query builder tidak memicunya —
        // akibatnya aktif/nonaktif TP tidak pernah tercatat di capaian_pembelajaran_audit.
        DB::transaction(function () use ($boleh, $baris, $guru, $aktif): void {
            foreach ($boleh as $id) {
                $tp = $baris[$id] ?? null;

                if ($tp === null || (int) $tp->teacher_id !== $guru->id) {
                    continue;
                }

                $tp->update(['is_active' => $aktif]);
            }
        });

        $pesan = count($boleh).' TP '.($aktif ? 'diaktifkan' : 'dinonaktifkan');

        if ($dipakai > 0) {
            $pesan .= ", {$dipakai} TP lainnya gagal dinonaktifkan karena sudah digunakan";
        }

        if ($bukanMilik > 0) {
            $pesan .= ", {$bukanMilik} data bukan milik Anda";
        }

        return ['affected' => count($boleh), 'used' => $dipakai, 'message' => $pesan];
    }
}
