<?php

use App\Http\Controllers\Master\TeacherController;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Penjaga layar Direktori Data Guru (/cbt/admin/master/guru).
 *
 * Layar ini punya dua salinan baris tabel: satu digambar Blade di server, satu lagi
 * dirakit `barisGuru()` di browser setiap kali pencarian/paginasi AJAX jalan. Selama
 * keduanya bebas, yang kedua bisa berubah bentuk tanpa ada yang sadar — dan karena
 * isinya disisipkan lewat innerHTML, string dari database juga bisa berubah menjadi
 * markup. Penjaga ini tidak menjalankan browser; ia mengunci (1) kosakata kelas kedua
 * salinan, (2) bahwa setiap nilai data masuk sebagai teks yang di-escape, (3) URL aksi
 * datang dari route(), (4) chrome halaman memakai slot layout, bukan header sendiri.
 */
const GURU_BLADE = 'resources/views/cbt/admin/master/guru.blade.php';

beforeEach(function () {
    $this->guruIsi = (string) file_get_contents(base_path(GURU_BLADE));
    $this->guruAdmin = User::create([
        'name' => 'Admin Direktori',
        'username' => 'adm_directori',
        'email' => 'adm_directori@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
});

/** Isi blok <script> halaman — bagian yang dijalankan browser, bukan yang dikirim Blade. */
function guru_skrip(string $isi): string
{
    $mulai = strpos($isi, "@push('scripts')");

    return $mulai === false ? '' : substr($isi, $mulai);
}

/**
 * Nilai atribut class yang sudah dinormalisasi: bagian dinamis ({{ ... }} Blade dan
 * ${ ... } JS) dibuang, spasi dirapatkan. Kelas ikon (ri / ri-*) ikut dibuang — nama ikon
 * di JS lewat parameter barisPesan(), jadi memaksanya identik hanya menghasilkan merah palsu.
 * Yang tersisa perbandingan yang jujur antara baris server dan baris AJAX.
 */
function guru_kelas(string $isi): array
{
    preg_match_all('/(?<![:\w-])class="([^"]*)"/', $isi, $pasang);

    $hasil = [];
    foreach ($pasang[1] as $attr) {
        $bersih = preg_replace(['/{{.*?}}/s', '/\$\{.*?\}/s'], ' ', $attr);
        $tokens = array_values(array_filter(
            explode(' ', trim((string) $bersih)),
            fn (string $t): bool => $t !== '' && $t !== 'ri' && $t !== 'bi' && ! str_starts_with($t, 'ri-') && ! str_starts_with($t, 'bi-')
        ));
        $bersih = implode(' ', $tokens);
        if ($bersih !== '') {
            $hasil[$bersih] = true;
        }
    }

    return array_keys($hasil);
}

/** Isi <tbody> versi server: baris yang dilihat user sebelum menyentuh pencarian. */
function guru_baris_server(string $isi): string
{
    $mulai = strpos($isi, '<tbody id="guruTableBody"');
    if ($mulai === false) {
        return '';
    }
    // Lewati atribut kelas milik <tbody> itu sendiri (wadah, bukan baris): paint AJAX
    // hanya mengganti isi baris, jadi kelas wadah tidak ikut dibandingkan.
    $mulai = strpos($isi, '>', $mulai);
    if ($mulai === false) {
        return '';
    }
    $mulai += 1;
    $akhir = strpos($isi, '</tbody>', $mulai);

    return $akhir === false ? '' : substr($isi, $mulai, $akhir - $mulai);
}

test('baris AJAX memakai kosakata kelas yang sama dengan baris Blade', function () {
    $server = guru_kelas(guru_baris_server($this->guruIsi));
    $ajax = guru_kelas(guru_skrip($this->guruIsi));

    expect($server)->not->toBeEmpty('Penjaga ini omong kosong kalau tidak ada baris Blade yang diperiksa.');

    $hilang = array_values(array_diff($server, $ajax));
    expect($hilang)->toBe([], 'barisGuru() di JS kehilangan kelas yang dipakai baris Blade: '.implode(' | ', $hilang));

    // Baris kosong juga dua salinan: @empty memakai <x-admin::empty-state size="sm">
    // dan barisPesan() merakit markup yang sama — kosakata keduanya harus identik.
    // Kelas sm hidup di sumber komponen, bukan di blade, jadi sumber komponen yang
    // dibandingkan dengan template JS.
    $komponen = (string) file_get_contents(base_path('resources/views/components/admin/empty-state.blade.php'));
    $kosong = 'flex flex-col items-center justify-center gap-1 text-center';
    $ikon = 'text-3xl';
    expect(guru_baris_server($this->guruIsi))->toContain('x-admin::empty-state', 'size="sm"')
        ->and($komponen)->toContain($kosong, $ikon, 'text-ink-muted/70')
        ->and(guru_skrip($this->guruIsi))->toContain($kosong, $ikon, 'text-ink-muted/70')
        ->and($komponen)->toContain('text-sm')
        ->and(implode(' ', $ajax))->toContain('text-sm');
});

test('template baris dan detail guru bebas kelas Bootstrap kecuali pager bersama', function () {
    $konten = strstr($this->guruIsi, "@section('content')");
    $pager = guru_pager_js(guru_skrip($this->guruIsi));

    expect($konten)->not->toBeFalse()
        ->and($pager)->not->toBeEmpty();

    $template = str_replace($pager, '', (string) $konten);
    preg_match_all('/(?<![:\w-])class="([^"]*)"/', $template, $kelas);
    expect($kelas[1])->not->toBeEmpty();

    $tokens = preg_split('/[\s\'{}?:]+/', implode(' ', $kelas[1]));
    $bootstrap = '/^(?:d-[\w-]+|(?:align-items|justify-content|flex-grow|flex-shrink|fw|bg-opacity|text-opacity|ms|me|ps|pe)-[\w-]+'
        .'|text-(?:uppercase|lowercase|capitalize|muted|body|dark|light|primary|secondary|success|info|warning|danger|start|end)'
        .'|bg-(?:light|dark|primary|secondary|success|info|warning|danger)|rounded-(?:circle|pill)'
        .'|(?:badge|btn(?!-action)|alert|spinner-border|spinner-grow|pagination)(?:-[\w-]+)?'
        .'|table(?:-(?:sm|hover|striped|bordered|borderless|responsive))?|page-(?:item|link)|empty-state)$/';
    $restants = array_values(array_unique(array_filter($tokens, fn (string $token): bool => preg_match($bootstrap, $token) === 1)));

    expect($restants)->toBe([], 'Kelas Bootstrap tersisa di template guru: '.implode(' | ', $restants));
});

test('avatar spinner dan padding pencarian guru memakai utilitas Tailwind eksplisit', function () {
    $avatar = 'class="avatar-img bg-surface-muted h-10 w-10 rounded-full border border-line object-cover"';
    $spinner = 'class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-primary-100 border-t-primary-600"';

    expect(guru_baris_server($this->guruIsi))->toContain($avatar)
        ->and(guru_skrip($this->guruIsi))->toContain($avatar)
        ->and($this->guruIsi)->toContain('class="avatar-img bg-surface-muted h-[110px] w-[110px] rounded-full object-cover mx-auto mb-2"')
        ->and(substr_count($this->guruIsi, $spinner))->toBe(2)
        ->and($this->guruIsi)->toContain("img.classList.contains('avatar-img')");

    // .avatar-img kini hanya penanda JS; rupanya datang dari utilitas di markup.
    $css = (string) file_get_contents(base_path('resources/css/admin.css'));
    expect($css)->not->toContain('.avatar-img {');
    expect($avatar)->toContain('rounded-full', 'object-cover', 'bg-surface-muted')
        ->not->toContain('avatar-img h-10');

    preg_match('/<input\b[^>]*\bid="guruSearch"[^>]*\bclass="([^"]+)"/s', $this->guruIsi, $cari);
    $padding = preg_split('/\s+/', $cari[1] ?? '');
    expect($padding)->toContain('pl-9', 'pr-3')
        ->not->toContain('pl-2.5', 'pr-7');
});

test('esc mengamankan kedua kutip untuk atribut template AJAX', function () {
    preg_match('/function esc\(nilai\) \{(.*?)\n    \}/s', guru_skrip($this->guruIsi), $helper);

    expect($helper[1] ?? '')->toContain(<<<'JS'
        return String(nilai ?? '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
JS);
});

test('setiap nilai data guru masuk ke innerHTML sebagai teks yang di-escape', function () {
    $skrip = guru_skrip($this->guruIsi);

    preg_match_all('/\$\{[^{}]*\}/', $skrip, $pasang);

    $bocor = [];
    foreach ($pasang[0] as $satu) {
        // Interpolasi yang menyentuh kolom data harus lewat esc()/helper yang meng-escape.
        if (preg_match('/\b(?:guru|g)\.\w/', $satu) === 1
            && preg_match('/\b(?:esc|urlTautan|blokMapel)\(/', $satu) === 0) {
            $bocor[] = $satu;
        }
    }

    expect($bocor)->toBe([], 'Nilai dari database disisipkan mentah ke template string: '.implode(' | ', $bocor));

    // esc() harus benar-benar ada dan dipakai, bukan hanya dideklarasikan.
    expect(str_contains($skrip, 'function esc('))->toBeTrue('Helper esc() hilang dari skrip halaman.')
        ->and(substr_count($skrip, 'esc('))->toBeGreaterThan(10);

    // Jalan pintas lama: meng-escape kutip dengan addslashes lalu menaruhnya di atribut onclick.
    expect($this->guruIsi)->not->toContain('addslashes(')
        ->and($this->guruIsi)->not->toMatch('/\sonclick="/')
        ->and($this->guruIsi)->not->toMatch('/\sonerror="/');
});

test('url aksi direktori guru dirakit dari nama rute, bukan tempel string', function () {
    foreach ([
        "route('cbt.admin.master.guru.list'",
        "route('cbt.admin.master.guru.show'",
        "route('cbt.admin.master.guru.edit'",
        "route('cbt.admin.master.guru.edit_mapel'",
        "route('cbt.admin.master.guru.detail'",
        "route('cbt.admin.master.guru.destroy'",
    ] as $butuh) {
        expect(str_contains($this->guruIsi, $butuh))->toBeTrue("URL aksi harus berasal dari {$butuh}.");
    }

    // Alias CI4 dan URL yang dirakit dengan konkatensi: keduanya lolos dari pemeriksaan rute.
    expect($this->guruIsi)->not->toContain('/dataguru/delete')
        ->and($this->guruIsi)->not->toMatch('#[\'"`]/cbt/admin/master/guru/#');
});

test('aksi sinkron dapodik tidak lagi berpura-pura dan menempati slot header layout', function () {
    // Tombol lama selalu menampilkan "Koneksi lokal Dapodik belum dikonfigurasi" —
    // layanan sync() memang tidak pernah menulis data, jadi janji itu bohong di UI.
    expect($this->guruIsi)->not->toContain('btn-sync-dapodik')
        ->and($this->guruIsi)->not->toContain('belum dikonfigurasi')
        ->and($this->guruIsi)->not->toContain('Memproses Sinkronisasi');

    // Ganti: tautan nyata ke pusat sinkronisasi, di slot chrome layout (bukan di header tabel).
    $header = strpos($this->guruIsi, "@section('page-actions')");
    $akhir = strpos($this->guruIsi, '@endsection');
    expect($header)->not->toBeFalse("Halaman harus mengisi slot @section('page-actions').")
        ->and($akhir)->toBeInt()
        ->and($akhir)->toBeGreaterThan((int) $header);

    $slot = substr($this->guruIsi, (int) $header, (int) $akhir - $header);
    expect($slot)->toContain("route('cbt.admin.dapodik.index')");
});

test('penyaring dapodik dan kata kunci pencarian kembali seperti yang diminta url', function () {
    Teacher::create(['name' => 'Guru Terhubung', 'nip' => '111222', 'dapodik_id' => 'PTK-9']);
    Teacher::create(['name' => 'Guru Lokal Saja', 'nip' => '333444']);

    $terpilih = function (string $html, string $nilai): bool {
        return preg_match('/<option value="'.preg_quote($nilai, '/').'"[^>]*selected/', $html) === 1;
    };

    $respons = $this->actingAs($this->guruAdmin)->get(route('cbt.admin.master.guru.index', ['dapodik' => 'synced']));
    $respons->assertOk();
    $html = $respons->getContent();

    expect($terpilih((string) $html, 'synced'))->toBeTrue('Pilihan filter tidak dipulihkan dari query string.')
        ->and($terpilih((string) $html, 'all'))->toBeFalse('Filter default ikut terpilih saat pemohon meminta synced.');

    $cari = $this->actingAs($this->guruAdmin)->get(route('cbt.admin.master.guru.index', [
        'search' => 'Guru Lokal',
        'dapodik' => 'local',
    ]));
    $cari->assertOk();
    $isi = (string) $cari->getContent();

    expect(str_contains($isi, 'value="Guru Lokal"'))->toBeTrue('Kata kunci pencarian tidak dipulihkan ke kotak cari.')
        ->and($terpilih($isi, 'local'))->toBeTrue();
});

test('nama guru dan kata kunci tidak bisa lolos menjadi markup', function () {
    Teacher::create(['name' => 'Hajar "Nama" \'Guru\' <img src=x onerror=alert(1)>', 'nip' => '555666']);

    // Kata kunci: kotak cari diisi payload, lalu HTML ter-render diperiksa dua arah —
    // bentuk mentahnya tidak boleh ada, bentuk escaped-nya harus ada (bukan dibuang).
    $kata = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['search' => '"><script>alert(2)</script>']))
        ->getContent();

    expect($kata)->not->toContain('<script>alert(2)</script>')
        ->and($kata)->toContain('&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;');

    // Nama: kolom `name` masuk ke teks, alt, aria-label, dan atribut data untuk JS hapus.
    $nama = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['search' => 'Hajar']))
        ->getContent();

    expect($nama)->not->toContain('<IMG SRC=X ONERROR=ALERT(1)>')
        ->and($nama)->toContain('&quot;NAMA&quot; &#039;GURU&#039; &lt;IMG SRC=X ONERROR=ALERT(1)&gt;');
});

