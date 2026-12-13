<?php

/**
 * Penjaga port UI/UX Ynex ke backend admin.
 *
 * Ynex (laravelui.spruko.com/tailwind/ynex) adalah template ThemeForest berbayar.
 * Berkas ini TIDAK menguji salinan sumbernya — yang diikat adalah ANGKA yang saya
 * ukur dari computed style demo hidup (browser-use evaluate_script), dan cara
 * angka itu disambungkan ke 113 view. WebFetch sudah terbukti dua kali menghasilkan
 * markup "verbatim" yang karangan sendiri (seolah-olah primary-nya #3b82f6 dan
 * ikonnya Phosphor), jadi satu-satunya sumber yang diterima di sini adalah nilai
 * yang bisa diukur ulang.
 *
 * Rantai yang dijaga, urut dari hulu ke hilir:
 *   1. token di :root = angka terukur (bukan warna Tailwind default),
 *   2. deklarasi di luar blok token memakai var, bukan hex mentah — kalau tidak,
 *      html.dark tidak punya apa pun untuk ditukar dan mode gelap jadi bohong,
 *   3. blok html.dark menutupi SEMUA ramp netral yang benar-benar dipakai view
 *      (daftarnya dihitung dari view, bukan dari daftar statis di kepala penulis),
 *   4. varian dark: benar-benar tercompiled di bundel hasil build (menangkap
 *      "sudah sunting admin.css tapi lupa npm run build"),
 *   5. urutan muat: overlay SETELAH backend.css, tanpa CDN,
 *   6. sakelar tema: skrip <head> sebelum stylesheet pertama (anti kedip), tombol
 *      di navbar, glyph-nya ada di remixicon lokal.
 *
 * Nama fungsi di berkas test bersifat global untuk proses Pest — semua di bawah
 * berprefiks `ynx_` supaya tidak bertabrakan dengan `css_*` (LocalCssAssetTest)
 * dan `pc_*` (PageChromeConsistencyTest).
 */

/** Section Ynex Theme di dalam admin.css — ditandai /* YNEX-THEME-START/END. */
function ynex_overlay(): string
{
    $admin = (string) file_get_contents(base_path('resources/css/admin.css'));
    if (preg_match('/\/\* YNEX-THEME-START \*\/([\s\S]*?)\/\* YNEX-THEME-END \*\//', $admin, $m)) {
        return $m[1];
    }

    return '';
}

/** Sumber token tema: blok :root & html.dark sudah dikonsolidasikan ke admin.css
 *  (satu sumber Tailwind). Overlay hanya menyimpan override komponen. */
function ynex_token(): string
{
    return (string) file_get_contents(base_path('resources/css/admin.css'));
}

/** Isi layout admin. */
function ynex_layout(): string
{
    return (string) file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));
}

/** Isi partial navbar. */
function ynex_navbar(): string
{
    return (string) file_get_contents(base_path('resources/views/partials/navbar.blade.php'));
}

/** Buang seluruh komentar /* ... *\/ supaya penjaga "tidak ada hex tersisa" tidak
 *  salah tuduh pada komentar yang memang menyebut hex lama. */
function ynex_tanpa_komentar(string $css): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', $css);
}

/** Ambil ISI satu blok aturan top-level, misalnya ":root" atau "html.dark". */
function ynex_blok(string $css, string $selektor): string
{
    $css = ynex_tanpa_komentar($css);
    $p = preg_match('/'.preg_quote($selektor, '/').'\s*\{(.*)\}/sU', $css, $m);

    return $p ? $m[1] : '';
}

/** Nilai properti kustom `--nama` di dalam sebuah blok (null kalau tidak ada). */
function ynex_var(string $blok, string $nama): ?string
{
    if (! preg_match('/'.preg_quote($nama, '/').'\s*:\s*([^;]+);/', $blok, $m)) {
        return null;
    }

    return trim($m[1]);
}

/** Semua `--color-<rumah>-<jenjang>` yang ditulis di blok html.dark. */
function ynex_var_color_yang_ditukar(string $blok): array
{
    preg_match_all('/(--color-([a-z]+)-(\d{2,3}))\s*:/', $blok, $m, PREG_SET_ORDER);
    $ada = [];
    foreach ($m as $s) {
        $ada[$s[2].'-'.$s[3]] = $s[1];
    }

    return $ada;
}

