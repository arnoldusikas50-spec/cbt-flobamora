<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Penjaga laci mobile: target sentuh, semantik dialog, kunci gulir
|--------------------------------------------------------------------------
| Ketiga cacat di bawah ini tidak merusak halaman: HTTP tetap 200, markup tetap
| valid, dan test chrome biasa tetap hijau. Yang gagal hanya pengalaman di ponsel —
| tombol tutup 29px yang salah tekan, pembaca layar yang tetap bisa masuk ke konten
| di belakang laci, dan latar yang ikut "melar" saat menu digulir di iOS Safari.
|
| Karena itu file ini membaca dua sumber sekaligus: markup yang benar-benar dirender
| (binding dialog pada <aside>, `inert` pada latar) dan aturan CSS di dalam blok
| media ≤991.98px, tempat seluruh perbaikan mobile berada.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Penjaga Laci Mobile',
        'username' => 'penjaga-laci',
        'email' => 'penjaga-laci@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->css = preg_replace('/\/\*.*?\*\//s', '', (string) file_get_contents(base_path('resources/css/admin.css')));
});

/**
 * Isi semua blok `@media (max-width: 991.98px)` digabung.
 *
 * Perbaikan mobile tersebar di beberapa blok media dengan ambang yang sama, dan
 * urutannya penting (aturan dasar `.sidebar-top` datang setelah blok shell). Yang
 * diuji di sini bukan "blok mana", melainkan "saat viewport ≤991.98px, aturan itu
 * benar-benar berlaku".
 */
function laciMobileCss(string $css): string
{
    $gabungan = '';
    $offset = 0;

    while (($pos = strpos($css, '@media (max-width: 991.98px)', $offset)) !== false) {
        $buka = strpos($css, '{', $pos);
        if ($buka === false) {
            break;
        }

        $dalam = 0;
        $akhir = $buka;
        for ($i = $buka, $panjang = strlen($css); $i < $panjang; $i++) {
            if ($css[$i] === '{') {
                $dalam++;
            } elseif ($css[$i] === '}') {
                $dalam--;
                if ($dalam === 0) {
                    $akhir = $i;
                    break;
                }
            }
        }

        $gabungan .= substr($css, $buka + 1, $akhir - $buka - 1);
        $offset = $akhir + 1;
    }

    return $gabungan;
}

/** Deklarasi satu selektor persis (bukan turunannya) di dalam potongan CSS. */
function laciAturan(string $css, string $selektor): string
{
    $pola = '/(?:^|[\},])\s*'.preg_quote($selektor, '/').'\s*\{([^}]*)\}/';

    return preg_match($pola, $css, $m) === 1 ? $m[1] : '';
}

// ── 1. Target sentuh 44px ────────────────────────────────────────────────────

test('tombol tutup dan baris menu laci memenuhi target sentuh 44px di mobile', function () {
    $mobile = laciMobileCss($this->css);

    $tutup = laciAturan($mobile, '.sidebar-close-btn');
    expect($tutup)->toContain('width: 2.75rem', 'height: 2.75rem');

    // Baris menu puncak: 44px. Submenu boleh 40px karena secara visual memang
    // bertingkat, tetapi tidak boleh kembali ke 37.6px.
    expect(laciAturan($mobile, '.sidebar-nav-link'))->toContain('min-height: 2.75rem');
    expect(laciAturan($mobile, '.sidebar-submenu .sidebar-nav-link'))->toContain('min-height: 2.5rem');

    // Jarak antarbaris 4px membuat dua target 44px saling menempel.
    expect(laciAturan($mobile, '.sidebar-scroll ul[role="list"]'))->toContain('row-gap: 0.375rem');

    // Aturan dasar `.sidebar-top { min-height: 2.35rem }` berbagi spesifisitas dan
    // datang lebih akhir; kalau blok mobile diletakkan sebelumnya, perbaikan ini
    // kalah tanpa suara. Urutan di sumber adalah bagian dari perbaikannya.
    $dasar = strpos($this->css, '.sidebar-top {');
    expect($dasar)->not->toBeFalse('Aturan dasar .sidebar-top hilang — periksa ulang dasar target sentuh.');

    expect(preg_match('/(?:^|[{};,>])\s*\.sidebar-nav-link\s*\{\s*min-height:\s*2\.75rem/', $this->css, $m, PREG_OFFSET_CAPTURE))->toBe(1, 'Tidak ada override min-height 2.75rem untuk .sidebar-nav-link.');
    expect($m[0][1])->toBeGreaterThan(
        $dasar,
        'Override target sentuh ditulis sebelum aturan dasar .sidebar-top, jadi kalah dan tidak berlaku.'
    );
});

// ── 2. Semantik dialog + inert pada latar ───────────────────────────────────

test('laci terbuka mobile adalah dialog modal dan latar dikunci dengan inert', function () {
    $halaman = $this->actingAs($this->admin)->get(route('cbt.admin.dashboard'))->assertOk();
    $html = $halaman->getContent();

    expect(preg_match('/<aside[^>]*class="app-sidebar.*?<\/aside>/s', $html, $m))->toBe(1);
    $aside = $m[0];

    // aria-modal tanpa role="dialog" diabaikan; role tanpa aria-modal tetap membuat
    // latar terbaca. Keduanya harus ada pada binding yang sama.
    expect($aside)->toContain(':role="(!desktopSidebar && mobileSidebarOpen) ? \'dialog\' : \'complementary\'"')
        ->toContain(':aria-modal="(!desktopSidebar && mobileSidebarOpen) ? \'true\' : null"');

    // Atribut statis akan mengunci laci sebagai dialog bahkan saat tertutup/desktop.
    expect($aside)->not->toMatch('/\srole="dialog"/')
        ->not->toMatch('/\saria-modal="true"/');

    // Tab sudah ditahan trapSidebarFocus; screen reader butuh inert pada latar.
    expect($html)->toContain("document.getElementById('main-content').inert = (!desktopSidebar && mobileSidebarOpen)")
        ->toContain("document.querySelector('.app-header').inert = (!desktopSidebar && mobileSidebarOpen)");

    // Target inert harus benar-benar ada: id dan kelas yang salah = perbaikan bisu.
    expect($html)->toContain('id="main-content"')
        ->toMatch('/<nav\b[^>]*class="app-header/');

    // Laci sendiri tidak boleh inert saat terbuka (sudah dijaga); pastikan binding
    // inert-nya tidak ikut tertukar arah.
    expect($aside)->toContain(':inert="!desktopSidebar && !mobileSidebarOpen"');
});

// ── 3. Scroll lock yang berlaku di iOS ──────────────────────────────────────

test('area gulir laci menahan gesture agar latar tidak ikut bergulir di iOS', function () {
    $mobile = laciMobileCss($this->css);
    $gulir = laciAturan($mobile, '.sidebar-scroll');

    // `overflow: hidden` pada <body> tidak menghentikan rubber-band iOS.
    expect($gulir)->toContain('overscroll-behavior: contain')
        ->toContain('-webkit-overflow-scrolling: touch')
        ->toContain('touch-action: pan-y');
});
