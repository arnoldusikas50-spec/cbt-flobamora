<?php

namespace App\Actions\User;

use App\Models\Teacher;
use App\Models\User;
use App\Services\ProfilBerkasService;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Tambah dokumen pribadi guru (KTP/KK/sertifikat) — port bagian unggah Guru::updateProfil.
 *
 * Kelompok berkas dibatasi daftar tetap dan jumlah total berkas dikontrol lewat config;
 * CI4 tidak memeriksa keduanya dan menyimpan path apa pun yang datang dari klien.
 */
class UnggahDokumenProfilAction
{
    public const KELOMPOK = ['ktp', 'kk', 'sertifikat'];

    public function __construct(private readonly ProfilBerkasService $berkas) {}

    public function execute(User $user, ?Teacher $teacher, string $kelompok, UploadedFile $file): User|Teacher
    {
        if ($teacher !== null && $teacher->user_id !== $user->id) {
            throw new InvalidArgumentException('Data guru ini bukan milik akun Anda.');
        }

        if (! in_array($kelompok, self::KELOMPOK, true)) {
            throw new InvalidArgumentException('Kelompok dokumen tidak dikenal.');
        }

        $dokumen = (array) ($teacher?->documents ?? $user->documents ?? []);

        if ($this->berkas->jumlahDokumen($dokumen) >= (int) config('cbt.profile.document_max_per_folder')) {
            throw new InvalidArgumentException(
                'Jumlah dokumen sudah mencapai batas '.(int) config('cbt.profile.document_max_per_folder').' berkas.'
            );
        }

        $tersimpan = $this->berkas->simpan($file, $user->id, ProfilBerkasService::JENIS_DOKUMEN);

        $dokumen[$kelompok] = array_values(array_unique([
            ...(array) ($dokumen[$kelompok] ?? []),
            $tersimpan['path'],
        ]));

        $user->update(['documents' => $dokumen]);

        if ($teacher !== null) {
            $teacher->update(['documents' => $dokumen]);

            return $teacher->refresh();
        }

        return $user->refresh();
    }
}