/* --------------------------------------------------------------------------
 * Ronde 8: satu kontrak daftar untuk dua paint.
 * -------------------------------------------------------------------------- */

/** Pager yang dilihat admin sebelum menyentuh pencarian: dari wadahnya sampai </ul>. */
function guru_pager_blade(string $isi): string
{
    $awal = strpos($isi, '<div id="pagination-wrapper">');
    if ($awal === false) {
        return '';
    }
    $akhir = strpos($isi, '</ul>', $awal);

    return $akhir === false ? substr($isi, $awal, 1600) : substr($isi, $awal, $akhir - $awal + 5);
}

/**
 * Sumber aturan jendela halaman sejak ronde 10: layar tidak lagi menulis own pager,
 * ia mendelegasikannya ke view bawaan paginator. Penjaga ini tetap membandingkan dua
 * rupa — hanya saja rupa server sekarang hidup di berkas yang dipakai 16 layar lain.
 */
function guru_pager_view(): string
{
    return (string) file_get_contents(base_path('resources/views/vendor/pagination/cbt.blade.php'));
}

/** Dua metode pager yang dijalankan browser: tombolHalaman() + renderPager(). */
function guru_pager_js(string $skrip): string
{
    $awal = strpos($skrip, 'tombolHalaman(halaman');
    $akhir = strpos($skrip, 'async fetchGuruData(', (int) $awal);

    return $awal === false || $akhir === false ? '' : substr($skrip, $awal, $akhir - $awal);
}

