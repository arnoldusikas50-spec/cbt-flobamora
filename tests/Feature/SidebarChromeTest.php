<?php

use App\Models\User;
use App\Support\StaffMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Penjaga chrome sidebar
|--------------------------------------------------------------------------
| Kelas cacat yang dijaga di sini tidak melempar apa pun: submenu yang disembunyikan
| permanen di mode mini, label yang hilang tanpa title, grup yang hanya berupa tombol,
| tombol keluar yang menunjuk id milik partial lain, atau panah yang berputar ke arah
| yang salah. Halamannya tetap 200 dan test markup biasa tetap hijau. Yang dibaca
| pengguna cuma sidebar yang setengah mati.
|
| Karena itu file ini menggugat tiga hal sekaligus:
|   1. StaffMenu::tautanAktif() — halaman bersarang harus tetap menandai menu induknya;
|   2. HTML yang benar-benar dirender — title, aria-current, details native, dan
|      referensi id yang benar-benar ada (aria-labelledby/aria-controls yang menggantung
|      sama bisunya dengan getElementById yang kosong);
|   3. backend.css — aturan yang dipakai Blade dan aturan yang tidak dipakai lagi harus
|      bergerak bersama. Kelas .app-sidebar.mini misalnya, sejak state dipindah ke <html>
|      tidak ada lagi yang memproduksinya; aturan untuk kelas itu lolos dari test apa pun
|      sampai dibaca sebagai teks.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Penjaga Sidebar',
        'username' => 'penjaga-sidebar',
        'email' => 'penjaga-sidebar@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    // Komentar dibuang: teks penjelas menyebut pola lama yang sedang diawasi
    // (`:has(.app-sidebar.mini)`, `rotate(90deg)`) dan akan dibaca sebagai selektor.
    $this->css = preg_replace(
        '/\/\*.*?\*\//s',
        '',
        file_get_contents(base_path('public/assets/app/css/backend.css'))
    );
});

/** Potong <aside> sidebar dari sebuah respons supaya test tidak ikut membaca isi halaman. */
function sidebarEkstrak(TestResponse $respon): string
{
    $html = $respon->getContent();

    expect(preg_match('/<aside[^>]*class="app-sidebar.*?<\/aside>/s', $html, $m))->toBe(1, 'Sidebar tidak ter-render di halaman ini.');

    return $m[0];
}

/** Semua selektor yang menyembunyikan sesuatu — dipakai untuk menuntut gerbang hover/fokus. */
function sidebarBlok(string $css): array
{
    preg_match_all('/([^{}]+)\{([^{}]*)\}/s', $css, $pasang, PREG_SET_ORDER);

    $blok = [];
    foreach ($pasang as $p) {
        // Buang komentar agar teks penjelas tidak dihitung sebagai selektor.
        $selektor = trim(preg_replace('/\/\*.*?\*\//s', '', $p[1]));
        if ($selektor !== '' && ! str_starts_with($selektor, '@')) {
            $blok[$selektor] = $p[2];
        }
    }

    return $blok;
}

// ── 1. Penanda halaman bersarang ─────────────────────────────────────────────

test('tautan menu induk tetap aktif di halaman bersarang, dan kecocokan terpanjang menang', function () {
    $seksi = [[
        'header' => 'H',
        'items' => [
            ['label' => 'Ujian Praktik', 'link' => 'https://x.test/cbt/praktik'],
            ['label' => 'Grup', 'children' => [
                ['label' => 'Template Rubrik', 'link' => 'https://x.test/cbt/praktik/templates'],
            ]],
        ],
    ]];

    // Persis.
    expect(StaffMenu::tautanAktif($seksi, 'cbt/praktik'))
        ->toBe('https://x.test/cbt/praktik');

    // Bersarang: dulu perbandingan persis membuat seluruh sidebar kehilangan konteks
    // di layar detail — tidak ada item aktif dan grup induknya tertutup.
    expect(StaffMenu::tautanAktif($seksi, 'cbt/praktik/templates'))
        ->toBe('https://x.test/cbt/praktik/templates');

    expect(StaffMenu::tautanAktif($seksi, 'cbt/praktik/templates/7/edit'))
        ->toBe('https://x.test/cbt/praktik/templates');

    // Awalan kata bukan awalan jalur: /cbt/praktik tidak boleh mengklaim /cbt/praktik-2026.
    expect(StaffMenu::tautanAktif($seksi, 'cbt/praktik-2026'))->toBeNull();
    expect(StaffMenu::tautanAktif($seksi, ''))->toBeNull();
});

