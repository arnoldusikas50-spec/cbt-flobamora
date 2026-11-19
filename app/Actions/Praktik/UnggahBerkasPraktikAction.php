<?php

namespace App\Actions\Praktik;

use App\Models\PraktikFile;
use App\Models\PraktikHasil;
use App\Services\PraktikBerkasService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Unggah berkas pengumpulan (port CbtPraktikSiswa::uploadFile).
 *
 * CI4 hanya memeriksa ukuran dan ekstensi dari kolom batasan_file lalu langsung memindahkan
 * berkas — tidak ada batas jumlah berkas maupun total ukuran per submisi, sehingga satu siswa
 * bisa menghabiskan disk. Kuota ditegakkan di sini; validasi jenis ada di PraktikBerkasService.
 */
class UnggahBerkasPraktikAction
{
    public function __construct(private readonly PraktikBerkasService $berkas) {}

    public function execute(
        PraktikHasil $hasil,
        UploadedFile $file,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): PraktikFile {
        if ($hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            throw new InvalidArgumentException('Berkas tidak dapat ditambahkan setelah jawaban disubmit.');
        }

        $praktik = $hasil->praktik()->firstOrFail();
        $sudah = PraktikFile::query()->where('hasil_id', $hasil->id);

        if ($sudah->count() >= (int) config('cbt.praktik.max_files_per_submission')) {
            throw new InvalidArgumentException(
                'Jumlah berkas maksimal '.(int) config('cbt.praktik.max_files_per_submission').' untuk satu pengumpulan.'
            );
        }

        $total = (int) $sudah->sum('ukuran_file') + (int) $file->getSize();

        if ($total > (int) config('cbt.praktik.max_total_size')) {
            throw new InvalidArgumentException(
                'Total ukuran berkas melebihi '.round((int) config('cbt.praktik.max_total_size') / 1048576, 1).' MB.'
            );
        }

        $tersimpan = $this->berkas->store($file, $praktik, $praktik->id, $hasil->id);

        return DB::transaction(function () use ($hasil, $praktik, $tersimpan, $ipAddress, $userAgent) {
            $catatan = PraktikFile::create($tersimpan + [
                'hasil_id' => $hasil->id,
                'praktik_id' => $praktik->id,
                'siswa_id' => $hasil->siswa_id,
            ]);

            $hasil->catatAktivitas('unggah_berkas', [
                'file_id' => $catatan->id,
                'nama_file' => $catatan->nama_file_asli,
                'ukuran_file' => $catatan->ukuran_file,
            ], $ipAddress, $userAgent);

            return $catatan;
        });
    }
}
