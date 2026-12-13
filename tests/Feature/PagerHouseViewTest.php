<?php

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;

uses(RefreshDatabase::class);

/**
 * Penjaga ronde 10: pager rumah sebagai view bawaan paginator.
 *
 * Sebelas layar admin + empat layar lainnya merender footer daftarnya lewat
 * `->links()` tanpa mendaftarkan view apa pun, sehingga yang keluar adalah view bawaan
 * framework: label "&laquo; Previous" / "Next »", "Showing 11 to 15 of 100 results",
 * dan palet gray/blue di halaman yang seluruh sisanya memakai kosakata rumah
 * (pager Tailwind "Halaman sebelumnya/berikutnya", penanda `data-halaman`). Kelas cacatnya
 * bukan satu layar, jadi perbaikannya juga bukan satu layar: satu view rumah
 * didaftarkan sebagai bawaan dan seluruh pemanggilan links() ikut berpindah.
 *
 * Yang dikunci di sini: (1) registrasinya hidup dan menunjuk berkas yang benar,
 * (2) markup yang dilihat admin adalah markup rumah, (3) href yang dihitung view itu
 * tetap membawa parameter yang membentuk populasi — aturan yang di ronde 9 ditegakkan
 * di controller, (4) tidak ada layar yang kembali menulis pager sendiri di samping
 * view ini, (5) tidak ada links() yang disisipkan ke dalam <ul> atau dipaksa memakai
 * view lain.
 */
const PVIEW_RUMAH = 'resources/views/vendor/pagination/cbt.blade.php';
const PVIEW_BAWAAN = 'vendor/laravel/framework/src/Illuminate/Pagination/resources/views/tailwind.blade.php';

/** Kosakata pager rumah, terukur dari view paginator yang dimuat layout admin. */
const PVIEW_RUMAH_TOKEN = [
    'data-halaman=',
    'is-active',
    'aria-label="Halaman sebelumnya',
    'aria-label="Halaman berikutnya',
    'ri ri-arrow-left-s-line',
];

/** Kosakata view bawaan framework, terukur dari render `->links()` ronde 9. */
const PVIEW_BAWAAN_TOKEN = ['&laquo;', 'Next &raquo;', 'Showing', 'ring-gray-300', 'focus:border-blue-300', 'Pagination Navigation'];

function pview_admin(): User
{
    return User::create([
        'name' => 'Admin Pager Rumah',
        'username' => 'adm_pager_rumah',
        'email' => 'adm_pager_rumah@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
}

/**
 * Rombel yang bisa dibagi dua halaman: nama diawali prefiks yang sama supaya
 * `search=prefiks` menyaring populasi tanpa menghapus halaman keduanya.
 */
function pview_kelas(int $jumlah, string $prefiks = 'X-RPL'): void
{
    for ($i = 1; $i <= $jumlah; $i++) {
        Classroom::create([
            'level' => '10',
            'major' => 'RPL',
            'name' => $prefiks.'-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
        ]);
    }
}

/**
 * Blok pager di hasil render. Pager rumah memakai utilitas Tailwind (tidak ada lagi
 * kelas `.cbt-pager`), jadi bloknya dikenali dari `<ul>` yang memuat penanda
 * `data-halaman` — satu-satunya view yang menulisnya adalah view paginator.
 */
function pview_pager(string $html): string
{
    $pos = 0;
    while (($awal = strpos($html, '<ul', $pos)) !== false) {
        $akhir = strpos($html, '</ul>', $awal);
        if ($akhir === false) {
            return '';
        }
        $blok = substr($html, $awal, $akhir - $awal + 5);
        if (str_contains($blok, 'data-halaman=')) {
            return $blok;
        }
        $pos = $awal + 1;
    }

    return '';
}

/** @return array<int, string> href yang benar-benar ada di dalam blok pager */
function pview_href(string $html): array
{
    preg_match_all('/href="([^"]*)"/', pview_pager($html), $pasang);

    return array_map(static fn (string $h): string => html_entity_decode($h, ENT_QUOTES), $pasang[1]);
}

/** @return array<int, string> nomor halaman yang bisa diklik pada hasil render */
function pview_halaman(string $html): array
{
    preg_match_all('/data-halaman="(\d+)"/', pview_pager($html), $pasang);

    return $pasang[1];
}

/**
 * Berkas view yang menulis markup pager server sendiri — kontrak `data-halaman="`
 * di bagian yang digambar Blade, bukan di dalam <script> (paint AJAX) dan bukan di
 * dalam <style> (selektor CSS rumah).
 *
 * @return array<int, string>
 */
function pview_salinan_manual(): array
{
    $hasil = [];
    $akar = realpath(__DIR__.'/../../resources/views');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar)) as $f) {
        if ($f->isDir() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        $isi = (string) file_get_contents($f->getPathname());
        $naskah = strpos($isi, '<script');
        $blade = $naskah === false ? $isi : substr($isi, 0, $naskah);
        if (str_contains($blade, 'data-halaman="')) {
            $hasil[] = str_replace('\\', '/', substr($f->getPathname(), strlen($akar) + 1));
        }
    }
    sort($hasil);

    return $hasil;
}

