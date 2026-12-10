<?php

use App\Models\Announcement;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;

/*
|--------------------------------------------------------------------------
| Penjaga konsistensi chrome halaman
|--------------------------------------------------------------------------
| Kelas cacat yang dijaga di sini juga tidak melempar apa pun. Halaman yang
| menggambar <h3> judul keduanya di dalam konten tetap 200; tombol yang memakai
| kelas btn-* tanpa definisi CSS tetap 200 — hanya hasilnya teks putih di atas
| kartu putih, dua bar judul bertumpuk, atau pesan sukses yang muncul dua kali.
|
| Tiga sumber kebenaran dibaca bersama-sama:
|   1. Sumber Blade — kelas apa yang dipakai halaman, dan apakah halaman
|      menggambar ulang sesuatu yang sudah disediakan layout;
|   2. CSS yang benar-benar dimuat layout (dibaca dari atribut asset()/@vite di
|      file layout, bukan dari daftar yang dikarang test ini) — kelas yang dipakai
|      harus punya aturan di salah satunya;
|   3. HTML yang dirender — jumlah header, jumlah pesan flash, dan atribut yang
|      membuat pesan tetap terbaca saat Alpine dari CDN tidak pernah datang.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Penjaga Chrome',
        'username' => 'penjaga-chrome',
        'email' => 'penjaga-chrome@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    // Semua berkas Blade halaman (partial & layout diperlakukan terpisah).
    $this->views = glob_all_views();

    // Komentar CSS dibuang: komentar penjelas di backend.css menyebut kelas lama
    // (.cbt-table, .btn-action-info) dan akan terbaca sebagai selektor aktif.
    $this->css_layout = css_yang_dimuat_layout();
});

/** Semua blade halaman di resources/views (layout & partial diperlakukan terpisah). */
function glob_all_views(): array
{
    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views')));
    foreach ($it as $f) {
        if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        $path = str_replace('\\', '/', $f->getPathname());
        if (str_contains($path, '/views/layouts/') || str_contains($path, '/views/partials/')) {
            continue;
        }
        $files[] = $f->getPathname();
    }

    return $files;
}

/**
 * Isi gabungan semua stylesheet yang benar-benar dimuat layout admin & siswa.
 * Daftarnya diambil dari file layout itu sendiri, jadi menambah/menghapus aset di
 * layout otomatis mengubah jangkauan penjaga ini. Bundel Vite diselesaikan lewat
 * manifest.json — nama file-nya di-hash, jadi menebak basename tidak pernah tepat
 * dan CSS Tailwind tidak ikut terbaca.
 */
function css_yang_dimuat_layout(): string
{
    static $kumpulan = null;
    if ($kumpulan !== null) {
        return $kumpulan;
    }

    $manifest = [];
    $pathManifest = base_path('public/build/manifest.json');
    if (is_file($pathManifest)) {
        $manifest = json_decode(file_get_contents($pathManifest), true) ?? [];
    }

    $kumpulan = '';

    foreach (['resources/views/layouts/cbt_admin.blade.php', 'resources/views/layouts/cbt_student.blade.php'] as $rel) {
        $layout = buang_komentar(file_get_contents(base_path($rel)));

        preg_match_all("/asset\(\s*'([^']+\.css)[^']*'\s*\)/", $layout, $m);
        foreach (array_unique($m[1]) as $uri) {
            $path = base_path('public/'.$uri);
            if (is_file($path)) {
                $kumpulan .= buang_komentar(file_get_contents($path));
            }
        }

        preg_match_all("/@vite\(\[(.*?)\]\)/s", $layout, $mv);
        foreach ($mv[1] as $daftar) {
            preg_match_all("/'([^']+)'/", $daftar, $satu);
            foreach ($satu[1] as $entri) {
                $file = $manifest[$entri]['file'] ?? null;
                $path = $file ? base_path('public/build/'.$file) : null;
                if ($path && is_file($path)) {
                    $kumpulan .= buang_komentar(file_get_contents($path));
                }
            }
        }
    }

    return $kumpulan;
}

/** Isi bundel CSS hasil build (via manifest), dipakai penjaga "sumber berubah, bundel basi". */
function css_bundel_vite(): string
{
    $manifest = json_decode((string) @file_get_contents(base_path('public/build/manifest.json')), true) ?: [];

    $isi = '';
    foreach ($manifest as $entri) {
        if (! str_ends_with($entri['file'] ?? '', '.css')) {
            continue;
        }
        $path = base_path('public/build/'.$entri['file']);
        if (is_file($path)) {
            $isi .= file_get_contents($path);
        }
    }

    return $isi;
}