/** Nomor halaman yang benar-benar bisa diklik pada hasil render (JS menulis ${nomor}, jadi tidak ikut). */
function guru_tautan_halaman(string $html): array
{
    preg_match_all('/data-halaman="(\d+)"/', $html, $pasang);

    return $pasang[1];
}

function guru_seed(int $jumlah, array $pilihan = []): void
{
    for ($i = 1; $i <= $jumlah; $i++) {
        Teacher::create(array_merge(['name' => "Guru Paginasi {$i}", 'nip' => 'nip'.$i], $pilihan));
    }
}

/** Nomor di kolom "No" hasil render server, berurutan seperti yang dilihat admin. */
function guru_nomor_server(string $html): array
{
    preg_match_all('/class="pl-4 pr-3 py-2\.5 align-middle font-mono text-ink-muted text-xs">#(\d+)</', $html, $pasang);

    return $pasang[1];
}

/** Tombol halaman mana yang berpendar pada paint pertama. */
function guru_halaman_aktif(string $html): ?string
{
    return preg_match('/class="[^"]*\bis-active\b[^"]*"[^>]*data-halaman="(\d+)"/', $html, $pasang) === 1
        ? $pasang[1]
        : null;
}

test('paint pertama dan paint AJAX menyaring populasi yang sama', function () {
    // Tiga guru yang HANYA cocok lewat kolom yang dulu ikut disaring oleh satu jalur
    // tapi tidak oleh jalur yang lain: email dan nuptk hilang begitu user mengetik.
    Teacher::create(['name' => 'Nur Aisyah', 'nip' => '111', 'email' => 'nur.aisyah@sekolah.sch.id']);
    Teacher::create(['name' => 'Budi Harto', 'nip' => '222', 'nuptk' => '9876543210']);
    Teacher::create(['name' => 'Sari Melati', 'nip' => '333', 'code' => 'GTK-4567']);
    Teacher::create(['name' => 'Orang Lain', 'nip' => '444']);

    foreach ([
        'nur.aisyah@sekolah' => 1,
        '9876543210' => 1,
        'GTK-4567' => 1,
        'Guru Paginasi' => 0,
    ] as $kata => $harus) {
        $server = (string) $this->actingAs($this->guruAdmin)
            ->get(route('cbt.admin.master.guru.index', ['search' => $kata]))
            ->assertOk()->getContent();

        $ajax = $this->actingAs($this->guruAdmin)
            ->getJson(route('cbt.admin.master.guru.list', ['search' => $kata]))
            ->assertOk()->json('data.pagination.total');

        expect($ajax)->toBe($harus, "list() dan index() tidak sepakat untuk kata kunci {$kata}: ajax={$ajax}.")
            ->and(guru_nomor_server($server))->toHaveCount($harus,
                "Paint pertama dan paint AJAX berbeda untuk kata kunci {$kata}: server=".count(guru_nomor_server($server)).", ajax={$ajax}.")
            ->and(str_contains(strip_tags($server), 'dari '.$harus.' entri'))->toBeTrue(
                "Footer server tidak menyebut populasi {$harus} untuk kata kunci {$kata}.");
    }
});