/**
 * Kemunculan `->links()` yang menyimpang: diberi view eksplisit, atau disisipkan ke
 * dalam <ul> yang belum ditutup — bentuk yang membuat <nav> bawaan framework jadi
 * anak <ul> pager dan tidak lagi diatur kelasnya.
 *
 * @return array<int, string>
 */
function pview_links_menyimpang(): array
{
    $cacat = [];
    $akar = realpath(__DIR__.'/../../resources/views');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar)) as $f) {
        if ($f->isDir() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        $nama = str_replace('\\', '/', substr($f->getPathname(), strlen($akar) + 1));
        $isi = (string) file_get_contents($f->getPathname());
        if (! preg_match_all('/->links\(\s*([^)]*)\)/', $isi, $pasang, PREG_OFFSET_CAPTURE)) {
            continue;
        }
        foreach ($pasang[1] as $i => $argumen) {
            $args = trim($argumen[0]);
            if ($args !== '') {
                $cacat[] = $nama.': links() diberi view eksplisit ('.$args.')';

                continue;
            }
            // Window 320 karakter sebelum pemanggilan: <ul> yang belum ditutup berarti
            // pager dirender di dalam daftar, bukan sebagai daftar.
            $sebelum = substr($isi, max(0, $pasang[0][$i][1] - 320), min(320, $pasang[0][$i][1]));
            if (substr_count($sebelum, '<ul') > substr_count($sebelum, '</ul>')) {
                $cacat[] = $nama.': links() dibungkus <ul> yang belum ditutup';
            }
        }
    }

    return $cacat;
}

// ─── Registrasi ──────────────────────────────────────────────────────────────

test('view pager rumah adalah view bawaan paginator', function () {
    $isi = (string) file_get_contents(base_path(PVIEW_RUMAH));

    expect(Paginator::$defaultView)->toBe('pagination::cbt',
        'Pager masih memakai view bawaan framework: label dan paletnya ikut bawaan.')
        ->and(view()->exists('pagination::cbt'))->toBeTrue()
        ->and($isi)->toContain('data-halaman=')
        ->and($isi)->toContain('aria-label="Halaman sebelumnya')
        ->and($isi)->not->toBe('');

    // Berkas rujukan harus nyata-nyata ada; kalau tidak, penjaga ini hijau di atas
    // nama view yang tidak pernah bisa dipakai.
    expect(file_exists(base_path(PVIEW_BAWAAN)))->toBeTrue(
        'View bawaan framework tidak ketemu — daftar kosakata pembanding tidak terukur dari apa pun.');
});

// ─── Rupa yang dilihat admin ─────────────────────────────────────────────────

test('footer daftar kelas memakai kosakata rumah, bukan bawaan framework', function () {
    $this->actingAs(pview_admin());
    pview_kelas(16);

    $isi = (string) $this->get(route('cbt.admin.master.kelas.index', ['search' => 'X-RPL', 'level' => 10]))
        ->assertOk()->getContent();

    $pager = pview_pager($isi);
    expect($pager)->not->toBeEmpty('Tidak ada blok pager sama sekali — penjaga ini jadi omong kosong.')
        ->and(pview_halaman($isi))->toHaveCount(4, 'Dua halaman harus menawarkan prev, 1, 2, next.');

    foreach (PVIEW_RUMAH_TOKEN as $token) {
        expect($pager)->toContain($token);
    }
    foreach (PVIEW_BAWAAN_TOKEN as $token) {
        expect($pager)->not->toContain($token);
    }
});