/**
 * Semua JS yang dimuat halaman (folder aset publik + bundel Vite), dibaca sekali.
 * Dipakai untuk membebaskan kelas pemanggil — .btn-edit-guru bukan kelas gaya,
 * ia selector yang dicari querySelectorAll(); menghukumnya berarti memaksa
 * pengembang mengganti nama selector, bukan memperbaiki tampilan.
 */
function js_publik(): string
{
    static $kumpulan = null;
    if ($kumpulan !== null) {
        return $kumpulan;
    }

    $kumpulan = '';
    $folder = base_path('public/assets/app/js');
    if (is_dir($folder)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder));
        foreach ($it as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.js')) {
                $kumpulan .= file_get_contents($f->getPathname());
            }
        }
    }

    return $kumpulan;
}

/** Komentar CSS dan komentar Blade dibuang supaya tidak terbaca sebagai selektor. */
function buang_komentar(string $isi): string
{
    return preg_replace(['/\/\*.*?\*\//s', '/\{\{--.*?--\}\}/s'], ' ', $isi);
}

/** Token kelas dari atribut class saja — id (btn-save-all) dan string PHP sengaja tidak dibaca. */
function token_btn_dari(string $blade): array
{
    $token = [];
    preg_match_all('/\bclass\s*=\s*"([^"]*)"/', $blade, $attr);
    foreach ($attr[1] as $isi) {
        // Bagian dinamis ({{ $d['teks'] }}) dilewati: nilainya dicek lewat HTML ter-render.
        $isi = preg_replace('/\{\{.*?\}\}/s', ' ', $isi);
        // Dipisah spasi, bukan dicari pola btn- di dalam string: `print-btn-bar` adalah satu
        // kelas sendiri, bukan `btn-bar` (yang memang tidak pernah ditulis siapa pun).
        foreach (preg_split('/\s+/', trim($isi), -1, PREG_SPLIT_NO_EMPTY) as $kelas) {
            if (str_starts_with($kelas, 'btn-')) {
                $token[] = $kelas;
            }
        }
    }

    return $token;
}

/** Apakah sebuah token btn-* dipakai halaman sebagai selector, bukan sebagai gaya? */
function dipakai_sebagai_selector(string $isiHalaman, string $kelas): bool
{
    $pola = '/\.'.preg_quote($kelas, '/').'(?![\w-])/';

    // Di dalam berkasnya sendiri, di luar atribut class (script/handler halaman).
    $diLuaarClass = preg_replace('/\bclass\s*=\s*"[^"]*"/', ' ', $isiHalaman);

    return preg_match($pola, buang_komentar($diLuaarClass)) === 1
        || preg_match($pola, js_publik()) === 1;
}

test('setiap kelas btn- yang ditulis halaman punya aturan css di stylesheet yang dimuat layout', function () {
    $yatim = [];

    foreach ($this->views as $path) {
        $isi = buang_komentar(file_get_contents($path));

        foreach (array_unique(token_btn_dari($isi)) as $kelas) {
            $punyaAturan = preg_match('/\.'.preg_quote($kelas, '/').'(?![\w-])/', $this->css_layout) === 1;

            // Halaman boleh mendefinisikan kelasnya sendiri lewat <style> di berkas yang sama,
            // asal tidak menimpa kelas milik sistem desain (lihat test palet tombol aksi di bawah).
            $didefinisikanSendiri = preg_match('/\.'.preg_quote($kelas, '/').'(?![\w-])\s*[,{]/', $isi) === 1;

            if (! $punyaAturan && ! $didefinisikanSendiri && ! dipakai_sebagai_selector($isi, $kelas)) {
                $yatim[] = basename($path).' → .'.$kelas;
            }
        }
    }

    expect($yatim)->toBe([], "Kelas tombol tanpa definisi CSS dan tanpa pemanggil JS (tombolnya muncul tanpa warna / teks putih di atas putih):\n".implode("\n", $yatim));
});

test('halaman admin tidak menggambar breadcrumb keduanya sendiri', function () {
    $pelanggar = [];

    foreach ($this->views as $path) {
        $isi = file_get_contents($path);
        if (! str_contains($isi, "@extends('layouts.cbt_admin')")) {
            continue;
        }
        if (preg_match('/<ol\b[^>]*class="[^"]*breadcrumb/', buang_komentar($isi))) {
            $pelanggar[] = basename($path);
        }
    }

    expect($pelanggar)->toBe([], 'Layout sudah punya satu bar breadcrumb; <ol class="breadcrumb"> di dalam konten berarti dua bar.');
});

