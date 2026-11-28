<?php

namespace App\Actions\User;

use App\Models\Teacher;
use App\Models\User;
use App\Services\ProfilBerkasService;
use InvalidArgumentException;

/**
 * Hapus satu berkas dokumen guru (port Guru::deleteDokumen).
 *
 * CI4 menerima `src` dari GET/POST lalu `unlink(FCPATH . $src)` tanpa memeriksa apa pun:
 * satu permintaan bisa menghapus berkas aplikasi mana pun yang bisa dijangkau web server.
 * Di sini path harus tercatat lebih dulu pada dokumen milik guru tersebut.
 */
class HapusDokumenProfilAction
{
    public function __construct(private readonly ProfilBerkasService $berkas) {}

    public function execute(User $user, ?Teacher $teacher, string $path): User|Teacher
    {
        if ($teacher !== null && $teacher->user_id !== $user->id) {
            throw new InvalidArgumentException('Data guru ini bukan milik akun Anda.');
        }

        $dokumen = (array) ($teacher?->documents ?? $user->documents ?? []);
        $dipakai = false;

        foreach ($dokumen as $kelompok => $nilai) {
            $daftar = is_array($nilai) ? $nilai : [$nilai];

            if (in_array($path, $daftar, true)) {
                $dokumen[$kelompok] = array_values(array_filter($daftar, fn ($v) => $v !== $path));

                if ($dokumen[$kelompok] === []) {
                    unset($dokumen[$kelompok]);
                }

                $dipakai = true;
            }
        }

        if (! $dipakai) {
            throw new InvalidArgumentException('Berkas tersebut tidak tercatat pada dokumen Anda.');
        }

        $this->berkas->hapus($path, $user->id);
        $user->update(['documents' => $dokumen]);

        if ($teacher !== null) {
            $teacher->update(['documents' => $dokumen]);

            return $teacher->refresh();
        }

        return $user->refresh();
    }
}
