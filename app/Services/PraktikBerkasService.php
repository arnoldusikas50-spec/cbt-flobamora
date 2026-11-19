<?php

namespace App\Services;

use App\Models\Praktik;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Penyimpanan berkas pengumpulan ujian praktik.
 *
 * CI4 merakit folder tujuan dari `praktik_id` mentah hasil POST (L:310/324) sehingga satu
 * unggahan bisa menulis ke direktori apa pun di bawah writable/, dan deleteFile memakai
 * kolom path itu untuk unlink tanpa pemeriksaan (L:358). Di sini seluruh segmen path
 * berasal dari integer primary key dan nama file dibuat server.
 */
class PraktikBerkasService
{
    /**
     * Batas dari kolom batasan_file hanya boleh mempersempit whitelist konfigurasi.
     *
     * @return array{extensions: array<int, string>, max_size: int}
     */
    public function batas(Praktik $praktik): array
    {
        $konfig = [
            'extensions' => (array) config('cbt.praktik.extensions', []),
            'max_size' => (int) config('cbt.praktik.max_file_size', 10485760),
        ];

        $dipakai = $this->decode($praktik->batasan_file);

        $extensions = array_values(array_filter(array_map(
            fn ($e) => strtolower(trim((string) $e)),
            (array) ($dipakai['extensions'] ?? [])
        )));

        return [
            'extensions' => $extensions === []
                ? $konfig['extensions']
                : array_values(array_intersect($extensions, $konfig['extensions'])),
            'max_size' => min(
                $konfig['max_size'],
                max(1, (int) ($dipakai['max_size'] ?? $konfig['max_size']))
            ),
        ];
    }

    /**
     * @return array{nama_file: string, nama_file_asli: string, tipe_file: string, ukuran_file: int, path_file: string}
     */
    public function store(UploadedFile $file, Praktik $praktik, int $praktikId, int $hasilId): array
    {
        if (! $file->isValid() || $file->getSize() === false) {
            throw new InvalidArgumentException('Berkas gagal diunggah.');
        }

        $batas = $this->batas($praktik);

        if ($batas['extensions'] === []) {
            throw new InvalidArgumentException('Jenis berkas yang diizinkan belum diatur pada praktik ini.');
        }

        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, $batas['extensions'], true)) {
            throw new InvalidArgumentException(
                'Ekstensi .'.$ekstensi.' tidak diizinkan. Yang diterima: '.implode(', ', $batas['extensions']).'.'
            );
        }

        // Isi file ikut diperiksa: nama boleh saja .pdf, isinya tidak boleh skrip.
        $tebakan = strtolower((string) $file->guessExtension());

        if (in_array($tebakan, ['php', 'phar', 'pl', 'py', 'js', 'cgi', 'sh', 'htaccess'], true)
            || ($tebakan !== '' && $tebakan !== $ekstensi && ! in_array($tebakan, $batas['extensions'], true))) {
            throw new InvalidArgumentException('Isi berkas tidak sesuai dengan jenis yang dinyatakan.');
        }

        if ($file->getSize() > $batas['max_size']) {
            throw new InvalidArgumentException(
                'Ukuran berkas melebihi batas '.round($batas['max_size'] / 1048576, 1).' MB.'
            );
        }

        $dir = $this->dir($praktikId, $hasilId);

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $nama = Str::random(32).'.'.$ekstensi;
        $file->move($dir, $nama);

        return [
            'nama_file' => $nama,
            'nama_file_asli' => $this->namaAsli($file->getClientOriginalName()),
            'tipe_file' => (string) $file->getClientMimeType(),
            'ukuran_file' => (int) $file->getSize(),
            'path_file' => config('cbt.praktik.upload_dir').'/'.$praktikId.'/'.$hasilId.'/'.$nama,
        ];
    }

    /**
     * Hanya berkas di bawah folder praktik yang boleh dihapus aplikasi.
     */
    public function delete(?string $relativePath): void
    {
        $root = config('cbt.praktik.upload_dir');

        if (! $relativePath || ! Str::startsWith($relativePath, $root.'/')) {
            return;
        }

        $absolute = public_path($relativePath);

        if (File::exists($absolute) && is_file($absolute)) {
            File::delete($absolute);
        }
    }

    public function url(?string $relativePath): ?string
    {
        return $relativePath ? asset($relativePath) : null;
    }

    private function dir(int $praktikId, int $hasilId): string
    {
        return public_path(config('cbt.praktik.upload_dir').'/'.$praktikId.'/'.$hasilId);
    }

    /**
     * Kolom batasan_file CI4 adalah VARCHAR(100) yang kadang berisi JSON, kadang daftar
     * ekstensi dipisah koma, dan kadang kosong.
     *
     * @return array<string, mixed>
     */
    private function decode(?string $mentah): array
    {
        $mentah = trim((string) $mentah);

        if ($mentah === '') {
            return [];
        }

        $terurai = json_decode($mentah, true);

        if (is_array($terurai)) {
            return $terurai;
        }

        return ['extensions' => array_values(array_filter(array_map(
            'trim',
            explode(',', ltrim($mentah, '.'))
        )))];
    }

    private function namaAsli(string $nama): string
    {
        $bersih = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', basename($nama));

        return Str::limit(trim((string) $bersih), 190, '');
    }
}