test('halaman admin tidak menggambar judul header keduanya sendiri', function () {
    $pelanggar = [];

    foreach ($this->views as $path) {
        $isi = file_get_contents($path);
        if (! str_contains($isi, "@extends('layouts.cbt_admin')")) {
            continue;
        }
        // Pola lama: <h3 class="mb-0 font-bold ..."> yang isinya sama dengan @section('page-title').
        if (preg_match('/<h[123]\b[^>]*class="[^"]*(?:mb-0 font-bold|mb-1 font-bold)/', buang_komentar($isi))) {
            $pelanggar[] = basename($path);
        }
    }

    expect($pelanggar)->toBe([], "Judul halaman digambar layout dari section 'page-title'; h1-h3 font-bold di konten adalah judul kedua.");
});

test('satu halaman hanya punya satu bar header dan satu judul', function () {
    $this->actingAs($this->admin);

    foreach ([route('cbt.admin.cetak'), route('cbt.admin.dashboard')] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect(substr_count($html, 'class="cbt-page-header'))->toBe(1, $url)
            ->and($html)->not->toContain('sm:float-end mb-0 bg-transparent')
            ->and($html)->not->toContain('breadcrumb sm:');
    }
});

test('slot header halaman ter-render sebelum badan halaman', function () {
    $this->actingAs($this->admin);

    $html = $this->get(route('cbt.admin.cetak'))->assertOk()->getContent();

    $header = strpos($html, 'class="cbt-page-header');
    $badan = strpos($html, 'class="app-content');

    expect($header)->toBeInt()
        ->and($badan)->toBeInt()
        ->and($header)->toBeLessThan($badan)
        // Judul memang muncul beberapa kali di HTML (title, h3, breadcrumb) — yang
        // tidak boleh berulang adalah heading-nya: layout menyediakannya satu.
        ->and(preg_match_all('/<h[123]\b[^>]*>(?:(?!<\/h[123]>).)*Pusat Cetak Dokumen/is', $html))
        ->toBe(1, 'Judul halaman dipakai lagi oleh heading di badan halaman.');
});

test('token tombol dari string php tetap punya aturan css', function () {
    $this->actingAs($this->admin);

    $html = $this->get(route('cbt.admin.cetak'))->assertOk()->getContent();

    // Pusat Cetak kini memakai x-admin::button (Tailwind), jadi HTML tidak lagi membawa
    // token btn-*. Penjaga ini tetap berlaku untuk halaman yang masih merakit kelas
    // btn-* dari string PHP: setiap token yang muncul wajib punya aturan di CSS layout.
    $dipakai = array_unique(token_btn_dari($html));
    $yatim = array_values(array_filter(
        $dipakai,
        fn ($kelas) => preg_match('/\.'.preg_quote($kelas, '/').'(?![\w-])/', $this->css_layout) !== 1
    ));

    expect($yatim)->toBe([], 'Token tombol pada HTML ter-render tidak didefinisikan di CSS layout.')
        ->and($html)->toContain('Pengaturan Aplikasi');
});

test('pesan flash satu halaman hanya digambar sekali', function () {
    $this->actingAs($this->admin)->withSession(['success' => 'Alokasi waktu tersimpan.']);

    // alokasi_waktu dulu menggambar alert-success sendiri di atas _flash milik layout.
    $html = $this->get(route('cbt.admin.exam.alokasi.index'))->assertOk()->getContent();

    expect(substr_count($html, 'Alokasi waktu tersimpan.'))->toBe(1)
        ->and(substr_count($html, 'role="alert"'))->toBe(1);
});

test('pesan flash tidak disembunyikan di balik x-cloak', function () {
    // Komentar dibuang: docblock partial ini menyebut kedua pola yang diawasi
    // (x-cloak dan cbt-alert) sebagai hal yang justru tidak boleh ada.
    $flash = buang_komentar(file_get_contents(base_path('resources/views/partials/_flash.blade.php')));

    // Alpine datang dari CDN. Apa pun yang bergantung padanya untuk MENAMPILKAN
    // (x-cloak) hilang bersama CDN-nya; yang hanya bergantung untuk menutup, aman.
    expect($flash)->not->toContain('x-cloak')
        ->and($flash)->not->toContain('cbt-alert')
        ->and($flash)->toContain('aria-live');
});

test('layout siswa ikut merender pesan flash dan error validasi', function () {
    $siswaUser = User::create([
        'name' => 'Siswa Penjaga',
        'username' => 'siswa-penjaga',
        'email' => 'siswa-penjaga@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'siswa',
        'is_active' => true,
    ]);
    Student::create([
        'user_id' => $siswaUser->id,
        'nis' => '91234',
        'name' => 'Siswa Penjaga',
    ]);

    $html = $this->actingAs($siswaUser)
        ->withSession(['error' => 'Silakan pilih jadwal terlebih dahulu.'])
        ->get(route('cbt.siswa.dashboard'))
        ->assertOk()
        ->getContent();

    // Sebelum round ini layout siswa tidak meng-include partials._flash sama sekali.
    expect($html)->toContain('Silakan pilih jadwal terlebih dahulu.');

    // Halaman siswa tidak boleh menggambar kotaknya sendiri lagi.
    $akun = buang_komentar(file_get_contents(base_path('resources/views/cbt/siswa/akun.blade.php')));
    expect($akun)->not->toContain("session('success') ?: session('error')");
});

