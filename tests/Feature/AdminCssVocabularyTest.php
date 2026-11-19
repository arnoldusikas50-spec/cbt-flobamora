<?php

/*
|--------------------------------------------------------------------------
| Penjaga dua arah kosakata CSS backend admin
|--------------------------------------------------------------------------
| Kelas cacat yang dijaga di sini tidak melempar apa pun, dan tidak pernah
| terlihat di test yang menguji BERKAS. Yang rusak adalah hasil parse & cascade:
|
|  1. Nama ditulis di `class="..."` tapi tidak punya aturan di bundel mana pun
|     -> kelasnya mati, tampilannya diam-diam kehilangan efek. Terukur sebelum
|     ronde ini: rounded-3 74 pemakaian, font-monospace 34, alert-primary,
|     text-bg-light, border-start, dropdown-header, dst. — tidak pernah
|     didefinisikan.
|  2. Aturan punya definisi tapi tidak ada yang memakai namanya -> dead code.
|  3. Selektor sama ditulis dua kali di satu berkas & satu konteks @media, dan
|     SEMUA propertinya kalah -> aturan itu tidak berkontribusi ke render.
|  4. Komentar kehilangan pembuka `/*` (bekas penghapusan massal per baris):
|     browser menjatuhkan ATURAN BERIKUTNYA karena kepalanya terbaca sebagai
|     selektor tidak sah. Inilah yang mematikan .btn-check dan .pas-card sambil
|     penjaga teks lama (PageChromeConsistencyTest 'radio bergaya tombol') tetap
|     hijau — ia mencocokkan teks, bukan hasil parse.
|  5. var(--x) yang tidak pernah diberi nilai dan tidak punya fallback
|     -> deklarasi dijatuhkan parser, gaya bawaan browser yang muncul.
|  6. Aturan utilitas menulis warna TERANG mentah tanpa pendamping bertoken di
|     ynex-theme.css -> di html.dark badge/alert tetap putih di atas #252729.
|
| Semua daftar pengecualian di berkas ini eksplisit dan berpikiran alasan, dan
| dijaga dua arah: entri yang tidak lagi dipakai harus ikut dihapus, supaya
| daftarnya tidak berubah menjadi kuburan.
*/

/** Isi mentah (komentar utuh) satu stylesheet inti, dengan cache. */
function voc_css(string $berkas): string
{
    static $cache = [];
    if (! isset($cache[$berkas])) {
        $cache[$berkas] = (string) file_get_contents(base_path('public/assets/app/css/'.$berkas));
    }

    return $cache[$berkas];
}

/** Komentar blok diganti spasi. */
function voc_bersih(string $isi): string
{
    return preg_replace('#/\*.*?\*/#s', ' ', $isi) ?? '';
}

/** Komentar blok diganti dengan jumlah baris yang sama supaya nomor baris tidak bergeser. */
function voc_bersih_baris_utuh(string $isi): string
{
    return preg_replace_callback('#/\*.*?\*/#s', fn (array $m): string => str_repeat("\n", substr_count($m[0], "\n")), $isi) ?? '';
}

function voc_normal(string $s): string
{
    $s = preg_replace('#/\*.*?\*/#s', ' ', $s) ?? '';

    return trim(preg_replace('/\s+/', ' ', $s) ?? '');
}

/** Pecah kepala aturan pada koma yang tidak berada di dalam kurung (`:not(.a,.b)` utuh). */
function voc_pecah(string $head): array
{
    $bagian = [];
    $buf = '';
    $kurung = 0;
    for ($i = 0, $n = strlen($head); $i < $n; $i++) {
        $c = $head[$i];
        if ($c === '(') {
            $kurung++;
        } elseif ($c === ')') {
            $kurung--;
        }
        if ($c === ',' && $kurung === 0) {
            $bagian[] = trim($buf);
            $buf = '';

            continue;
        }
        $buf .= $c;
    }
    $bagian[] = trim($buf);

    return array_values(array_filter($bagian, fn (string $s): bool => $s !== ''));
}

/** `prop => ['nilai' => ..., 'penting' => bool]` dari isi satu aturan. */
function voc_deklarasi(string $isi): array
{
    $isi = voc_bersih($isi);
    $out = [];
    foreach (explode(';', $isi) as $d) {
        $d = trim($d);
        if ($d === '' || ! str_contains($d, ':')) {
            continue;
        }
        [$p, $v] = explode(':', $d, 2);
        $v = trim($v);
        $out[voc_normal($p)] = [
            'nilai' => trim(str_replace('!important', '', $v)),
            'penting' => str_contains($v, '!important'),
        ];
    }

    return $out;
}

/**
 * voc_struktur() — telusur byte yang sadar komentar; kembalikan temuan struktur.
 *
 * Tidak ada aturan yang diekstrak di sini: tujuannya justru menangkap keadaan
 * di mana aturan TIDAK bisa diekstrak oleh browser (penutup komentar liar,
 * komentar yang tidak pernah tertutup, kurung menganggur, kepala berisi prosa).
 */