test('ukuran halaman sama di kedua jalur saat klien tidak mengirim limit', function () {
    $per = TeacherController::PER_PAGE;
    guru_seed($per + 5);

    $server = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index'))
        ->assertOk()->getContent();
    $ajax = $this->actingAs($this->guruAdmin)
        ->getJson(route('cbt.admin.master.guru.list'))
        ->assertOk()->json();

    $pag = $ajax['data']['pagination'];

    expect($pag['limit'])->toBe($per, 'list() masih memakai ukuran halaman sendiri.')
        ->and($pag['total'])->toBe($per + 5)
        ->and($pag['total_pages'])->toBe(2)
        ->and($pag['from'])->toBe(1)
        ->and($pag['to'])->toBe($per)
        ->and($pag['offset'])->toBe(0)
        ->and(count($ajax['data']['gurus']))->toBe($per,
            'Jumlah baris berubah begitu admin menyentuh pencarian, karena endpoint list memotong pada ukuran yang lain.')
        ->and(guru_nomor_server($server))->toHaveCount($per, 'Paint pertama memuat jumlah baris yang berbeda dari paint AJAX.')
        ->and(str_contains(strip_tags($server), "Menampilkan 1 - {$per} dari ".($per + 5).' entri'))->toBeTrue();
});

test('halaman dua melanjutkan penomoran di kedua paint, bukan mulai lagi dari #01', function () {
    guru_seed(TeacherController::PER_PAGE + 5);

    // Ukuran halaman disebut eksplisit: yang dikunci di sini KEBERLANJUTAN penomoran,
    // bukan angka default — itu punya test sendiri.
    $server = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['page' => 2, 'limit' => 4]))
        ->assertOk()->getContent();

    $ajax = $this->actingAs($this->guruAdmin)
        ->getJson(route('cbt.admin.master.guru.list', ['page' => 2, 'limit' => 4]))
        ->assertOk()->json();
    $pag = $ajax['data']['pagination'];

    expect($pag['page'])->toBe(2)
        ->and($pag['offset'])->toBe($pag['from'] - 1)
        ->and((int) $pag['to'] - (int) $pag['from'] + 1)->toBe(count($ajax['data']['gurus']))
        ->and(guru_nomor_server($server))->toBe(array_map(
            static fn (int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            range((int) $pag['from'], (int) $pag['to'])
        ), 'Penomoran baris paint pertama tidak melanjutkan hitungan halaman yang sama di AJAX.');

    expect(array_keys($pag))->toBe(['total', 'total_pages', 'offset', 'from', 'to', 'page', 'limit'],
        'Kunci paginasi berubah bentuk — skrip halaman membacanya dengan nama tetap.');
});