test('setiap kelas pesan flash ter-render tersedia di css yang dimuat halaman', function () {
    // Partial _flash memakai utilitas Tailwind, bukan kelas .cbt-alert milik backend.css,
    // supaya ia tetap bewarna di layout siswa yang tidak memuat backend.css. Konsekuensinya:
    // kelas baru di Blade tidak berarti apa-apa sampai bundel di-build ulang. Bundel yang
    // basi membuat pesan sukses kembali jadi teks polos — dan tidak ada test markup yang
    // menyadarinya, karena kelasnya memang ada di HTML.
    $this->actingAs($this->admin);

    $html = $this->withSession([
        'success' => 'Berhasil disimpan.',
        'warning' => 'Periksa kembali.',
        'error' => 'Gagal menyimpan.',
        'info' => 'Enam detik lagi.',
    ])->withViewErrors(['judul' => 'Judul wajib diisi.'])
        ->get(route('cbt.admin.exam.alokasi.index'))
        ->assertOk()
        ->getContent();

    preg_match_all('/<div role="alert"[^>]*class="([^"]*)"/s', $html, $blok);
    $token = [];
    foreach ($blok[1] as $isi) {
        foreach (preg_split('/\s+/', trim($isi)) as $t) {
            if ($t !== '' && $t !== 'border') {
                $token[$t] = true;
            }
        }
    }

    expect(array_keys($token))->not->toBeEmpty('Tidak ada pesan flash yang ter-render — test ini kehilangan artinya.');

    $bundel = css_bundel_vite();
    expect($bundel)->not->toBe('', 'public/build/manifest.json tidak menyelesaikan bundel CSS.');

    $hilang = [];
    foreach (array_keys($token) as $kelas) {
        // Titik, titik-dua, dan garis-miring di nama utilitas di-escape CSS
        // (.py-2\.5, .hover\:opacity-100, .dark\:bg-emerald-950\/40).
        $jarum = '.'.str_replace(['.', ':', '/'], ['\\.', '\\:', '\\/'], $kelas);
        if (! str_contains($this->css_layout, $jarum)) {
            $hilang[] = $kelas;
        }
    }

    expect($hilang)->toBe([], "Kelas flash tidak ada di CSS yang dimuat (sumber Blade berubah, `npm run build` belum dijalankan):\n".implode(', ', $hilang));
});

test('palet tombol aksi tidak lagi ditimpa per halaman', function () {
    $paletGlobal = ['btn-action', 'btn-action-edit', 'btn-action-delete', 'btn-action-warning', 'btn-action-magic', 'btn-action-info', 'btn-action-status', 'btn-action-danger', 'btn-action-success', 'btn-action-primary', 'btn-action-text'];

    foreach ($this->views as $path) {
        $isi = buang_komentar(file_get_contents($path));
        foreach ($paletGlobal as $kelas) {
            // Menimpa di <style> halaman membuat tombol yang sama tampil beda per layar.
            expect(preg_match('/\.'.preg_quote($kelas, '/').'(?![\w-])\s*[,{]/', $isi))
                ->toBe(0, basename($path).' mendefinisikan ulang .'.$kelas.' milik backend.css.');
        }
    }
});

test('slot header baru membawa utilitas tailwind sendiri', function () {
    $layout = file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));

    // Kelas slot kini hanya penanda; rupanya datang dari utilitas di elemen yang sama.
    foreach (slot_header_layout() as $bagian) {
        expect(preg_match('/class="'.$bagian.' [^"]*(flex|items|gap|text-|mt-)/', $layout))
            ->toBe(1, 'Slot .'.$bagian.' tidak membawa utilitas Tailwind pada elemennya.');
    }

    // Kelas yang sudah tidak dipakai di mana pun tidak boleh dibiarkan sebagai umpan.
    // Batas kata dipakai supaya `.cbt-table-admin` (kelas hidup) tidak terbaca
    // sebagai kebangkitan `.cbt-table` yang sudah mati.
    expect(preg_match('/\.cbt-table(?![\w-])/', $this->css_layout))->toBe(0, 'backend.css kembali mendefinisikan .cbt-table yang sudah tidak dipakai halaman mana pun.');
    expect(glob_all_views())->not->toBeEmpty();
});

/**
 * Nama slot yang benar-benar dibaca layout dari bar judulnya.
 * Daftarnya dipotong dari file layout supaya menambah slot di layout tanpa CSS
 * ikut tertangkap, bukan cuma keempat nama yang terlintas saat menulis test ini.
 */