function voc_struktur(string $css): array
{
    $len = strlen($css);
    $rusak = [];
    $buka = 0;
    $tutup = 0;
    $kedalaman = 0;
    $kepalaDari = 0;
    $i = 0;

    while ($i < $len) {
        $c = $css[$i];

        if ($c === '/' && (($css[$i + 1] ?? '') === '*')) {
            $buka++;
            $t = strpos($css, '*/', $i + 2);
            if ($t === false) {
                $rusak[] = 'pembuka komentar di byte '.$i.' tidak pernah ditutup';

                return ['rusak' => $rusak, 'kedalaman' => $kedalaman, 'buka' => $buka, 'tutup' => $tutup];
            }
            // Komentar langsung dikonsumsi di sini (tidak ada status yang perlu
            // ditinggalkan): menandai $dalamKomentar=true lalu melompat ke penutup
            // membuat iterasi berikutnya MENGGAPIT kurung di antara dua komentar.
            $tutup++;
            $i = $t + 2;

            continue;
        }

        if ($c === '*' && (($css[$i + 1] ?? '') === '/')) {
            $rusak[] = 'penutup komentar tanpa pembuka di byte '.$i;
            $i += 2;
            $tutup++;

            continue;
        }

        if ($c === '{') {
            $kepala = voc_normal(substr($css, $kepalaDari, $i - $kepalaDari));
            $baris = substr_count($css, "\n", 0, $i) + 1;
            if ($kepala === '') {
                $rusak[] = 'blok tanpa kepala di baris '.$baris;
            } elseif (! str_starts_with($kepala, '@') && str_contains($kepala, '<')) {
                $rusak[] = 'baris '.$baris.': kepala aturan mengandung `<` (prosa, bukan selektor) -> browser menjatuhkan blok ini';
            }
            $kedalaman++;
            $i++;

            continue;
        }

        if ($c === '}') {
            $kedalaman--;
            if ($kedalaman < 0) {
                $rusak[] = 'kurung tutup tanpa pasangan di baris '.(substr_count($css, "\n", 0, $i) + 1);
                $kedalaman = 0;
            }
            $kepalaDari = $i + 1;
            $i++;

            continue;
        }

        $i++;
    }

    return ['rusak' => $rusak, 'kedalaman' => $kedalaman, 'buka' => $buka, 'tutup' => $tutup];
}

/**
 * Semua aturan dalam satu potongan CSS, dengan konteks @media/@supports dan nomor
 * baris. Sengaja memakai telusur byte, bukan regex kepala-selektor: selektor
 * modern penuh kurung (`.space-y-2 :where(& > :not(:last-child))`, Tailwind v4)
 * tidak akan pernah cocok dengan pola yang mengecualikan `(`, dan penjaga yang
 * melewatkan aturan yang ADA akan menuntut pengecualian untuk sesuatu yang
 * sebenarnya terlayani.
 */
function voc_aturan_css(string $css, string $label): array
{
    $hasil = [];

    $jalan = function (int $dari, int $sampai, ?string $induk) use (&$jalan, $css, $label, &$hasil): void {
        $i = $dari;
        $kepalaDari = $dari;
        while ($i < $sampai) {
            $c = $css[$i];
            if ($c === '/' && (($css[$i + 1] ?? '') === '*')) {
                $t = strpos($css, '*/', $i + 2);
                if ($t === false) {
                    break;
                }
                $i = $t + 2;
                $kepalaDari = $i;

                continue;
            }
            if ($c !== '{') {
                $i++;

                continue;
            }

            $isiDari = $i + 1;
            $dalam = 1;
            $j = $isiDari;
            while ($j < $sampai && $dalam > 0) {
                $ch = $css[$j];
                if ($ch === '/' && (($css[$j + 1] ?? '') === '*')) {
                    $t = strpos($css, '*/', $j + 2);
                    $j = $t === false ? $sampai : $t + 2;

                    continue;
                }
                if ($ch === '{') {
                    $dalam++;
                } elseif ($ch === '}') {
                    $dalam--;
                    if ($dalam === 0) {
                        break;
                    }
                }
                $j++;
            }
            $end = min($j + 1, $sampai);
            $headN = voc_normal(substr($css, $kepalaDari, $i - $kepalaDari));
            $barisHead = substr_count($css, "\n", 0, $kepalaDari) + 1;

            if (str_starts_with($headN, '@media') || str_starts_with($headN, '@supports')
                || str_starts_with($headN, '@layer') || str_starts_with($headN, '@container')
                || str_starts_with($headN, '@scope') || str_starts_with($headN, '@utility')) {
                // @layer ikut direkursi: keluaran Tailwind v4 membungkus SEMUA
                // utilitas di dalam `@layer utilities{…}`, jadi tanpa ini seluruh
                // `.p-3`/`.px-4` tampak tidak terdefinisi. @keyframes sengaja TIDAK:
                // kepala di dalamnya (`from`, `0%`) bukan selektor.
                $jalan($isiDari, $end - 1, $headN);
            } elseif ($headN !== '' && ! str_starts_with($headN, '@')) {
                foreach (voc_pecah($headN) as $s) {
                    $hasil[] = [
                        'file' => $label,
                        'selektor' => $s,
                        'induk' => $induk ?? '-',
                        'baris' => $barisHead,
                        'isi' => substr($css, $isiDari, max(0, $j - $isiDari)),
                    ];
                }
            }
            $kepalaDari = $end;
            $i = $end;
        }
    };

    $jalan(0, strlen($css), null);

    return $hasil;
}

/** Semua aturan kedua berkas inti, dengan konteks @media/@supports dan nomor baris. */
function voc_aturan_inti(): array
{
    static $hasil = null;
    if ($hasil !== null) {
        return $hasil;
    }

    $hasil = [];
    foreach (['backend.css', 'ynex-theme.css'] as $berkas) {
        $hasil = array_merge($hasil, voc_aturan_css(voc_css($berkas), $berkas));
    }

    return $hasil;
}

