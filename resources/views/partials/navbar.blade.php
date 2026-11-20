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

<nav class="app-header" aria-label="Navigasi utama"
     x-data="backendNavbar(@js($searchItems))"
     @keydown.escape.stop.prevent="closePanel(true)"
     @click.outside="closePanel()"
     @focusin.window="if (!$el.contains($event.target)) closePanel()"
     @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); openSearch(); }">
    <div class="navbar-leading">
        <button type="button"
                id="sidebar-toggle"
                class="sidebar-toggle-btn"
                :class="{ 'is-active': sidebarMini }"
                :aria-pressed="sidebarMini"
                :aria-expanded="desktopSidebar ? !sidebarMini : mobileSidebarOpen"
                aria-controls="app-sidebar"
                @click="window.matchMedia('(min-width: 992px)').matches
                    ? (sidebarMini = !sidebarMini)
                    : (mobileSidebarOpen = !mobileSidebarOpen)"
                aria-label="Perkecil atau perlebar menu samping"
                title="Perkecil / perlebar menu samping">
            <i class="bi bi-grid-fill sidebar-toggle-icon-mini" aria-hidden="true"></i>
            <i class="bi bi-list sidebar-toggle-icon-drawer" aria-hidden="true"></i>
        </button>

        @unless($isSupervisor)
        <div class="navbar-period">
            <div class="navbar-active-pill">
                <span class="pill-item">
                    <i class="ri-calendar-fill" aria-hidden="true"></i>
                    {{ $tpLabel ?: 'Periode belum diatur' }}
                </span>
                @if($tpLabel)
                <span class="pill-divider" aria-hidden="true"></span>
                <span class="pill-item">
                    <i class="ri-bookmark-fill" aria-hidden="true"></i>
                    Smt: {{ $smtLabel }}
                </span>
                @endif
            </div>
        </div>
        @endunless
    </div>

    <div class="navbar-search-wrap" :class="{ 'is-open': panel === 'search' }">
        <label class="navbar-search-box" for="navbar-search-input">
            <i class="ri-search-line" aria-hidden="true"></i>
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
                   class="navbar-search-input"
                   @focus="if (!restoringFocus) openSearch($event.currentTarget)"
                   @click="openSearch($event.currentTarget)"
                   @input="if (panel !== 'search') openSearch($event.currentTarget)"
                   @keydown.arrow-down.prevent="focusSearchResult('first')"
                   @keydown.arrow-up.prevent="focusSearchResult('last')">
            <kbd class="navbar-search-kbd" aria-hidden="true">Ctrl K</kbd>
        </label>
        <div id="navbar-search-results"
             x-ref="searchResults"
             x-show="panel === 'search'" x-cloak
             class="navbar-search-results"
             role="dialog"
             aria-label="Hasil pencarian menu">
            <template x-for="(item, index) in matches" :key="item.url + ':' + index">
                <a :href="item.url" class="navbar-search-result"
                   @keydown.arrow-down.prevent="moveSearchResult(1, $event.currentTarget)"
                   @keydown.arrow-up.prevent="moveSearchResult(-1, $event.currentTarget)">
                    <span x-text="item.label"></span>
                    <small x-text="item.group"></small>
                </a>
            </template>
            <p x-show="matches.length === 0" class="navbar-search-empty" role="status"
               x-text="query.trim() ? 'Menu tidak ditemukan. Coba kata kunci lain.' : 'Belum ada menu yang tersedia.'"></p>
        </div>
    </div>

    <ul class="navbar-actions">
        <li class="flex md:hidden items-center">
            <button type="button"
                    x-ref="mobileSearch"
                    class="navbar-mobile-search navbar-icon-btn"
                    aria-label="Cari menu"
                    aria-haspopup="dialog"
                    aria-controls="navbar-search-results"
                    :aria-expanded="panel === 'search'"
                    @click="openSearch($event.currentTarget)">
                <i class="bi bi-search" aria-hidden="true"></i>
            </button>
        </li>
        <li class="flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    id="theme-toggle"
                    aria-label="Tema gelap"
                    aria-pressed="false">
                <i class="bi bi-moon-stars" data-theme-icon aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Tema gelap</span>
            </button>
        </li>
        <li class="flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    id="appearance-toggle"
                    @click="togglePanel('appearance', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-appearance-panel"
                    :aria-expanded="panel === 'appearance'"
                    aria-label="Pengaturan tampilan">
                <i class="bi bi-sliders" aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Pengaturan tampilan</span>
            </button>
            <div id="navbar-appearance-panel"
                 x-show="panel === 'appearance'" x-cloak x-transition
                 class="navbar-panel navbar-appearance-panel"
                 role="dialog" aria-label="Pengaturan tampilan">
                <div class="appearance-section">
                    <span class="appearance-title">Tema</span>
                    <div class="appearance-choices" role="group" aria-label="Pilih tema">
                        <button type="button" class="appearance-choice"
                                data-theme-choice="light"
                                onclick="window.cbtThemeSet(false)">
                            <i class="bi bi-sun" aria-hidden="true"></i><span>Terang</span>
                        </button>
                        <button type="button" class="appearance-choice"
                                data-theme-choice="dark"
                                onclick="window.cbtThemeSet(true)">
                            <i class="bi bi-moon-stars" aria-hidden="true"></i><span>Gelap</span>
                        </button>
                    </div>
                </div>
                <div class="appearance-section">
                    <span class="appearance-title">Tata letak</span>
                    <div class="appearance-choices" role="group" aria-label="Pilih tata letak">
                        <button type="button" class="appearance-choice"
                                data-layout-choice="fluid"
                                onclick="window.cbtLayoutSet('fluid')">
                            <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i><span>Penuh</span>
                        </button>
                        <button type="button" class="appearance-choice"
                                data-layout-choice="boxed"
                                onclick="window.cbtLayoutSet('boxed')">
                            <i class="bi bi-bounding-box" aria-hidden="true"></i><span>Kotak</span>
                        </button>
                    </div>
                </div>
                <div class="appearance-section">
                    <span class="appearance-title">Status layanan</span>
                    <span class="navbar-redis-badge {{ $redisOnline ? 'online' : 'offline' }}"
                          title="Status cache Redis">
                        <i class="ri-database-2-fill" aria-hidden="true"></i>
                        Redis: {{ $redisOnline ? 'ON' : 'OFF' }}
                    </span>
                </div>
            </div>
        </li>
        <li class="hidden sm:flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    @click="togglePanel('notifications', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-notifications"
                    :aria-expanded="panel === 'notifications'"
                    aria-label="Notifikasi">
                <i class="ri-notification-3-fill" aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Notifikasi</span>
            </button>
            <div id="navbar-notifications"
                 x-show="panel === 'notifications'" x-cloak x-transition
                 class="navbar-panel navbar-notif-dropdown"
                 role="dialog" aria-label="Notifikasi">
                <div class="notif-header">
                    <span>Notifikasi</span>
                    <i class="ri-check-double-line text-slate-400" aria-hidden="true"></i>
                </div>
                <div class="notif-body">
                    <div class="notif-empty">
                        <i class="ri-notification-off-line" aria-hidden="true"></i>
                        <p>Belum ada notifikasi baru</p>
                    </div>
                </div>
            </div>
        </li>
        <li class="hidden xl:flex items-center">
            <button type="button"
                    class="navbar-icon-btn hs-tooltip"
                    onclick="(async () => { try { if (document.fullscreenElement) { await document.exitFullscreen?.(); } else { await document.documentElement.requestFullscreen?.(); } } catch (_) {} })()"
                    aria-label="Layar penuh">
                <i class="ri-fullscreen-line" aria-hidden="true"></i>
                <span class="hs-tooltip-content" role="tooltip">Layar penuh</span>
            </button>
        </li>
        <li class="hidden 2xl:flex items-center">
            <div class="navbar-clock" title="Waktu saat ini">
                <i class="ri-time-fill" aria-hidden="true"></i>
                <span id="live-clock">--:--:--</span>
            </div>
        </li>
        <li class="list-none">
            <button type="button"
                    class="navbar-user-btn"
                    @click="togglePanel('user', $event.currentTarget)"
                    aria-haspopup="dialog"
                    aria-controls="navbar-user-menu"
                    :aria-expanded="panel === 'user'"
                    aria-label="Menu pengguna">
                <img src="{{ $avatar }}"
                     class="user-avatar"
                     alt="Foto {{ $userName }}"
                     data-fallback-src="{{ $defaultAvatar }}"
                     onerror="this.onerror = null; this.src = this.dataset.fallbackSrc;">
                <span class="navbar-user-info">
                    <span class="user-name block">{{ $userName }}</span>
                    <span class="user-role block">{{ $userRole }}</span>
                </span>
                <i class="ri-arrow-down-s-line ml-1" aria-hidden="true"></i>
            </button>
            <div id="navbar-user-menu"
                 x-show="panel === 'user'" x-cloak x-transition
                 class="navbar-panel dropdown-menu-user"
                 role="dialog" aria-label="Menu pengguna">
                <div class="dropdown-user-header">
                    <img src="{{ $avatar }}"
                         alt="Foto {{ $userName }}"
                         data-fallback-src="{{ $defaultAvatar }}"
                         onerror="this.onerror = null; this.src = this.dataset.fallbackSrc;">
                    <p class="name">{{ $userName }}</p>
                    <span class="role">{{ $userRole }}</span>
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