test('?page di luar rentang dipotong ke halaman terakhir yang terisi', function () {
    guru_seed(TeacherController::PER_PAGE + 5);

    $harusBaris = function (array $pag): int {
        return (int) $pag['to'] - (int) $pag['from'] + 1;
    };

    foreach ([99, 0, -3, 5] as $minta) {
        $server = (string) $this->actingAs($this->guruAdmin)
            ->get(route('cbt.admin.master.guru.index', ['page' => $minta, 'limit' => 3]))
            ->assertOk()->getContent();

        $ajax = $this->actingAs($this->guruAdmin)
            ->getJson(route('cbt.admin.master.guru.list', ['page' => $minta, 'limit' => 3]))
            ->assertOk()->json('data.pagination');

        // Nomor di luar rentang harus diakui sebagai halaman terakhir yang terisi,
        // dan paint pertama harus benar-benar memuat baris halaman itu.
        $harus = $minta < 1 ? 1 : min($minta, (int) $ajax['total_pages']);

        expect($ajax['page'])->toBe($harus, "page={$minta} tidak diakui sebagai halaman {$harus}.")
            ->and(guru_nomor_server($server))->toHaveCount($harusBaris($ajax),
                "Paint pertama untuk page={$minta} tidak memuat baris yang sama dengan AJAX.")
            ->and(guru_halaman_aktif($server))->toBe((string) $harus,
                "Pager paint pertama menandai halaman lain untuk page={$minta}.");
    }
});