/** Nama kelas yang disebut sebuah selektor (tanpa titik). */
function voc_token_kelas(string $selektor): array
{
    preg_match_all('/\.(-?[a-zA-Z_][\w-]*)/', $selektor, $m);

    return array_values(array_unique($m[1] ?? []));
}

/** Bundel yang benar-benar dimuat layout admin + siswa (asset() + @vite via manifest). */
function voc_bundel_layout(): string
{
    static $isi = null;
    if ($isi !== null) {
        return $isi;
    }

    $manifest = json_decode((string) @file_get_contents(base_path('public/build/manifest.json')), true) ?: [];
    $isi = '';

    foreach (['resources/views/layouts/cbt_admin.blade.php', 'resources/views/layouts/cbt_student.blade.php'] as $rel) {
        $layout = voc_bersih((string) file_get_contents(base_path($rel)));

        preg_match_all("/asset\(\s*'([^']+\.css)[^']*'\s*\)/", $layout, $m);
        foreach (array_unique($m[1]) as $uri) {
            $path = base_path('public/'.$uri);
            if (is_file($path)) {
                $isi .= "\n".voc_bersih((string) file_get_contents($path));
            }
        }

        preg_match_all("/@vite\(\[(.*?)\]\)/s", $layout, $mv);
        foreach ($mv[1] as $daftar) {
            preg_match_all("/'([^']+)'/", $daftar, $satu);
            foreach ($satu[1] as $entri) {
                $file = $manifest[$entri]['file'] ?? null;
                $path = $file ? base_path('public/build/'.$file) : null;
                if ($path && is_file($path)) {
                    $isi .= "\n".voc_bersih((string) file_get_contents($path));
                }
            }
        }
    }

    return $isi;
}

/** Isi semua Blade, komentar CSS/Blade dibuang, nomor baris dipertahankan. */
function voc_blade_kasar(): string
{
    static $isi = null;
    if ($isi !== null) {
        return $isi;
    }
    $isi = '';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
            $isi .= "\n".voc_bersih_baris_utuh((string) file_get_contents($f->getPathname()));
        }
    }

    return $isi;
}

/**
 * Semua nama kelas yang pernah ditulis di KEPALA aturan pada CSS yang bisa
 * melayani sebuah layar: bundel layout + stylesheet halaman lain + blok <style>
 * inline di Blade. Kepala saja, bukan seluruh teks — kalau tidak, properti
 * bernama sama (`--sidebar-width`) atau nilai (`grid-template-areas: "badge"`)
 * dihitung sebagai aturan yang ada.
 */
function voc_nama_terdefinisi(): array
{
    static $nama = null;
    if ($nama !== null) {
        return $nama;
    }

    $admin = base_path('resources/css/admin.css');
    preg_match_all('#<style\b[^>]*>(.*?)</style>#is', voc_blade_kasar(), $ms);

    $nama = [];
    foreach ([
        'bundel' => voc_bundel_layout(),
        'lain' => implode("\n", array_map(fn (string $f): string => voc_bersih((string) file_get_contents($f)),
            glob(base_path('public/assets/app/css/*.css')) ?: [])),
        'admin.css' => is_file($admin) ? voc_bersih((string) file_get_contents($admin)) : '',
        'inline' => implode("\n", array_map(fn (string $s): string => voc_bersih($s), $ms[1])),
    ] as $sumber) {
        foreach (voc_aturan_css($sumber, 'definisi') as $a) {
            foreach (voc_token_kelas($a['selektor']) as $t) {
                $nama[$t] = true;
            }
        }
    }

    return $nama;
}

/** Nama yang ditulis di atribut class Blade (class=, :class=, x-bind:class=) + jumlah pemakaiannya. */
function voc_kelas_dipakai(): array
{
    static $pakai = null;
    if ($pakai !== null) {
        return $pakai;
    }

    $pakai = [];
    $blade = voc_blade_kasar();
    preg_match_all('/\sclass\s*=\s*"([^"]*)"/i', $blade, $a);
    preg_match_all('/\s:class\s*=\s*"([^"]*)"/i', $blade, $b);
    preg_match_all('/\sx-bind:class\s*=\s*"([^"]*)"/i', $blade, $c);
    foreach (array_merge($a[1], $b[1], $c[1]) as $g) {
        $g = preg_replace('/\{\{.*?\}\}/s', ' ', $g) ?? '';
        $g = preg_replace('/\{.*?\}/s', ' ', $g) ?? '';
        foreach (preg_split('/\s+/', trim($g)) ?: [] as $t) {
            if ($t !== '' && preg_match('/^[a-zA-Z_][\w-]*$/', $t)) {
                $pakai[$t] = ($pakai[$t] ?? 0) + 1;
            }
        }
    }

    return $pakai;
}

/**
 * Korpus pemakai. Empat keranjang dipisah karena "disebut" tidak sama dengan
 * "hidup": berkas JS yang tidak pernah ditautkan view mana pun (parkir #118)
 * tidak boleh membebaskan aturan mati.
 *
 * - hidup : Blade + resources/js + app + routes + JS yang benar-benar ditautkan
 * - parkir: JS public/assets/app/js yang tidak pernah ditautkan
 * - vendor: aset plugins yang ditautkan layout admin (markup-nya dibangun runtime)
 * - stems : prefix yang dirakit runtime (`'bg-'.$tone`, `text-${x}`)
 */
