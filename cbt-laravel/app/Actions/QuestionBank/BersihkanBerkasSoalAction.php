<?php

namespace App\Actions\QuestionBank;

use App\Services\QuestionAssetService;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus berkas yatim di folder unggahan soal (gambar dan audio).
 *
 * CI4 mengabaikan pilihan klien sepenuhnya: yang dihapus adalah daftar yatim hasil
 * hitungan server, dipanggil lewat basename() (Cbtbanksoal::cleanup_images:3283). Port ini
 * sebelumnya menghapus apa pun yang ada di array `paths`, termasuk file yang masih dipakai
 * butir dan file di luar folder gambar soal pada disk yang sama. Aksi ini mengembalikan
 * kewenangan ke server: permintaan hanya boleh memilih dari daftar yatim hasil pindaian
 * ulang, bukan dari daftar yang dipercaya begitu saja.
 */
class BersihkanBerkasSoalAction
{
    public function __construct(protected QuestionAssetService $assets) {}

    /**
     * @param  array<int, mixed>  $paths  path persis seperti yang dikirim klien
     * @return array{terhapus: int, ditolak: list<string>, yatim_sebelum: int}
     */
    public function execute(array $paths): array
    {
        $pindaian = $this->assets->pindaian();
        $yatim = array_column($pindaian['berkas'], 'path');
        $disk = Storage::disk('public');

        $terhapus = 0;
        $ditolak = [];

        foreach ($paths as $path) {
            $layak = $this->pathLayak($path);

            // Diuji terhadap hasil pindaian yang baru saja dihitung, bukan terhadap
            // daftar yang dilihat klien: bisa saja berkasnya terpakai sejak halaman dibuka.
            if ($layak === null || ! in_array($layak, $yatim, true) || ! $disk->exists($layak)) {
                $ditolak[] = is_string($path) ? $path : gettype($path);

                continue;
            }

            $disk->delete($layak);
            $terhapus++;
        }

        return [
            'terhapus' => $terhapus,
            'ditolak' => $ditolak,
            'yatim_sebelum' => count($yatim),
        ];
    }

    /**
     * Path disk yang aman, atau null bila permintaan menyentuh apa pun di luar
     * satu berkas level pertama di folder unggahan soal yang dipindaikan.
     */
    private function pathLayak(mixed $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        // UI menampilkan URL lengkap dan klien bisa mengirim path dengan prefix storage/.
        $kandidat = preg_replace('#^(?:https?://[^/]+/)?(?:storage/)?#i', '', str_replace('\\', '/', trim($path))) ?? '';

        foreach (QuestionAssetService::DIREKTORI_PINDAI as $awalan) {
            $awalan .= '/';

            if (! str_starts_with($kandidat, $awalan)) {
                continue;
            }

            $nama = substr($kandidat, strlen($awalan));

            if ($nama === '' || $nama === '.' || $nama === '..' || str_contains($nama, '/')) {
                return null;
            }

            // Sama seperti pola rujukan di layanan: tanpa karakter di luar nama berkas normal.
            if (! preg_match('#^[A-Za-z0-9_\-.()%]+$#', $nama)) {
                return null;
            }

            return $awalan.$nama;
        }

        return null;
    }
}
