<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\KartusoalItem;
use App\Models\Question;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Pemasok daftar berkas gambar/suara soal yang yatim
 * (port CI4 Cbtbanksoal::cleanup_images + collectUsedBankSoalFiles).
 *
 * CI4 sempat menambal fitur ini: pemindaian lama hanya membaca cbt_soal, jadi gambar yang
 * masih dipakai kisi-kisi dan jawaban siswa ikut dianggap sampah. Port Laravel melakukan
 * kesalahan yang sama (hanya questions.content + options — dan options-nya pun tidak pernah
 * cocok karena json_encode meng-escape garis miring), lalu menghapus path apa pun yang
 * dikirim klien tanpa memeriksa apa pun.
 */
class QuestionAssetService
{
    /**
     * Tujuan uploadImage(); folder gambar butir soal.
     */
    public const DIREKTORI = 'cbt/questions';

    /**
     * Tujuan unggahan audio di saveSoalAjax(). CI4 juga menaruh rekaman di folder
     * terpisah, dan pindaian lama hanya membaca folder gambar sehingga sampah audio
     * tidak pernah muncul di daftar yatim sama sekali.
     */
    public const DIREKTORI_AUDIO = 'cbt/audio';

    /**
     * Folder unggahan butir yang dipindaikan — sekaligus satu-satunya yang boleh
     * dihapus oleh layar pembersihan.
     *
     * @var list<string>
     */
    public const DIREKTORI_PINDAI = [self::DIREKTORI, self::DIREKTORI_AUDIO];

    /**
     * Batas aman satu permintaan hapus (bukan batas jumlah file di disk).
     */
    public const MAKS_HAPUS = 500;

    /**
     * Karakter yang boleh muncul di nama berkas unggahan.
     */
    private const POLA_NAMA = '[A-Za-z0-9_\-.()%]+';

    /**
     * Jenis berkas yang tidak pernah boleh mendarat di disk publik, apa pun
     * kata nama file-nya.
     */
    private const BERBAHAYA = ['php', 'phar', 'phtml', 'pl', 'py', 'js', 'cgi', 'sh', 'htaccess', 'html', 'htm', 'svg', 'xhtml', 'shtml'];

    /**
     * Simpan gambar unggahan editor butir.
     *
     * Jenis ditetapkan dari ISI berkas, bukan dari nama atau MIME yang dikirim klien:
     * `getClientOriginalExtension()` bisa 'png' padahal isinya HTML, dan berkas begitu
     * tersaji apa adanya dari storage/ sehingga skripnya berjalan di sesi admin/panitia
     * yang membuka layar yang sama. SVG sengaja tidak diterima — lewat <img> memang
     * benign, tapi lewat navigasi langsung ia menjalankan skripnya.
     */
    public function simpanGambar(UploadedFile $berkas, string $awalan = 'img'): string
    {
        $this->pastikanUnggahanSah($berkas, (int) config('cbt.banksoal.image_max_size', 2097152), 'gambar');

        return $this->simpanGambarBytes((string) file_get_contents($berkas->getRealPath()), $awalan);
    }