test('tautan halaman dari view rumah membawa parameter yang membentuk populasi', function () {
    $this->actingAs(pview_admin());
    pview_kelas(16);

    $isi = (string) $this->get(route('cbt.admin.master.kelas.index', ['search' => 'X-RPL', 'level' => 10]))
        ->assertOk()->getContent();

    $href = pview_href($isi);
    expect($href)->not->toBeEmpty('Pager tidak menawarkan tautan apa pun untuk diperiksa.')
        ->and(array_values(array_filter($href, static fn (string $h): bool => ! str_contains($h, 'search=X-RPL'))))->toBe([])
        ->and(array_values(array_filter($href, static fn (string $h): bool => ! str_contains($h, 'level=10'))))->toBe([]);
});

test('halaman aktif pager mengikuti halaman yang diminta', function () {
    $this->actingAs(pview_admin());
    pview_kelas(16);

    $isi = (string) $this->get(route('cbt.admin.master.kelas.index', ['page' => 2]))
        ->assertOk()->getContent();

    expect(pview_halaman($isi))->toBe(['1', '1', '2', '2'],
        'Pager paint pertama menawarkan nomor halaman lain dari yang sedang tampil.')
        ->and(preg_match('/class="[^"]*\bis-active\b[^"]*"[^>]*data-halaman="(\d+)"/', pview_pager($isi), $p) === 1
            ? $p[1] : null)->toBe('2');
});

test('daftar tanpa entri tidak menawarkan halaman lewat view rumah', function () {
    $this->actingAs(pview_admin());
    pview_kelas(16);

    $isi = (string) $this->get(route('cbt.admin.master.kelas.index', ['search' => 'tidak ada rombel seperti ini']))
        ->assertOk()->getContent();

    expect(pview_pager($isi))->toBe('')
        ->and($isi)->not->toContain('data-halaman=');
});

test('halaman di luar rentang dipotong oleh view rumah, bukan oleh controller layar', function () {
    $this->actingAs(pview_admin());
    pview_kelas(16);

    // ClassroomController::index() hanya ->paginate(15): ia tidak memotong ?page,
    // jadi pemotongan adalah wewenang view — berbeda dari layar guru yang controller-nya
    // sudah memotong sendiri sejak ronde 8.
    $isi = (string) $this->get(route('cbt.admin.master.kelas.index', ['page' => 99]))
        ->assertOk()->getContent();

    expect(pview_halaman($isi))->toBe(['1', '1', '2', '2'],
        'Pager menawarkan halaman yang tidak ada karena halaman aktif tidak dipotong ke rentang yang terisi.')
        ->and(preg_match('/class="[^"]*\bis-active\b[^"]*"[^>]*data-halaman="(\d+)"/', pview_pager($isi), $p) === 1
            ? $p[1] : null)->toBe('2')
        ->and(array_values(array_filter(pview_href($isi), static function (string $h): bool {
            parse_str((string) parse_url($h, PHP_URL_QUERY), $q);

            return (int) ($q['page'] ?? 0) > 2;
        })))->toBe([]);
});

// ─── Satu sumber aturan ──────────────────────────────────────────────────────

test('hanya view rumah yang menulis pager server sendiri', function () {
    expect(pview_salinan_manual())->toBe([
        'vendor/pagination/cbt.blade.php',
    ], 'Salinan aturan jendela halaman bertambah: tiap salinan bisa menyimpang tanpa ada yang sadar.')
        ->and(file_exists(base_path(PVIEW_RUMAH)))->toBeTrue();
});

test('href pager dihitung dari url paginator, bukan dirakit di dalam view', function () {
    $isi = (string) file_get_contents(base_path(PVIEW_RUMAH));

    expect(preg_match_all('/href="\{\{\s*\$paginator->url\(/', $isi))->toBe(substr_count($isi, 'href="'),
        'Ada href di view pager yang tidak dihitung dari $paginator->url(): parameter filter tidak ikut terbawa.')
        ->and($isi)->not->toContain('?page=')
        ->and($isi)->toContain('@if ($paginator->total() > 0)');
});

test('tidak ada links() yang memakai view lain atau disisipkan ke dalam ul', function () {
    expect(pview_links_menyimpang())->toBe([],
        'View pager rumah sudah jadi bawaan; links() dengan view eksplisit atau di dalam '
        .'<ul> menghasilkan rupa ketiga yang tidak dikawal penjaga mana pun.');
});
