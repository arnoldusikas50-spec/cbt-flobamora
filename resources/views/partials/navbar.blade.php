@php
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Support\StaffRole;
use Illuminate\Support\Facades\Route;

$user          = auth()->user();
$defaultAvatar = asset('assets/img/logo.png');
$avatar        = $defaultAvatar;
$rawPhoto      = $user?->photo ?? $user?->foto ?? ($user?->role === 'guru' ? $user?->teacher?->photo : null);
if (! empty($rawPhoto)) {
    $photoPath = ltrim($rawPhoto, '/');
    if (file_exists(public_path($photoPath))) {
        $avatar = asset($photoPath);
    }
}

$userName = $user?->name ?? 'Pengguna';
$userRole = StaffRole::label($user);

if (empty($tp_active) || empty($smt_active)) {
    try {
        $tp_active  = $tp_active  ?? AcademicYear::where('is_active', true)->first();
        $smt_active = $smt_active ?? AcademicSemester::where('is_active', true)->first();
    } catch (\Throwable) {}
}
$tpLabel  = $tp_active?->year ?? $tp_active?->tahun ?? null;
$smtLabel = $smt_active?->semester ?? $smt_active?->smt ?? '—';

$isSupervisor = StaffRole::isSupervisor($user);
$profilLink = Route::has('cbt.profil.index') ? route('cbt.profil.index') : '#';

// Ikon peran melengkapi warna aksen: pengguna buta warna tetap bisa membedakan
// area kerja dari glif dan label teks, bukan dari hue saja.
$roleIcon = match (StaffRole::of($user)) {
    'guru' => 'ri-book-open-fill',
    'panitia' => 'ri-community-fill',
    'pengawas' => 'ri-eye-fill',
    default => 'ri-shield-star-fill',
};
@endphp

