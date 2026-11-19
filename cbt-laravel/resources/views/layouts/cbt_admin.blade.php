<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.session_guard', ['authRedirect' => route('login.admin')])
    {{-- Izinkan pinch-zoom (WCAG 1.4.4) — dulu maximum-scale=1/user-scalable=no memblokir zoom --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin CBT') | CBT Portal</title>

    {{-- ── Tema: pasang kelas .dark SEBELUM stylesheet pertama ────────────────
         Sengaja di sini, bukan di script akhir: kalau tertunda, pengguna gelap
         melihat kedip putih (FOUC) di setiap navigasi. Sumber kebenarannya satu
         kunci localStorage, dibaca sinkron — tanpa fetch dan tanpa CDN, jadi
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

    {{-- ── Tata letak konten: penuh atau kotak (Ynex "boxed") ──────────────────
         Sama seperti tema, kelasnya dipasang di <html> SEBELUM stylesheet pertama
         supaya lebar terkunci sejak bingkai pertama — kalau ditunda ke footer,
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

    {{-- ── Font (Inter / Outfit / Fira Code) — salinan lokal ───────────────────
         Tidak ada preconnect dan tidak ada tautan fonts.googleapis.com: seluruh
         wajah @font-face-nya ada di google-fonts.css dengan berkas woff2/ttf di
         assets/fonts/google, jadi layar admin tetap bertipografi benar saat
         server tidak punya jalur ke internet. --}}
    <link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">

    {{-- ── Tailwind CSS (local Vite build, preflight ON) ─────────────────────── --}}
    @vite(['resources/css/admin.css'])

    {{-- ── Alpine.js + Echo/Reverb (bundel Vite lokal — Penyelarasan S5/S6;
         sebelumnya dari CDN, bertentangan dengan prinsip lokal di atas) ── --}}
    @vite(['resources/js/app.js'])

    {{-- ── Bootstrap Icons (local only) ──────────────────────────────────────── --}}
    <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap-icon/bootstrap-icons.css') }}">

    {{-- ── Ynex icon fonts (local copies from the Ynex build) ──────────────────
         Melengkapi bootstrap-icons supaya markup ikon demo Ynex bisa dipakai
         apa adanya: RemixIcon (ri-), Tabler (ti-), Boxicons (bx-), Feather (fe-),
         Line Awesome (la-). Semua berkas font-nya ikut di-vendor lokal — tidak
         ada rujukan CDN, jadi ikon tetap tampil di lab tanpa jalur internet. --}}
    <link rel="stylesheet" href="{{ asset('assets/plugins/remixicon/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/tabler-icons/tabler-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/boxicons/css/boxicons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/feather/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/line-awesome/css/line-awesome.css') }}">

    {{-- ── Plugins CSS ────────────────────────────────────────────────────────── --}}
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2-bootstrap5-theme/select2-bootstrap-5-theme.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/toastr/toastr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/katex/katex.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs5/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-responsive/css/responsive.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/simplebar/simplebar.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/pickr/themes/nano.min.css') }}">

    {{-- ── CBT design system ─────────────────────────────────────────────────── --}}
    <link rel="stylesheet" href="{{ asset('assets/app/css/backend.css?v=6.6.1') }}">

    {{-- ── Ynex theme overlay (ports Ynex Tailwind admin visual language) ───────
         Loaded AFTER backend.css so Ynex color palette, sidebar treatment, card
         polish, button refinements, and the html.dark token swap take precedence
         without breaking the Bootstrap-compat class system used across all views.
         ?v dinaikkan tiap kali overlay disunting: lab ini memakai komputer yang
         sama berbulan-bulan, dan meta no-cache di atas tidak terbukti mengusir
         CSS yang sudah di-cache browser. --}}
    <link rel="stylesheet" href="{{ asset('assets/app/css/ynex-theme.css?v=1.8.0') }}">

    {{-- ── jQuery (needed by DataTables, Select2) ────────────────────────────── --}}
    <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>

    {{-- ── KaTeX auto-render ───────────────────────────────────────────────── --}}
    <script defer src="{{ asset('assets/plugins/katex/contrib/auto-render.min.js') }}"
        onload="renderMathInElement(document.body);"></script>

    <script>
        // ── Globals ──────────────────────────────────────────────────────────
        const base_url   = '{{ rtrim(url("/"), "/") }}/';
        const CSRF_NAME  = '{{ csrf_token() }}';
        const CSRF_HASH  = '{{ csrf_token() }}';

        // ── DataTables Indonesian locale ──────────────────────────────────────
        const dt_lang_id = {
            emptyTable   : "Tidak ada data yang tersedia",
            info         : "_START_ – _END_ dari _TOTAL_ entri",
            infoEmpty    : "0 – 0 dari 0 entri",
            infoFiltered : "(difilter dari _MAX_ total entri)",
            lengthMenu   : "Tampilkan _MENU_ entri",
            loadingRecords: "Memuat…",
            processing   : "Memproses…",
            search       : "Cari:",
            zeroRecords  : "Data tidak ditemukan",
            paginate: { first:"«", last:"»", next:"›", previous:"‹" }
        };

        $(document).ready(function () {
            if ($.fn.dataTable) {
                $.extend(true, $.fn.dataTable.defaults, {
                    language: dt_lang_id,
                    pagingType: "full_numbers",
                    dom:
                        "<'flex flex-wrap -mx-2 mb-3'<'w-full md:w-1/2 px-2 flex items-center'l>" +
                        "<'w-full md:w-1/2 px-2 flex md:justify-end'f>>" +
                        "<'table-responsive'tr>" +
                        "<'flex flex-col md:flex-row justify-between items-center mt-3'ip>"
                });
            }
        });

        // ── Live clock ────────────────────────────────────────────────────────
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
                    try {
                        const targetEl = document.querySelector(id);
                        if (targetEl && window.$) {
                            $(targetEl).trigger({
                                type: 'show.bs.modal',
                                relatedTarget: window._lastModalTrigger || targetEl,
                                currentTarget: targetEl
                            });
                        }
                    } catch (e) {}
                },
                hide() {
                    const id = this.open;
                    this.open = null;
                    try {
                        if (id && window.$) {
                            const targetEl = document.querySelector(id);
                            if (targetEl) {
                                $(targetEl).trigger({ type: 'hidden.bs.modal', currentTarget: targetEl });
                            }
                        }
                    } catch (e) {}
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
                    window._lastModalTrigger = trigger;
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

    {{-- ── Preferensi sidebar mini ────────────────────────────────────────── --}}
    <script>
        // Kelas pengontrol mode 70px dipasang di <html> sebelum body digambar.
        // Dua hal yang ini perbaiki:
        //  1. Setiap klik menu adalah navigasi penuh, dan state Alpine selalu dimulai dari
        //     false, jadi sidebar kembali melebar di halaman berikutnya — tombol perkecil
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

    {{-- ── Ctrl+K shortcut to focus navbar search (Ynex UX) ─────────────────── --}}
    <script>
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                var input = document.querySelector('.navbar-search-input');
                if (input) { input.focus(); input.select(); }
            }
        });
    </script>

    @stack('styles')

    {{-- ── CSS dari view yang memakai @section('styles') ─────────────────────── --}}
    @yield('styles')
</head>

<body class="@yield('body_class', '')" @yield('body_attrs')
      onload="startTime()"
      x-data="{
          mobileSidebarOpen: false,
          sidebarMini: document.documentElement.classList.contains('sidebar-mini'),
      }"
      x-init="$watch('sidebarMini', function (kecil) {
          document.documentElement.classList.toggle('sidebar-mini', kecil);
          try { localStorage.setItem('cbt:sidebar-mini', kecil ? '1' : '0'); } catch (e) {}
      })">

    {{-- Accessibility: skip to main content --}}
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    {{-- Mobile sidebar backdrop (Alpine) --}}
    <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity
         @click="mobileSidebarOpen = false"
         class="modal-backdrop lg:hidden"
         style="z-index:1039;"></div>

    {{-- Modal backdrop (Alpine global store) --}}
    <div x-show="$store.modals.open !== null" x-cloak x-transition.opacity
         @click="$store.modals.hide()"
         class="modal-backdrop"></div>

    <div class="app-wrapper">

        @include('partials.navbar')
        @include('partials.sidebar')

        {{-- ── Main area ──────────────────────────────────────────────────── --}}
        <main class="app-main" id="main-content">

            @hasSection('page-title')
            {{-- Page header / breadcrumb bar.
                 Slot 'page-meta' dan 'page-actions' ditambahkan karena belasan halaman
                 menggambar header <h3> keduanya sendiri di dalam @section('content') —
                 hasilnya dua bar judul bertumpuk di setiap halaman itu. Header halaman
                 sekarang hanya di sini; halaman tinggal mengisi slot. --}}
            <div class="cbt-page-header fade-in-up">
                <div class="page-header-grid">
                    <div class="page-header-main">
                        <h3>
                            <i class="bi @yield('page-icon', 'bi-speedometer2')"></i>
                            @yield('page-title')
                        </h3>
                        @hasSection('page-subtitle')
                            <p class="page-subtitle">@yield('page-subtitle')</p>
                        @endif
                        @hasSection('page-meta')
                            <div class="page-meta">@yield('page-meta')</div>
                        @endif
                    </div>
                    <div class="page-header-side">
                        @hasSection('page-actions')
                            <div class="page-actions">@yield('page-actions')</div>
                        @endif
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ route('cbt.admin.dashboard') }}">
                                    <i class="bi bi-house-door me-1"></i>Dashboard
                                </a>
                            </li>
                            @hasSection('breadcrumbs')
                                @yield('breadcrumbs')
                            @else
                                <li class="breadcrumb-item active">@yield('page-title')</li>
                            @endif
                        </ol>
                    </div>
                </div>
            </div>
            @endif

            {{-- Page body — div.app-content & div.container-fluid closed by footer partial --}}
            <div class="app-content px-3 md:px-4 py-3">
                <div class="container-fluid">
                    {{-- Shared session flash messages — rendered once for every page --}}
                    @include('partials._flash')

                    @yield('content')

            @include('partials.footer')

    {{-- ── Footer JS ──────────────────────────────────────────────────────── --}}
    {{-- DataTables (needs jQuery) --}}
    <script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-bs5/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-responsive/js/responsive.bootstrap5.min.js') }}"></script>

    {{-- SweetAlert2 --}}
    <script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.js') }}"></script>

    {{-- Toastr --}}
    <script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>

    {{-- Select2 (needs jQuery) --}}
    <script src="{{ asset('assets/plugins/select2/js/select2.full.min.js') }}"></script>

    {{-- ── Ynex interactive libs (local copies from the Ynex build) ────────────
         Tersedia untuk halaman yang membutuhkannya, tanpa CDN. jsVectorMap wajib
         dimuat sebelum berkas peta-nya karena world-merc.js mendaftarkan peta ke
         objek global jsVectorMap. Preline memakai `defer` supaya auto-init-nya
         menunggu DOM selesai diparse. --}}
    <script src="{{ asset('assets/plugins/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/jsvectormap/jsvectormap.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/jsvectormap/maps/world-merc.js') }}"></script>
    <script src="{{ asset('assets/plugins/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pickr/pickr.es5.min.js') }}"></script>
    <script defer src="{{ asset('assets/plugins/preline/preline.js') }}"></script>

    {{-- ── Global UI helpers: konfirmasi, umpan balik submit, toast ─────────── --}}
    <script>
    (function () {
        // Toast helper — dipakai view & JS inline: cbtToast('success'|'error'|'warning'|'info', pesan)
        window.cbtToast = function (type, message, title) {
            if (window.toastr && typeof toastr[type] === 'function') {
                toastr.options = Object.assign({
                    closeButton   : true,
                    progressBar   : true,
                    timeOut       : 3500,
                    newestOnTop   : true,
                    positionClass : 'toast-bottom-right'
                }, toastr.options || {});
                toastr[type](message, title || '');
            } else {
                console.log('[cbtToast:' + type + ']', message);
            }
        };

        // Confirm helper (async) — pakai SweetAlert2 bila tersedia, fallback window.confirm.
        window.cbtConfirm = function (message, opts) {
            opts = opts || {};
            if (!window.Swal) return Promise.resolve(window.confirm(message));
            return Swal.fire({
                title             : opts.title || 'Konfirmasi',
                text              : message,
                icon              : opts.icon || 'warning',
                showCancelButton  : true,
                confirmButtonText : opts.okText || 'Ya, lanjutkan',
                cancelButtonText  : 'Batal',
                confirmButtonColor: '#4f5bd5',
                cancelButtonColor : '#64748b',
                reverseButtons    : true,
                focusCancel       : true
            }).then(function (r) { return !!r.isConfirmed; });
        };

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            // Form yang sudah ditangani JS sendiri (mis. Alpine @submit.prevent) — jangan diusik.
            if (e.defaultPrevented) return;

            var message = form.getAttribute('data-confirm');
            if (message && form.dataset.cbtConfirmed !== '1') {
                e.preventDefault();

                if (!window.Swal) {
                    if (window.confirm(message)) {
                        form.dataset.cbtConfirmed = '1';
                        form.submit();
                    }
                    return;
                }

                Swal.fire({
                    title             : form.getAttribute('data-confirm-title') || 'Konfirmasi',
                    text              : message,
                    icon              : 'warning',
                    showCancelButton  : true,
                    confirmButtonText : form.getAttribute('data-confirm-ok') || 'Ya, lanjutkan',
                    cancelButtonText  : 'Batal',
                    confirmButtonColor: '#4f5bd5',
                    cancelButtonColor : '#64748b',
                    reverseButtons    : true,
                    focusCancel       : true
                }).then(function (result) {
                    if (!result.isConfirmed) return;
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

    @stack('scripts')

    {{-- ── JS dari view yang memakai @section('scripts') ─────────────────────── --}}
    @yield('scripts')
</body>

</html>
