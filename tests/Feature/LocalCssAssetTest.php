<?php

/**
 * Penjaga "CSS harus datang dari build lokal".
 *
 * Alasan putaran ini: sekolah berjalan di LAN yang sering tanpa jalur keluar, tapi
 * layout dan layar login masih menautkan stylesheet ke cdn.jsdelivr.net dan
 * fonts.googleapis.com. Di jaringan sekolah, tautan itu tidak gagal keras — ia
 * hilang diam-diam: ikon `bi-*` jadi kotak kosong, KaTeX kehilangan metric font,
 * dan judul halaman jatuh ke font sistem. Tiga hal yang diuji di bawah menutup
 * seluruh rantai itu: tidak ada stylesheet jarak jauh, berkas yang ditautkan benar
 * -benar ada, dan berkas yang dijanjikan @font-face di dalamnya juga ada.
 *
 * Fungsi di berkas test ini bersifat global untuk proses Pest, jadi namanya
 * harus unik di seluruh suite — `css_bundel_vite()` sudah dipakai
 * PageChromeConsistencyTest (dan milik sana mengembalikan ISI bundel, bukan
 * daftar path), sehingga yang di bawah bernama `…_lokal`. Kesalahannya baru
 * terlihat saat suite penuh jalan: `Cannot redeclare` dan seluruh run mati,
 * bukan hanya berkas ini.
 */

/** Path view relatif terhadap resources/views, untuk pesan kegagalan. */
function css_relatif_view(string $path): string
{
    // base_path() Windows memakai backslash sementara $path sudah dinormalisasi ke
    // "/" — mengganti dengan base_path() mentah tidak pernah cocok dan pesan
    // kegagalannya keluar sebagai path absolut, yang tidak bisa diklik di log CI.
    $akar = str_replace('\\', '/', base_path()).'/resources/views/';

    return str_starts_with($path, $akar) ? substr($path, strlen($akar)) : $path;
}

/** Semua blade yang bisa menautkan stylesheet: view halaman, layout, dan partial. */
function css_pindaan_semua_view(): array
{
    static $berkas = null;
    if ($berkas !== null) {
        return $berkas;
    }

    $berkas = [];
    $bersarang = iterator_to_array(new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS)
    ));
    foreach ($bersarang as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
            // Separator dinormalisasi: tanpa itu, berkas yang sama bisa muncul dua kali
            // dalam satu pesan kegagalan (versi "/" dan versi "\") dan dibaca sebagai
            // dua temuan berbeda.
            $berkas[] = str_replace('\\', '/', $f->getPathname());
        }
    }

    return array_values(array_unique($berkas));
}

/**
 * Tautan stylesheet di sebuah berkas blade, sebagai ['remote' => [...], 'lokal' => [...]].
 * Nilai href dibaca apa adanya: yang memakai asset('…') dibuka isinya, yang dinamis
 * ({{ $x }}) dilewati karena tidak bisa dibuktikan dari sumber.
 */
function css_tautan_dari(string $isi): array
{
    $hasil = ['remote' => [], 'lokal' => []];

    preg_match_all('/<link\b[^>]*>/i', $isi, $tag);
    foreach ($tag[0] as $t) {
        if (! preg_match('/\brel\s*=\s*(["\'])(.*?)\1/is', $t, $m)) {
            continue;
        }
        if (! str_contains(strtolower($m[2]), 'stylesheet')) {
            continue;
        }
        // Penutup kutip harus dibaca dengan backreference: href="{{ asset('…') }}"
        // mengandung kutip satu di dalam nilainya, dan ["\']* tanpa backreference
        // berhenti di kutip itu — hasilnya nilai terpotong dan tautan lokal hilang
        // tanpa pernah gagal (penjaga jadi hijau kosong).
        if (! preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/is', $t, $h)) {
            continue;
        }
        $href = $h[2];

        if (preg_match('#^(?:https?:)?//#i', $href)) {
            $hasil['remote'][] = $href;

            continue;
        }

        // asset('assets/plugins/katex/katex.css') (+ varian "?v=…" di luar/dalam kutip)
        if (preg_match("/asset\(\s*'([^']+\.css)[^']*'\s*\)/", $href, $a)) {
            $hasil['lokal'][] = $a[1];
        } elseif (preg_match('~^/([^?#]+\.css)~', $href, $b)) {
            $hasil['lokal'][] = $b[1];
        }
    }

    return $hasil;
}

