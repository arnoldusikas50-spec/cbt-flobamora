@php
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Support\StaffRole;
use Illuminate\Support\Facades\Route;

// ── Avatar ──────────────────────────────────────────────────────────────────
$user        = auth()->user();
$defaultAvatar = asset('assets/img/logo.png');
$avatar        = $defaultAvatar;
if (! empty($user?->foto)) {
    $photoPath = ltrim($user->foto, '/');
    if (file_exists(public_path($photoPath))) {
        $avatar = asset($photoPath);
    }
}

// ── User name & role ─────────────────────────────────────────────────────────
// `role_name` dan `nama` adalah kunci session CI4 yang tidak pernah ditulis port ini,
// jadi label peran dibaca dari kolom users.role lewat StaffRole.
$userName = $user?->name ?? 'Pengguna';
$userRole = StaffRole::label($user);

// ── Redis status ─────────────────────────────────────────────────────────────
$redisOnline = false;
try {
    if (class_exists('Redis')) {
        $r = new \Redis();
        $redisOnline = @$r->connect(
            config('database.redis.default.host', '127.0.0.1'),
            (int) config('database.redis.default.port', 6379),
            0.3
        );
        if ($redisOnline) { $r->close(); }
    }
} catch (\Throwable) {}

// ── Active TP & Semester ──────────────────────────────────────────────────────
if (empty($tp_active) || empty($smt_active)) {
    try {
        $tp_active  = $tp_active  ?? AcademicYear::where('is_active', true)->first();
        $smt_active = $smt_active ?? AcademicSemester::where('is_active', true)->first();
    } catch (\Throwable) {}
}
$tpLabel  = $tp_active?->year  ?? $tp_active?->tahun  ?? '—';
$smtLabel = $smt_active?->semester ?? $smt_active?->smt ?? '—';

// ── Supervisor check ──────────────────────────────────────────────────────────
// Dulu cabangnya membaca session('role') == 4 dan tabel master_panitia — keduanya warisan
// CI4 yang tidak pernah ditulis port, jadi chip pengawas tidak pernah muncul dan panitia
// ikut dianggap pengawas. Sumber peran yang sah adalah users.role.
$isSupervisor = StaffRole::isSupervisor($user);

// ── Profile link ──────────────────────────────────────────────────────────────
// Dulu jatuh ke halaman Profil Sekolah untuk semua peran, karena `guru.dashboard` dan
// `panitia.dashboard` adalah nama route CI4 yang tidak ada di port ini.
$profilLink = Route::has('cbt.profil.index') ? route('cbt.profil.index') : '#';
@endphp