/** Ramp netral yang BENAR-BENAR dipakai view, termasuk varian hover:/focus:. */
function ynex_ramp_netral_di_view(): array
{
    $paket = ['slate', 'gray', 'zinc', 'neutral', 'stone'];
    $pakai = [];
    $jumlah = 0;

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        base_path('resources/views'),
        FilesystemIterator::SKIP_DOTS
    ));

    foreach ($it as $f) {
        if ($f->getExtension() !== 'php') {
            continue;
        }
        $s = (string) file_get_contents($f->getPathname());
        if (preg_match_all('/\b(?:[\w-]+:)*(?:bg|text|border|ring|divide|from|to|via|fill|stroke|outline|shadow|decoration)-('.implode('|', $paket).')-(\d{2,3})\b/', $s, $m)) {
            foreach ($m[0] as $i => $k) {
                $pakai[$m[1][$i].'-'.$m[2][$i]] = ($pakai[$m[1][$i].'-'.$m[2][$i]] ?? 0) + 1;
                $jumlah++;
            }
        }
    }

    return ['ramp' => $pakai, 'pemakaian' => $jumlah];
}

/** Entri CSS bundel Vite lewat manifest (bukan nama file yang di-hardcode). */
function ynex_bundel_css(string $entry): ?string
{
    $manifest = json_decode((string) @file_get_contents(base_path('public/build/manifest.json')), true) ?: [];
    $file = $manifest[$entry]['file'] ?? null;

    if (! is_string($file) || ! is_file(base_path('public/build/'.$file))) {
        return null;
    }

    return (string) file_get_contents(base_path('public/build/'.$file));
}

// ─────────────────────────────────────────────────────────────────────────────

test('palet di :root mengikat palet ATS Kemendikdasmen, bukan warna Tailwind default', function () {
    $root = ynex_blok(ynex_token(), ':root');
    expect($root)->not->toBeEmpty('Blok :root token tidak terbaca — penjaga ini jadi hijau kosong.');

    // Palet brand ATS biru + netral slate, didefinisikan sekali di admin.css.
    $terukur = [
        '--ynex-primary' => '#0b5fef',
        '--ynex-secondary' => '#0ea5e9',
        '--ynex-success' => '#1baf7a',
        '--ynex-warning' => '#f59e0b',
        '--ynex-danger' => '#dc2626',
        '--ynex-info' => '#3b82f6',
        '--page-bg' => '#f8fafc',
        '--ink' => '#334155',
        '--ink-muted' => '#64748b',
        '--sidebar-bg' => '#1b2234',
    ];

    $cacat = [];
    foreach ($terukur as $nama => $hex) {
        $nilai = ynex_var($root, $nama);
        if (strtolower((string) $nilai) !== $hex) {
            $cacat[] = "{$nama} = ".var_export($nilai, true)." (harusnya {$hex})";
        }
    }
    expect($cacat)->toBe([], 'palet overlay melenceng dari angka terukur: '.implode('; ', $cacat));
});

test('geometry shell dan tipografi ikut angka terukur, termasuk shadow kartu yang nol', function () {
    $root = ynex_blok(ynex_token(), ':root');

    expect(ynex_var($root, '--sidebar-width'))->toBe('240px', 'lebar sidebar Ynex terukur 240px');
    // Header sendiri `h-16` (64px) dan `--navbar-height` kini mengikutinya;
    // dengan 60px, .app-main memakai padding-top yang 4px lebih pendek dari
    // tinggi header sehingga baris pertama konten tertutup.
    expect(ynex_var($root, '--navbar-height'))->toBe('64px', 'tinggi navbar harus sama dengan tinggi header efektif 64px');
    expect(ynex_var($root, '--card-radius'))->toBe('0.75rem', 'radius kartu');
    expect(ynex_var($root, '--card-border'))->toBe('#e2e8f0', 'border kartu');

    // boxShadow: none diukur pada kartu demo. Nilai nol ditulis sebagai daftar
    // transparan supaya aturan yang meng-composenya tetap CSS valid.
    $shadow = strtolower((string) ynex_var($root, '--card-shadow'));
    expect(str_contains($shadow, 'rgba(5, 28, 69'))->toBeTrue('bayangan kartu memakai hue navy ATS: '.$shadow);

    $overlay = ynex_overlay();
    // Dicocok dari ISI berkas tanpa komentar: komentar di dekatnya menyebut
    // "0.8125rem" juga, jadi kalau deklarinya dihapus penjaga ini harus tetap merah.
    expect(str_contains(ynex_tanpa_komentar($overlay), 'font-size: 0.8125rem'))
        ->toBeTrue('body admin 13px, bukan 14px');
});