    /**
     * Versi berkas hasil impor .docx: gambar sudah ada di dalam HTML sebagai data URI.
     */
    public function simpanGambarBytes(string $isi, string $awalan = 'img'): string
    {
        $info = @getimagesizefromstring($isi);
        $diizinkan = $this->ekstensiDiizinkan('image_extensions', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

        if ($info === false) {
            throw new InvalidArgumentException('Berkas harus gambar raster (JPG, PNG, GIF, atau WebP).');
        }

        $ekstensi = strtolower((string) image_type_to_extension($info[2], false));

        if (! in_array($ekstensi, $diizinkan, true)) {
            throw new InvalidArgumentException(
                'Jenis gambar tidak diterima. Yang diizinkan: '.implode(', ', $diizinkan).'.'
            );
        }

        return $this->tulis(self::DIREKTORI, $ekstensi, $this->kompresGambar($isi, $ekstensi), $awalan);
    }

    /**
     * Perkecil gambar hasil unggah: sisi terpanjang maks 1600px dan recompress
     * ulang (JPEG/WebP q80, PNG level 6). GIF dibiarkan apa adanya agar
     * animasinya tidak rusak. Tanpa GD, berkas asli dikembalikan.
     */
    private function kompresGambar(string $isi, string $ekstensi): string
    {
        if ($ekstensi === 'gif' || ! function_exists('imagecreatefromstring')) {
            return $isi;
        }

        $sumber = @imagecreatefromstring($isi);
        if ($sumber === false) {
            return $isi;
        }

        $lebar = imagesx($sumber);
        $tinggi = imagesy($sumber);
        $maks = 1600;

        if (max($lebar, $tinggi) > $maks) {
            $rasio = $maks / max($lebar, $tinggi);
            $baruLebar = max(1, (int) round($lebar * $rasio));
            $baruTinggi = max(1, (int) round($tinggi * $rasio));
            $tujuan = imagecreatetruecolor($baruLebar, $baruTinggi);

            if ($ekstensi === 'png') {
                imagealphablending($tujuan, false);
                imagesavealpha($tujuan, true);
            }

            imagecopyresampled($tujuan, $sumber, 0, 0, 0, 0, $baruLebar, $baruTinggi, $lebar, $tinggi);
            imagedestroy($sumber);
            $sumber = $tujuan;
        }

        ob_start();
        $ok = match ($ekstensi) {
            'jpg', 'jpeg' => imagejpeg($sumber, null, 80),
            'webp' => imagewebp($sumber, null, 80),
            'png' => imagepng($sumber, null, 6),
            default => false,
        };
        $hasil = (string) ob_get_clean();
        imagedestroy($sumber);

        return ($ok && $hasil !== '') ? $hasil : $isi;
    }

    /**
     * Simpan rekaman/audio butir soal dengan batas jenis dari konfigurasi.
     */
    public function simpanAudio(UploadedFile $berkas, string $awalan = 'audio'): string
    {
        $this->pastikanUnggahanSah($berkas, (int) config('cbt.banksoal.audio_max_size', 5242880), 'audio');

        $diizinkan = $this->ekstensiDiizinkan('audio_extensions', ['mp3', 'wav', 'ogg', 'm4a', 'aac']);
        $tebakan = strtolower((string) $berkas->guessExtension());

        if (in_array($tebakan, self::BERBAHAYA, true) || ! in_array($tebakan, $diizinkan, true)) {
            throw new InvalidArgumentException(
                'Format audio tidak didukung. Yang diterima: '.implode(', ', $diizinkan).'.'
            );
        }

        return $this->tulis(self::DIREKTORI_AUDIO, $tebakan, (string) file_get_contents($berkas->getRealPath()), $awalan);
    }

    private function pastikanUnggahanSah(UploadedFile $berkas, int $maks, string $namaBerkas): void
    {
        if (! $berkas->isValid()) {
            throw new InvalidArgumentException('Berkas gagal diunggah.');
        }

        if ((int) $berkas->getSize() > $maks) {
            throw new InvalidArgumentException(
                'Ukuran '.$namaBerkas.' maksimal '.round($maks / 1048576, 1).' MB.'
            );
        }
    }

    /**
     * @return list<string>
     */
    private function ekstensiDiizinkan(string $kunci, array $bawaan): array
    {
        $daftar = array_map(
            static fn (string $e): string => strtolower(ltrim(trim($e), '.')),
            (array) config('cbt.banksoal.'.$kunci, $bawaan)
        );

        return $daftar === [] ? $bawaan : array_values(array_unique($daftar));
    }

    private function tulis(string $direktori, string $ekstensi, string $isi, string $awalan): string
    {
        $nama = $direktori.'/'.$awalan.'_'.date('Ymd').'_'.bin2hex(random_bytes(12)).'.'.$ekstensi;

        Storage::disk('public')->put($nama, $isi);

        return $nama;
    }

    /**
     * Pola untuk satu permintaan pindai: prefix `storage/` (dan URL lengkap) opsional
     * karena kolom audio_file serta salinan data CI4 ada yang menyimpan path relatif.
     */
    private function polaRujukan(): string
    {
        $alternatif = implode('|', array_map(
            static fn (string $direktori): string => preg_quote($direktori, '#'),
            self::DIREKTORI_PINDAI
        ));

        return '#(?:storage/)?('.$alternatif.')/('.self::POLA_NAMA.')#';
    }

    /**
     * Path berkas yang masih dirujuk minimal satu baris di database.
     *
     * @return array<string, true> path relatif => true
     */
    public function berkasTerpakai(): array
    {
        $terpakai = [];

        $catat = function (mixed $nilai) use (&$terpakai): void {
            foreach ($this->rujukanPerDirektori($nilai) as $direktori => $daftarNama) {
                foreach ($daftarNama as $nama) {
                    $terpakai[$direktori.'/'.$nama] = true;
                }
            }
        };

        // Butir yang di-soft-delete masih bisa dipulihkan, dan gambarnya harus tetap ada
        // supaya pemulihannya tidak mengembalikan soal tanpa gambar.
        Question::withTrashed()
            ->select(['id', 'content', 'options', 'answer_key', 'audio_file'])
            ->chunkById(500, function ($baris) use ($catat): void {
                foreach ($baris as $soal) {
                    $catat($soal->content);
                    $catat($soal->options);
                    $catat($soal->answer_key);
                    $catat($soal->audio_file);
                }
            });

        // Kisi-kisi ditulis lebih dulu daripada butir bank (blueprint authoring), jadi
        // gambar yang hanya hidup di item kartu soal belum pernah muncul di questions.
        KartusoalItem::query()
            ->select(['id', 'butir_soal', 'opsi_json', 'jawaban_benar_json', 'pembahasan'])
            ->chunkById(500, function ($baris) use ($catat): void {
                foreach ($baris as $item) {
                    $catat($item->butir_soal);
                    $catat($item->opsi_json);
                    $catat($item->jawaban_benar_json);
                    $catat($item->pembahasan);
                }
            });

        // Sama seperti CI4 memscan cbt_jawaban: selama ujian berjalan gambarnya cuma
        // tercantum di jawaban tersimpan, dan menghapusnya di tengah sesi membuat
        // lembar jawaban peserta kehilangan gambar.
        ExamAnswer::query()
            ->select(['id', 'answer'])
            ->chunkById(500, function ($baris) use ($catat): void {
                foreach ($baris as $jawaban) {
                    $catat($jawaban->answer);
                }
            });

        return $terpakai;
    }

    /**
     * Berkas yatim di DIREKTORI_PINDAI beserta ukuran totalnya.
     *
     * Hanya berkas pada level pertama folder yang dipindaikan (sama seperti scandir CI4):
     * berkas di subfolder tidak pernah ditawarkan, jadi tidak bisa ikut terhapus oleh
     * permintaan yang menaruh namanya di daftar.
     *
     * @return array{berkas: list<array{path: string, url: string, size: int, last_modified: string}>, total_ukuran: int, jumlah_terpakai: int}
     */
    public function pindaian(): array
    {
        $terpakai = $this->berkasTerpakai();
        $disk = Storage::disk('public');

        $berkas = [];
        $totalUkuran = 0;

        foreach (self::DIREKTORI_PINDAI as $direktori) {
            foreach ($disk->files($direktori) as $path) {
                $nama = basename($path);

                // Berkas pelindung folder (index.php/.htaccess/dotfile) bukan sampah unggahan;
                // CI4 juga mengecualikannya dari daftar yatim.
                if (str_starts_with($nama, '.') || in_array(strtolower($nama), ['index.html', 'index.php'], true)) {
                    continue;
                }

                if (isset($terpakai[$path])) {
                    continue;
                }

                $ukuran = $disk->size($path);
                $berkas[] = [
                    'path' => $path,
                    'url' => asset('storage/'.$path),
                    'size' => $ukuran,
                    'last_modified' => date('Y-m-d H:i:s', $disk->lastModified($path)),
                ];
                $totalUkuran += $ukuran;
            }
        }

        return [
            'berkas' => $berkas,
            'total_ukuran' => $totalUkuran,
            'jumlah_terpakai' => count($terpakai),
        ];
    }

    /**
     * Nama berkas yang disebut dalam teks (string, HTML, maupun kolom JSON),
     * digabung untuk semua folder yang dipindaikan.
     *
     * @return list<string>
     */
    public function rujukanDalam(mixed $nilai): array
    {
        $nama = [];

        foreach ($this->rujukanPerDirektori($nilai) as $daftarNama) {
            $nama = array_merge($nama, $daftarNama);
        }

        return array_values(array_unique($nama));
    }

    /**
     * Rujukan per folder: path lengkap hanya terbentuk bila nama memang disebut di
     * folder itu, supaya berkas bernama sama di folder lain tidak ikut terlindungi.
     *
     * @return array<string, list<string>>
     */
    public function rujukanPerDirektori(mixed $nilai): array
    {
        $teks = is_array($nilai) || $nilai instanceof \JsonSerializable
            ? (string) json_encode($nilai, JSON_UNESCAPED_SLASHES)
            : (string) $nilai;

        // Data lama dan kolom JSON ber-cast array bisa tersimpan sebagai teks dengan
        // garis miring ter-escape (cbt\/questions\/a.png) dari json_encode sisi klien.
        $teks = str_replace('\\/', '/', $teks);

        if (! preg_match_all($this->polaRujukan(), $teks, $cocok, PREG_SET_ORDER)) {
            return [];
        }

        $hasil = [];

        foreach ($cocok as $set) {
            $hasil[$set[1]][] = $set[2];
        }

        return array_map(
            static fn (array $daftarNama): array => array_values(array_unique($daftarNama)),
            $hasil
        );
    }
}