test('pager hasil Blade dan pager hasil AJAX memakai kosakata dan kontrak yang sama', function () {
    $blade = guru_pager_view();
    $ajax = guru_pager_js(guru_skrip($this->guruIsi));

    expect($blade)->not->toBeEmpty('View pager rumah tidak terbaca — penjaga ini jadi omong kosong.')
        ->and($ajax)->not->toBeEmpty('renderPager() tidak ketemu — penjaga ini jadi omong kosong.');

    // Kedua paint menyusun kelas dari set yang sama, hanya bahasa yang berbeda (PHP vs JS).
    $aktif = 'is-active border-primary-600 bg-primary-600 text-white';
    $mati = 'is-disabled pointer-events-none opacity-50';

    $skrip = guru_skrip($this->guruIsi);

    expect($blade)->toContain($aktif, $mati)
        ->and($skrip)->toContain("' ".$aktif, "' ".$mati)
        ->and(guru_kelas($blade))->not->toBeEmpty()
        ->and(guru_kelas($ajax))->not->toBeEmpty();

    // Layar tidak boleh menulis own pager: aturan jendela hidup satu kali di view bawaan
    // paginator. Yang dicek hanya bagian Blade-nya — bagian <script> memang menulis
    // <ul class="cbt-pager"> sebagai paint AJAX.
    $hanyaBlade = explode("@push('scripts')", $this->guruIsi)[0];

    expect(str_contains($this->guruIsi, '{{ $teachers->links() }}'))->toBeTrue(
        'Pager guru tidak didelegasikan ke view bawaan paginator.')
        ->and(str_contains($hanyaBlade, '<ul class="cbt-pager'))->toBeFalse(
            'Bagian Blade layar guru masih menulis pager sendiri di samping view bawaan: dua sumber aturan.')
        ->and(substr_count($blade, 'data-halaman'))->toBe(3)
        ->and(substr_count($ajax, 'data-halaman'))->toBe(1)
        ->and($blade)->toContain('aria-label="Halaman sebelumnya')
        ->and($ajax)->toContain("'Halaman sebelumnya'")
        ->and($blade)->toContain('aria-label="Halaman berikutnya')
        ->and($ajax)->toContain("'Halaman berikutnya'")
        ->and($blade)->not->toMatch('/\sonclick="/')
        ->and($blade)->toContain('$halamanTerakhir > 7 && $i > 2 && $i < $halamanTerakhir - 1 && abs($i - $halamanAktif) > 1')
        ->and($ajax)->toContain('total > 7 && i > 2 && i < total - 1 && Math.abs(i - halaman) > 1')
        ->and($blade)->toContain('@if ($i === 3 || $i === $halamanTerakhir - 2)')
        ->and($ajax)->toContain('if (i === 3 || i === total - 2)')
        ->and($blade)->toContain('<ul class="flex flex-wrap items-center gap-1">')
        ->and($ajax)->toContain('<ul class="flex flex-wrap items-center gap-1">');
});