<nav class="app-header navbar" aria-label="Top navigation">

    {{-- ── Left: toggle + active-period pill ─────────────────────────────── --}}
    <ul class="flex list-none m-0 p-0 items-center gap-2">

        {{-- Main Sidebar toggle: 70px icon-only mode --}}
        <li class="list-none">
            {{-- State togglenya sekarang dibacakan. Tombol ini punya dua mode (perkecil sidebar
                 di desktop, buka laci di ponsel) tapi dulu hanya membawa aria-label statis
                 "Toggle Sidebar": pembaca layar tidak pernah tahu posisinya sedang aktif atau
                 tidak, dan labelnya juga bahasa Inggris di antarmuka bahasa Indonesia. --}}
            <button type="button"
                    class="sidebar-toggle-btn"
                    :class="{ 'is-active': sidebarMini }"
                    :aria-pressed="sidebarMini"
                    :aria-expanded="mobileSidebarOpen"
                    aria-controls="app-sidebar"
                    x-on:click="window.matchMedia('(min-width: 992px)').matches
                        ? (sidebarMini = !sidebarMini)
                        : (mobileSidebarOpen = !mobileSidebarOpen)"
                    aria-label="Perkecil atau perlebar menu samping"
                    title="Perkecil / perlebar menu samping">
                {{-- Dua ikon ini dulu dipilih dengan x-show="window.matchMedia(...)". ekspresi itu
                     dievaluasi sekali saat Alpine init dan tidak pernah dihitung ulang saat jendela
                     diubah, jadi tombol tetap memakai ikon "drawer" di layar yang sudah melebar.
                     Tanpa x-cloak, keduanya juga sempat tampil berdampingan sebelum Alpine jalan.
                     Kelasnya sekarang murni CSS dengan breakpoint yang sama dengan sidebar (992px),
                     bukan breakpoint Tailwind (1024px). --}}
                <i class="bi bi-grid-fill sidebar-toggle-icon-mini" aria-hidden="true"></i>
                <i class="bi bi-list sidebar-toggle-icon-drawer" aria-hidden="true"></i>
            </button>
        </li>

        {{-- Active TP / Semester pill (hide for supervisor & small screens) --}}
        @unless($isSupervisor)
        <li class="hidden lg:block">
            <div class="navbar-active-pill">
                <span class="pill-item">
                    <i class="ri-calendar-fill" style="color:var(--ynex-primary);"></i>
                    {{ $tpLabel }}
                </span>
                <span class="pill-divider"></span>
                <span class="pill-item">
                    <i class="ri-bookmark-fill" style="color:var(--ynex-primary);"></i>
                    Smt: {{ $smtLabel }}
                </span>
                <span class="pill-divider"></span>
                <span class="navbar-redis-badge {{ $redisOnline ? 'online' : 'offline' }}"
                      title="Redis cache status">
                    <i class="ri-database-2-fill"></i>
                    Redis: {{ $redisOnline ? 'ON' : 'OFF' }}
                </span>
            </div>
        </li>
        @endunless
    </ul>

    {{-- ── Center: Ynex-style search bar ───────────────────────────────────────
         A prominent search pill in the navbar center, matching Ynex template's
         global search aesthetic. Hidden on small screens. --}}
    <div class="navbar-search-wrap hidden md:flex" x-data="{ searchOpen: false }">
        <div class="navbar-search-box" @click="searchOpen = true">
            <i class="ri-search-line" aria-hidden="true"></i>
            <input type="text"
                   placeholder="Cari menu, siswa, jadwal…"
                   aria-label="Pencarian global"
                   class="navbar-search-input"
                   @blur="setTimeout(() => searchOpen = false, 200)">
            <kbd class="navbar-search-kbd">Ctrl K</kbd>
        </div>
    </div>

    {{-- ── Right: clock + user menu ────────────────────────────────────────── --}}
    <ul class="flex list-none m-0 p-0 items-center gap-2 ms-auto">

        {{-- Pengalih tema terang/gelap. Sengaja JS polos, bukan x-data Alpine:
             tombol ini harus tetap hidup saat Alpine tidak tercapai (layout masih
             menarik Alpine dari CDN — keputusan #111 belum ditutup), dan state-nya
             sudah disiapkan skrip <head> supaya tidak ada kedip saat pindah halaman. --}}
        <li class="hidden lg:flex items-center">
            {{-- Tooltip bergaya Ynex (Preline, `hs-tooltip`). Atribut title natif
                 sengaja dilepas: kalau keduanya hidup, dua balon muncul bertumpuk.
                 Teksnya disinkronkan skrip di bawah bersama aria-label. --}}
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    id="theme-toggle"
                    aria-label="Tema gelap"
                    aria-pressed="false">
                <i class="bi bi-moon-stars" data-theme-icon aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Tema gelap</span>
            </button>
        </li>

        {{-- Pengaturan tampilan: tema (terang/gelap) + lebar tata letak (penuh/kotak).
             Tombol-tombolnya memanggil helper global window.cbtThemeSet / window.cbtLayoutSet,
             bukan menyimpan estado sendiri, supaya panel dan tombol tema di kiri tetap satu
             sumber kebenaran dan tidak bisa saling bertentangan. --}}
        <li class="hidden lg:flex items-center" x-data="{ apprOpen: false }">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    id="appearance-toggle"
                    @click="apprOpen = !apprOpen"
                    aria-haspopup="true"
                    :aria-expanded="apprOpen"
                    aria-label="Pengaturan tampilan">
                <i class="bi bi-sliders"></i>
                <span class="hs-tooltip-content" role="tooltip">Pengaturan tampilan</span>
            </button>
            <div x-show="apprOpen" x-cloak
                 @click.away="apprOpen = false"
                 @keydown.escape.window="apprOpen = false"
                 x-transition
                 :class="{ show: apprOpen }"
                 class="dropdown-menu dropdown-menu-end navbar-appearance-panel">
                <div class="appearance-section">
                    <span class="appearance-title">Tema</span>
                    <div class="appearance-choices" role="group" aria-label="Pilih tema">
                        <button type="button" class="appearance-choice"
                                data-theme-choice="light"
                                onclick="window.cbtThemeSet(false)">
                            <i class="bi bi-sun"></i><span>Terang</span>
                        </button>
                        <button type="button" class="appearance-choice"
                                data-theme-choice="dark"
                                onclick="window.cbtThemeSet(true)">
                            <i class="bi bi-moon-stars"></i><span>Gelap</span>
                        </button>
                    </div>
                </div>
                <div class="appearance-section">
                    <span class="appearance-title">Tata letak</span>
                    <div class="appearance-choices" role="group" aria-label="Pilih tata letak">
                        <button type="button" class="appearance-choice"
                                data-layout-choice="fluid"
                                onclick="window.cbtLayoutSet('fluid')">
                            <i class="bi bi-arrows-angle-expand"></i><span>Penuh</span>
                        </button>
                        <button type="button" class="appearance-choice"
                                data-layout-choice="boxed"
                                onclick="window.cbtLayoutSet('boxed')">
                            <i class="bi bi-bounding-box"></i><span>Kotak</span>
                        </button>
                    </div>
                </div>
            </div>
        </li>

        {{-- Quick notification icon (Ynex style) --}}
        <li class="hidden lg:flex items-center" x-data="{ notifOpen: false }">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    @click="notifOpen = !notifOpen"
                    aria-haspopup="true"
                    :aria-expanded="notifOpen"
                    aria-label="Notifikasi">
                <i class="ri-notification-3-fill"></i>
                <span class="navbar-icon-dot"></span>
                <span class="hs-tooltip-content" role="tooltip">Notifikasi</span>
            </button>
            <div x-show="notifOpen" x-cloak
                 @click.away="notifOpen = false"
                 @keydown.escape.window="notifOpen = false"
                 x-transition
                 :class="{ show: notifOpen }"
                 class="dropdown-menu dropdown-menu-end navbar-notif-dropdown">
                <div class="notif-header">
                    <span>Notifikasi</span>
                    <i class="ri-check-double-line text-slate-400" style="font-size:.8rem"></i>
                </div>
                <div class="notif-body">
                    <div class="notif-empty">
                        <i class="ri-notification-off-line"></i>
                        <p>Belum ada notifikasi baru</p>
                    </div>
                </div>
            </div>
        </li>

        {{-- Fullscreen toggle (Ynex style) --}}
        <li class="hidden lg:flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    onclick="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()"
                    aria-label="Layar penuh">
                <i class="ri-fullscreen-line"></i>
                <span class="hs-tooltip-content" role="tooltip">Layar penuh</span>
            </button>
        </li>

        {{-- Live clock --}}
        <li class="hidden md:flex items-center">
            <div class="navbar-clock" aria-live="polite" aria-atomic="true" title="Waktu server saat ini">
                <i class="ri-time-fill"></i>
                <span id="live-clock">--:--:--</span>
            </div>
        </li>

        {{-- User dropdown (Alpine.js) --}}
        <li class="list-none" x-data="{ userMenuOpen: false }">
            <button type="button"
                    class="navbar-user-btn"
                    @click="userMenuOpen = !userMenuOpen"
                    aria-haspopup="true"
                    :aria-expanded="userMenuOpen"
                    aria-label="Menu pengguna">
                <img src="{{ $avatar }}"
                     class="user-avatar"
                     alt="Foto {{ e($userName) }}"
                     onerror="this.src='{{ $defaultAvatar }}'">
                <div class="hidden md:block">
                    <span class="user-name block">{{ e($userName) }}</span>
                    <span class="user-role block">{{ e($userRole) }}</span>
                </div>
                <i class="ri-arrow-down-s-line ml-1" style="font-size:.7rem;color:#94a3b8;"></i>
            </button>

            {{-- Dropdown (Alpine) --}}
            <div x-show="userMenuOpen" x-cloak
                 @click.away="userMenuOpen = false"
                 @keydown.escape.window="userMenuOpen = false"
                 x-transition
                 :class="{ show: userMenuOpen }"
                 class="dropdown-menu dropdown-menu-user dropdown-menu-end"
                 style="position:absolute;right:0;top:100%;">
                <div class="dropdown-user-header">
                    <img src="{{ $avatar }}"
                         alt="Foto {{ e($userName) }}"
                         onerror="this.src='{{ $defaultAvatar }}'">
                    <p class="name">{{ e($userName) }}</p>
                    <span class="role">{{ e($userRole) }}</span>
                </div>
                <div class="dropdown-user-footer">
                    <a href="{{ $profilLink }}"
                       class="inline-flex flex-1 items-center justify-center gap-1 rounded-md bg-teal-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">
                        <i class="ri-account-circle-fill" aria-hidden="true"></i>
                        <span>Profil</span>
                    </a>
                    <button type="button"
                            class="inline-flex flex-1 items-center justify-center gap-1 rounded-md bg-red-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                            onclick="document.getElementById('navbar-logout-form').submit()">
                        <i class="ri-logout-box-r-line" aria-hidden="true"></i>
                        <span>Logout</span>
                    </button>
                </div>
            </div>
        </li>
    </ul>
</nav>

{{-- Hidden logout form --}}
<form id="navbar-logout-form" action="{{ route('logout') }}" method="POST" hidden>
    @csrf
</form>

<script>
    // Pengalih tema. Kelas .dark pada <html> adalah SATU-SATUNYA sakelar: Tailwind
    // mengaktifkan varian dark: lewat @custom-variant, dan blok html.dark di
    // ynex-theme.css menukar variabel warnanya. Atribut data-theme sengaja TIDAK
    // dipasang — tidak ada satu pun CSS/JS di proyek ini yang membacanya, dan
    // "sakelar kedua yang tak dipakai" persis jenis bangkai yang putaran-putaran
    // sebelumnya dicabut dari layar ini.
    (function () {
        var tombol = document.getElementById('theme-toggle');
        var akar = document.documentElement;

        // Sinkronkan seluruh kontrol yang menampilkan estado yang sama: tombol lonceng
        // tema di navbar dan kedua tombol pilihan di panel pengaturan tampilan.
        function terapkan(gelap) {
            akar.classList.toggle('dark', gelap);
            if (tombol) {
                var ikon = tombol.querySelector('[data-theme-icon]');
                tombol.setAttribute('aria-pressed', gelap ? 'true' : 'false');
                var label = gelap ? 'Kembali ke tema terang' : 'Tema gelap';
                tombol.setAttribute('aria-label', label);
                // Teks balon tooltip ikut berganti. Atribut title natif tidak dipakai
                // lagi di tombol ini (Preline yang menggambar balonnya).
                var balon = tombol.querySelector('.hs-tooltip-content');
                if (balon) { balon.textContent = label; }
                if (ikon) { ikon.className = 'bi ' + (gelap ? 'bi-sun' : 'bi-moon-stars'); }
            }
            document.querySelectorAll('[data-theme-choice]').forEach(function (el) {
                var aktif = (el.getAttribute('data-theme-choice') === 'dark') === gelap;
                el.classList.toggle('is-active', aktif);
                el.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
        }

        window.cbtThemeSet = function (gelap) {
            try { localStorage.setItem('cbt-theme', gelap ? 'dark' : 'light'); } catch (e) { /* ditolak: tetap ganti, hanya tidak persisten */ }
            terapkan(!!gelap);
        };

        // Sinkronkan dengan skrip <head> (mis. penyimpanan berubah di tab lain).
        terapkan(akar.classList.contains('dark'));

        if (tombol) {
            tombol.addEventListener('click', function () {
                window.cbtThemeSet(!akar.classList.contains('dark'));
            });
        }

        // ── Lebar tata letak (penuh / kotak) ─────────────────────────────────
        function terapkanLayout(kotak) {
            akar.classList.toggle('layout-boxed', kotak);
            document.querySelectorAll('[data-layout-choice]').forEach(function (el) {
                var aktif = (el.getAttribute('data-layout-choice') === 'boxed') === kotak;
                el.classList.toggle('is-active', aktif);
                el.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
        }

        window.cbtLayoutSet = function (mode) {
            var kotak = mode === 'boxed';
            try { localStorage.setItem('cbt:layout', kotak ? 'boxed' : 'fluid'); } catch (e) { /* tidak persisten */ }
            terapkanLayout(kotak);
        };

        terapkanLayout(akar.classList.contains('layout-boxed'));
    })();
</script>