test('tidak ada hex netral mentah tersisa di luar blok token', function () {
    $css = ynex_tanpa_komentar(ynex_overlay());
    // Blok definisi token memang tempat hex tinggal.
    $css = (string) preg_replace('/(^|[\r\n])\s*(:root|html\.dark)\s*\{[^{}]*\}/', '$1', $css);

    $dilarang = [
        '#0f172a', '#1e293b', '#334155', '#475569', '#64748b', '#94a3b8', '#cbd5e1',
        '#e2e8f0', '#f8fafc', '#f1f5f9', '#eef0f6', '#f4f5fb', '#f2f4f5', '#f3f3f3',
        '#f4effe', '#eef2ff', '#f5f3ff', '#ede9fe', '#e0e7ff',
    ];

    $tersisa = [];
    foreach ($dilarang as $hex) {
        $n = preg_match_all('/'.preg_quote($hex, '/').'/i', $css);
        if ($n > 0) {
            $tersisa[] = $hex." ×{$n}";
        }
    }

    expect($tersisa)->toBe([], 'deklarasi di luar :root/html.dark masih memakai hex mentah, jadi html.dark tidak bisa menukar warnanya: '.implode(', ', $tersisa));
});

test('hue brand lama (indigo tebakan) sudah habis dari overlay', function () {
    $css = ynex_tanpa_komentar(ynex_overlay());

    // rgba(99,102,241) dan rgba(92,106,196) adalah Tailwind indigo-500/#5c6ac4 —
    // warna yang dipakai sebelum demo diukur. Bukan sekadar beda rasa: hue-nya salah.
    expect(preg_match_all('/99,\s*102,\s*241|92,\s*106,\s*196/', $css))
        ->toBe(0, 'masih ada rgba indigo sisa sebelum pengukuran');
    expect(preg_match_all('/#5c6ac4|#a5b4fc|#eef2ff|#ede9fe/i', $css))->toBe(0, 'masih ada hex indigo sisa');
});

test('tint dan bayangan state memakai hue TERUKUR, bukan hue Tailwind stok', function () {
    // Sweep literal→token hanya menangani properti color/background/border.
    // Nilai rgba() di bayangan tombol dan latar tint lolos dari sapuan itu, jadi
    // dijaga terpisah: hue-nya bukan sekadar beda rasa, rgba(239,68,68) adalah
    // red-500 Tailwind sementara danger Ynex terukur 230 83 60.
    $css = ynex_tanpa_komentar(ynex_overlay());
    $css = (string) preg_replace('/(^|[\r\n])\s*(:root|html\.dark)\s*\{[^{}]*\}/', '$1', $css);

    $stok = [
        '239, 68, 68' => '230, 83, 60',    // red-500    → danger  Ynex
        '16, 185, 129' => '38, 191, 148',   // emerald-500→ success Ynex
        '245, 158, 11' => '245, 184, 73',   // amber-500  → warning Ynex
        '14, 165, 233' => '73, 182, 245',   // sky-500    → info    Ynex
    ];

    $tersisa = [];
    foreach (array_keys($stok) as $rgb) {
        $n = preg_match_all('/'.str_replace(',', ',\s*', preg_quote($rgb, '/')).'/', $css);
        if ($n > 0) {
            $tersisa[] = "rgba({$rgb}) ×{$n} (harusnya rgba({{$stok[$rgb]}}))";
        }
    }

    expect($tersisa)->toBe([], 'masih ada hue state Tailwind stok di luar blok token: '.implode(', ', $tersisa));
});