function voc_korpus_pemakai(): array
{
    static $k = null;
    if ($k !== null) {
        return $k;
    }

    $hidup = voc_blade_kasar();
    foreach (['resources/js', 'app', 'routes'] as $rel) {
        $d = base_path($rel);
        if (! is_dir($d)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && preg_match('/\.(php|js)$/', $f->getFilename()) && $f->getSize() < 3_000_000) {
                $hidup .= ' '.voc_bersih((string) file_get_contents($f->getPathname()));
            }
        }
    }

    preg_match_all('#assets/app/js/[A-Za-z0-9._/-]+\.js#', voc_blade_kasar(), $m);
    $tautan = array_unique($m[0]);
    foreach ($tautan as $rel) {
        $p = base_path('public/'.$rel);
        if (is_file($p)) {
            $hidup .= ' '.voc_bersih((string) file_get_contents($p));
        }
    }

    $parkir = '';
    $dirJs = base_path('public/assets/app/js');
    if (is_dir($dirJs)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dirJs, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.js')) {
                continue;
            }
            $p = str_replace('\\', '/', $f->getPathname());
            $rel = substr($p, strlen(str_replace('\\', '/', base_path('public/'))));
            if (! in_array($rel, $tautan, true)) {
                $parkir .= ' '.voc_bersih((string) file_get_contents($p));
            }
        }
    }

    $vendor = '';
    $layout = voc_bersih((string) file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php')));
    preg_match_all("#asset\(\s*'(assets/plugins/[^']+)'#", $layout, $mv);
    foreach (array_unique($mv[1]) as $rel) {
        $p = base_path('public/'.$rel);
        if (is_file($p) && filesize($p) < 4_000_000) {
            $vendor .= ' '.voc_bersih((string) file_get_contents($p));
        }
    }

    $stems = [];
    preg_match_all('/[\'"`]([a-z][a-z0-9]*(?:-[a-z0-9]+)*)-[\'"`]\s*\+/', $hidup, $s1);
    preg_match_all('/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)-\\$\{/', $hidup, $s2);
    foreach (array_merge($s1[1], $s2[1]) as $s) {
        $stems[$s] = true;
    }

    $k = ['hidup' => $hidup, 'parkir' => $parkir, 'vendor' => $vendor, 'stems' => array_keys($stems)];

    return $k;
}

function voc_ada(string $korpus, string $token): bool
{
    return preg_match('/(?<![\w-])'.preg_quote($token, '/').'(?![\w-])/', $korpus) === 1;
}

/**
 * Pengecualian ARAH SATU: nama yang ditulis halaman, tidak punya aturan di mana
 * pun, dan tidak punya jejak di luar atribut class. Tiap entri membawa bukti di
 * berkas mana kelas itu tertulis, supaya alasannya bisa diperiksa.
 */
function voc_diizinkan(): array
{
    return [
        // Sisa kerangka lama (CI4/AdminLTE) yang tidak pernah dibawa ke Laravel.
        'card-default' => 'cbt/admin/status/index + cbt/kartusoal/index + guru/tujuan/index: kartu sudah distili .card + .cbt-card-flat/.my-shadow',
        'hold-transition' => 'auth/login.blade.php: transisi halaman AdminLTE, tidak ada padanannya di kerangka ini',
        'login-form' => 'auth/login.blade.php: forma distili lewat id #login + utilitas',
        'modal-xs' => 'cbt/admin/status/index: SENGAJA tidak diberi max-width — isinya tabel lebar, memotongnya menyembunyikan kolom',

        // Butuh satu perbaikan di Blade / konversi kelas, bukan aturan CSS baru.
        'bi-Journals' => 'cbt/admin/laporan/harian.blade.php: bootstrap-icons memakai .bi-journals huruf kecil; salah kapitalisasi satu karakter',
        'border-primary-200' => 'cbt/admin/bank_soal.blade.php: nama gaya Tailwind; saudaranya bg-primary-50 & text-primary-700 juga tidak ada di bundel -> konversi Blade, bukan CSS',

        // Kelas label: rupa elemen sudah dibawa style= sebaris atau kelas lain pada elemen yang sama.
        'avatar-preview' => 'cbt/admin/master/guru_edit: style= menyetel width/height/object-fit/border',
        'avatar-upload-wrapper' => 'cbt/admin/master/guru_edit: style= width + .position-relative + .mb-3',
        'signature-container' => 'cbt/admin/master/guru_edit: .p-2 .border .rounded-3 .bg-light .text-center sudah lengkap',
        'modal-backdrop-cbt' => 'cbt/admin/users/guru: seluruh backdrop ditulis di style= sebaris',
        'matching-pair-list' => 'cbt/banksoal/_table_soal: tata letaknya .grid .grid-cols-1 .lg\:grid-cols-2 .gap-2',
        'deadline-header' => 'cbt/admin/bank_soal: kelas nada dinamis ($levelKepala, $kelasNada) + utilitas flex yang bekerja',

        // Label pada sel/baris tabel; yang mengatur adalah kelas saudara atau id barisnya.
        'col-mapel' => 'cbt/admin/status/index: lebarnya dari .th-group-jadwal + utilitas align/text',
        'jam-ke' => 'cbt/admin/exam/alokasi_waktu: gaya sel datang dari $selGrid (kelas dinamis) pada elemen yang sama',
        'ekstra-card' => 'cbt/admin/master/guru_editmapel: disembunyikan .d-none, diakses lewat id card-ekstra-*',
        'mapel-card' => 'cbt/admin/master/guru_editmapel: disembunyikan .d-none, diakses lewat id card-mapel-*',

        // Ronde 7: label murni — rupa/tingkah lakunya sudah dibawa selektor lain on
        // the same element, jadi menambah aturan justru menciptakan gaya kedua.
        'accordion-collapse' => 'cbt/praktik/templates/detail_modal.blade.php:43 terbuka-tutupnya dari x-show $store.collapse + x-cloak, bukan dari kelas Bootstrap',
        'page-header-main' => 'layouts/cbt_admin.blade.php:303 pembungkus judul; yang menggambar adalah selektor turunan .cbt-page-header h3/.page-subtitle/.page-meta (backend.css:680-712)',
        'is-group' => 'partials/sidebar.blade.php:89 penanda grup; marker <summary> sudah dimatikan selektor elemen summary.sidebar-nav-link + ::-webkit-details-marker (backend.css:459-460), tanpa jejak skrip',
        'bp-opsi' => 'cbt/kartusoal/detail.blade.php:553 input sudah lengkap oleh .form-control .form-control-sm pada elemen yang sama',
        'kisi-kisi-section' => 'cbt/kartusoal/print_pdf.blade.php:257 pembungkus bagian cetak; seluruh tata letak datang dari selector anak di blok <style> berkas yang sama (.header-table, .bordered-table, .page-break)',
        'kartu-soal-section' => 'cbt/kartusoal/print_pdf.blade.php:401 sama seperti .kisi-kisi-section: anaknya yang bergaya (.kartu-container, .kartu-header, .kartu-body)',
    ];
}

