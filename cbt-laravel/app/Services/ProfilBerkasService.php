<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Penyimpanan berkas portal mandiri: foto, tanda tangan, dan dokumen guru.
 *
 * CI4 merakit path dari `src` kiriman klien (`Guru::deleteDokumen` unlink apa pun yang
 * ada di FCPATH) dan menamai berkas tanda tangan dari NIP yang bisa diisi ulang. Di sini
 * segmen direktori selalu id user dan nama file dibuat server, sehingga penghapusan hanya
 * bisa mengenai berkas milik sendiri di bawah folder profil.
 */
class ProfilBerkasService
{
    public const JENIS_FOTO = 'foto';

    public const JENIS_TTD = 'ttd';

    public const JENIS_DOKUMEN = 'dokumen';

    /**
     * @return array<string, array{extensions: array<int, string>, max_size: int}>
     */
    private function batas(): array
    {
        return [
            self::JENIS_FOTO => [
                'extensions' => (array) config('cbt.profile.photo_extensions'),
                'max_size' => (int) config('cbt.profile.photo_max_size'),
            ],
            self::JENIS_TTD => [
                'extensions' => ['png'],
                'max_size' => (int) config('cbt.profile.signature_max_bytes'),
            ],
            self::JENIS_DOKUMEN => [
                'extensions' => (array) config('cbt.profile.document_extensions'),
                'max_size' => (int) config('cbt.profile.document_max_size'),
            ],
        ];
    }

    /**
     * @return array{path: string, nama_asli: string, ukuran: int, tipe: string}
     */
    public function simpan(UploadedFile $file, int $userId, string $jenis): array
    {
        $batas = $this->batas()[$jenis] ?? null;

        if (! $batas) {
            throw new InvalidArgumentException('Jenis berkas tidak dikenal.');
        }

        if (! $file->isValid()) {
            throw new InvalidArgumentException('Berkas gagal diunggah.');
        }

        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, $batas['extensions'], true)) {
            throw new InvalidArgumentException(
                'Ekstensi .'.$ekstensi.' tidak diizinkan. Yang diterima: '.implode(', ', $batas['extensions']).'.'
            );
        }

        // Nama file boleh .png, isinya tidak boleh skrip maupun berkas lain.
        $tebakan = strtolower((string) $file->guessExtension());

        if ($tebakan !== '' && ! in_array($tebakan, $batas['extensions'], true)) {
            throw new InvalidArgumentException('Isi berkas tidak sesuai dengan jenis yang dinyatakan.');
        }

        if ($file->getSize() === false || $file->getSize() > $batas['max_size']) {
            throw new InvalidArgumentException(
                'Ukuran berkas melebihi batas '.round($batas['max_size'] / 1024, 0).' KB.'
            );
        }

        $ukuran = (int) $file->getSize();
        $dir = $this->dir($userId, $jenis);

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $nama = Str::random(32).'.'.$ekstensi;
        $file->move($dir, $nama);

        return [
            'path' => $this->relative($userId, $jenis, $nama),
            'nama_asli' => $this->namaAsli($file->getClientOriginalName()),
            'ukuran' => $ukuran,
            'tipe' => (string) $file->getClientMimeType(),
        ];
    }

    /**
     * Tanda tangan datang sebagai data URI PNG dari kanvas tanda tangan, bukan UploadedFile.
     *
     * @return array{path: string, ukuran: int}
     */
    public function simpanTandaTangan(string $dataUri, int $userId): array
    {
        $base64 = Str::after($dataUri, ',');
        $maks = (int) config('cbt.profile.signature_max_bytes');

        if (strlen($base64) * 3 > $maks * 4) {
            throw new InvalidArgumentException('Gambar tanda tangan terlalu besar.');
        }

        $png = base64_decode($base64, true);

        if ($png === false || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            throw new InvalidArgumentException('Tanda tangan harus berupa gambar PNG yang valid.');
        }

        $dir = $this->dir($userId, self::JENIS_TTD);

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $nama = Str::random(32).'.png';
        File::put($this->absolute($userId, self::JENIS_TTD, $nama), $png);

        return ['path' => $this->relative($userId, self::JENIS_TTD, $nama), 'ukuran' => strlen($png)];
    }

    /**
     * Hanya berkas di bawah folder profil milik user ini yang boleh dihapus aplikasi.
     */
    public function hapus(?string $relativePath, int $userId): bool
    {
        $root = trim((string) config('cbt.profile.upload_dir'), '/');

        if (! $relativePath || ! Str::startsWith($relativePath, $root.'/'.$userId.'/')) {
            return false;
        }

        $absolute = public_path($relativePath);

        if (! is_file($absolute)) {
            return false;
        }

        File::delete($absolute);

        return true;
    }

    public function url(?string $relativePath): ?string
    {
        return $relativePath ? asset($relativePath) : null;
    }

    /**
     * Jumlah berkas dokumen per pengguna, untuk menegakkan kuota.
     */
    public function jumlahDokumen(?array $documents): int
    {
        $total = 0;

        foreach ($documents ?? [] as $daftar) {
            $total += is_array($daftar) ? count($daftar) : 1;
        }

        return $total;
    }

    private function dir(int $userId, string $jenis): string
    {
        return $this->absolute($userId, $jenis, '');
    }

    private function absolute(int $userId, string $jenis, string $nama): string
    {
        return public_path($this->relative($userId, $jenis, $nama));
    }

    private function relative(int $userId, string $jenis, string $nama): string
    {
        return trim((string) config('cbt.profile.upload_dir'), '/').'/'.$userId.'/'.$jenis.($nama === '' ? '' : '/'.$nama);
    }

    private function namaAsli(string $nama): string
    {
        $bersih = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', basename($nama));

        return Str::limit(trim((string) $bersih), 190, '');
    }
}
