<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Paritas layout siswa vs layout admin
|--------------------------------------------------------------------------
| Putaran chrome sebelumnya memeriksa kelas terhadap GABUNGAN CSS kedua layout.
| Itu tidak melihat cacat yang paling menyakitkan di pihak siswa: layout
| cbt_student hanya memuat bundel Tailwind (resources/css/app.css), sementara
| kosakata komponen (.app-sidebar, .rounded-card, .shadow-pop, token semantik
| ink/surface) hidup di bundel admin yang tidak pernah dimuatnya. Halaman tetap
| 200 — hanya panel dan kartunya kehilangan bentuknya.
|
| Jadi penjaga di sini memisahkan dulu: kelas mana yang KHUSUS layout admin,
| lalu melarang kelas itu dipakai halaman siswa. Selain itu dua cacat senada:
| judul tab 7 halaman siswa dikirim lewat array @extends (jadi variabel $title,
| sedangkan layout membaca @yield('title') — judul tidak pernah muncul), dan
| baris "Belum ada data" di dokumen cetak yang colspan-nya menutupi satu kolom
| lebih sedikit dari header.
*/

uses(RefreshDatabase::class);

/**
 * Bootstrap-vs-Tailwind: kelas yang punya arti berbeda di dunia Tailwind v4.
 * Penjaga turunan di atas tidak bisa melihat ini karena .w-100 memang muncul di
 * bundel siswa — tapi sebagai lebar 25rem hasil skala dinamis Tailwind, bukan
 * 100% milik Bootstrap. Daftarnya sengaja pendek: hanya token yang pernah
 * bocor ke halaman siswa.
 */
const KOLISI_TOKEN = ['w-100', 'w-50', 'h-100', 'd-flex', 'd-none', 'd-block', 'text-muted', 'small'];

beforeEach(function () {
    $this->viewsSiswa = paritas_view_per_layout('cbt_student');
    $this->cssSiswa = paritas_css_layout('cbt_student');
    $this->cssAdmin = paritas_css_layout('cbt_admin');
    $this->jsPublik = paritas_js_publik();

    expect($this->viewsSiswa)->not->toBeEmpty();
});

test('kelas komponen yang hanya dimuat layout admin tidak dipakai halaman siswa', function () {
    $kelasAdmin = paritas_kelas_dari_css($this->cssAdmin);
    $kelasSiswa = paritas_kelas_dari_css($this->cssSiswa);

    $khususAdmin = array_values(array_diff($kelasAdmin, $kelasSiswa));

    // Kontrol anti-vakum: kalau separuh kosakata ikut terhitung, berarti
    // pembacaan CSS-nya yang salah, bukan halamannya yang bersih. Token di bawah
    // adalah kosakata tema yang hanya hidup di bundel admin; `.btn` dan
    // `.empty-state` sudah pensiun (komponennya kini utilitas Tailwind).
    expect($khususAdmin)->not->toBeEmpty()
        ->and($khususAdmin)->toContain('app-sidebar')
        ->and($khususAdmin)->toContain('rounded-card')
        ->and($khususAdmin)->toContain('shadow-pop');

    $temuan = [];
    foreach ($this->viewsSiswa as $f) {
        $isi = file_get_contents($f);
        foreach (paritas_token_class($isi) as $token) {
            // RemixIcon & KaTeX dimuat lewat <link> lokal di KEDUA layout.
            // Helper pembaca CSS di atas hanya melihat aset lokal + bundel Vite,
            // jadi nama glyph terbaca sebagai "khusus admin" padahal tersedia di
            // halaman siswa juga. Bukan pelonggaran acak: hanya prefiks font ikon.
            if ($token === 'ri' || str_starts_with($token, 'ri-') || $token === 'katex') {
                continue;
            }
            $dipakaiJs = str_contains($isi, '.'.$token) || str_contains($this->jsPublik, '.'.$token);
            if (in_array($token, $khususAdmin, true) && ! $dipakaiJs) {
                $temuan[] = basename($f).':'.$token;
            }
        }
    }

    expect($temuan)->toBe([]);
});

test('halaman siswa tidak memakai token Bootstrap yang maknanya beda di Tailwind', function () {
    $temuan = [];
    foreach ($this->viewsSiswa as $f) {
        foreach (paritas_token_class(file_get_contents($f)) as $token) {
            if (in_array($token, KOLISI_TOKEN, true)) {
                $temuan[] = basename($f).':'.$token;
            }
        }
    }

    expect($temuan)->toBe([]);
});