/**
 * Pengecualian ARAH DUA (parkir #118): aturannya ada, satu-satunya pemakai
 * namanya ada di berkas JS yang tidak pernah ditautkan. Putusan buang/ hidupkan
 * berkas itu sengaja ditahan, jadi daftarnya harus tertulis, bukan disimpulkan.
 */
function voc_parkir_ditahan(): array
{
    return [
        // Nama pemakainya hanya ada di berkas JS yang tidak pernah ditautkan view
        // mana pun (keranjang #118, 99 berkas; yang tertaut tinggal 8). Aturannya
        // ikut ditahan sampai putusan #118: menghapusnya sekarang berarti menghapus
        // rupa yang akan kembali kalau salah satu berkas itu dihidupkan lagi.
        'backend.css|@media (min-width: 576px)|.col-sm-3' => '5 berkas: cbt/soal/crud.js, master/kelas/data.js, master/siswa/data.js, soal/data.js …',
        'backend.css|@media (min-width: 576px)|.col-sm-5' => '12 berkas crud/data JS (cbt/jenis, cbt/ruang, cbt/sesi, cbt/soal …)',
        'backend.css|@media (min-width: 576px)|.col-sm-7' => '12 berkas crud/data JS yang sama',
        'backend.css|@media (min-width: 768px)|.d-md-block' => 'cbt/kartusoal/detail-manager.js',
        'backend.css|-|.bg-primary-subtle' => 'cbt/kartusoal/detail-manager.js, detail-preview.js',
        'backend.css|-|.bg-secondary-subtle' => 'cbt/banksoal/soal.js, cbt/kartusoal/detail-manager.js',
        'backend.css|-|.bg-danger-subtle' => 'cbt/kartusoal/detail-manager.js, detail-preview.js',
        'backend.css|-|.bg-info-subtle' => 'cbt/kartusoal/detail-manager.js',
        'ynex-theme.css|-|.bg-primary-subtle' => 'pendamping gelap dari .bg-primary-subtle backend.css di atas',
        'ynex-theme.css|-|.bg-danger-subtle' => 'pendamping gelap dari .bg-danger-subtle backend.css di atas',
        'ynex-theme.css|-|.bg-info-subtle' => 'pendamping gelap dari .bg-info-subtle backend.css di atas',

        // Ronde 7: delapan aturan lain yang pemakainya juga murni JS parkir.
        'backend.css|-|.col-5' => 'linker-list.js',
        'backend.css|-|.col-7' => 'linker-list.js',
        'backend.css|@media (min-width: 576px)|.col-sm-8' => 'cbt-ujian.js',
        'backend.css|@media (min-width: 576px)|.col-sm-12' => '13 berkas: cbt/jenis/crud.js, cbt/ruang/crud.js, cbt/sesi/crud.js …',
        'backend.css|-|.float-right' => 'cbt/banksoal/soal.js, linker-list.js, master/jurusan/crud.js',
        'backend.css|-|.border-secondary:not(.cbt-card):not(.card)' => 'cbt-ujian.js',
        'backend.css|-|.border-opacity-10' => 'dashboard.js',
        'backend.css|-|.btn-lg' => 'cbt-ujian.js',
    ];
}

/**
 * Aturan kosakata baru yang menulis warna TERANG mentah di backend.css, dan
 * pendampingnya yang wajib ada di ynex-theme.css (tanpa itu html.dark tidak
 * punya apa pun untuk ditukar). Yang tidak menulis warna tidak didaftarkan.
 */
function voc_bagian21_berwarna(): array
{
    return [
        '.border-start',
        '.border-end',
        '.border-primary-subtle',
        '.border-secondary-subtle',
        '.border-warning-subtle',
        '.text-warning-emphasis',
        '.text-bg-light',
        '.alert-primary',
        '.alert-light',
        '.dropdown-header',
    ];
}

