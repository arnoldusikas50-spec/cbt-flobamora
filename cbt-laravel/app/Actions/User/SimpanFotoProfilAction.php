<?php

namespace App\Actions\User;

use App\Models\Teacher;
use App\Models\User;
use App\Services\ProfilBerkasService;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Simpan atau hapus foto profil guru (port Guru::uploadFoto + deleteFoto).
 *
 * CI4 menghapus berkas lama dengan pemeriksaan `strpos($path,'default')` saja; berkas
 * apa pun yang tercatat di kolom foto ikut ter.unlink. Di sini berkas yang dihapus
 * harus berada di bawah folder profil user yang sama.
 */
class SimpanFotoProfilAction
{
    public function __construct(private readonly ProfilBerkasService $berkas) {}

    public function execute(User $user, Teacher $teacher, ?UploadedFile $file): Teacher
    {
        if ($teacher->user_id !== $user->id) {
            throw new InvalidArgumentException('Data guru ini bukan milik akun Anda.');
        }

        $lama = $teacher->photo;

        if ($file === null) {
            if ($lama) {
                $this->berkas->hapus($lama, $user->id);
            }

            $teacher->update(['photo' => null]);

            return $teacher->refresh();
        }

        $tersimpan = $this->berkas->simpan($file, $user->id, ProfilBerkasService::JENIS_FOTO);
        $teacher->update(['photo' => $tersimpan['path']]);

        if ($lama && $lama !== $tersimpan['path']) {
            $this->berkas->hapus($lama, $user->id);
        }

        return $teacher->refresh();
    }
}
