@php
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Support\StaffMenu;
use App\Support\StaffRole;
use Illuminate\Support\Facades\Route;

$user          = auth()->user();
$defaultAvatar = asset('assets/img/logo.png');
$avatar        = $defaultAvatar;
if (! empty($user?->foto)) {
    $photoPath = ltrim($user->foto, '/');
    if (file_exists(public_path($photoPath))) {
        $avatar = asset($photoPath);
    }
}

$userName = $user?->name ?? 'Pengguna';
$userRole = StaffRole::label($user);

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

$searchItems = [];
if (StaffRole::isStaff($user)) {
    foreach (StaffMenu::for($user) as $section) {
        foreach ($section['items'] as $item) {
            if (! empty($item['link']) && $item['link'] !== '#') {
                $searchItems[] = [
                    'label' => $item['label'],
                    'group' => $section['header'],
                    'url' => $item['link'],
                ];
            }
            foreach ($item['children'] ?? [] as $child) {
                if (! empty($child['link']) && $child['link'] !== '#') {
                    $searchItems[] = [
                        'label' => $child['label'],
                        'group' => $item['label'],
                        'url' => $child['link'],
                    ];
                }
            }
        }
    }
}
@endphp

<nav class="app-header fixed top-0 right-0 z-30 flex items-center justify-between h-16 min-h-[64px] px-4 lg:px-6 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 shadow-xs transition-all duration-300" aria-label="Navigasi utama"
     x-data="backendNavbar(@js($searchItems))"
     @keydown.escape.stop.prevent="closePanel(true)"
     @click.outside="closePanel()"
     @focusin.window="if (!$el.contains($event.target)) closePanel()"
     @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); openSearch(); }">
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
                aria-label="Perkecil atau perlebar menu samping"
                title="Perkecil / perlebar menu samping">
            <i class="bi bi-grid-fill sidebar-toggle-icon-mini text-base" aria-hidden="true"></i>
            <i class="bi bi-list sidebar-toggle-icon-drawer text-lg" aria-hidden="true"></i>
        </button>

        @unless($isSupervisor)
        <div class="navbar-period hidden sm:flex items-center">
            <div class="navbar-active-pill inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/80 shadow-xs">
                <span class="pill-item flex items-center gap-1.5 whitespace-nowrap">
                    <i class="ri-calendar-fill text-indigo-600 dark:text-indigo-400" aria-hidden="true"></i>
                    {{ $tpLabel ?: 'Periode belum diatur' }}
                </span>
                @if($tpLabel)
                <span class="pill-divider w-px h-3.5 bg-indigo-300 dark:bg-indigo-700" aria-hidden="true"></span>
                <span class="pill-item flex items-center gap-1.5 whitespace-nowrap">
                    <i class="ri-bookmark-fill text-indigo-600 dark:text-indigo-400" aria-hidden="true"></i>
                    Smt: {{ $smtLabel }}
                </span>
                @endif
            </div>
        </div>
        @endunless
    </div>

    <div class="navbar-search-wrap flex-1 max-w-md mx-auto px-4 hidden md:flex items-center relative" :class="{ 'is-open': panel === 'search' }">
        <label class="navbar-search-box flex items-center gap-2.5 w-full px-3.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-slate-400 focus-within:border-primary-500 focus-within:bg-white dark:focus-within:bg-slate-900 focus-within:ring-2 focus-within:ring-primary-500/20 transition shadow-xs cursor-text" for="navbar-search-input">
            <i class="ri-search-line text-sm text-slate-400 dark:text-slate-500" aria-hidden="true"></i>
            <input type="search"
                   id="navbar-search-input"
                   x-ref="searchInput"
                   x-model="query"
                   placeholder="Cari menu…"
                   aria-label="Cari menu"
                   role="combobox"
                   aria-autocomplete="list"
                   aria-haspopup="dialog"
                   aria-controls="navbar-search-results"
                   :aria-expanded="panel === 'search'"
                   autocomplete="off"
                   class="navbar-search-input flex-1 min-w-0 border-0 bg-transparent text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none"
                   @focus="if (!restoringFocus) openSearch($event.currentTarget)"
                   @click="openSearch($event.currentTarget)"
                   @input="if (panel !== 'search') openSearch($event.currentTarget)"
                   @keydown.arrow-down.prevent="focusSearchResult('first')"
                   @keydown.arrow-up.prevent="focusSearchResult('last')">
            <kbd class="navbar-search-kbd px-1.5 py-0.5 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-[10px] font-mono font-semibold text-slate-400 shadow-2xs" aria-hidden="true">Ctrl K</kbd>
        </label>
        <div id="navbar-search-results"
             x-ref="searchResults"
             x-show="panel === 'search'" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
             class="navbar-search-results absolute top-full left-4 right-4 mt-2 max-h-80 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-xl p-2 z-50"
             role="dialog"
             aria-label="Hasil pencarian menu">
            <template x-for="(item, index) in matches" :key="item.url + ':' + index">
                <a :href="item.url" class="navbar-search-result flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 hover:text-primary-600 dark:hover:text-primary-400 transition"
                   @keydown.arrow-down.prevent="moveSearchResult(1, $event.currentTarget)"
                   @keydown.arrow-up.prevent="moveSearchResult(-1, $event.currentTarget)">
                    <span class="font-medium truncate" x-text="item.label"></span>
                    <small class="shrink-0 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-[10px] text-slate-500 dark:text-slate-400" x-text="item.group"></small>
                </a>
            </template>
            <p x-show="matches.length === 0" class="navbar-search-empty py-6 text-center text-xs text-slate-400" role="status"
               x-text="query.trim() ? 'Menu tidak ditemukan. Coba kata kunci lain.' : 'Belum ada menu yang tersedia.'"></p>
        </div>
    </div>

    <ul class="navbar-actions flex items-center gap-1 sm:gap-2 list-none m-0 p-0">
        <li class="flex md:hidden items-center">
            <button type="button"
                    x-ref="mobileSearch"
                    class="navbar-mobile-search navbar-icon-btn flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    aria-label="Cari menu"
                    aria-haspopup="dialog"
                    aria-controls="navbar-search-results"
                    :aria-expanded="panel === 'search'"
                    @click="openSearch($event.currentTarget)">
                <i class="bi bi-search text-sm" aria-hidden="true"></i>
            </button>
        </li>
        <li class="flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    id="theme-toggle"
                    aria-label="Tema gelap"
                    aria-pressed="false">
                <i class="bi bi-moon-stars text-base" data-theme-icon aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Tema gelap</span>
            </button>
        </li>
        <li class="flex items-center relative">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                    id="appearance-toggle"
                    @click="togglePanel('appearance', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-appearance-panel"
                    :aria-expanded="panel === 'appearance'"
                    aria-label="Pengaturan tampilan">
                <i class="bi bi-sliders text-base" aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Pengaturan tampilan</span>
            </button>
            <div id="navbar-appearance-panel"
                 x-show="panel === 'appearance'" x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                 class="navbar-panel navbar-appearance-panel absolute top-full right-0 mt-2 w-64 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-xl p-3.5 z-50"
                 role="dialog" aria-label="Pengaturan tampilan">
                <div class="appearance-section">
                    <span class="appearance-title block text-[10px] font-bold tracking-wider text-slate-400 uppercase mb-2">Tema</span>
                    <div class="appearance-choices grid grid-cols-2 gap-2" role="group" aria-label="Pilih tema">
                        <button type="button" class="appearance-choice flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:border-primary-500 hover:text-primary-600 transition cursor-pointer"
                                data-theme-choice="light"
                                onclick="window.cbtThemeSet(false)">
                            <i class="bi bi-sun text-sm" aria-hidden="true"></i><span>Terang</span>
                        </button>
                        <button type="button" class="appearance-choice flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:border-primary-500 hover:text-primary-600 transition cursor-pointer"
                                data-theme-choice="dark"
                                onclick="window.cbtThemeSet(true)">
                            <i class="bi bi-moon-stars text-sm" aria-hidden="true"></i><span>Gelap</span>
                        </button>
                    </div>
                </div>
                <div class="appearance-section mt-3 pt-3 border-t border-slate-100 dark:border-slate-700/60">
                    <span class="appearance-title block text-[10px] font-bold tracking-wider text-slate-400 uppercase mb-2">Tata letak</span>
                    <div class="appearance-choices grid grid-cols-2 gap-2" role="group" aria-label="Pilih tata letak">
                        <button type="button" class="appearance-choice flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:border-primary-500 hover:text-primary-600 transition cursor-pointer"
                                data-layout-choice="fluid"
                                onclick="window.cbtLayoutSet('fluid')">
                            <i class="bi bi-arrows-angle-expand text-xs" aria-hidden="true"></i><span>Penuh</span>
                        </button>
                        <button type="button" class="appearance-choice flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:border-primary-500 hover:text-primary-600 transition cursor-pointer"
                                data-layout-choice="boxed"
                                onclick="window.cbtLayoutSet('boxed')">
                            <i class="bi bi-bounding-box text-xs" aria-hidden="true"></i><span>Kotak</span>
                        </button>
                    </div>
                </div>
                <div class="appearance-section mt-3 pt-3 border-t border-slate-100 dark:border-slate-700/60 flex items-center justify-between">
                    <span class="appearance-title text-[10px] font-bold tracking-wider text-slate-400 uppercase m-0">Cache Redis</span>
                    <span class="navbar-redis-badge inline-flex items-center gap-1 text-[11px] font-semibold {{ $redisOnline ? 'text-emerald-500' : 'text-slate-400' }}"
                          title="Status cache Redis">
                        <i class="ri-database-2-fill" aria-hidden="true"></i>
                        {{ $redisOnline ? 'Aktif' : 'Non-aktif' }}
                    </span>
                </div>
            </div>
        </li>
        <li class="hidden sm:flex items-center relative">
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
                <i class="bi bi-clock text-primary-500" aria-hidden="true"></i>
                <span id="live-clock">--:--:--</span>
            </div>
        </li>
        <li class="list-none relative">
            <button type="button"
                    class="navbar-user-btn flex items-center gap-2 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer border border-transparent hover:border-slate-200 dark:hover:border-slate-700"
                    @click="togglePanel('user', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-user-menu"
                    :aria-expanded="panel === 'user'"
                    aria-label="Menu pengguna">
                <img src="{{ $avatar }}"
                     class="user-avatar w-8 h-8 rounded-full object-cover ring-2 ring-primary-500/20"
                     alt="Foto {{ $userName }}"
                     data-fallback-src="{{ $defaultAvatar }}"
                     onerror="this.onerror = null; this.src = this.dataset.fallbackSrc;">
                <span class="navbar-user-info hidden lg:flex flex-col text-left">
                    <span class="user-name text-xs font-bold text-slate-800 dark:text-slate-100 leading-tight block truncate max-w-[120px]">{{ $userName }}</span>
                    <span class="user-role text-[10px] font-medium text-slate-500 dark:text-slate-400 capitalize block">{{ $userRole }}</span>
                </span>
                <i class="bi bi-chevron-down text-[10px] text-slate-400 ml-0.5" aria-hidden="true"></i>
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
                       class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">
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
    function backendNavbar(items) {
        return {
            panel: null,
            query: '',
            trigger: null,
            restoringFocus: false,
            get matches() {
                const query = this.query.trim().toLocaleLowerCase('id');
                return items.filter(item => !query || `${item.label} ${item.group}`.toLocaleLowerCase('id').includes(query)).slice(0, 10);
            },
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
                    this.restoringFocus = true;
                    this.$nextTick(() => {
                        const target = trigger === this.$refs.searchInput && window.matchMedia('(max-width: 767px)').matches
                            ? this.$refs.mobileSearch : trigger;
                        target.focus();
                        this.restoringFocus = false;
                    });
                }
            },
            openSearch(trigger = null) {
                if (this.panel !== 'search') {
                    this.trigger = trigger || document.activeElement;
                    this.panel = 'search';
                }
                this.$nextTick(() => this.$refs.searchInput.focus());
            },
            focusSearchResult(edge) {
                if (this.panel !== 'search') this.openSearch(this.$refs.searchInput);
                this.$nextTick(() => {
                    const links = this.$refs.searchResults.querySelectorAll('a[href]');
                    const link = edge === 'last' ? links[links.length - 1] : links[0];
                    if (link) link.focus();
                });
            },
            moveSearchResult(direction, current) {
                const links = Array.from(this.$refs.searchResults.querySelectorAll('a[href]'));
                const next = links[links.indexOf(current) + direction];
                (next || this.$refs.searchInput).focus();
            },
        };
    }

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
