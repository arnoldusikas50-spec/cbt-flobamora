<!DOCTYPE html>
{{-- Peran staf dipasang di <html> supaya CSS dapat mewarnai permukaan identitas
     (rel sidebar, item aktif, chip peran) tanpa empat layout atau kelas baru.
     Atribut ini dirender server, jadi tidak ada kedip saat halaman dimuat. --}}
<html lang="id" data-role="{{ \App\Support\StaffRole::of(auth()->user()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.session_guard', ['authRedirect' => route('login.admin')])
    {{-- Izinkan pinch-zoom (WCAG 1.4.4) â€” dulu maximum-scale=1/user-scalable=no memblokir zoom --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin CBT') | CBTAps</title>

    {{-- â”€â”€ Tema: pasang kelas .dark SEBELUM stylesheet pertama â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
         Sengaja di sini, bukan di script akhir: kalau tertunda, pengguna gelap
         melihat kedip putih (FOUC) di setiap navigasi. Sumber kebenarannya satu
         kunci localStorage, dibaca sinkron â€” tanpa fetch dan tanpa CDN, jadi
         berjalan juga di lab yang tidak punya jalur internet. Default-nya TERANG:
         `prefers-color-scheme` sengaja tidak dipakai sebagai default karena ruang
         ujian berbagi komputer dan jam dinding siswa tidak boleh mengubah wajah
         admin. --}}
    <script>
        (function () {
            var gelap = false;
            try {
                gelap = localStorage.getItem('cbt-theme') === 'dark';
            } catch (e) { /* storage diblokir: biarkan halaman tetap terang, jangan sampai mati */ }
            document.documentElement.classList.toggle('dark', gelap);
        })();
    </script>

    {{-- â”€â”€ Tata letak konten: penuh atau kotak (Ynex "boxed") â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
         Sama seperti tema, kelasnya dipasang di <html> SEBELUM stylesheet pertama
         supaya lebar terkunci sejak bingkai pertama â€” kalau ditunda ke footer,
         konten melompat dari penuh ke kotak di setiap navigasi. Default PENUH. --}}
    <script>
        (function () {
            var kotak = false;
            try {
                kotak = localStorage.getItem('cbt:layout') === 'boxed';
            } catch (e) { /* storage diblokir: pakai lebar penuh */ }
            document.documentElement.classList.toggle('layout-boxed', kotak);
        })();
    </script>

    @php
        // Selalu AppSetting, bukan `$setting` kiriman halaman: halaman Dapodik membagikan
        // DapodikSetting dengan nama variabel yang sama dan tidak punya urlBerkas().
        $logo_app = \App\Models\AppSetting::instance()->urlBerkas('logo_left')
            ?? asset('assets/img/favicon.png');
    @endphp
    <link rel="shortcut icon" href="{{ $logo_app }}" type="image/x-icon">

    {{-- â”€â”€ Font (Inter / Outfit / Fira Code) â€” salinan lokal â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
         Tidak ada preconnect dan tidak ada tautan fonts.googleapis.com: seluruh
         wajah @font-face-nya ada di google-fonts.css dengan berkas woff2/ttf di
         assets/fonts/google, jadi layar admin tetap bertipografi benar saat
         server tidak punya jalur ke internet. --}}
    <link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">

    {{-- â”€â”€ Tailwind CSS (local Vite build, preflight ON) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    @vite(['resources/css/admin.css'])

    {{-- â”€â”€ Alpine.js + Echo/Reverb (bundel Vite lokal â€” Penyelarasan S5/S6;
         sebelumnya dari CDN, bertentangan dengan prinsip lokal di atas) â”€â”€ --}}
    @vite(['resources/js/app.js'])

    {{-- ── RemixIcon (local only) ────────────────────────────────────────────
         Satu-satunya font ikon: semua markup memakai kelas ri-*. Font-nya
         di-vendor lokal — tidak ada rujukan CDN, jadi ikon tetap tampil di
         lab tanpa jalur internet. --}}
    <link rel="stylesheet" href="{{ asset('assets/plugins/remixicon/remixicon.css') }}">

    {{-- â”€â”€ Plugins CSS â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    <link rel="stylesheet" href="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/katex/katex.css') }}">

    {{-- â”€â”€ CBT design system â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    {{-- ── CBT design system ────────────────────────────────────────────────
         Semua CSS hidup di bundel Tailwind admin.css (termasuk tema Ynex yang
         diport ke ekornya). backend.css & ynex-theme.css sudah dipensiunkan.
         ?v tidak diperlukan: nama berkas bundel di-hash Vite setiap build. --}}

    {{-- â”€â”€ KaTeX auto-render â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    <script defer src="{{ asset('assets/plugins/katex/katex.min.js') }}"></script>
    <script defer src="{{ asset('assets/plugins/katex/contrib/auto-render.min.js') }}"
        onload="renderMathInElement(document.body);"></script>

    <script>
        // â”€â”€ Globals â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        const base_url   = '{{ rtrim(url("/"), "/") }}/';
        const CSRF_NAME  = '{{ csrf_token() }}';
        const CSRF_HASH  = '{{ csrf_token() }}';

        // â”€â”€ Live clock â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        function _pad(n) { return n < 10 ? '0' + n : n; }
        function startTime() {
            const d = new Date();
            const el = document.getElementById('live-clock');
            if (el) el.textContent = _pad(d.getHours()) + ':' + _pad(d.getMinutes()) + ':' + _pad(d.getSeconds());
            setTimeout(startTime, 1000);
        }
    </script>

    {{-- ── Alpine.js global stores (replaces Bootstrap JS: modal / collapse / tab) ── --}}
    <script>
        document.addEventListener('alpine:init', () => {
            // Modal: open by element id ('#modalFoo')
            Alpine.store('modals', {
                open: null,
                show(id) {
                    this.open = id;
                },
                hide() {
                    this.open = null;
                },
            });

            // Collapse / accordion: open states keyed by id
            Alpine.store('collapse', {
                open: {},
                toggle(id) { this.open[id] = !this.open[id]; },
                isOpen(id) { return !!this.open[id]; },
            });

            // ESC closes any open modal
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') Alpine.store('modals').hide();
            });
        });

        // Delegasi global pembuka/penutup modal lewat Alpine.store('modals').
        // Pemicu memakai atribut data-cbt-modal + data-cbt-modal-target;
        // tombol tutup memakai data-cbt-modal-dismiss.
        document.addEventListener('DOMContentLoaded', () => {
            document.addEventListener('click', (e) => {
                const trigger = e.target.closest('[data-cbt-modal]');
                if (trigger) {
                    e.preventDefault();
                    const target = trigger.getAttribute('data-cbt-modal-target') || trigger.getAttribute('href');
                    if (target && window.Alpine && Alpine.store('modals')) {
                        Alpine.store('modals').show(target);
                    }
                }
                const dismiss = e.target.closest('[data-cbt-modal-dismiss]');
                if (dismiss) {
                    e.preventDefault();
                    if (window.Alpine && Alpine.store('modals')) {
                        Alpine.store('modals').hide();
                    }
                }
            });
        });
    </script>

    {{-- â”€â”€ Preferensi sidebar mini â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    <script>
        // Kelas pengontrol mode 70px dipasang di <html> sebelum body digambar.
        // Dua hal yang ini perbaiki:
        //  1. Setiap klik menu adalah navigasi penuh, dan state Alpine selalu dimulai dari
        //     false, jadi sidebar kembali melebar di halaman berikutnya â€” tombol perkecil
        //     tampak tidak melakukan apa-apa bagi pengguna yang memakai banyak layar.
        //  2. Tanpa skrip awal ini, <aside> digambar pada lebar penuh lalu menyempit begitu
        //     Alpine selesai boot (Alpine di-load defer, lewat CDN): layout berkedip setiap
        //     kali halaman dibuka.
        // try/catch: localStorage bisa ditolak mode privasi; tanpa itu sidebar sekadar lebar.
        (function () {
            var kecil = false;
            try { kecil = localStorage.getItem('cbt:sidebar-mini') === '1'; } catch (e) {}
            document.documentElement.classList.toggle('sidebar-mini', kecil);
        })();
    </script>

    @stack('styles')

    {{-- â”€â”€ CSS dari view yang memakai @section('styles') â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    @yield('styles')
</head>

<body class="@yield('body_class', '')" @yield('body_attrs')
      onload="startTime()"
      x-data="{
          mobileSidebarOpen: false,
          desktopSidebar: window.matchMedia('(min-width: 992px)').matches,
          sidebarMini: document.documentElement.classList.contains('sidebar-mini'),
          trapSidebarFocus(event) {
              if (!this.mobileSidebarOpen) return;
              const controls = [...document.querySelectorAll('#app-sidebar a, #app-sidebar button, #app-sidebar summary')]
                  .filter(el => el.getClientRects().length && !el.disabled);
              const first = controls[0], last = controls[controls.length - 1];
              if (event.shiftKey && document.activeElement === first) {
                  event.preventDefault(); last.focus();
              } else if (!event.shiftKey && document.activeElement === last) {
                  event.preventDefault(); first.focus();
              }
          },
      }"
      {{-- Saat laci terbuka di mobile, konten latar dikunci dari Tab MAUPUN dari
           pembaca layar. `trapSidebarFocus` hanya menahan Tab: screen reader tetap
           bisa swipe ke <main> dan navbar tanpa `inert`. `role="dialog"` pada laci
           tanpa ini hanya setengah kebenaran. --}}
      x-effect="document.getElementById('main-content').inert = (!desktopSidebar && mobileSidebarOpen); document.querySelector('.app-header').inert = (!desktopSidebar && mobileSidebarOpen)"
      :class="{ 'overflow-hidden': mobileSidebarOpen }"
      @resize.window.debounce.100ms="desktopSidebar = window.matchMedia('(min-width: 992px)').matches; if (desktopSidebar) mobileSidebarOpen = false"
      @keydown.escape.window="mobileSidebarOpen = false"
      x-init="$watch('sidebarMini', function (kecil) {
          document.documentElement.classList.toggle('sidebar-mini', kecil);
          try { localStorage.setItem('cbt:sidebar-mini', kecil ? '1' : '0'); } catch (e) {}
      }); $watch('mobileSidebarOpen', open => $nextTick(() => {
          document.getElementById(open ? 'sidebar-close' : 'sidebar-toggle')?.focus();
      }))">

    {{-- Accessibility: skip to main content --}}
    <a href="#main-content" class="skip-link absolute top-0 -left-[999px] z-[2000] rounded-br-lg bg-primary px-4 py-2 font-semibold text-white no-underline focus:left-0">Lewati ke konten utama</a>

    {{-- Mobile sidebar backdrop (Alpine) --}}
    <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity
         @click="mobileSidebarOpen = false"
         class="modal-backdrop fixed inset-0 w-screen h-screen bg-black opacity-50 lg:hidden"
         style="z-index:1039;"></div>

    {{-- Modal backdrop (Alpine global store) --}}
    {{-- Harus di bawah z-index modal (z-50); di sinilah modal tetap di atas backdrop. --}}
    <div x-show="$store.modals.open !== null" x-cloak x-transition.opacity
         @click="$store.modals.hide()"
         class="modal-backdrop fixed inset-0 w-screen h-screen bg-black opacity-50" style="z-index: 40;"></div>

    <div class="app-wrapper min-h-screen overflow-x-clip">

        @include('partials.navbar')
        @include('partials.sidebar')

        {{-- â”€â”€ Main area â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
        <main class="app-main flex min-h-screen flex-col ml-0 pt-16 lg:ml-[250px] lg:mini:ml-[70px]" id="main-content">

            @hasSection('page-title')
            {{-- Page header bar (Tailwind v4 clean layout) --}}
            <div class="cbt-page-header no-print fade-in-up flex flex-wrap items-center justify-between gap-4 mb-3 px-4 pb-1 pt-4 lg:px-5">
                {{-- Judul + subjudul halaman --}}
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-3">
                        {{-- Ikon judul mengambil aksen peran: identitas terbaca
                             bahkan sebelum pengguna membaca menu. --}}
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl text-xl bg-[var(--role-accent-soft,#e1edff)] text-[var(--role-accent,#0b5fef)] dark:bg-[color-mix(in_srgb,var(--role-accent-on-dark,#5a95ff)_20%,transparent)] dark:text-[var(--role-accent-on-dark,#5a95ff)]">
                            <i class="ri @yield('page-icon', 'ri-speed-line')" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-xl font-extrabold font-heading text-slate-900 dark:text-white tracking-tight m-0 leading-tight">
                                @yield('page-title')
                            </h3>
                            @hasSection('page-subtitle')
                                <p class="page-subtitle text-xs text-slate-500 dark:text-slate-400 mt-1 m-0 leading-relaxed max-w-3xl">@yield('page-subtitle')</p>
                            @endif
                        </div>
                    </div>
                    @hasSection('page-meta')
                        <div class="page-meta mt-2 flex items-center gap-3 text-xs text-ink-muted">@yield('page-meta')</div>
                    @endif
                </div>
                {{-- Tombol kembali ke halaman sebelumnya; disembunyikan di dashboard & halaman yang menyediakan tombol kembali sendiri. --}}
                @unless(request()->routeIs('cbt.admin.dashboard') || $__env->hasSection('hide-global-back'))
                <x-admin::button variant="danger" size="sm" icon="ri ri-arrow-left-line" onclick="history.back()">Kembali</x-admin::button>
                @endunless
                @hasSection('page-actions')
                    <div class="page-actions flex flex-wrap items-center gap-2">@yield('page-actions')</div>
                @endif
            </div>
            @endif

            {{-- Page body â€” div.app-content & div pembungkus konten ditutup oleh footer partial --}}
            <div class="app-content flex-1 w-full min-w-0 px-(--shell-gutter) pt-3 pb-6 max-md:pt-2 max-md:pb-4">
                <div class="w-full min-w-0">
                    {{-- Shared session flash messages â€” rendered once for every page --}}
                    @include('partials._flash')

                    @yield('content')

            @include('partials.footer')

    {{-- â”€â”€ Footer JS â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    {{-- SweetAlert2 --}}
    <script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.js') }}"></script>

    {{-- â”€â”€ Global UI helpers: konfirmasi & umpan balik submit â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    <script>
    (function () {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            // Form yang sudah ditangani JS sendiri (mis. Alpine @submit.prevent) â€” jangan diusik.
            if (e.defaultPrevented) return;

            var message = form.getAttribute('data-confirm');
            if (message && form.dataset.cbtConfirmed !== '1') {
                e.preventDefault();

                window.cbtConfirm(message, {
                    title : form.getAttribute('data-confirm-title') || 'Konfirmasi',
                    okText: form.getAttribute('data-confirm-ok') || 'Ya, lanjutkan',
                    icon  : 'warning'
                }).then(function (confirmed) {
                    if (!confirmed) return;
                    form.dataset.cbtConfirmed = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                });
                return;
            }

            // Cegah submit ganda + tampilkan status memuat pada tombol kirim.
            if (form.dataset.cbtSubmitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.cbtSubmitting = '1';

            var btn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (btn) {
                btn.classList.add('is-loading');
                btn.setAttribute('aria-busy', 'true');
            }
            // Pengaman: bila navigasi gagal, pulihkan tombol setelah 15 detik.
            window.setTimeout(function () {
                form.dataset.cbtSubmitting = '0';
                if (btn) {
                    btn.classList.remove('is-loading');
                    btn.removeAttribute('aria-busy');
                }
            }, 15000);
        }, false);
    })();
    </script>

    @include('partials._notifications')
    @include('partials._profil_wajib')

    @stack('scripts')

    {{-- â”€â”€ JS dari view yang memakai @section('scripts') â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    @yield('scripts')
</body>

</html>
