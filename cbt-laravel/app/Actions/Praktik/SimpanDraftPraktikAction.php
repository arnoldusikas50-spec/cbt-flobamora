<?php

namespace App\Actions\Praktik;

use App\Models\PraktikHasil;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Simpan sementara jawaban siswa (port CbtPraktikSiswa::saveDraft).
 *
 * CI4 menyalin apa pun yang ada di POST ke kolom hasil. Di sini hanya kolom milik siswa
 * yang boleh ditulis — nilai, rubrik, dan feedback guru tidak bisa disentuh dari jalur ini.
 */
class SimpanDraftPraktikAction
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(
        PraktikHasil $hasil,
        array $input,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): PraktikHasil {
        if ($hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            throw new InvalidArgumentException('Jawaban sudah disubmit dan tidak dapat diubah lagi.');
        }

        $data = array_intersect_key($input, array_flip(PraktikHasil::FIELD_SISWA));

        if ($data === []) {
            throw new InvalidArgumentException('Tidak ada jawaban yang dikirim.');
        }

        return DB::transaction(function () use ($hasil, $data, $ipAddress, $userAgent) {
            $hasil->update($data);
            $hasil->catatAktivitas('simpan_draft', ['fields' => array_keys($data)], $ipAddress, $userAgent);

            return $hasil->refresh();
        });
    }
}