function slot_header_layout(): array
{
    $layout = file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));

    $awal = strpos($layout, 'class="cbt-page-header');
    $akhir = strpos($layout, 'class="app-content');
    expect($awal)->not->toBeFalse()->and($akhir)->toBeInt();

    $bar = substr($layout, $awal, $akhir - $awal);
    preg_match_all("/(?:@hasSection|@yield|@section)\(\s*'([a-z-]+)'/", $bar, $m);

    // 'page-title'/'page-icon'/'breadcrumbs' adalah slot teks, bukan kelas yang butuh aturan sendiri.
    $butuhCss = ['page-header-grid', 'page-header-side', 'page-meta', 'page-actions', 'page-subtitle'];

    return array_values(array_intersect($butuhCss, array_unique($m[1])));
}

test('penutup direktif blade tidak pernah menempel pada kata', function () {
    // Blade hanya mengenali direktif yang tanda `@`-nya tidak didahului karakter kata
    // (\B@). `... Template Rubrik@endsection` karena itu dibiarkan apa adanya: teks
    // "@endsection" tercetak di halaman dan buffer yang membuka section itu tidak
    // pernah ditutup — dua-duanya diam, tidak ada test markup yang merah.
    // Regresi ini benar-benar terjadi di round ini dan hanya ketahuan dari test berstatus risky.
    $semua = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views')));
    foreach ($it as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
            $semua[] = $f->getPathname();
        }
    }

    $pelanggar = [];
    foreach ($semua as $path) {
        if (preg_match('/[A-Za-z0-9_]@(end[A-Za-z]*|show|stop|append|overwrite|slot)/', file_get_contents($path), $m)) {
            $pelanggar[] = basename($path).' → '.trim($m[0]);
        }
    }

    expect($pelanggar)->toBe([], "Direktif Blade menempel pada kata sebelumnya sehingga tidak ter-compile:\n".implode("\n", $pelanggar));
});

test('halaman yang mengisi slot header memang menaruh isinya di bar header', function () {
    $this->actingAs($this->admin);

    $layout = file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));

    $pemakai = [];
    foreach ($this->views as $path) {
        if (preg_match("/@section\('(page-actions|page-meta)'/", file_get_contents($path))) {
            $pemakai[] = basename($path);
        }
    }

    // Jaga-jaga bila slot ini sampai kehilangan konsumennya, penjaga di bawah jadi omong kosong.
    expect($pemakai)->not->toBeEmpty();

    // Layout membungkus tiap slot dengan <div> bernama sama; kalau salah satu
    // @hasSection hilang, halaman yang mengisinya diam-diam tidak menampilkan apa pun.
    foreach (['page-meta', 'page-actions'] as $slot) {
        expect(preg_match("/<div class=\"$slot [^\"]*\">@yield\('$slot'\)/", $layout))
            ->toBe(1, 'Layout tidak lagi merender slot '.$slot.'.');
    }

    // Dan satu render nyata: tombol aksi Dashboard Duplikasi jatuh di bar header,
    // bukan terulang di badan halaman.
    $html = $this->get(route('cbt.quality.duplikasi'))->assertOk()->getContent();
    $slot = strpos($html, 'class="page-actions ');
    expect($slot)->toBeInt()
        ->and($slot)->toBeLessThan(strpos($html, 'class="app-content'));
});

test('judul dan subjudul dinamis ditulis lewat bentuk blok supaya ter-escape', function () {
    // Bentuk string `@section('title', $var)` di-echo MENTAH oleh @yield, baik di
    // <title> maupun di <h3>/<p> bar header. Judul jadwal ujian, kode bank, dan
    // nama sekolah semuanya berasal dari basis data — satu `</title><img onerror=…`
    // di nama jadwal cukup untuk membobol chrome halaman. Bentuk blok memaksa
    // penulisnya memakai {{ }} yang melarikan nilai.
    $pelanggar = [];

    foreach ($this->views as $path) {
        $isi = buang_komentar(file_get_contents($path));
        if (preg_match("/@section\('(title|page-title|page-subtitle|breadcrumbs)',[^)]*\\\$/", $isi, $m)) {
            $pelanggar[] = basename($path).' → '.$m[0];
        }
    }

    expect($pelanggar)->toBe([], "Section chrome berupa string yang menyisipkan variabel (di-echo tanpa escape):\n".implode("\n", $pelanggar));
});