test('jendela halaman delapan halaman ke atas memakai elipsis yang sama di kedua paint', function () {
    guru_seed(18);

    $isi = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['page' => 5, 'limit' => 2]))
        ->assertOk()->getContent();

    // 9 halaman, aktif di 5: prev, 1, 2, …, 4, 5, 6, …, 8, 9, next. Hanya blok hasil
    // render yang dihitung — salinan JS di dalam <script> juga menulis &hellip;.
    $pager = guru_pager_blade($isi);

    expect(guru_tautan_halaman($isi))->toBe(['4', '1', '2', '4', '5', '6', '8', '9', '6'],
        'Jendela pager paint pertama tidak mengikuti aturan renderPager().')
        ->and(substr_count($pager, '&hellip;'))->toBe(2)
        ->and(guru_halaman_aktif($pager))->toBe('5');
});

test('hasil kosong tidak menawarkan halaman di kedua paint', function () {
    guru_seed(3);

    $kosong = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['search' => 'tidak ada guru seperti ini']))
        ->assertOk()->getContent();

    expect(guru_tautan_halaman($kosong))->toBe([],
        'Pager tetap dirender padahal hasilnya nol — admin bisa mengklik halaman yang tidak ada.')
        ->and(str_contains(strip_tags($kosong), 'Menampilkan 0 - 0 dari 0 entri'))->toBeTrue()
        ->and(guru_halaman_aktif($kosong))->toBeNull();

    // Sisi JS harus punya jalan keluar yang sama; tanpa ini AJAX paint menawarkan "1"
    // padahal data kosong, dan paint pertama tidak.
    expect(guru_pager_js(guru_skrip($this->guruIsi)))->toContain('if (entri <= 0) {')
        ->and(guru_pager_js(guru_skrip($this->guruIsi)))->toContain("wadah.innerHTML = '';");
});

