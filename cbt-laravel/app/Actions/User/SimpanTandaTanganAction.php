<?php

namespace App\Actions\User;

use App\Models\Teacher;
use App\Models\User;
use App\Services\ProfilBerkasService;
use InvalidArgumentException;

/**
 * Simpan atau hapus tanda tangan digital guru (port Guru::saveSignature + deleteTtd).
 *
 * CI4 menamai berkas dari NIP kiriman klien — `../` di NIP menulis di luar folder ttd.
 * Nama berkas di sini dibuat server dan isinya wajib benar-benar PNG.
 */
class SimpanTandaTanganAction
{
    public function __construct(private readonly ProfilBerkasService $berkas) {}

    public function execute(User $user, Teacher $teacher, ?string $dataUri): Teacher
    {
        if ($teacher->user_id !== $user->id) {
            throw new InvalidArgumentException('Data guru ini bukan milik akun Anda.');
        }

        $lama = $teacher->signature;

        if ($dataUri === null || trim($dataUri) === '') {
            if ($lama) {
                $this->berkas->hapus($lama, $user->id);
            }

            $teacher->update(['signature' => null]);

            return $teacher->refresh();
        }

        if (! str_starts_with(strtolower($dataUri), 'data:image/png')) {
            throw new InvalidArgumentException('Tanda tangan harus dikirim sebagai data URI PNG.');
        }

        $tersimpan = $this->berkas->simpanTandaTangan($dataUri, $user->id);
        $teacher->update(['signature' => $tersimpan['path']]);

        if ($lama && $lama !== $tersimpan['path']) {
            $this->berkas->hapus($lama, $user->id);
        }

        return $teacher->refresh();
    }
}