test('radio sumber butir di modal tampil sebagai tombol tersegmentasi, bukan radio telanjang', function () {
    // Radio asli disembunyikan `sr-only` dan labelnya bereaksi lewat `peer-checked:`.
    // Tanpa pola ini input radionya tampil telanjang di samping labelnya.
    $detail = file_get_contents(base_path('resources/views/cbt/kartusoal/detail.blade.php'));
    expect($detail)->toContain('peer-checked:')
        ->and($detail)->toContain('sr-only')
        ->and($detail)->not->toContain('btn-check');
});

test('judul halaman tidak diulang sebagai heading di dalam kontennya sendiri', function () {
    // Penjaga h1–h3 + font-bold di atas hanya mengenali POLA kelas judul lama, jadi
    // `<h4 class="m-0 fw-bold">Pusat Cetak Dokumen</h4>` lolos sementara layout sudah
    // mencetak judul yang sama di bar header. Yang diuji di sini isinya, bukan kelasnya:
    // halaman yang menulis @section('page-title', 'X') tidak boleh mengulang X sebagai
    // heading di badan halaman — versi pendek judulnya pun ikut ditangkap (Pusat Cetak).
    $pelanggar = [];

    foreach ($this->views as $path) {
        $isi = buang_komentar(file_get_contents($path));
        if (! preg_match("/@section\\('page-title',\\s*'([^']{6,})'\\s*\\)/", $isi, $m)) {
            continue;
        }
        $judul = trim($m[1]);
        // Potongan pertama sebelum kata sambung: "Pusat Cetak Dokumen Ujian Resmi" → "Pusat Cetak".
        $pendek = trim(explode(' ', $judul)[0].' '.(explode(' ', $judul)[1] ?? ''));

        preg_match_all('/<h[1-6]\b[^>]*>(?:(?!<\/h[1-6]>).)*<\/h[1-6]>/is', $isi, $heading);
        foreach ($heading[0] as $h) {
            $teks = trim(preg_replace('/\s+/', ' ', strip_tags($h)));
            $samaLaras = $judul === '' ? false : str_starts_with(mb_strtolower($teks), mb_strtolower($pendek));
            if (! $samaLaras) {
                continue;
            }
            $pelanggar[] = basename($path).' → '.$teks.' (page-title: '.$judul.')';
        }
    }

    expect($pelanggar)->toBe([], "Judul sudah digambar layout dari slot page-title:\n".implode("\n", $pelanggar));
});

test('pusat cetak menaruh judulnya satu kali dan aksinya di bar header', function () {
    $this->actingAs($this->admin);

    $html = $this->get(route('cbt.admin.cetak'))->assertOk()->getContent();

    $header = strpos($html, 'class="cbt-page-header');
    $badan = strpos($html, 'class="app-content');
    $aksi = strpos($html, 'class="page-actions ');

    expect($header)->toBeInt()
        ->and($aksi)->toBeInt('Tombol Pusat Cetak tidak lagi masuk slot page-actions layout.')
        ->and($aksi)->toBeLessThan((int) $badan, 'Bar aksi halaman ada di bawah judul, bukan di badan konten.')
        // Delapan dokumen, satu kartu per dokumen, dan tidak ada judul kedua.
        // Kartunya kini grid Tailwind (bukan .cbt-card seperti versi Bootstrap),
        // jadi yang dihitung penanda strukturalnya: satu <a aria-label="Buka …"> per dokumen.
        ->and(preg_match_all('/aria-label="Buka /', $html))->toBe(8)
        ->and(preg_match_all('/<h[1-6]\b[^>]*>(?:(?!<\/h[1-6]>).)*Pusat Cetak/is', $html))->toBe(1);
});

test('halaman tidak mendaftar ulang store Alpine milik layout', function () {
    // Layout mendaftarkan 'modals' (dengan show() + penutup ESC) dan 'collapse'.
    // Halaman yang memanggil Alpine.store(nama, {...}) untuk nama yang sama
    // MENGGANTIKAN store itu — pendaftarannya jalan belakangan (script halaman
    // ada di bawah) dan bentuk lamanya tidak punya show(), jadi pemanggil
    // $store.modals.show() di halaman itu mati tanpa suara.
    $pelanggar = [];

    foreach ($this->views as $path) {
        $isi = buang_komentar(file_get_contents($path));
        if (preg_match("/Alpine\.store\(\s*'(modals|collapse)'\s*,/", $isi, $m)) {
            $pelanggar[] = basename($path).' → Alpine.store(\''.$m[1].'\', {…})';
        }
    }

    expect($pelanggar)->toBe([], "Store layout ditimpa oleh halaman:\n".implode("\n", $pelanggar));
});