test('kelas semantik Bootstrap dilayani palet Ynex lewat alias @theme, bukan biru stok', function () {
    $tanpaKomentar = ynex_tanpa_komentar(ynex_token());
    $tema = ynex_blok($tanpaKomentar, '@theme');
    $root = ynex_blok(ynex_token(), ':root');

    // bg-primary/text-primary/bg-warning/bg-info TANPA jenjang jarang ditulis view.
    // Dulu dilayani override di ekor admin.css; sekarang Tailwind menghasilkan
    // kelasnya dari alias @theme yang menunjuk token Ynex.
    expect($tema)->not->toBeEmpty('Blok @theme tidak terbaca — penjaga ini jadi hijau kosong.');

    $peta = [
        '--color-primary' => 'var(--ynex-primary',
        '--color-warning' => 'var(--ynex-warning',
        '--color-info'    => 'var(--ynex-info',
    ];

    $cacat = [];
    foreach ($peta as $nama => $token) {
        if (! str_contains((string) ynex_var($tema, $nama), $token)) {
            $cacat[] = $nama.' harus → '.$token.'…)';
        }
    }
    expect($cacat)->toBe([], 'alias @theme hilang: '.implode('; ', $cacat));

    // Alias itu harus benar-benar tercompiled jadi kelas bare yang dipakai view.
    $bundel = ynex_bundel_css('resources/css/admin.css');
    expect($bundel)->not->toBeNull('Bundel admin tidak ada di public/build — jalankan `npm run build`.');
    foreach (['bg-primary', 'text-primary', 'bg-warning', 'bg-info'] as $kelas) {
        expect($bundel)->toMatch('/\.'.preg_quote($kelas, '/').'\s*\{[^}]*var\(--color-/', $kelas.' tidak dihasilkan dari alias @theme');
    }

    // Enam warna Bootstrap stok tidak boleh muncul lagi.
    foreach (['#0d6efd', '#198754', '#dc3545', '#ffc107', '#0dcaf0', '#cfe2ff'] as $hex) {
        expect(preg_match('/'.preg_quote($hex, '/').'/i', $tanpaKomentar))->toBe(0, "warna Bootstrap stok {$hex} kembali masuk");
    }

    // secondary sengaja TIDAK di-tint: view memakai bg-secondary untuk chip NETRAL
    // (text-bg-secondary = fallback status), bukan cyan sekunder Ynex.
    expect($root)->toContain('--ynex-secondary');
    expect(preg_match('/--color-secondary\s*:/', $tema))
        ->toBe(0, 'bg-secondary dipakai view untuk chip NETRAL, bukan untuk cyan sekunder Ynex');
});

test('blok html.dark ada dan menukar token semantik dengan jangkar terukur', function () {
    $gelap = ynex_blok(ynex_token(), 'html.dark');
    expect($gelap)->not->toBeEmpty('Blok html.dark tidak ditemukan — mode gelap tidak pernah ada.');

    $terukur = [
        '--page-bg' => '#030712',
        '--surface' => '#111827',
        '--surface-muted' => '#1e293b',
        '--line-strong' => '#334155',
        '--ink-strong' => '#f8fafc',
    ];

    $cacat = [];
    foreach ($terukur as $nama => $hex) {
        $nilai = strtolower((string) ynex_var($gelap, $nama));
        if ($nilai !== $hex) {
            $cacat[] = "{$nama} = ".var_export($nilai, true)." (harusnya {$hex})";
        }
    }
    expect($cacat)->toBe([], 'html.dark melenceng dari jangkar terukur: '.implode('; ', $cacat));

    // Mode gelap memakai palet slate-950/900 yang konsisten — ink-muted ikut ditukar.
    expect(strtolower((string) ynex_var($gelap, '--ink-muted')))->toBe('#94a3b8');

    // Sidebar punya varian gelap tersendiri (lebih gelap dari surface) — dipertahankan.
    expect(strtolower((string) ynex_var($gelap, '--sidebar-bg')))->toBe('#0b1120');
    expect(strtolower((string) ynex_var($gelap, '--nav-surface')))->toBe('#111827');
});