// ── 2. HTML yang dirender ────────────────────────────────────────────────────

test('setiap baris menu punya title dan tidak ada satu pun tautan mati', function () {
    $aside = sidebarEkstrak($this->actingAs($this->admin)->get(route('cbt.admin.dashboard')));

    preg_match_all('/<(a|summary)\b([^>]*)>/i', $aside, $baris, PREG_SET_ORDER);

    expect($baris)->not->toBeEmpty();

    $punyaTautan = 0;
    foreach ($baris as $b) {
        if (! str_contains($b[2], 'sidebar-nav-link')) {
            continue;
        }

        expect($b[2])->toMatch('/\stitle="[^"]+"/', "Baris menu tanpa title tidak bisa dibaca di mode 70px:\n".$b[0]);

        if ($b[1] === 'a') {
            $punyaTautan++;
        }
    }

    // '#' = nama route-nya tidak ada; menu yang terlihat tapi jatuh ke halaman yang sama.
    expect($aside)->not->toContain('href="#"');
    expect($punyaTautan)->toBeGreaterThan(20);
});

test('submenu memakai details/summary native, bukan toggle Alpine dari CDN', function () {
    $aside = sidebarEkstrak($this->actingAs($this->admin)->get(route('cbt.admin.dashboard')));

    $jumlahGrup = substr_count($aside, '<details');
    $jumlahSubmenu = substr_count($aside, 'class="sidebar-submenu"');

    expect($jumlahGrup)->toBeGreaterThan(3);
    expect($jumlahSubmenu)->toBe($jumlahGrup, 'Setiap submenu harus dibungkus <details> sendiri.');

    // x-show tanpa Alpine = konten tidak pernah digambar (x-cloak) atau menggantung
    // selamanya; openSub juga meninggalkan seluruh grup tertutup saat CDN mati.
    expect($aside)->not->toContain('openSub');
    expect($aside)->not->toContain('x-show="openSub"');
});

test('item aktif ditandai aria-current dan grup induknya terbuka otomatis', function () {
    $halaman = $this->actingAs($this->admin)->get(route('cbt.admin.master.guru.index'));
    $aside = sidebarEkstrak($halaman);

    expect(substr_count($aside, 'aria-current="page"'))->toBe(1, 'Tepat satu tautan yang menjadi halaman sekarang.');

    // Grup 'Data Umum' harus terbuka sendiri; tanpa itu item aktif tersembunyi di
    // dalam <details> tertutup dan pengguna tidak tahu ia sedang berada di mana.
    expect($aside)->toMatch('/<details[^>]*\bopen\b/', 'Grup induk item aktif harus terbuka sendiri.');

    $tautanGuru = preg_quote(route('cbt.admin.master.guru.index'), '/');
    expect($aside)->toMatch('/<a href="'.$tautanGuru.'"[^>]*aria-current="page"/');
});