<nav class="app-header fixed top-0 right-0 left-0 z-30 flex items-center justify-between h-16 min-h-[64px] px-4 lg:left-[250px] lg:mini:left-[70px] lg:px-6 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 shadow-xs transition-all duration-300" aria-label="Navigasi utama"
     x-data="backendNavbar()"
     @keydown.escape.stop.prevent="closePanel(true)"
     @click.outside="closePanel()"
     @focusin.window="if (!$el.contains($event.target)) closePanel()">
    <div class="navbar-leading flex items-center gap-2.5 sm:gap-3">
        <a href="{{ route('cbt.admin.dashboard') }}" class="navbar-logo-link hidden max-lg:flex items-center mr-1" title="Beranda Dashboard">
            <img src="{{ asset('assets/img/logo_cbt.png') }}"
                 alt="Logo CBT"
                 class="navbar-logo h-8 w-auto object-contain"
                 onerror="this.src='{{ asset('assets/img/favicon.png') }}'; this.onerror=null;">
        </a>

        <button type="button"
                id="sidebar-toggle"
                class="sidebar-toggle-btn flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 hover:border-primary-300 dark:hover:border-primary-700 transition cursor-pointer shadow-xs"
                :class="{ 'is-active bg-primary-50 dark:bg-primary-950/60 text-primary-600 dark:text-primary-400 border-primary-300 dark:border-primary-800': sidebarMini }"
                :aria-pressed="sidebarMini"
                :aria-expanded="desktopSidebar ? !sidebarMini : mobileSidebarOpen"
                aria-controls="app-sidebar"
                @click="window.matchMedia('(min-width: 992px)').matches
                    ? (sidebarMini = !sidebarMini)
                    : (mobileSidebarOpen = !mobileSidebarOpen)"
                aria-label="Menu navigasi"
                title="Menu navigasi"
                :aria-label="desktopSidebar ? (sidebarMini ? 'Perlebar menu samping' : 'Perkecil menu samping') : (mobileSidebarOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi')"
                :title="desktopSidebar ? (sidebarMini ? 'Perlebar menu samping' : 'Perkecil menu samping') : (mobileSidebarOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi')">
            <i class="ri ri-grid-fill sidebar-toggle-icon-mini text-base" aria-hidden="true"></i>
            <i class="ri ri-list-unordered sidebar-toggle-icon-drawer text-lg" aria-hidden="true"></i>
        </button>

        @unless($isSupervisor)
        <div class="navbar-period hidden sm:flex items-center">
            <div class="navbar-active-pill inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300 border border-primary-200/80 dark:border-primary-800/80 shadow-xs">
                <span class="pill-item flex items-center gap-1.5 whitespace-nowrap">
                    <i class="ri-calendar-fill text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                    {{ $tpLabel ?: 'Periode belum diatur' }}
                </span>
                @if($tpLabel)
                <span class="pill-divider w-px h-3.5 bg-primary-300 dark:bg-primary-700" aria-hidden="true"></span>
                <span class="pill-item flex items-center gap-1.5 whitespace-nowrap">
                    <i class="ri-bookmark-fill text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                    Smt: {{ $smtLabel }}
                </span>
                @endif
            </div>
        </div>
        @endunless

        {{-- Chip peran: kanal identitas kedua setelah warna sidebar. Labelnya
             selalu hadir supaya warna bukan satu-satunya pembeda. --}}
        <span class="role-chip inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[0.68rem] font-bold leading-tight border-[color-mix(in_srgb,var(--role-accent,#0b5fef)_28%,transparent)] bg-[var(--role-accent-soft,#e1edff)] text-[var(--role-accent-strong,#0943aa)] max-[575.98px]:hidden dark:bg-[color-mix(in_srgb,var(--role-accent-on-dark,#5a95ff)_18%,transparent)] dark:border-[color-mix(in_srgb,var(--role-accent-on-dark,#5a95ff)_38%,transparent)] dark:text-[var(--role-accent-on-dark,#5a95ff)]" title="Anda masuk sebagai {{ $userRole }}">
            <i class="ri {{ $roleIcon }} text-[0.85rem] text-[var(--role-accent,#0b5fef)] dark:text-[var(--role-accent-on-dark,#5a95ff)]" aria-hidden="true"></i>
            <span>{{ $userRole }}</span>
        </span>
    </div>

    <ul class="navbar-actions flex items-center gap-1 sm:gap-2 list-none m-0 p-0">
        <li class="flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    id="theme-toggle"
                    title="Tema gelap"
                    aria-label="Tema gelap"
                    aria-pressed="false">
                <i class="ri ri-moon-line text-base" data-theme-icon aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Tema gelap</span>
            </button>
        </li>
        {{-- Notifikasi tersedia di semua lebar layar, termasuk ponsel: dulu
             `hidden sm:flex` membuat panel ini hilang total di bawah 640px.
             Lebar panelnya dijaga media query di admin.css agar tidak melewati
             layar 320px. --}}
        <li class="flex items-center relative">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    @click="togglePanel('notifications', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-notifications"
                    :aria-expanded="panel === 'notifications'"
                    aria-label="Notifikasi">
                <i class="ri-notification-3-fill text-base" aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Notifikasi</span>
            </button>
            <div id="navbar-notifications"
                 x-show="panel === 'notifications'" x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                 class="navbar-panel navbar-notif-dropdown absolute top-full right-0 mt-2 w-72 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-xl p-0 z-50 overflow-hidden"
                 role="dialog" aria-label="Notifikasi">
                <div class="notif-header flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-700/60 bg-slate-50/50 dark:bg-slate-800/50">
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Notifikasi</span>
                    <i class="ri-check-double-line text-slate-400 text-xs" aria-hidden="true"></i>
                </div>
                <div class="notif-body p-4">
                    <div class="notif-empty flex flex-col items-center justify-center py-4 text-center text-slate-400">
                        <i class="ri-notification-off-line text-2xl mb-1 text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
                        <p class="text-xs m-0">Belum ada notifikasi baru</p>
                    </div>
                </div>
            </div>
        </li>
        <li class="hidden xl:flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    onclick="(async () => { try { if (document.fullscreenElement) { await document.exitFullscreen?.(); } else { await document.documentElement.requestFullscreen?.(); } } catch (_) {} })()"
                    aria-label="Layar penuh">
                <i class="ri-fullscreen-line text-base" aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Layar penuh</span>
            </button>
        </li>
        <li class="hidden 2xl:flex items-center">
            <div class="navbar-clock flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-xs font-mono font-semibold text-slate-700 dark:text-slate-200 shadow-2xs" title="Waktu saat ini">
                <i class="ri ri-time-line text-primary-500" aria-hidden="true"></i>
                <span id="live-clock">--:--:--</span>
            </div>
        </li>
        <li class="list-none relative">
            <button type="button"
                    class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer border border-transparent hover:border-slate-200 dark:hover:border-slate-700"
                    @click="togglePanel('user', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-user-menu"
                    :aria-expanded="panel === 'user'"
                    aria-label="Menu pengguna">
                <img src="{{ $avatar }}"
                     class="w-8 h-8 rounded-full object-cover ring-2 ring-primary-500/20"
                     alt="Foto {{ $userName }}"
                     data-fallback-src="{{ $defaultAvatar }}"
                     onerror="this.onerror = null; this.src = this.dataset.fallbackSrc;">
                <span class="navbar-user-info hidden lg:flex flex-col text-left">
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-tight block truncate max-w-[120px]">{{ $userName }}</span>
                    <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400 capitalize block">{{ $userRole }}</span>
                </span>
                <i class="ri ri-arrow-down-s-line text-[10px] text-slate-400 ml-0.5" aria-hidden="true"></i>
            </button>
            <div id="navbar-user-menu"
                 x-show="panel === 'user'" x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                 class="navbar-panel dropdown-menu-user absolute top-full right-0 mt-2 w-56 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-xl p-3 z-50"
                 role="dialog" aria-label="Menu pengguna">
                <div class="dropdown-user-header flex flex-col items-center text-center pb-3 border-b border-slate-100 dark:border-slate-700/60">
                    <img src="{{ $avatar }}"
                         class="w-12 h-12 rounded-full object-cover ring-2 ring-primary-500/20 mb-2"
                         alt="Foto {{ $userName }}"
                         data-fallback-src="{{ $defaultAvatar }}"
                         onerror="this.onerror = null; this.src = this.dataset.fallbackSrc;">
                    <p class="name text-xs font-bold text-slate-800 dark:text-slate-100 m-0">{{ $userName }}</p>
                    <span class="role text-[10px] font-medium text-slate-500 dark:text-slate-400 capitalize mt-0.5">{{ $userRole }}</span>
                </div>
                <div class="dropdown-user-footer flex items-center gap-2 mt-3 pt-1">
                    <a href="{{ $profilLink }}"
                       class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <i class="ri-account-circle-fill" aria-hidden="true"></i>
                        <span>Profil</span>
                    </a>
                    <button type="button"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                            onclick="document.getElementById('navbar-logout-form').submit()">
                        <i class="ri-logout-box-r-line" aria-hidden="true"></i>
                        <span>Logout</span>
                    </button>
                </div>
            </div>
        </li>
    </ul>