test('pengumuman menaruh aksinya di bar header dan merakit URL dari nama rute', function () {
    $this->actingAs($this->admin);

    $html = $this->get(route('cbt.pengumuman.index'))->assertOk()->getContent();

    $aksi = strpos($html, 'class="page-actions ');
    $badan = strpos($html, 'class="app-content');
    expect($aksi)->toBeInt('Tombol Pengumuman tidak lagi masuk slot page-actions layout.')
        ->and($badan)->toBeInt()
        ->and($aksi)->toBeLessThan((int) $badan, 'Bar aksi halaman ada di bawah judul, bukan di badan konten.');

    // Kedua tombolnya benar-benar mendarat di bar header (potongan antara slot aksi
    // dan badan), bukan sekadar ada di suatu tempat pada halaman.
    $bar = substr($html, (int) $aksi, (int) $badan - (int) $aksi);
    expect(substr_count($bar, 'Muat Ulang'))->toBe(1)
        ->and(substr_count($bar, 'Tulis Pengumuman'))->toBe(1);

    // URL AJAX datang dari route(): kalau masih dirakit dari prefix string, satu
    // perubahan prefix rute membuat semua aksi (simpan, komentar, balasan, mention) 404.
    expect($html)->not->toContain('BASE_URL')
        ->and($html)->toContain('/cbt/pengumuman/getComments')
        ->and($html)->toContain('/cbt/pengumuman/search-users')
        ->and($html)->toContain('/cbt/pengumuman/__ID__');
});

test('slot aksi pengumuman menyusut sesuai peran', function () {
    // Tombol kini tinggal di dalam @section('page-actions') yang berisi @if($isAdmin).
    // Kalau isinya ditulis sebagai string (`@section('page-actions', '…')`) logikanya
    // hilang begitu saja, dan guru/pengawas melihat tombol admin.
    $guru = User::create([
        'name' => 'Guru Chrome', 'username' => 'guru-chrome',
        'email' => 'guru-chrome@sekolah.sch.id', 'password' => bcrypt('secret'),
        'role' => 'guru', 'is_active' => true,
    ]);
    $this->actingAs($guru);

    Announcement::create([
        'user_id' => $guru->id,
        'body' => 'Teks pengumuman uji chrome.',
        'audience' => ['guru'],
    ]);

    // View dirender langsung dengan feed yang dirakit sendiri: jalur controller memakai
    // JSON_LENGTH() yang hanya ada di MariaDB, jadi feed peran non-admin tidak bisa
    // dirender lewat sqlite tanpa melewati query tersebut.
    $feed = Announcement::with('author')->withCount(['rootComments as comments_count'])->get();

    $render = fn (bool $isAdmin, bool $isPengawas): string => view('pengumuman.index', [
        'pengumumans' => $feed,
        'kelas' => collect(),
        'isAdmin' => $isAdmin,
        'isPengawas' => $isPengawas,
        // Partial flash layout membaca $errors — biasanya dibagikan middleware request.
        'errors' => new ViewErrorBag,
    ])->render();

    foreach (['guru' => [false, false], 'pengawas' => [false, true], 'admin' => [true, false]] as $nama => [$admin, $pengawas]) {
        $html = $render($admin, $pengawas);

        $aksi = strpos($html, 'class="page-actions ');
        $badan = strpos($html, 'class="app-content');
        expect($aksi)->toBeInt($nama.': slot page-actions hilang.')
            ->and($badan)->toBeInt();

        $bar = substr($html, (int) $aksi, (int) $badan - (int) $aksi);
        // Catatan: toContain() variadic — argumen kedua dibaca sebagai jarum lain, bukan pesan.
        expect($bar)->toContain('Muat Ulang')
            ->and(substr_count($bar, 'Tulis Pengumuman'))->toBe($admin ? 1 : 0, $nama.': tombol admin bocor ke bar header.');

        // Kelola per butir, modal tulis, dan laci komentar mengikuti peran yang sama.
        expect(substr_count($html, 'onclick="hapusPost('))->toBe($admin ? 1 : 0, $nama.': tombol hapus per butir salah.')
            ->and(str_contains($html, 'id="pengumumanModal"'))->toBe($admin, $nama.': modal tulis salah tampil.')
            ->and(str_contains($html, 'id="komentarModal"'))->toBe(! $pengawas, $nama.': modal komentar salah tampil.');
    }
});

test('skrip pengumuman tetap hidup saat CDN Tribute.js tidak datang', function () {
    // tribute.min.js dimuat dari CDN. `new Tribute(...)` yang tidak terjaga melempar
    // ReferenceError dan menghentikan sisa blok <script> — termasuk window.toggleComments,
    // jadi laci komentar (satu-satunya jalan membaca komentar) ikut mati.
    $isi = buang_komentar(file_get_contents(base_path('resources/views/pengumuman/index.blade.php')));

    $penjaga = strpos($isi, "typeof Tribute === 'function'");
    $bangun = strpos($isi, 'new Tribute(');
    expect($penjaga)->toBeInt('Konstruksi Tribute tidak lagi dijaga terhadap kegagalan CDN.')
        ->and($bangun)->toBeInt()
        ->and($penjaga)->toBeLessThan((int) $bangun)
        // Handler laci komentar masih didefinisikan sesudah blok itu.
        ->and($isi)->toContain('window.toggleComments');

    // Kulit dropdown sekarang dimiliki halaman sendiri (tribute.css CDN tidak dimuat lagi):
    // buangnya tanpa menyalin .no-match/max-width membuat baris "tidak cocok" terasa bisa diklik.
    expect($isi)->not->toContain('tribute.css')
        ->and($isi)->toMatch('/\.tribute-container li\.no-match/');
});

