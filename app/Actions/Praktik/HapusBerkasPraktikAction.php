<?php

namespace App\Actions\Praktik;

use App\Models\PraktikFile;
use App\Models\PraktikHasil;
use App\Services\PraktikBerkasService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Hapus berkas pengumpulan milik siswa (port CbtPraktikSiswa::deleteFile).
 *
 * CI4 menghapus baris lalu unlink path apa adanya dari kolom path_file — satu baris berisi
 * "../../index.php" cukup untuk merusak instalasi. Penghapusan fisik di sini dibatasi pada
 * folder unggahan praktik dan ditolak setelah submisi.
 */
class HapusBerkasPraktikAction
{
    public function __construct(private readonly PraktikBerkasService $berkas) {}

    public function execute(
        PraktikFile $file,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        $hasil = $file->hasil;

        if ($hasil && $hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            throw new InvalidArgumentException('Berkas tidak dapat dihapus setelah jawaban disubmit.');
        }

        DB::transaction(function () use ($file, $hasil, $ipAddress, $userAgent) {
            $path = $file->path_file;
            $nama = $file->nama_file_asli;

            $file->delete();
            $this->berkas->delete($path);

            if ($hasil) {
                $hasil->catatAktivitas('hapus_berkas', ['nama_file' => $nama], $ipAddress, $userAgent);
            }
        });
    }
}