/** Warna yang sengaja TIDAK ditukar di gelap, dengan alasan. */
function voc_bagian21_tanpa_pendamping(): array
{
    return [
        '.text-bg-secondary' => 'chip/ikon NETRAL (fallback status laporan, tombol aksi); secondary Ynex adalah cyan 35 183 229 — menukarnya mengubah makna, bukan hanya rupa (catatan sekisi 24 ynex-theme.css)',
    ];
}

// ── 1. Struktur kedua stylesheet inti ────────────────────────────────────────
test('kurung dan komentar stylesheet inti utuh dan tidak ada kepala aturan yang berisi prosa', function () {
    $temuan = [];
    foreach (['backend.css', 'ynex-theme.css'] as $berkas) {
        $s = voc_struktur(voc_css($berkas));
        if ($s['kedalaman'] !== 0) {
            $temuan[] = $berkas.': kedalaman kurung akhir '.$s['kedalaman'];
        }
        if ($s['buka'] !== $s['tutup']) {
            $temuan[] = $berkas.': '.$s['buka'].' pembuka komentar vs '.$s['tutup'].' penutup — ada yang tidak berpasangan';
        }
        foreach ($s['rusak'] as $r) {
            $temuan[] = $berkas.': '.$r;
        }
    }

    expect($temuan)->toBe([], "Struktur CSS rusak: browser menjatuhkan aturan di bawahnya.\n".implode("\n", $temuan));

    // Regresi nyata yang dijaga di atas: dua judul komentar tanpa `/*` (bekas
    // penghapusan massal per baris) mematikan aturan tepat di bawahnya.
    $selektor = array_column(voc_aturan_inti(), 'selektor');
    expect($selektor)->toContain('.btn-check')
        ->and($selektor)->toContain('.pas-card');

    // Dan penjaga ini sendiri pernah salah tuduh: pengekstrak nama berupa regex
    // "kepala aturan" mengecualikan kurung dan tidak pernah masuk ke `@layer
    // utilities{…}` keluaran Tailwind v4, jadi 36 pemakaian space-y-* dituduh yatim
    // sementara selectors-nya ada di bundel. Dua nama di bawah mengunci bahwa yang
    // dibaca adalah HASIL PARSE, bukan teks berkas.
    $terdefinisi = voc_nama_terdefinisi();
    expect($terdefinisi)->toHaveKey('space-y-2', 'Utilitas Tailwind di dalam @layer utilities tidak lagi terbaca — penjaga akan menuduh puluhan kelas yatim.')
        ->and($terdefinisi)->toHaveKey('sidebar-top', 'Selektor bersarang kurung (…:not(…):not(…) .sidebar-top…) tidak lagi terbaca.');
});

// ── 2. ARAH SATU: nama yang ditulis halaman harus terlayani ──────────────────
test('tiap nama kelas yang ditulis blade punya aturan, jejak skrip, atau alasan yang tertulis', function () {
    $punyaAturan = voc_nama_terdefinisi();
    $korpus = voc_korpus_pemakai();
    // Jejak di LUAR atribut class = hook skrip, bukan kosakata gaya yang bocor.
    $luarClass = preg_replace('/\s(?:x-bind:)?class\s*=\s*"[^"]*"/i', ' ', $korpus['hidup']);
    $diizinkan = voc_diizinkan();

    $yatim = [];
    foreach (voc_kelas_dipakai() as $nama => $jumlah) {
        if (isset($punyaAturan[$nama])) {
            continue;
        }
        // Pecahan berakhiran `-` bukan nama kelas, melainkan prefix yang dirakit
        // Blade: `class="bi bi-{{ $ikon }}"`, `class="alert alert-{{ $level }}"`.
        // Yang bisa diuji hanyalah premisnya — ada saudara terdefinisi untuk
        // prefix itu. Tanpa hal ini, penjaga menuntut aturan untuk "bi-".
        if (str_ends_with($nama, '-')) {
            foreach (array_keys($punyaAturan) as $def) {
                if (str_starts_with($def, $nama)) {
                    continue 2;
                }
            }
        }
        if (voc_ada((string) $luarClass, $nama)) {
            continue;
        }
        if (! isset($diizinkan[$nama])) {
            $yatim[] = $nama.' x'.$jumlah;
        }
    }

    expect($yatim)->toBe([], "Kelas tanpa aturan CSS, tanpa pemakai skrip, dan tanpa alasan:\n  ".implode("\n  ", $yatim));
});

// ── 3. Pengecualian arah satu tidak boleh jadi kuburan ───────────────────────
test('daftar pengecualian arah satu masih dipakai halaman dan punya alasan', function () {
    $pakai = voc_kelas_dipakai();
    $basi = [];
    foreach (voc_diizinkan() as $nama => $alasan) {
        if (! isset($pakai[$nama])) {
            $basi[] = $nama;
        }
        expect(trim($alasan))->not->toBe('', 'Pengecualian '.$nama.' wajib membawa alasan.');
    }

    expect($basi)->toBe([], 'Nama ini tidak lagi ditulis halaman mana pun — hapus dari voc_diizinkan(): '.implode(', ', $basi));
});