test('penanda seksi dan aria-controls menunjuk elemen yang benar-benar ada', function () {
    $halaman = $this->actingAs($this->admin)->get(route('cbt.admin.dashboard'));
    $html = $halaman->getContent();
    $aside = sidebarEkstrak($halaman);

    // aria-labelledby/aria-controls yang menggantung tidak menimbulkan error apa pun —
    // hanya pembaca layar yang berhenti menyebut nama kelompoknya.
    preg_match_all('/aria-(?:labelledby|controls)="([^"]+)"/', $aside, $rujukan);

    expect($rujukan[1])->not->toBeEmpty();

    foreach (array_unique($rujukan[1]) as $id) {
        expect($html)->toMatch('/\sid="'.preg_quote($id, '/').'"/', "Rujukan aria->$id menunjuk elemen yang tidak pernah dibuat.");
    }

    // Tombol togglenavbar dan aside saling menunjuk lintas partial: rujukan ini mati
    // begitu salah satu sisi diganti, dan tidak ada test markup biasa yang menyadarinya.
    expect($html)->toContain('aria-controls="app-sidebar"');
    expect($aside)->toMatch('/<aside[^>]*\sid="app-sidebar"/');
});

test('keluar sistem adalah form POST mandiri, bukan rujukan id ke partial lain', function () {
    $aside = sidebarEkstrak($this->actingAs($this->admin)->get(route('cbt.admin.dashboard')));

    expect($aside)->not->toContain('navbar-logout-form');

    $pola = '/<div class="sidebar-footer">\s*<form action="'.preg_quote(route('logout'), '/').'" method="POST"/';
    expect($aside)->toMatch($pola);

    // Form tanpa CSRF ditolak 419 — tombol keluar tampak hidup lalu gagal begitu diklik.
    expect($aside)->toMatch('/name="_token"/');

    // Di luar .sidebar-scroll: menu yang panjang tidak boleh menyeret tombol keluar
    // pergi ke bawah layar.
    $akhirScroll = strpos($aside, '</div>', strpos($aside, 'class="sidebar-scroll"'));
    expect(strpos($aside, 'sidebar-footer'))->toBeGreaterThan(
        $akhirScroll,
        'Logout masih berada di dalam area gulir.'
    );
});

// ── 3. CSS harus bergerak bersama Blade ─────────────────────────────────────

test('mode mini tidak pernah mengubur submenu tanpa gerbang hover/fokus', function () {
    foreach (sidebarBlok($this->css) as $selektor => $isi) {
        if (! str_contains($isi, 'display: none') || ! str_contains($selektor, 'sidebar-submenu')) {
            continue;
        }

        expect(str_contains($selektor, ':not(:hover)'))->toBeTrue(
            "Submenu disembunyikan permanen ({$selektor}) — seluruh layar di dalam grup tidak bisa dibuka selama mini aktif."
        );
        expect(str_contains($selektor, ':not(:focus-within)'))->toBeTrue(
            'Grup harus bisa dibuka dengan keyboard, bukan hanya dengan kursor.'
        );
    }

    expect($this->css)->toMatch('/html\.sidebar-mini \.app-sidebar \{/', 'Kelas mini tidak lagi dipasang di <html>.');

    // Kelas lama tidak ada yang memproduksi lagi: aturannya cuma jadi bangkai.
    expect($this->css)->not->toMatch('/\.app-sidebar\.mini(?![-a-z])/');
    expect($this->css)->not->toContain('sidebar-collapsed');
    expect($this->css)->not->toContain(':has(');
    expect($this->css)->not->toContain('--sidebar-mini-hover-width');
});

test('panah grup menunjuk ke arah submenunya', function () {
    $navbar = file_get_contents(base_path('resources/views/partials/navbar.blade.php'));
    $sidebar = file_get_contents(base_path('resources/views/partials/sidebar.blade.php'));

    expect($sidebar)->toContain('bi-chevron-down');
    expect($sidebar)->not->toContain('bi bi-chevron-left');

    // Tertutup = kanan (-90deg dari glif bawah), terbuka = bawah. 90deg memutar panah
    // ke atas: disclosure yang sedang dibuka justru menunjuk ke arah yang salah.
    expect($this->css)->toMatch('/summary\.sidebar-nav-link \.nav-chevron \{\s*transform: rotate\(-90deg\)/s');
    expect($this->css)->toMatch('/details\[open\] > summary\.sidebar-nav-link \.nav-chevron \{\s*transform: rotate\(0deg\)/s');
    expect($this->css)->not->toMatch('/\.nav-chevron \{[^}]*rotate\(90deg\)/');

    // state mini tidak lagi diikat di <aside>.
    expect($sidebar)->not->toContain("'mini': sidebarMini");
    expect($navbar)->not->toContain('aria-label="Toggle Sidebar"');
});

