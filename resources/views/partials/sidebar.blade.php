@php
use App\Models\AppSetting;
use App\Support\StaffMenu;
use App\Support\StaffRole;

// Nama `setting` tidak dipakai lagi di sini: halaman Dapodik membagikan DapodikSetting
// dengan nama itu dan variabel tersebut tidak punya urlBerkas()/namaSekolah().
// urlBerkas() hanya mengembalikan URL bila filenya benar-benar ada, jadi logo yang
// sudah dihapus tidak tampil sebagai gambar rusak. Kolomnya `logo_left`; `logo_kiri`
// dan `nama_sekolah` adalah nama CI4 dan selalu bernilai null.
$aplikasi   = AppSetting::instance();
$logo_app   = $aplikasi->urlBerkas('logo_left') ?? asset('assets/img/favicon.png');
$schoolName = $aplikasi->namaSekolah();

// Menu dibangun dari users.role yang sebenarnya. Cabang ini dulu membaca session('role')
// warisan CI4 — kunci yang tidak pernah ditulis port ini — sehingga setiap staf jatuh ke
// cabang Administrator dan melihat tautan yang langsung 403 saat diklik. Definisi menunya
// kini di App\Support\StaffMenu, satu sumber dengan penjaga StaffMenuAccessTest.
$user  = auth()->user();
$menus = $user && StaffRole::isStaff($user) ? StaffMenu::for($user) : [];

// Satu tautan yang dianggap "halaman sekarang" untuk seluruh sidebar. StaffMenu::tautanAktif()
// ikut mencocokkan halaman bersarang (/cbt/kartu-soal/12/detail di bawah /cbt/kartu-soal),
// jadi label menu tidak lagi padam begitu pengguna masuk ke layar detail.
$tautanAktif = StaffMenu::tautanAktif($menus, request()->path());
@endphp

{{-- Kelas 'mini' tidak diikat ke state Alpine di sini. Preferensi sidebar sempit kini
     hidup di <html> (lihat layouts/cbt_admin.blade.php) supaya bertahan lintas navigasi
     dan sudah terpasang sebelum body digambar. --}}