// ── 4. ARAH DUA: tiap aturan harus punya pemakai ─────────────────────────────
test('tiap aturan stylesheet inti punya pemakai atau tercatat di keranjang yang dipegang', function () {
    $k = voc_korpus_pemakai();
    $daftarParkir = voc_parkir_ditahan();
    $papan = ['hidup' => 0, 'parkir' => 1, 'dinamis' => 2, 'vendor' => 3, 'mati' => 4];

    $yatim = [];
    $terparkir = [];
    foreach (voc_aturan_inti() as $a) {
        $terburuk = 'hidup';
        foreach (voc_token_kelas($a['selektor']) as $t) {
            if (voc_ada($k['hidup'], $t)) {
                continue;
            }
            $s = 'mati';
            foreach ($k['stems'] as $stem) {
                if (str_starts_with($t, $stem.'-')) {
                    $s = 'dinamis';
                    break;
                }
            }
            if ($s === 'mati' && voc_ada($k['parkir'], $t)) {
                $s = 'parkir';
            }
            if ($s === 'mati' && voc_ada($k['vendor'], $t)) {
                $s = 'vendor';
            }
            if ($papan[$s] > $papan[$terburuk]) {
                $terburuk = $s;
            }
        }

        if (in_array($terburuk, ['hidup', 'dinamis', 'vendor'], true)) {
            continue;
        }

        $kunci = $a['file'].'|'.$a['induk'].'|'.$a['selektor'];
        if ($terburuk === 'mati') {
            $yatim[] = 'TRUE-ORPHAN '.$kunci.' (baris '.$a['baris'].')';

            continue;
        }
        $terparkir[] = $kunci;
        if (! isset($daftarParkir[$kunci])) {
            $yatim[] = 'PARKIR-BARU '.$kunci.' (baris '.$a['baris'].')';
        }
    }

    expect($yatim)->toBe([], "Aturan tanpa pemakai yang bisa dibuktikan:\n  ".implode("\n  ", $yatim));

    // Keranjang parkir juga diuji dua arah: kalau nama JS-nya sampai pindah ke
    // berkas yang ditautkan, aturannya hidup lagi dan daftarnya harus ikut surut.
    $basi = array_values(array_diff(array_keys($daftarParkir), $terparkir));
    expect($basi)->toBe([], 'Entri parkir #118 ini tidak yatim lagi — hapus dari voc_parkir_ditahan(): '.implode(', ', $basi));

    // Dan tiap entri harus tetap bisa ditelusuri ke berkas JS-nya, supaya keranjang
    // ini tidak berubah jadi kuburan tanpa alasan seperti daftar pengecualian arah satu.
    foreach ($daftarParkir as $kunci => $alasan) {
        expect(trim($alasan))->not->toBe('', 'Entri parkir '.$kunci.' wajib menyebut berkas JS pemakainya.');
    }
});

// ── 5. Cascade: duplikat yang kalah total ────────────────────────────────────
test('tidak ada aturan yang seluruh propertinya kalah oleh duplikatnya sendiri', function () {
    $semua = voc_aturan_inti();
    $grup = [];
    foreach ($semua as $i => $a) {
        $grup[$a['file'].'|'.$a['selektor'].'|'.$a['induk']][] = $i;
    }

    $mati = [];
    foreach ($grup as $kunci => $ang) {
        if (count($ang) < 2) {
            continue;
        }
        $dek = [];
        foreach ($ang as $i) {
            $dek[$i] = voc_deklarasi($semua[$i]['isi']);
        }
        foreach ($ang as $i) {
            $kalah = 0;
            foreach ($dek[$i] as $p => $d) {
                foreach ($ang as $j) {
                    if ($j === $i || ! isset($dek[$j][$p])) {
                        continue;
                    }
                    // !important mengalahkan; kalau sama-sama penting, yang belakang menang.
                    $o = $dek[$j][$p];
                    if ($o['penting'] > $d['penting'] || ($o['penting'] === $d['penting'] && $j > $i)) {
                        $kalah++;
                        break;
                    }
                }
            }
            if ($kalah > 0 && $kalah === count($dek[$i])) {
                $mati[] = $semua[$i]['file'].':'.$semua[$i]['baris'].' '.$kunci;
            }
        }
    }

    expect($mati)->toBe([], "Duplikat mati total — hapus, render tidak berubah:\n  ".implode("\n  ", $mati));
});

// ── 6. Properti kustom ───────────────────────────────────────────────────────
test('tiap var() yang dibaca stylesheet inti diberi nilai di bundel atau punya fallback', function () {
    $definisi = [];
    $berkas = [
        'public/assets/app/css/backend.css',
        'public/assets/app/css/ynex-theme.css',
        'resources/css/admin.css',
    ];
    foreach (glob(base_path('public/assets/app/css/*.css')) ?: [] as $f) {
        $berkas[] = 'public/assets/app/css/'.basename($f);
    }
    foreach ($berkas as $rel) {
        $f = base_path($rel);
        if (! is_file($f)) {
            continue;
        }
        preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:/', voc_bersih((string) file_get_contents($f)), $d);
        foreach ($d[1] as $v) {
            $definisi[$v] = true;
        }
    }
    $manifest = json_decode((string) @file_get_contents(base_path('public/build/manifest.json')), true) ?: [];
    foreach ($manifest as $entri) {
        $file = $entri['file'] ?? '';
        $p = str_ends_with($file, '.css') ? base_path('public/build/'.$file) : null;
        if (! $p || ! is_file($p)) {
            continue;
        }
        preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:/', voc_bersih((string) file_get_contents($p)), $d);
        foreach ($d[1] as $v) {
            $definisi[$v] = true;
        }
    }

    $kurang = [];
    foreach (['backend.css', 'ynex-theme.css'] as $berkasName) {
        $isi = voc_bersih(voc_css($berkasName));
        preg_match_all('/var\(\s*(--[a-zA-Z0-9_-]+)(\s*,)?/', $isi, $m, PREG_SET_ORDER);
        foreach ($m as $set) {
            if (isset($definisi[$set[1]]) || ($set[2] ?? '') !== '') {
                continue;
            }
            $kurang[] = $berkasName.': '.$set[1];
        }
    }

    expect($kurang)->toBe([], "var() dibaca tapi tidak pernah diberi nilai dan tidak punya fallback:\n  ".implode("\n  ", array_unique($kurang)));
});