test('tautan pager pada paint pertama membawa filter yang sedang aktif', function () {
    $per = TeacherController::PER_PAGE;
    guru_seed($per + 5);

    $isi = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['page' => 1, 'search' => 'Guru Paginasi']))
        ->assertOk()->getContent();
    $pager = guru_pager_blade($isi);

    expect($pager)->toContain('page=2')
        ->and($pager)->toContain('search=Guru%20Paginasi')
        // Tanda & pemisah query masuk ke atribut lewat {{ }}: harus ter-escape.
        ->and($pager)->toContain('&amp;page=')
        ->and(preg_match('#href="[^"]*&(?!amp;)[a-z]#', $pager))->toBe(0,
            'Ampersand telanjang di dalam href — URL hasil render tidak di-escape oleh Blade.');

    // Penyaring dapodik ikut terbawa, kalau tidak klik halaman 2 kembali ke semua guru.
    $saring = (string) $this->actingAs($this->guruAdmin)
        ->get(route('cbt.admin.master.guru.index', ['page' => 1, 'dapodik' => 'local']))
        ->assertOk()->getContent();

    expect(guru_pager_blade($saring))->toContain('dapodik=local');
});

test('kunci paginasi yang dibaca skrip benar-benar dikirim endpoint list', function () {
    guru_seed(4);

    $payload = $this->actingAs($this->guruAdmin)
        ->getJson(route('cbt.admin.master.guru.list', ['limit' => 3]))
        ->assertOk()->json();

    $skrip = guru_skrip($this->guruIsi);
    preg_match_all('/\bp(?:ag|agination)\.([a-z_][a-z0-9_]*)/', $skrip, $pasang);
    $dibaca = array_values(array_unique($pasang[1]));
    $punya = array_keys($payload['data']['pagination']);

    expect($dibaca)->not->toBeEmpty('Skrip tidak membaca kunci paginasi apa pun.')
        ->and(array_diff($dibaca, $punya))->toBe([],
            'Skrip membaca kunci yang tidak dikirim endpoint list: '.implode(' | ', array_diff($dibaca, $punya)))
        ->and(count(array_intersect(['page', 'offset', 'from', 'to', 'total', 'total_pages'], $dibaca)))->toBe(6,
            'Pager harus membaca page, offset, from, to, total, dan total_pages — bukan menebak dari state sendiri.');

    // Jawaban server yang menentukan halaman aktif: tanpa pag.page, klien tetap menunjuk
    // halaman yang tadi ia minta meskipun server sudah memotongnya. totalPages adalah
    // state yang dulu ditulis tapi tidak pernah dibaca — tanpa pesan, karena Pest menerjemahkan
    // argumen kedua toContain() sebagai jarum kedua, bukan sebagai pesan kegagalan.
    expect($skrip)->toContain('currentPage = Number(pag.page) || 1;')
        ->and($skrip)->not->toContain('totalPages');
});

test('mengganti kata kunci atau filter mengembalikan halaman aktif ke satu', function () {
    $isi = $this->guruIsi;

    // Ketiga jalur filter (ketikan, Enter, ganti penyaring) meminta halaman 1 lewat
    // atribut Alpine di Blade, bukan halaman yang sedang aktif.
    expect(substr_count($isi, 'fetchGuruData(1)'))->toBe(3,
        'Ketiga jalur filter (ketikan, Enter, ganti penyaring) harus meminta halaman 1, bukan halaman yang sedang aktif.')
        ->and($isi)->toContain('@change="fetchGuruData(1)"')
        ->and($isi)->toContain('@input.debounce.350ms="fetchGuruData(1)"')
        ->and($isi)->toContain('@keydown.enter.prevent="fetchGuruData(1)"');

    // Klik pager adalah satu-satunya jalur yang boleh meminta halaman lain; delegasi
    // membaca data-halaman dan menahan navigasi bawaan tautan.
    $skrip = guru_skrip($isi);
    expect($skrip)->toContain("e.target.closest('[data-halaman]')")
        ->and($skrip)->toContain('e.preventDefault();')
        ->and($skrip)->toContain('this.fetchGuruData(Number(tautan.dataset.halaman) || 1);');
});