<aside id="app-sidebar" class="app-sidebar group/nav fixed top-0 bottom-0 left-0 z-40 flex flex-col w-[250px] bg-sidebar text-slate-200 transition-all duration-300 ease-in-out border-r border-white/10 lg:mini:w-[70px] lg:mini:hover:w-[250px] lg:mini:focus-within:w-[250px] lg:mini:hover:shadow-[0_0_28px_rgba(0,0,0,0.28)] lg:mini:focus-within:shadow-[0_0_28px_rgba(0,0,0,0.28)]" :class="{ 'mobile-open translate-x-0 shadow-2xl': mobileSidebarOpen, '-translate-x-full lg:translate-x-0': !mobileSidebarOpen }" aria-label="Sidebar navigasi"
       {{-- Saat terbuka di mobile laci adalah dialog modal: pembaca layar berhenti
            melihatnya sebagai landmark `complementary` yang bisa dilewati. Kedua
            atribut harus berpasangan — `aria-modal` tanpa `role="dialog"` diabaikan
            sebagian besar pembaca layar, dan `role` tetap saja tanpa `aria-modal`
            membuat konten di belakangnya ikut terbaca. --}}
       :role="(!desktopSidebar && mobileSidebarOpen) ? 'dialog' : 'complementary'"
       :aria-modal="(!desktopSidebar && mobileSidebarOpen) ? 'true' : null"
       :inert="!desktopSidebar && !mobileSidebarOpen"
       @keydown.tab="trapSidebarFocus($event)">

    {{-- ── Brand ─────────────────────────────────────────────────────────── --}}
    <div class="sidebar-brand-wrap relative shrink-0 flex items-center justify-center min-h-[64px] h-[64px] px-4 border-b border-white/10 bg-sidebar lg:mini:justify-center lg:mini:px-0 lg:mini:group-hover/nav:justify-center lg:mini:group-hover/nav:px-4 lg:mini:group-focus-within/nav:justify-center lg:mini:group-focus-within/nav:px-4">
        <a href="{{ route('cbt.admin.dashboard') }}" class="flex min-w-0 flex-1 items-center justify-center gap-x-3 lg:mini:justify-center lg:mini:gap-x-0 lg:mini:group-hover/nav:justify-center lg:mini:group-hover/nav:gap-x-3 lg:mini:group-focus-within/nav:justify-center lg:mini:group-focus-within/nav:gap-x-3" title="Ke beranda">
            <img src="{{ $logo_app }}"
                 class="h-10 w-auto max-w-[160px] shrink-0 object-contain"
                 alt="Logo Aplikasi"
                 onerror="this.onerror=null;this.src='{{ asset('assets/img/logo.png') }}'">
        </a>
        <button type="button" id="sidebar-close" class="lg:hidden absolute right-3 top-1/2 -translate-y-1/2 flex items-center justify-center size-11 rounded-lg bg-white/10 hover:bg-white/20 text-white/80 hover:text-white transition cursor-pointer" @click="mobileSidebarOpen = false" aria-label="Tutup menu samping">
            <i class="ri ri-close-line text-sm" aria-hidden="true"></i>
        </button>
    </div>

    {{-- ── School info ──────────────────────────────────────────────────── --}}
    <div class="sidebar-school-info shrink-0 px-3 py-2.5 border-b border-white/10 lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block" title="{{ $schoolName }}">
        <div class="flex items-center gap-2.5 p-2 rounded-xl bg-white/[0.04] border border-white/[0.08] hover:bg-white/[0.07] transition">
            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-primary-500/20 text-primary-300 ring-1 ring-primary-400/25 shrink-0">
                <i class="ri-government-line text-base" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-white/95 truncate m-0 leading-tight">{{ $schoolName }}</p>
                <span class="block text-[10px] font-bold tracking-wider text-primary-300/80 uppercase mt-0.5">Sistem Ujian Sekolah</span>
            </div>
        </div>
    </div>

    {{-- ── Scrollable nav ───────────────────────────────────────────────── --}}
    {{-- Scrollbar natif tipis (::-webkit-scrollbar di admin.css). SimpleBar
         sengaja tidak dipakai di sini: inisialisasinya tidak selalu jalan dan
         meninggalkan dua scrollbar sekaligus. --}}
    <div class="sidebar-scroll flex-1 overflow-x-hidden overflow-y-auto pt-[0.35rem] px-[0.6rem] pb-[0.75rem] space-y-4">
        <nav aria-label="Menu utama">

            @foreach ($menus as $section)
                <div class="space-y-1.5">
                {{-- Header seksi diikat ke daftar lewat aria-labelledby. Tanpa itu, pembaca
                     layar hanya membacakan "daftar, 8 item" dan nama seksinya — yang secara
                     visual menjadi penanda kelompok — hilang sama sekali. --}}
                @php
                    $headerText = (string) ($section['header'] ?? '');
                    $headerId   = 'menu-seksi-' . md5($headerText);
                @endphp
                @if ($headerText !== '')
                    <p class="sidebar-section-header px-2 text-[10px] font-bold tracking-widest text-slate-400/75 uppercase lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block" id="{{ $headerId }}">{{ $headerText }}</p>
                @endif

                <ul class="list-none mb-0 space-y-1 p-0 m-0" role="list" @if ($headerText !== '') aria-labelledby="{{ $headerId }}" @endif>
                    @foreach ($section['items'] as $item)
                        @php
                            $children = $item['children'] ?? [];
                            $label    = (string) ($item['label'] ?? '');
                            $link     = (string) ($item['link'] ?? '#');
                            $bisaAktif = $link !== '#' && $link !== '';
                        @endphp

                        @if ($children !== [])
                            {{-- Grup submenu. <details>/<summary>, bukan toggle Alpine: submenu
                                 dulu butuh Alpine dari CDN dan x-show-nya tidak ditutup sebelum
                                 Alpine sempat jalan, jadi seluruh grup mengembang lalu menutup
                                 sendiri setiap halaman dimuat. Versi native ini bekerja tanpa
                                 JavaScript sama sekali — penting untuk jaringan sekolah yang
                                 tidak punya akses internet. --}}
                            @php $grupAktif = collect($children)->contains(fn ($c) => ($c['link'] ?? '#') === $tautanAktif); @endphp

                            <li role="listitem" class="sidebar-group group/grp">
                                <details @if ($grupAktif) open @endif class="group">
                                    <summary class="sidebar-nav-link sidebar-top is-group {{ $grupAktif ? 'is-active bg-primary-600/35 text-white font-semibold border-primary-400/30 shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/[0.08] border-transparent' }} flex items-center justify-between w-full px-3 py-2 text-xs font-medium rounded-lg border cursor-pointer transition select-none list-none [&::-webkit-details-marker]:hidden max-lg:min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400/60 focus-visible:ring-inset lg:mini:justify-center lg:mini:px-0 lg:mini:group-hover/nav:justify-start lg:mini:group-hover/nav:px-3 lg:mini:group-focus-within/nav:justify-start lg:mini:group-focus-within/nav:px-3"
                                             title="{{ $label }}">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <i class="nav-icon {{ $item['icon'] ?? '' }} text-base w-5 text-center shrink-0 {{ $grupAktif ? 'text-white' : 'text-slate-400' }}" aria-hidden="true"></i>
                                            <span class="nav-label truncate lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block">{{ $label }}</span>
                                        </div>
                                        {{-- ri-arrow-down-s-line, bukan -left: tertutup diputar ke kanan,
                                             terbuka menunjuk ke bawah (arah submenu-nya). --}}
                                        <i class="nav-chevron ri ri-arrow-down-s-line -rotate-90 group-open:rotate-0 text-[11px] shrink-0 transition-transform duration-200 lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block {{ $grupAktif ? 'text-white' : 'text-slate-400/80' }}" aria-hidden="true"></i>
                                    </summary>

                                    <ul class="sidebar-submenu list-none mt-1 ml-4 pl-3 border-l border-white/10 space-y-1 p-0 lg:mini:hidden lg:mini:group-hover/grp:block lg:mini:group-focus-within/grp:block" role="list">
                                        @foreach ($children as $child)
                                            @php
                                                $childLink  = (string) ($child['link'] ?? '#');
                                                $childAktif = $childLink !== '#' && $childLink === $tautanAktif;
                                            @endphp
                                            <li role="listitem">
                                                <a href="{{ $childLink !== '' ? $childLink : '#' }}"
                                                   class="sidebar-nav-link {{ $childAktif ? 'is-active bg-primary-600/35 text-white font-semibold border-primary-400/30 shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/[0.08] border-transparent' }} flex items-center justify-between px-2.5 py-1.5 text-xs rounded-md border transition no-underline max-lg:min-h-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400/60 focus-visible:ring-inset lg:mini:justify-center lg:mini:px-0 lg:mini:group-hover/nav:justify-start lg:mini:group-hover/nav:px-2.5 lg:mini:group-focus-within/nav:justify-start lg:mini:group-focus-within/nav:px-2.5"
                                                   title="{{ $child['label'] ?? '' }}"
                                                   @if ($childAktif) aria-current="page" @endif>
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        <i class="nav-icon {{ $child['icon'] ?? '' }} text-sm w-4 text-center shrink-0 {{ $childAktif ? 'text-white' : 'text-slate-400' }}" aria-hidden="true"></i>
                                                        <span class="nav-label truncate lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block">{{ $child['label'] ?? '' }}</span>
                                                    </div>
                                                    @if (! empty($child['badge']))
                                                        <span class="sidebar-badge {{ $child['badge']['class'] }} ml-auto rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-medium text-white lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block"
                                                              title="{{ $child['badge']['title'] ?? '' }}">
                                                            {{ $child['badge']['text'] }}
                                                        </span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </li>

                        @else
                            {{-- Item tunggal. title wajib: di mode mini label disembunyikan dan
                                 ikon tanpa nama tidak bisa dibaca sama sekali. --}}
                            @php $itemAktif = $bisaAktif && $link === $tautanAktif; @endphp

                            <li role="listitem">
                                <a href="{{ $bisaAktif ? $link : '#' }}"
                                   class="sidebar-nav-link sidebar-top {{ $itemAktif ? 'is-active bg-primary-600/35 text-white font-semibold border-primary-400/30 shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/[0.08] border-transparent' }} flex items-center justify-between w-full px-3 py-2 text-xs font-medium rounded-lg border transition no-underline max-lg:min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400/60 focus-visible:ring-inset lg:mini:justify-center lg:mini:px-0 lg:mini:group-hover/nav:justify-start lg:mini:group-hover/nav:px-3 lg:mini:group-focus-within/nav:justify-start lg:mini:group-focus-within/nav:px-3"
                                   title="{{ $label }}"
                                   @if ($itemAktif) aria-current="page" @endif>
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <i class="nav-icon {{ $item['icon'] ?? '' }} text-base w-5 text-center shrink-0 {{ $itemAktif ? 'text-white' : 'text-slate-400' }}" aria-hidden="true"></i>
                                        <span class="nav-label truncate lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block">{{ $label }}</span>
                                    </div>
                                    @if (! empty($item['badge']))
                                        <span class="sidebar-badge {{ $item['badge']['class'] }} ml-auto rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-medium text-white lg:mini:hidden lg:mini:group-hover/nav:block lg:mini:group-focus-within/nav:block"
                                              title="{{ $item['badge']['title'] ?? '' }}">
                                            {{ $item['badge']['text'] }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
                </div>
            @endforeach

        </nav>
    </div>

    {{-- ── Logout ─────────────────────────────────────────────────────────── --}}
    {{-- Dulu button ini memanggil getElementById('navbar-logout-form') — form milik
         partial lain. Satu perubahan tata letak navbar membuat "Keluar Sistem" mati
         tanpa pesan error yang kelihatan. Sidebar punya form-nya sendiri.

         Letaknya di luar .sidebar-scroll: sebagai baris terakhir menu yang menggulir,
         tombol keluar hilang ke bawah layar begitu daftar item panjang. --}}
    <div class="sidebar-footer shrink-0 p-3 border-t border-white/10 bg-black/15 lg:mini:px-2 lg:mini:group-hover/nav:px-3 lg:mini:group-focus-within/nav:px-3">
        <form action="{{ route('logout') }}" method="POST" class="m-0 lg:mini:flex lg:mini:justify-center">
            @csrf
            <button type="submit" class="flex items-center justify-center gap-2 w-full px-3 py-2 max-lg:min-h-11 lg:mini:size-11 lg:mini:gap-0 lg:mini:p-0 lg:mini:group-hover/nav:w-full lg:mini:group-hover/nav:h-auto lg:mini:group-hover/nav:gap-2 lg:mini:group-hover/nav:px-3 lg:mini:group-hover/nav:py-2 lg:mini:group-focus-within/nav:w-full lg:mini:group-focus-within/nav:h-auto lg:mini:group-focus-within/nav:gap-2 lg:mini:group-focus-within/nav:px-3 lg:mini:group-focus-within/nav:py-2 text-xs font-semibold rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-200 hover:text-white border border-rose-500/25 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/60 focus-visible:ring-inset" title="Keluar Sistem">
                <i class="nav-icon ri-logout-box-r-line text-sm" aria-hidden="true"></i>
                <span class="nav-label lg:mini:hidden lg:mini:group-hover/nav:inline lg:mini:group-focus-within/nav:inline">Keluar Sistem</span>
            </button>
        </form>
    </div>
</aside>