</nav>

<form id="navbar-logout-form" action="{{ route('logout') }}" method="POST" hidden>
    @csrf
</form>

<script>
    function backendNavbar() {
        return {
            panel: null,
            trigger: null,
            togglePanel(name, trigger) {
                if (this.panel === name) {
                    this.closePanel();
                    return;
                }
                this.trigger = trigger;
                this.panel = name;
            },
            closePanel(returnFocus = false) {
                if (!this.panel) return;
                const trigger = this.trigger;
                this.panel = null;
                this.trigger = null;
                if (returnFocus && trigger) {
                    this.$nextTick(() => trigger.focus());
                }
            },
        };
    }

    // Pengalih tema. Kelas .dark pada <html> adalah SATU-SATUNYA sakelar: Tailwind
    // mengaktifkan varian dark: lewat @custom-variant, dan blok html.dark di
    // ynex-theme.css menukar variabel warnanya.
    (function () {
        var tombol = document.getElementById('theme-toggle');
        var akar = document.documentElement;

        function terapkan(gelap) {
            akar.classList.toggle('dark', gelap);
            if (tombol) {
                var ikon = tombol.querySelector('[data-theme-icon]');
                tombol.setAttribute('aria-pressed', gelap ? 'true' : 'false');
                var label = gelap ? 'Kembali ke tema terang' : 'Tema gelap';
                tombol.setAttribute('aria-label', label);
                tombol.setAttribute('title', label);
                var balon = tombol.querySelector('.hs-tooltip-content');
                if (balon) { balon.textContent = label; }
                if (ikon) { ikon.className = 'ri text-base ' + (gelap ? 'ri-sun-line' : 'ri-moon-line'); }
            }
        }

        window.cbtThemeSet = function (gelap) {
            try { localStorage.setItem('cbt-theme', gelap ? 'dark' : 'light'); } catch (e) { /* ditolak: tetap ganti, hanya tidak persisten */ }
            terapkan(!!gelap);
        };

        terapkan(akar.classList.contains('dark'));

        if (tombol) {
            tombol.addEventListener('click', function () {
                window.cbtThemeSet(!akar.classList.contains('dark'));
            });
        }
    })();
</script>