test('judul halaman tidak pernah dikirim lewat array @extends', function () {
    // Data @extends masuk sebagai variabel ke layout, bukan sebagai section.
    $temuan = [];
    foreach (paritas_semua_view() as $f) {
        if (preg_match("/@extends\\('layouts\\.[^']*',\\s*\\[[^\\]]*'title'\\s*=>/", file_get_contents($f))) {
            $temuan[] = basename($f);
        }
    }

    expect($temuan)->toBe([]);
});

test('baris satu sel di dalam tabel menutupi seluruh kolom header', function () {
    $temuan = [];
    foreach (paritas_semua_view() as $f) {
        $isi = paritas_komentar_dibuang(file_get_contents($f));
        preg_match_all('/<table\b.*?<\/table>/is', $isi, $blok);
        foreach ($blok[0] as $b) {
            if (preg_match_all('/<table\b/i', $b) > 1) {
                continue; // tabel bersarang: potongan non-greedy tidak bisa dipercaya
            }
            $kolom = paritas_kolom_efektif($b);
            if ($kolom < 2) {
                continue;
            }
            preg_match_all('/<tr\b.*?<\/tr>/is', $b, $rows);
            foreach ($rows[0] as $r) {
                if (preg_match_all('/<t[dh]\b/i', $r) !== 1) {
                    continue;
                }
                if (! preg_match('/<td\b[^>]*colspan="(\d+)"/i', $r, $c)) {
                    continue;
                }
                if ((int) $c[1] !== $kolom) {
                    $temuan[] = basename($f)." kolom={$kolom} colspan={$c[1]}";
                }
            }
        }
    }

    expect($temuan)->toBe([]);
});

test('setiap kelas yang dipakai halaman siswa benar-benar ada di bundel siswa', function () {
    // Ini penjaga "bundel basi": sumber Blade berubah, public/build tidak ikut
    // di-build ulang, jadi utilitas baru tidak pernah ada di CSS yang diunduh
    // browser sekolah. Daftar utilitas tidak dikarang di sini — tokennya dibaca
    // dari view, selektornya dicari di bundel yang dipakai layout itu.
    $temuan = [];
    foreach ($this->viewsSiswa as $f) {
        $isi = file_get_contents($f);
        foreach (paritas_token_class($isi) as $token) {
            if ($token === 'ri' || str_starts_with($token, 'ri-') || $token === 'katex' || str_starts_with($token, 'x-')) {
                continue; // font ikon, KaTeX, dan atribut Alpine: semuanya dari CDN
            }
            // Kelas hook selector (dipakai .closest('.hapusBerkas')) memang tidak
            // butuh aturan CSS — yang dibutuhkan hanya namanya ada di DOM.
            if (str_contains($isi, '.'.$token) || str_contains($this->jsPublik, '.'.$token)) {
                continue;
            }
            if (! str_contains($this->cssSiswa, '.'.paritas_selektor($token))) {
                $temuan[] = basename($f).':'.$token;
            }
        }
    }

    // Kontrol anti-vakum: kalau bundelnya terbaca kosong, semua token "hilang"
    // dan test ini merah untuk alasan yang salah.
    $kelasBundel = paritas_kelas_dari_css($this->cssSiswa);
    expect($this->cssSiswa)->not->toBeEmpty()
        ->and($kelasBundel)->toContain('rounded-xl')
        ->and($kelasBundel)->toContain('text-xs')
        ->and($temuan)->toBe([]);
});