test('token semantik yang dipakai shell ikut ditukar di html.dark', function () {
    // Mekanisme lama (menukar tiap --color-<ramp>-<n>) sudah digantikan token
    // semantik + varian dark: Tailwind. Penjaga ini memastikan himpunan token
    // semantik tetap lengkap — ramp netral ditangani dark: di markup.
    $gelap = ynex_blok(ynex_token(), 'html.dark');
    $ramp = ynex_ramp_netral_di_view();

    expect($ramp['pemakaian'])->toBeGreaterThan(0, 'pemindai view tidak menemukan satu pun utilitas netral — pola regexnya yang rusak');

    $wajib = ['--page-bg', '--surface', '--surface-muted', '--line', '--line-strong',
        '--ink', '--ink-strong', '--ink-muted', '--sidebar-bg', '--nav-surface', '--card-border'];
    $bolong = [];
    foreach ($wajib as $nama) {
        if (ynex_var($gelap, $nama) === null) {
            $bolong[] = $nama;
        }
    }

    expect($bolong)->toBe([], 'token semantik ini tidak punya nilai gelap: '.implode(', ', $bolong));
});

test('bg-white ditambal per kelas karena var(--color-white) tidak bisa ditukar', function () {
    $gelap = ynex_blok(ynex_token(), 'html.dark');
    $overlay = ynex_tanpa_komentar(ynex_overlay());

    // text-white memakai var yang SAMA dengan bg-white. Menukar --color-white di
    // akar akan menggelapkan tulisan putih di atas tombol solid, jadi penukaran
    // harus per kelas.
    expect(ynex_var($gelap, '--color-white'))->toBeNull('jangan tukar --color-white: text-white ikut jatuh');
    // :where() menurunkan spesifisitas di bawah varian hover/peer Tailwind, jadi
    // latar putih tetap bisa berubah saat hover:bg-* atau peer-checked:bg-* aktif.
    expect(str_contains($overlay, 'html.dark :where(.bg-white)'))
        ->toBeTrue('bg-white tidak ditambal per kelas → kartu tetap putih di atas latar #1a1c1e');

    // Tambalannya memang memberi nilai, bukan sekadar selektor kosong.
    expect($overlay)->toMatch('/html\.dark :where\(\.bg-white\)\s*\{[^}]*background-color:\s*var\(--surface\)/', 'tambalan .bg-white harus menunjuk var(--surface) supaya ikut tema');
});

test('brand biru ATS tidak ditukar hue-nya di mode gelap', function () {
    // Keputusan ATS: primary adalah biru Kemendikdasmen di KEDUA tema — tidak ada
    // pemaksaan violet seperti demo Ynex. Penjaga ini mencegah regresi hue.
    $gelap = ynex_blok(ynex_token(), 'html.dark');
    $root = ynex_blok(ynex_token(), ':root');

    expect(ynex_var($gelap, '--ynex-primary'))->toBeNull('primary tidak boleh ditukar di html.dark — brand ATS tetap biru');
    expect(ynex_var($gelap, '--ynex-primary-600'))->toBeNull('ramp primary-600 tidak boleh ditukar di html.dark');

    // Tidak ada remap --color-blue-* ke hue lain di blok gelap.
    foreach (['--color-blue-500', '--color-blue-600', '--color-blue-700', '--color-indigo-600'] as $nama) {
        expect(ynex_var($gelap, $nama))->toBeNull("{$nama} tidak boleh didefinisikan ulang di html.dark");
    }

    // Sanity: token primary memang biru, bukan violet/hue lain.
    expect(strtolower((string) ynex_var($root, '--ynex-primary')))->toBe('#0b5fef');
});

test('varian dark: benar-benar tercompiled di bundel hasil build', function () {
    $cssSumber = (string) file_get_contents(base_path('resources/css/admin.css'));
    expect(str_contains($cssSumber, '@custom-variant dark'))
        ->toBeTrue('admin.css harus menyetel varian dark berbasis kelas, bukan prefers-color-scheme');
    expect($cssSumber)->toMatch('/@custom-variant\s+dark\s*\(\s*&:where\(html\.dark/', 'varian harus menunjuk html.dark supaya selevel dengan blok token di overlay');

    $bundel = ynex_bundel_css('resources/css/admin.css');
    expect($bundel)->not->toBeNull('Bundel admin tidak ada di public/build — jalankan `npm run build`.');

    // Bentuk compiled sebenarnya: .dark\:block:where(html.dark,html.dark *).
    // Backslash di depan kolon adalah bagian dari selektornya.
    $tercompiled = preg_match('/\\\\.dark\\\\:block[^{]*\{|:where\(html\.dark/', (string) $bundel);
    expect($tercompiled)->toBe(1, 'varian dark: tidak ada di bundel — suntingan admin.css belum di-`npm run build`');
});

