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
<aside id="app-sidebar" class="app-sidebar" :class="{ 'mobile-open': mobileSidebarOpen }" aria-label="Sidebar navigasi"
       :inert="!desktopSidebar && !mobileSidebarOpen" :aria-hidden="!desktopSidebar && !mobileSidebarOpen"
       @keydown.tab="trapSidebarFocus($event)">

    {{-- ── Brand ─────────────────────────────────────────────────────────── --}}
    <div class="sidebar-brand-wrap">
        <a href="{{ route('cbt.admin.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3" title="Ke beranda">
            <img src="{{ $logo_app }}"
                 class="brand-img"
                 alt="Logo Aplikasi"
                 onerror="this.onerror=null;this.src='{{ asset('assets/img/logo.png') }}'">
            <div class="min-w-0">
                <span class="brand-title block truncate">CBT PORTAL</span>
                <span class="brand-ver block">v{{ config('cbt.version') }}</span>
            </div>
        </a>
        <button type="button" id="sidebar-close" class="sidebar-close-btn" @click="mobileSidebarOpen = false" aria-label="Tutup menu samping">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    {{-- ── School info ──────────────────────────────────────────────────── --}}
    <div class="sidebar-school-info" title="{{ $schoolName }}">
        <p class="school-name">{{ $schoolName }}</p>
        <span class="school-label">Sistem Ujian Sekolah</span>
    </div>

    {{-- ── Scrollable nav ───────────────────────────────────────────────── --}}
    {{-- data-simplebar: SimpleBar (salinan lokal dari aset Ynex) menggantikan
         scrollbar natif dengan thumb tipis ala demo. Tidak perlu inisialisasi
         manual — pustakanya memindai [data-simplebar] sendiri saat DOM selesai
         diparse. Padding menunya dipindah ke .simplebar-content lewat overlay
         karena lapisan .simplebar-mask menutupi kotak padding elemen ini. --}}
    <div class="sidebar-scroll" data-simplebar>
        <nav aria-label="Menu utama">

            @foreach ($menus as $section)
                {{-- Header seksi diikat ke daftar lewat aria-labelledby. Tanpa itu, pembaca
                     layar hanya membacakan "daftar, 8 item" dan nama seksinya — yang secara
                     visual menjadi penanda kelompok — hilang sama sekali. --}}
                @php $headerId = 'menu-seksi-' . md5((string) ($section['header'] ?? '')); @endphp
                <p class="sidebar-section-header" id="{{ $headerId }}">{{ $section['header'] }}</p>

                <ul class="list-none mb-0" role="list" aria-labelledby="{{ $headerId }}">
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

                            <li role="listitem" class="sidebar-group">
                                <details @if ($grupAktif) open @endif>
                                    <summary class="sidebar-nav-link sidebar-top is-group {{ $grupAktif ? 'is-active' : '' }}"
                                             title="{{ $label }}">
                                        <i class="nav-icon {{ $item['icon'] ?? '' }}" aria-hidden="true"></i>
                                        <span class="nav-label">{{ $label }}</span>
                                        {{-- bi-chevron-down, bukan -left: tertutup diputar ke kanan,
                                             terbuka menunjuk ke bawah (arah submenu-nya). --}}
                                        <i class="nav-chevron bi bi-chevron-down" aria-hidden="true"></i>
                                    </summary>

                                    <ul class="sidebar-submenu" role="list">
                                        @foreach ($children as $child)
                                            @php
                                                $childLink  = (string) ($child['link'] ?? '#');
                                                $childAktif = $childLink !== '#' && $childLink === $tautanAktif;
                                            @endphp
                                            <li role="listitem">
                                                <a href="{{ $childLink !== '' ? $childLink : '#' }}"
                                                   class="sidebar-nav-link {{ $childAktif ? 'is-active' : '' }}"
                                                   title="{{ $child['label'] ?? '' }}"
                                                   @if ($childAktif) aria-current="page" @endif>
                                                    <i class="nav-icon {{ $child['icon'] ?? '' }}" aria-hidden="true"></i>
                                                    <span class="nav-label">{{ $child['label'] ?? '' }}</span>
                                                    @if (! empty($child['badge']))
                                                        <span class="sidebar-badge {{ $child['badge']['class'] }}"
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
                                   class="sidebar-nav-link sidebar-top {{ $itemAktif ? 'is-active' : '' }}"
                                   title="{{ $label }}"
                                   @if ($itemAktif) aria-current="page" @endif>
                                    <i class="nav-icon {{ $item['icon'] ?? '' }}" aria-hidden="true"></i>
                                    <span class="nav-label">{{ $label }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="sidebar-badge {{ $item['badge']['class'] }}"
                                              title="{{ $item['badge']['title'] ?? '' }}">
                                            {{ $item['badge']['text'] }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            @endforeach

        </nav>
    </div>

    {{-- ── Logout ─────────────────────────────────────────────────────────── --}}
    {{-- Dulu button ini memanggil getElementById('navbar-logout-form') — form milik
         partial lain. Satu perubahan tata letak navbar membuat "Keluar Sistem" mati
         tanpa pesan error yang kelihatan. Sidebar punya form-nya sendiri.

         Letaknya di luar .sidebar-scroll: sebagai baris terakhir menu yang menggulir,
         tombol keluar hilang ke bawah layar begitu daftar item panjang. --}}
    <div class="sidebar-footer">
        <form action="{{ route('logout') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" class="sidebar-logout-link">
                <i class="nav-icon ri-logout-box-r-line" aria-hidden="true"></i>
                <span class="nav-label">Keluar Sistem</span>
            </button>
        </form>
    </div>
</aside>