test('judul tab halaman siswa benar-benar ter-render', function () {
    $user = User::create([
        'name' => 'Gita Penjaga Paritas',
        'username' => 'paritas5001',
        'email' => 'paritas5001@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);
    Student::create([
        'user_id' => $user->id,
        'nis' => '5001',
        'participant_number' => 'PES-PARITAS-01',
        'name' => 'Gita Penjaga Paritas',
    ]);

    $dashboard = $this->actingAs($user)->get(route('cbt.siswa.dashboard'))->assertOk()->getContent();
    $akun = $this->actingAs($user)->get(route('cbt.akun_siswa.index'))->assertOk()->getContent();

    preg_match('/<title>(.*?)<\/title>/s', $dashboard, $d);
    preg_match('/<title>(.*?)<\/title>/s', $akun, $a);

    expect($d[1])->toContain('Daftar Ujian Siswa')
        ->and($a[1])->toContain('Akun Saya')
        // Judul generik layout hanya boleh muncul kalau halaman tidak mengirim apa pun.
        ->and($d[1])->not->toBe('CBT Siswa - '.config('app.name'));
});

test('halaman akun siswa ter-render tanpa kelas admin', function () {
    $user = User::create([
        'name' => 'Gita Tanpa Kelas Admin',
        'username' => 'paritas5002',
        'email' => 'paritas5002@test.local',
        'password' => bcrypt('password123'),
        'role' => 'siswa',
        'is_active' => true,
    ]);
    Student::create([
        'user_id' => $user->id,
        'nis' => '5002',
        'participant_number' => 'PES-PARITAS-02',
        'name' => 'Gita Tanpa Kelas Admin',
    ]);

    $html = $this->actingAs($user)->get(route('cbt.akun_siswa.index'))->assertOk()->getContent();

    expect($html)->not->toMatch('/class="[^"]*\bform-control\b/')
        ->and($html)->not->toMatch('/class="[^"]*\bbtn\b/')
        ->and($html)->not->toMatch('/class="[^"]*\bform-label\b/')
        ->and($html)->toMatch('/<input[^>]+name="current_password"[^>]+rounded-xl/');
});

test('HTML kaya dari basis data selalu mengalir lewat wadah prose', function () {
    // Isi soal dan instruksi praktik adalah HTML tulisan penulis soal. Kalau
    // wadahnya tidak ber-prose, preflight menghapus nomor daftar dan
    // butir ber-<ol> ter-render jadi deretan teks tanpa struktur.
    // Lembar cetak sengaja dikecualikan: ia dokumen mandiri dengan CSS sendiri
    // (.soal-content di print_pdf*, bukan bundel Tailwind).
    $temuan = [];
    foreach (paritas_semua_view() as $f) {
        $rel = str_replace('\\', '/', $f);
        if (preg_match('#/(documents/|print_pdf|_print_)#', $rel)) {
            continue;
        }
        $baris = explode("\n", file_get_contents($f));
        foreach ($baris as $i => $t) {
            $kaya = preg_match('/\{!!\s*[^}]*?(content|instruksi)\s*!!\}/', $t)
                || preg_match('/x-html="[^"]*(content|instruksi)/', $t);
            if (! $kaya) {
                continue;
            }
            $jendela = implode("\n", array_slice($baris, max(0, $i - 3), 4));
            if (! preg_match('/class="[^"]*\bprose\b/', $jendela)) {
                $temuan[] = basename($f).':'.($i + 1);
            }
        }
    }

    expect($temuan)->toBe([]);
});

test('daftar bernomor pada isi soal tetap bernomor di kedua layout', function () {
    // Ini hasil yang dilihat siswa: preflight Tailwind mengatur list-style:none
    // pada semua ul/ol, jadi tanpa blok .prose butir soal yang penulisnya bikin
    // sebagai daftar ter-render jadi sebatas teks yang ditempel. Aturan yang
    // sama wajib ada di bundel admin dan bundel siswa — pratinjau guru dan
    // layar ujian tidak boleh menampilkan isi yang sama secara berbeda.
    foreach (['cbt_admin', 'cbt_student'] as $layout) {
        $css = paritas_css_layout($layout);

        $aturan = paritas_aturan($css, '.prose ol');
        expect($aturan)->not->toBe('')
            ->and($aturan)->toContain('list-style:decimal');

        // Tailwind minify menulis `list-style: disc outside` jadi `outside` saja.
        $aturanUl = paritas_aturan($css, '.prose ul');
        expect($aturanUl)->not->toBe('')
            ->toMatch('/list-style:(outside|disc)/');
    }
});

/* ── helper ─────────────────────────────────────────────────────────────── */

/** Isi blok {…} dari selektor persis. Space antar-selektor TIDAK di-escape:
 *  Tailwind hanya mengescape karakter varian/pseudo (`hover\:…`), kombinator
 *  keturunan ditulis apa adanya di bundel. */
function paritas_aturan(string $css, string $selektor): string
{
    return preg_match('/'.preg_quote($selektor, '/').'\s*\{([^}]*)\}/', $css, $m) ? $m[1] : '';
}

/** Semua blade halaman (layout & partial dipisahkan karena bukan halaman). */
function paritas_semua_view(): array
{
    static $files = null;
    if ($files !== null) {
        return $files;
    }

    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views')));
    foreach ($it as $f) {
        if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        $path = str_replace('\\', '/', $f->getPathname());
        if (str_contains($path, '/views/layouts/')) {
            continue;
        }
        $files[] = $f->getPathname();
    }

    return $files;
}

/** View yang meng-extends layout tertentu, termasuk lewat bentuk @extends(..., [...]). */
function paritas_view_per_layout(string $layout): array
{
    $out = [];
    foreach (paritas_semua_view() as $f) {
        if (preg_match("/@extends\\('layouts\\.$layout'/", file_get_contents($f))) {
            $out[] = $f;
        }
    }

    return $out;
}

/**
 * CSS yang benar-benar dimuat satu layout, dibaca dari file layout-nya sendiri:
 * aset statis lewat asset() dan bundel Vite lewat manifest.json.
 */
function paritas_css_layout(string $layout): string
{
    static $kumpulan = [];
    if (isset($kumpulan[$layout])) {
        return $kumpulan[$layout];
    }

    $manifest = [];
    $pathManifest = base_path('public/build/manifest.json');
    if (is_file($pathManifest)) {
        $manifest = json_decode(file_get_contents($pathManifest), true) ?? [];
    }

    $isi = '';
    $src = paritas_komentar_dibuang(file_get_contents(base_path("resources/views/layouts/{$layout}.blade.php")));

    preg_match_all("/asset\\(\\s*'([^']+\\.css)[^']*'\\s*\\)/", $src, $m);
    foreach (array_unique($m[1]) as $uri) {
        $path = base_path('public/'.$uri);
        if (is_file($path)) {
            $isi .= paritas_komentar_dibuang(file_get_contents($path));
        }
    }

    preg_match_all('/@vite\(\[(.*?)\]\)/s', $src, $mv);
    foreach ($mv[1] as $daftar) {
        preg_match_all("/'([^']+)'/", $daftar, $satu);
        foreach ($satu[1] as $entri) {
            $file = $manifest[$entri]['file'] ?? null;
            $path = $file ? base_path('public/build/'.$file) : null;
            if ($path && is_file($path)) {
                $isi .= paritas_komentar_dibuang(file_get_contents($path));
            }
        }
    }

    return $kumpulan[$layout] = $isi;
}

/** Nama selektor kelas yang didefinisikan sebuah teks CSS. */
function paritas_kelas_dari_css(string $css): array
{
    preg_match_all('/\.([A-Za-z_][A-Za-z0-9_-]*)/', $css, $m);

    return array_values(array_unique($m[1]));
}

/** Token kelas dari atribut class=... sebuah view (komentar Blade dibuang dulu). */
function paritas_token_class(string $isi): array
{
    $isi = paritas_komentar_dibuang($isi);
    $token = [];
    // Hanya atribut class asli. Lookbehind itu penting: ":class" milik Alpine
    // memuat "class=\"" juga, dan isinya ekspresi JS (fontSize, isOnline, …)
    // yang memang bukan nama kelas.
    preg_match_all('/(?<![:\w-])class="([^"]*)"/', $isi, $m);
    foreach ($m[1] as $daftar) {
        // Nilai Blade {{ }} bisa menyisipkan kelas dinamis; hanya yang literal diperiksa.
        $daftar = preg_replace('/\{\{.*?\}\}/s', ' ', $daftar);
        foreach (preg_split('/\s+/', trim($daftar)) as $t) {
            if ($t !== '' && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $t)) {
                $token[] = $t;
            }
        }
    }

    return array_values(array_unique($token));
}

/** Semua JS publik, untuk membedakan kelas gaya dari hook selector. */
function paritas_js_publik(): string
{
    $isi = '';
    foreach (glob(base_path('public/assets/app/js/**/*.js')) ?: [] as $f) {
        $isi .= file_get_contents($f);
    }

    return $isi;
}

/** Jumlah kolom efektif = sigma colspan pada baris pertama thead. */
function paritas_kolom_efektif(string $tabel): int
{
    if (! preg_match('/<thead\b.*?<\/thead>/is', $tabel, $th)) {
        if (! preg_match('/<tr\b.*?<\/tr>/is', $tabel, $th)) {
            return 0;
        }
    } else {
        preg_match('/<tr\b.*?<\/tr>/is', $th[0], $baris1);
        $th[0] = $baris1[0] ?? '';
    }

    preg_match_all('/<th\b[^>]*>/i', $th[0], $sel);
    $kolom = 0;
    foreach ($sel[0] as $tag) {
        $kolom += preg_match('/colspan="(\d+)"/i', $tag, $c) ? (int) $c[1] : 1;
    }

    return $kolom;
}

/** Selektor CSS yang di-escape seperti yang ditulis Tailwind di bundelnya. */
function paritas_selektor(string $kelas): string
{
    return preg_replace_callback('/[^a-zA-Z0-9_-]/', fn (array $c): string => '\\'.$c[0], $kelas);
}

function paritas_komentar_dibuang(string $s): string
{
    $s = preg_replace('/<!--.*?-->/s', ' ', $s);

    return preg_replace('/\{\{--.*?--\}\}/s', ' ', $s);
}