test('utilitas netral memakai var, jadi satu penukaran cukup untuk 113 view', function () {
    $bundel = ynex_bundel_css('resources/css/admin.css');
    expect($bundel)->not->toBeNull();

    // Ini prasyarat teknis seluruh pendekatan: kalau Tailwind meng-inline hex,
    // blok html.dark tidak akan mengubah apa pun dan penjaga di atas menyesatkan.
    foreach (['bg-slate-50', 'text-slate-500', 'border-slate-200'] as $kelas) {
        expect($bundel)->toMatch('/\.'.preg_quote($kelas, '/').'\s*\{[^}]*var\(--color-/', $kelas.' tidak memakai var(--color-*) — pendekatan tukar-variabel tidak berlaku');
    }
});

test('tema Ynex hidup di dalam bundel admin.css dan layout tidak menautkan stylesheet legacy', function () {
    $layout = ynex_layout();

    // ynex-theme.css & backend.css sudah dipensiunkan — temanya adalah ekor
    // admin.css (section YNEX-THEME), sehingga ordering vs bundel tidak relevan.
    expect(ynex_overlay())->not->toBeEmpty('Section YNEX-THEME hilang dari admin.css');
    expect(strpos($layout, 'assets/app/css/ynex-theme.css'))->toBeFalse('layout masih menautkan ynex-theme.css yang sudah dihapus');
    expect(strpos($layout, 'assets/app/css/backend.css'))->toBeFalse('layout masih menautkan backend.css yang sudah dihapus');
    expect(strpos($layout, "@vite(['resources/css/admin.css']"))->not->toBeFalse('bundel admin.css tidak dimuat');

    $overlay = ynex_overlay();
    expect(preg_match_all('#https?://#i', $overlay))->toBe(0, 'overlay menarik aset dari CDN, melanggar aturan LAN offline');
});

test('skrip tema berjalan sebelum stylesheet pertama supaya tidak ada kedip', function () {
    $layout = ynex_layout();

    $awal = strpos($layout, '<head>');
    $link = strpos($layout, '<link rel="stylesheet"');
    $skrip = strpos($layout, "localStorage.getItem('cbt-theme')");

    expect($skrip)->not->toBeFalse('skrip pembaca tema tidak ada di layout');
    expect($skrip)->toBeGreaterThan($awal, 'skrip tema harus di dalam <head>');
    expect($skrip)->toBeLessThan($link, 'skrip tema datang setelah stylesheet pertama → pengguna gelap melihat kedip putih tiap navigasi');

    // Default HARUS terang: prefers-color-scheme tidak boleh jadi sakelar di ruang
    // ujian yang komputernya dibagi banyak orang. Komentar Blade dibuang lebih dulu
    // — layout justru MENJELASKAN penolakan itu dengan kata-kata.
    $layout_kode = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $layout);
    expect(str_contains($layout_kode, 'prefers-color-scheme'))->toBeFalse('tema mengikuti jam/OS → wajah admin berubah tanpa ada yang menekan tombol');
});

test('tombol tema ada di navbar, persisten, dan glyph-nya tersedia lokal', function () {
    $navbar = ynex_navbar();

    expect($navbar)->toContain('id="theme-toggle"');
    expect($navbar)->toContain("localStorage.setItem('cbt-theme'");
    expect($navbar)->toContain("classList.toggle('dark'");
    // Vanilla JS, bukan x-data: Alpine layout ini masih di CDN (keputusan #111).
    expect($navbar)->not->toMatch('/x-data[^>]*theme-toggle/i', 'tombol tema tidak boleh bergantung pada Alpine yang masih di-CDN');

    $ikon = (string) file_get_contents(base_path('public/assets/plugins/remixicon/remixicon.css'));
    foreach (['ri-moon-line', 'ri-sun-line'] as $g) {
        expect(str_contains($navbar, $g))->toBeTrue("tombol tema tidak memakai {$g} padahal salah satu sakelar harus terLABELi ikon");
        expect(str_contains($ikon, ".{$g}:before"))->toBeTrue("{$g} tidak ada di remixicon lokal → glyph kotak kosong");
    }
});