test('setiap kelas pada layar yang dirapikan ke gaya rumah punya aturan css yang dimuat layout admin', function () {
    // Layar-layar ini ditulis ulang mengikuti gaya CI4: .row/.col-xl-3/.icon-box/.bg-light-*
    // plus blok <style> per halaman. Sebagian memang terdefinisi (backend.css punya
    // lapisan kompatibel Bootstrap), sebagian tidak — dan yang TIDAK terdefinisi inilah
    // yang membuat satu halaman terlihat berbeda dari halaman admin lain.
    $pola_target = [
        '/views/cbt/cetak/',
        '/cbt/admin/cetak.blade.php',
        '/views/pengumuman/',
        '/cbt/admin/master/guru.blade.php',
        '/cbt/admin/master/siswa.blade.php',
    ];

    $target = array_values(array_filter(
        glob_all_views(),
        function ($p) use ($pola_target): bool {
            $rel = str_replace('\\', '/', $p);

            foreach ($pola_target as $pola) {
                if (str_contains($rel, $pola)) {
                    return true;
                }
            }

            return false;
        }
    ));

    expect($target)->not->toBeEmpty('Penjaga ini jadi omong kosong kalau tidak ada layar yang diperiksa.');

    $yatim = [];
    foreach ($target as $path) {
        $isi = buang_komentar(file_get_contents($path));
        foreach (kelas_dari($isi) as $kelas) {
            if ($kelas === 'ri' || str_starts_with($kelas, 'ri-') || str_starts_with($kelas, 'x-') || $kelas === 'katex') {
                continue; // ikon & KaTeX dari CDN, atribut Alpine bukan kelas gaya
            }
            if ($kelas === 'is-active' || $kelas === 'is-disabled') {
                continue; // penanda keadaan pager untuk JS; gayanya kini utilitas Tailwind
            }
            if ($kelas === 'avatar-img') {
                continue; // penanda foto fallback untuk JS; rupanya dari utilitas Tailwind
            }
            if (preg_match('/\.'.preg_quote($kelas, '/').'(?![\w-])\s*[,{]/', $isi) === 1) {
                continue; // halaman mendefinisikan kelasnya sendiri lewat <style> (CSS cetak)
            }
            // `dipakai_sebagai_selector()` sudah menguji token utuh di JS publik; pencocokan
            // substring (`.small` di dalam `e.smallCaps` milik docx/mammoth) membuat penjaga
            // ini buta terhadap kelas Bootstrap yang memang tidak punya aturan.
            if (dipakai_sebagai_selector($isi, $kelas)) {
                continue; // hook selector, bukan gaya
            }
            if (! kelas_punya_aturan($this->css_layout, $kelas)) {
                $yatim[] = basename($path).' → .'.$kelas;
            }
        }
    }

    expect($yatim)->toBe([], implode("\n", $yatim));
});

/** Token kelas dari atribut class — `:class` Alpine sengaja tidak ikut terbaca. */
function kelas_dari(string $isi): array
{
    $token = [];
    preg_match_all('/(?<![:\w-])class="([^"]*)"/', $isi, $m);
    foreach ($m[1] as $attr) {
        foreach (preg_split('/\s+/', trim((string) $attr)) as $t) {
            if ($t !== '' && preg_match('/^[a-zA-Z][a-zA-Z0-9_:.\[\]\/%()-]*$/', $t)) {
                $token[] = $t;
            }
        }
    }

    return array_values(array_unique($token));
}

/**
 * Apakah selektor kelas ada di CSS? Tailwind mengescape karakter varian (`hover\:`)
 * tapi menulis kombinator apa adanya, jadi kedua bentuk diterima.
 */
function kelas_punya_aturan(string $css, string $kelas): bool
{
    foreach ([$kelas, preg_replace_callback('/[^a-zA-Z0-9_-]/', fn (array $c): string => '\\'.$c[0], $kelas)] as $selektor) {
        if (preg_match('/\.'.preg_quote((string) $selektor, '/').'(?![\w-])/', $css) === 1) {
            return true;
        }
    }

    return false;
}