test('ikon toggle memakai media query yang sama dengan ambang sidebar', function () {
    $navbar = file_get_contents(base_path('resources/views/partials/navbar.blade.php'));

    // x-show="window.matchMedia(...)" dievaluasi sekali saat Alpine init, jadi ikon
    // tidak ikut berubah saat jendela di-resize — dan keduanya sempat tampil sebelum
    // Alpine jalan. Kelas CSS murni tidak punya dua masalah itu. Yang digugat adalah
    // atributnya pada elemen <i>, bukan kalimat penjelas di komentar Blade.
    expect($navbar)->not->toMatch('/<i\b[^>]*x-show=[^>]*matchMedia/', 'Ikon toggle masih dipilih lewat x-show(matchMedia).');
    expect($navbar)->toMatch('/<i\b[^>]*class="bi bi-grid-fill sidebar-toggle-icon-mini"/');
    expect($navbar)->toMatch('/<i\b[^>]*class="bi bi-list sidebar-toggle-icon-drawer"/');

    // Ambangnya harus sama dengan titik transisi sidebar (992px), bukan lg Tailwind.
    expect($this->css)->toMatch('/\.sidebar-toggle-icon-mini \{\s*display: none/s');
    expect($this->css)->toMatch('/@media \(min-width: 992px\)[^}]*\.sidebar-toggle-icon-mini \{\s*display: inline-block/s');
});

test('preferensi mini dipasang sebelum body dan bertahan lintas navigasi', function () {
    $layout = file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));

    $head = strpos($layout, '</head>');
    $pembaca = strpos($layout, "localStorage.getItem('cbt:sidebar-mini')");

    expect($pembaca)->not->toBeFalse('Tidak ada pembaca preferensi mini sama sekali.');
    expect($pembaca)->toBeLessThan($head, 'Preferensi dibaca setelah </head>: sidebar sempat tergambar lebar penuh.');

    // State dibaca dari <html>, lalu ditulis kembali + disimpan. x-data yang selalu
    // mulai dari false membuat tombol perkecil tereset di setiap klik menu.
    expect($layout)->toMatch("/sidebarMini: document\.documentElement\.classList\.contains\('sidebar-mini'\)/");
    expect($layout)->toContain("\$watch('sidebarMini'");
    expect($layout)->toContain("classList.toggle('sidebar-mini'");
    expect($layout)->toContain("localStorage.setItem('cbt:sidebar-mini'");
});

test('pencarian navbar hanya memuat tautan yang tersedia untuk peran staf', function (string $role) {
    $this->admin->update(['role' => $role, 'name' => 'Nama "A" <test> & Co']);
    $this->actingAs($this->admin);
    $html = view('partials.navbar')->render();
    preg_match('/x-data="([^"]+)"/', $html, $attribute);
    $expression = html_entity_decode($attribute[1], ENT_QUOTES | ENT_HTML5);
    expect(preg_match("/^backendNavbar\\(JSON\\.parse\\('(.*)'\\)\\)$/s", $expression, $encoded))->toBe(1);
    $json = json_decode('"'.$encoded[1].'"', true, 512, JSON_THROW_ON_ERROR);
    $items = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    $expected = [];
    foreach (StaffMenu::for($this->admin) as $section) {
        foreach ($section['items'] as $item) {
            foreach (empty($item['children']) ? [$item] : $item['children'] as $link) {
                $expected[] = $link['link'];
            }
        }
    }
    expect(array_column($items, 'url'))->toBe($expected)
        ->and($html)->toContain('Nama &quot;A&quot; &lt;test&gt; &amp; Co')
        ->not->toContain('Nama "A" <test>', 'Cari menu, siswa, jadwal', 'navbar-icon-dot');
})->with(['admin', 'guru', 'panitia', 'pengawas']);