// ── 7. Pendamping gelap untuk warna kosakata baru ────────────────────────────
test('aturan kosakata baru yang menulis warna punya pendamping di ynex-theme.css', function () {
    $ynex = [];
    $backend = [];
    foreach (voc_aturan_inti() as $a) {
        if ($a['file'] === 'ynex-theme.css') {
            $ynex[] = $a['selektor'];
        } else {
            $backend[] = $a['selektor'];
        }
    }

    $bocor = [];
    foreach (voc_bagian21_berwarna() as $selektor) {
        if (! in_array($selektor, $backend, true)) {
            $bocor[] = $selektor.' (hilang dari backend.css)';

            continue;
        }
        if (! in_array($selektor, $ynex, true)) {
            $bocor[] = $selektor.' (tanpa pendamping gelap di ynex-theme.css)';
        }
    }
    expect($bocor)->toBe([], "Tulis ulang selektor ini di ynex-theme.css memakai token, atau pindahkan warnanya keluar dari daftar:\n  ".implode("\n  ", $bocor));

    foreach (voc_bagian21_tanpa_pendamping() as $selektor => $alasan) {
        expect(in_array($selektor, $backend, true))->toBeTrue($selektor.' tidak lagi didefinisikan di backend.css — hapus alasannya.');
        expect(in_array($selektor, $ynex, true))->toBeFalse($selektor.' ternyata sudah punya pendamping gelap — hapus dari voc_bagian21_tanpa_pendamping().');
        expect(trim($alasan))->not->toBe('');
    }
});

// ── 8. Nilai yang dijanjikan kosakata baru ───────────────────────────────────
test('kosakata yang dipulihkan ronde ini terparse dengan nilai yang dijanjikan', function () {
    $janji = [
        '.rounded-2' => 'border-radius: .375rem',
        '.rounded-3' => 'border-radius: .5rem',
        '.rounded-4' => 'border-radius: 1rem',
        '.font-monospace' => 'font-family: var(--font-mono)',
        '.fs-2' => 'font-size: 2rem',
        '.fs-4' => 'font-size: 1.5rem',
        '.display-4' => 'font-size: 2.5rem',
        '.text-truncate' => 'text-overflow: ellipsis',
        '.d-grid' => 'display: grid',
        '.flex-fill' => 'flex: 1 1 auto',
        '.img-fluid' => 'max-width: 100%',
        '.col-xl-2' => 'flex: 0 0 16.6667%',
        '.ms-sm-2' => 'margin-left: .5rem',
        '.ms-md-0' => 'margin-left: 0',
        '.accordion-header' => 'margin-bottom: 0',
        '.alert-primary' => 'background: #eff6ff',
        '.alert-light' => 'background: #f8fafc',
        '.dropdown-header' => 'font-size: .65rem',

        // Bagian 22 — nama yang ditulis halaman tapi belum pernah punya aturan.
        '.modal-xl.modal-dialog' => 'max-width: 1140px',
        '.dropdown-toggle::after' => 'border-top: .3em solid',
        '.hover-primary:hover' => 'color: var(--ynex-primary) !important',
        '.animate__animated' => 'animation-duration: 1s',
        '.animate__fadeIn' => 'animation-name: voc-fade-in',
    ];

    $index = [];
    foreach (voc_aturan_inti() as $a) {
        if ($a['file'] === 'backend.css') {
            $index[$a['selektor']][] = voc_normal($a['isi']);
        }
    }

    foreach ($janji as $selektor => $dek) {
        // toHaveKey argumen keduanya NILAI yang diharapkan, bukan pesan — array
        // isi aturan tidak akan pernah sama dengan string, jadi pemeriksaannya
        // dipisah supaya pesannya tetap berarti.
        expect(array_key_exists($selektor, $index))->toBeTrue($selektor.' tidak lagi punya aturan di backend.css');
        $punya = false;
        foreach ($index[$selektor] as $isi) {
            if (str_contains($isi, $dek)) {
                $punya = true;
            }
        }
        expect($punya)->toBeTrue("Aturan $selektor tidak lagi memuat deklarasi `$dek`.");
    }
});

// ── 9. Penjaga versi aset: berkas inti berubah, query string ikut naik ───────
test('stylesheet inti ditautkan dengan query versi supaya browser LAN tidak menyajikan berkas lama', function () {
    $layout = (string) file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));

    foreach (['backend.css', 'ynex-theme.css'] as $berkas) {
        $pola = '/'.preg_quote('assets/app/css/'.$berkas.'?v=', '/').'[0-9][0-9.]*/';
        expect(preg_match($pola, $layout))->toBe(1, $berkas.' ditautkan tanpa ?v= — setelah CSS dirapikan, browser LAN tetap memuat salinan lamanya.');
    }
});