/** Entri Vite stylesheet → berkas hasil build lewat manifest. */
function css_bundel_vite_lokal(): array
{
    $manifest = json_decode((string) @file_get_contents(base_path('public/build/manifest.json')), true) ?: [];

    $path = [];
    foreach ($manifest as $entri => $data) {
        if (! str_ends_with($data['file'] ?? '', '.css')) {
            continue;
        }
        $path[] = ['entry' => $entri, 'absolut' => base_path('public/build/'.$data['file'])];
    }

    return $path;
}

/** Semua berkas CSS yang benar-benar dimuat browser: tautan asset() + bundel Vite. */
function css_yang_dimuat_sebenarnya(): array
{
    static $kumpulan = null;
    if ($kumpulan !== null) {
        return $kumpulan;
    }

    $kumpulan = [];
    foreach (css_pindaan_semua_view() as $view) {
        foreach (css_tautan_dari((string) file_get_contents($view))['lokal'] as $uri) {
            $kumpulan[$uri] = base_path('public/'.$uri);
        }
    }
    foreach (css_bundel_vite_lokal() as $b) {
        $kumpulan['build/'.$b['entry']] = $b['absolut'];
    }

    return $kumpulan;
}

/** Isi @font-face pada satu berkas CSS: daftar url() mentah sebagaimana ditulis. */
function css_font_face_url(string $isi): array
{
    preg_match_all('/@font-face\s*\{([^}]*)\}/s', $isi, $blok);

    $url = [];
    foreach ($blok[1] as $b) {
        preg_match_all('/url\(\s*["\']?([^"\')]*)["\']?\s*\)/i', $b, $u);
        foreach ($u[1] as $s) {
            if (! str_starts_with($s, 'data:')) {
                $url[] = $s;
            }
        }
    }

    return $url;
}

test('tidak ada satu pun view yang menautkan stylesheet dari host jarak jauh', function () {
    $yatim = [];

    foreach (css_pindaan_semua_view() as $view) {
        $remote = css_tautan_dari((string) file_get_contents($view))['remote'];
        foreach (array_unique($remote) as $href) {
            $yatim[] = css_relatif_view($view).' → '.$href;
        }
    }

    expect($yatim)->toBe([], '_stylesheet harus datang dari build lokal (public/assets atau bundel Vite), bukan CDN: '.implode(' | ', $yatim));
});

test('setiap stylesheet yang ditautkan view benar-benar ada di public/', function () {
    $dimuat = css_yang_dimuat_sebenarnya();

    // Anti "hijau kosong": parser harus menemukan tautan, dan tautan yang
    // ditemukan harus mencakup stylesheet yang benar-benar dipakai rumah.
    expect(array_keys($dimuat))->not->toBeEmpty('Tidak ada satu pun stylesheet yang terbaca — parsernya yang rusak, bukan halamannya.');
    foreach (['assets/app/css/ynex-theme.css', 'assets/plugins/bootstrap-icon/bootstrap-icons.css', 'assets/plugins/katex/katex.css', 'assets/app/css/google-fonts.css'] as $uri) {
        expect(array_key_exists($uri, $dimuat))->toBeTrue("{$uri} harus ikut diperiksa");
    }

    $hilang = [];

    foreach (css_yang_dimuat_sebenarnya() as $uri => $absolut) {
        if (! is_file($absolut)) {
            $hilang[] = $uri;
        }
    }

    expect($hilang)->toBe([], 'tautan <link rel=stylesheet> menunjuk berkas yang tidak ada: '.implode(', ', $hilang));
});