test('panel navbar memakai state Alpine tunggal dan rujukan aksesibel tanpa dropdown Bootstrap', function () {
    $this->actingAs($this->admin);
    $html = view('partials.navbar')->render();
    foreach (['navbar-search-results', 'navbar-appearance-panel', 'navbar-notifications', 'navbar-user-menu'] as $id) {
        expect($html)->toContain('id="'.$id.'"', 'aria-controls="'.$id.'"');
    }
    expect($html)->toContain('togglePanel(', 'closePanel(true)', 'focusSearchResult(', 'x-text="item.label"', '@focusin.window="if (!$el.contains($event.target)) closePanel()"')
        ->not->toMatch('/class="[^"]*\bdropdown-menu(?:\s|"|\b-end)/')
        ->not->toContain('aria-live="polite"');
    expect($html)->toMatch('/id="theme-toggle"/')
        ->toMatch('/id="appearance-toggle"/')
        ->toContain('method="POST"', 'name="_token"');
});

test('laci mobile mengelola fokus dan menu tidak mewarisi indentasi daftar bawaan', function () {
    $layout = file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));
    $sidebar = file_get_contents(base_path('resources/views/partials/sidebar.blade.php'));
    expect($sidebar)->toContain(':inert="!desktopSidebar && !mobileSidebarOpen"', '@keydown.tab="trapSidebarFocus($event)"', 'id="sidebar-close"')
        ->not->toContain(':aria-hidden=');
    expect($layout)->toContain('@keydown.escape.window="mobileSidebarOpen = false"', "'overflow-hidden': mobileSidebarOpen");
    expect($this->css)->toMatch('/\.sidebar-scroll nav > ul\s*\{[^}]*padding:\s*0;/s');
    expect($this->css)->toMatch('/@media \(min-width: 992px\)\s*\{\s*html\.sidebar-mini/s');
});

test('logo mini terpusat tanpa mengubah jarak brand saat sidebar diperlebar', function () {
    $selector = 'html.sidebar-mini .app-sidebar:not(:hover):not(:focus-within) .sidebar-brand-wrap';
    $blocks = sidebarBlok($this->css);

    expect(file_get_contents(base_path('resources/views/partials/sidebar.blade.php')))
        ->toContain('class="flex min-w-0 flex-1 items-center gap-x-3"');
    expect($blocks[$selector])->toContain('padding-right: 0;', 'padding-left: 0;');
    expect($blocks[$selector.' > a'])->toContain('justify-content: center;', 'gap: 0;');
    expect($this->css)->not->toContain('html.sidebar-mini .app-sidebar .sidebar-brand-wrap {');
});

test('header dan konten berbagi gutter tanpa padding bertumpuk', function () {
    $html = $this->actingAs($this->admin)->get(route('cbt.admin.master.guru.index'))->assertOk()->getContent();
    expect($html)->toContain('class="app-content"', 'aria-label="Jejak halaman"')
        ->not->toContain('class="app-content px-3', 'class="w-full px-[0.75rem]"');
    $header = strpos($html, 'class="cbt-page-header');
    expect(strpos($html, 'aria-label="Jejak halaman"', $header))->toBeLessThan(strpos($html, '<h3>', $header));
    expect($this->css)->toMatch('/\.cbt-page-header\s*\{[^}]*var\(--shell-gutter\)/s')
        ->toMatch('/\.app-content\s*\{[^}]*var\(--shell-gutter\)/s');
});