test('berkas font yang dijanjikan @font-face benar-benar ikut ter-vendor', function () {
    $cacat = [];
    $diperiksa = 0;

    foreach (css_yang_dimuat_sebenarnya() as $uri => $absolut) {
        if (! is_file($absolut)) {
            continue; // sudah ditangkap test sebelumnya
        }

        foreach (css_font_face_url((string) file_get_contents($absolut)) as $s) {
            $diperiksa++;
            if (preg_match('#^(?:https?:)?//#i', $s)) {
                $cacat[] = $uri.' mengambil font dari CDN: '.$s;

                continue;
            }

            $target = str_replace('\\', '/', $s);
            $target = preg_replace('/[?#].*$/', '', $target);

            $gabung = str_replace('\\', '/', dirname($absolut)).'/'.ltrim($target, '/');
            $absolut_lagi = str_starts_with($gabung, '/');

            // Selesaikan ".." secara tekstual: berkas yang diuji memang belum tentu ada,
            // dan realpath() menyerah untuk path yang tidak ada.
            $bagian = [];
            foreach (explode('/', $gabung) as $p) {
                if ($p === '' || $p === '.') {
                    continue;
                }
                if ($p === '..') {
                    array_pop($bagian);

                    continue;
                }
                $bagian[] = $p;
            }
            $path = ($absolut_lagi ? '/' : '').implode('/', $bagian);

            if (! is_file($path)) {
                $cacat[] = $uri.' → '.basename($path).' tidak ada';
            }
        }
    }

    // KaTeX sendirian sudah punya puluhan url() font; angka kecil berarti
    // stylesheet vendored tidak ikut terbaca.
    expect($diperiksa)->toBeGreaterThan(40, 'hanya '.$diperiksa.' url() @font-face yang diperiksa — penjaga ini jadi seremonial');
    expect($cacat)->toBe([], '@font-face mengutip berkas yang tidak ada di disk — ikon/glyph akan jatuh ke font sistem tanpa peringatan: '.implode(' | ', $cacat));
});

test('setiap glyph bi- yang dipakai halaman benar-benar ada di bootstrap-icons lokal', function () {
    // Ganti CDN bootstrap-icons 1.11.3 dengan salinan lokal 1.13.1 hanya aman kalau
    // tidak ada nama glyph yang hilang. Ini membandingkan pemakaian nyata terhadap
    // aturan .bi-x::before di berkas yang sekarang dimuat, termasuk nama yang
    // ditulis di dalam string JS (baris 2590 status/index dulu memakai "bi-key-off",
    // nama yang tidak pernah ada di versi mana pun → ikonnya lubang kosong).
    $css = (string) file_get_contents(base_path('public/assets/plugins/bootstrap-icon/bootstrap-icons.css'));
    preg_match_all('/^\.bi-[a-z0-9-]+::before/m', $css, $d);
    $punya = array_flip(array_map(fn ($x) => str_replace(['.', '::before'], '', $x), $d[0]));

    $yatim = [];
    foreach (css_pindaan_semua_view() as $view) {
        $isi = (string) file_get_contents($view);
        // Nama glyph dinamis ("bi bi-" + nama, {{ $ikon }}) tidak tertangkap pola ini
        // dan memang tidak bisa dibuktikan dari sumber.
        preg_match_all('/\bbi-[a-z0-9]+(?:-[a-z0-9]+)*\b/', $isi, $m);
        foreach (array_unique($m[0]) as $glyph) {
            if (! isset($punya[$glyph])) {
                $yatim[] = css_relatif_view($view).' → '.$glyph;
            }
        }
    }

    expect(count($punya))->toBeGreaterThan(1000, 'tidak ada satu pun glyph yang terbaca dari bootstrap-icons lokal — parser yang salah, bukan halamannya');
    expect($yatim)->toBe([], 'glyph bootstrap-icons yang tidak dikenal versi lokal: '.implode(', ', $yatim));
});

test('tata letak admin dan siswa memuat Outfit serta Fira Code dari salinan lokal', function () {
    $css = (string) file_get_contents(base_path('public/assets/app/css/google-fonts.css'));

    // Kedua keluarga ini yang dulu hanya bisa didapat dari fonts.googleapis.com.
    foreach (['Outfit', 'Fira Code', 'Inter'] as $keluarga) {
        expect($css)->toMatch("/font-family:\s*'".preg_quote($keluarga, '/')."'/", "{$keluarga} harus punya @font-face lokal");
    }

    foreach (['Outfit-latin.woff2', 'FiraCode-latin.woff2', 'Inter-latin.woff2'] as $berkas) {
        expect(is_file(base_path('public/assets/fonts/google/'.$berkas)))->toBeTrue("{$berkas} harus ikut tersimpan di repo");
    }

    // Yang diuji adalah tautan yang benar-benar diparsing, bukan string mentah:
    // layout boleh menyebut nama host di komentarnya sendiri tanpa dianggap CDN.
    foreach (['resources/views/layouts/cbt_admin.blade.php', 'resources/views/auth/admin_login.blade.php'] as $rel) {
        $tautan = css_tautan_dari((string) file_get_contents(base_path($rel)));
        expect($tautan['remote'])->toBe([], "{$rel} masih menautkan stylesheet jarak jauh");
        // toContain() variadic: argumen kedua dibaca sebagai jarum lain, bukan pesan.
        expect($tautan['lokal'])->toContain('assets/app/css/google-fonts.css');
    }
});
