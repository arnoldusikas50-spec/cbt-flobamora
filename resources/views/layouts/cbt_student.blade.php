<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.session_guard', ['authRedirect' => route('login')])
    <title>@yield('title', 'CBT Siswa') - {{ \App\Models\AppSetting::instance()->school_name ?? 'CBT Platform' }}</title>
    
    <!-- Alpine.js (bundel Vite lokal — Penyelarasan S6; sebelumnya CDN) -->
    @vite(['resources/js/app.js'])
    
    <!-- SweetAlert2 (salinan lokal, sama seperti layout admin) -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.css') }}">
    <script defer src="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.js') }}"></script>

    <!-- Font lokal (Manrope / Inter / Outfit / Fira Code) -->
    <link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">

    <!-- Tailwind CSS (local build via Vite) -->
    @vite(['resources/css/app.css'])
    
    <!-- RemixIcon (salinan lokal, sama seperti layout admin) -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/remixicon/remixicon.css') }}">

    <!-- KaTeX for Math Expressions (salinan lokal 0.16.10 — font-nya ikut di plugins/katex/fonts) -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/katex/katex.css') }}">
    <script defer src="{{ asset('assets/plugins/katex/katex.min.js') }}"></script>
    <script defer src="{{ asset('assets/plugins/katex/contrib/auto-render.min.js') }}"
            onload="renderMathInElement(document.body, {delimiters: [{left: '$$', right: '$$', display: true}, {left: '$', right: '$', display: false}]});"></script>

    <style>
        /* Aksesibilitas: hormati preferensi reduced motion */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        /* Aksesibilitas: mode kontras tinggi */
        body.high-contrast {
            background-color: #ffffff !important;
            color: #000000 !important;
        }
        body.high-contrast .bg-white,
        body.high-contrast .bg-slate-50,
        body.high-contrast .bg-slate-100 { background-color: #ffffff !important; }
        body.high-contrast .text-slate-400,
        body.high-contrast .text-slate-500,
        body.high-contrast .text-slate-600,
        body.high-contrast .text-slate-700 { color: #000000 !important; }
        body.high-contrast .border-slate-300,
        body.high-contrast .border-slate-200,
        body.high-contrast .border-slate-100 { border-color: #000000 !important; }
        /* Skip link */
        .skip-link {
            position: absolute;
            top: -40px;
            left: 0;
            background: #1e40af;
            color: #fff;
            padding: 8px 16px;
            z-index: 10000;
            font-weight: bold;
        }
        .skip-link:focus { top: 0; }
        [x-cloak] { display: none !important; }
        body {
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(11, 95, 239, 0.05) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(10, 83, 211, 0.04) 0px, transparent 50%);
            -webkit-user-select: none;
            user-select: none;
        }
        .header-bg-ci4 {
            background: #00238f url('{{ asset('assets/img/header-bg.png') }}') left center / auto 100% no-repeat;
        }
        .katex-display { margin: 0.5em 0; overflow-x: auto; }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }
        .animate-float {
            animation: float 2.5s ease-in-out infinite;
        }
        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-15deg); }
            75% { transform: rotate(15deg); }
        }
        .animate-wave {
            animation: wave 2.5s ease-in-out infinite;
            display: inline-block;
            transform-origin: 70% 70%;
        }
        .pulse-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #0b5fef;
            animation: pulseLive 1.8s infinite ease-in-out;
        }
        @keyframes pulseLive {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(0.6); opacity: 0.35; }
        }
        @keyframes marqueeScroll {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
    </style>
    @stack('styles')
</head>
@php
    $hideMobileNav = request()->routeIs('cbt.view_konfirmasi', 'cbt.view_konfirmasi_aktif', 'cbt.view_ujian', 'cbt.view_ujian_aktif');
@endphp
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col font-sans {{ $hideMobileNav ? 'overscroll-none' : 'pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0' }}"@yield('body-alpine-attrs')>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>
    
    <!-- Top Navigation Header (CI4 Authentic Deep Blue Theme with Background Pattern) -->
    <header class="header-bg-ci4 text-white shadow-md relative z-10 pt-4 pb-20 sm:pb-24 border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                @if(request()->routeIs('cbt.view_ujian', 'cbt.view_ujian_aktif'))
                <div class="flex items-center gap-2.5 cursor-default select-none">
                    <img src="{{ asset('assets/img/logo_cbt.png') }}"
                         alt="Logo CBT"
                         class="h-11 sm:h-14 w-auto object-contain"
                         onerror="this.src='{{ asset('assets/img/favicon.png') }}'; this.onerror=null;">
                </div>
                @else
                <a href="{{ route('cbt.siswa.dashboard') }}" class="flex items-center gap-2.5 group" title="Beranda CBT">
                    <img src="{{ asset('assets/img/logo_cbt.png') }}"
                         alt="Logo CBT"
                         class="h-11 sm:h-14 w-auto object-contain transition group-hover:scale-105"
                         onerror="this.src='{{ asset('assets/img/favicon.png') }}'; this.onerror=null;">
                </a>
                @endif
            </div>

            <div class="flex items-center gap-3">
                @yield('header-right')

                @auth
                @php
                    $loggedStudent = auth()->user()->student;
                    $fullName = $loggedStudent?->name ?? auth()->user()->name;
                    $firstName = explode(' ', trim($fullName))[0];
                    $className = $loggedStudent?->classroom?->name ?? '-';
                @endphp

                <!-- Student Profile / Logout Pill (CI4 Parity) -->
                <div class="flex items-center gap-3 pl-1 sm:pl-2">
                    <div class="hidden sm:block text-right">
                        <span class="block text-xs font-extrabold text-white leading-tight uppercase tracking-wide">{{ $fullName }}</span>
                        <span class="block text-[11px] text-blue-100 font-medium mt-0.5">NISN: {{ $loggedStudent?->nisn ?? '-' }} • Kelas: {{ $className }}</span>
                    </div>

                    @if($hideMobileNav)
                    <div class="flex flex-col items-center cursor-default select-none" aria-label="Profil Peserta">
                        <div class="w-10 h-10 rounded-full border-2 border-amber-300 p-0.5 bg-white/20 flex items-center justify-center shadow-xs overflow-hidden shrink-0">
                            @if($loggedStudent?->foto_url)
                                <img src="{{ $loggedStudent->foto_url }}" alt="Foto Siswa" class="w-full h-full object-cover rounded-full">
                            @else
                                <img src="{{ asset('assets/img/siswa.png') }}" alt="Foto Siswa" class="w-full h-full object-contain rounded-full" onerror="this.onerror=null; this.src='{{ asset('assets/img/favicon.png') }}';">
                            @endif
                        </div>
                        <span class="text-[9px] font-bold text-white opacity-90 sm:hidden uppercase tracking-wider mt-0.5">{{ $firstName }}</span>
                    </div>
                    @else
                    <a href="{{ route('cbt.akun_siswa.index') }}" title="Akun Saya" aria-label="Buka halaman Akun Saya" class="flex flex-col items-center group">
                        <div class="w-10 h-10 rounded-full border-2 border-amber-300 p-0.5 bg-white/20 flex items-center justify-center shadow-xs overflow-hidden shrink-0 transition group-hover:scale-105 group-hover:ring-2 group-hover:ring-white/40">
                            @if($loggedStudent?->foto_url)
                                <img src="{{ $loggedStudent->foto_url }}" alt="Foto Siswa" class="w-full h-full object-cover rounded-full">
                            @else
                                <img src="{{ asset('assets/img/siswa.png') }}" alt="Foto Siswa" class="w-full h-full object-contain rounded-full" onerror="this.onerror=null; this.src='{{ asset('assets/img/favicon.png') }}';">
                            @endif
                        </div>
                        <span class="text-[9px] font-bold text-white opacity-90 sm:hidden uppercase tracking-wider mt-0.5">{{ $firstName }}</span>
                    </a>
                    @endif

                    <form id="form-logout" method="POST" action="{{ route('logout') }}" class="hidden">
                        @csrf
                    </form>

                    <button type="button" onclick="handleLogoutAction()" class="bg-white hover:bg-slate-100 text-slate-800 text-xs font-bold px-5 py-2 rounded-full shadow-xs transition hidden sm:inline-flex items-center gap-1.5 border border-indigo-100" title="Keluar dari Aplikasi">
                        <span>Logout</span>
                        <span class="sr-only">Keluar</span>
                    </button>
                </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Content Area with Overlap Header -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-14 sm:-mt-16 relative z-20 pb-8">
        @include('partials._flash')

        @yield('content')
    </main>

    <!-- Desktop Footer -->
    <footer class="bg-transparent py-4 text-center text-xs text-slate-500 hidden lg:block">
        &copy; {{ date('Y') }} <strong>CBT</strong> by IKASMEDIA &bull; All Rights Reserved.
    </footer>

    @unless($hideMobileNav)
    <!-- Mobile Bottom Navigation Bar (CI4 Parity) -->
    <nav class="fixed bottom-0 left-0 w-full lg:hidden bg-white border-t border-slate-200 shadow-lg z-40 pt-2 px-3 pb-[calc(0.5rem+env(safe-area-inset-bottom))] flex justify-around items-center">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="flex flex-col items-center {{ request()->routeIs('cbt.siswa.dashboard') ? 'text-primary-600 bg-primary-50' : 'text-slate-500 hover:text-primary-600' }} py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="ri ri-home-gear-line text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Beranda</span>
        </a>

        <a href="{{ route('cbt.siswa.jadwal') }}" class="flex flex-col items-center {{ request()->routeIs('cbt.siswa.jadwal', 'cbt.view_konfirmasi', 'cbt.view_konfirmasi_aktif', 'cbt.view_ujian', 'cbt.view_ujian_aktif', 'cbt.view_hasil', 'cbt.view_hasil_aktif', 'cbt.praktik_siswa.*') ? 'text-primary-600 bg-primary-50' : 'text-slate-500 hover:text-primary-600' }} py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="ri ri-edit-box-line text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Ujian</span>
        </a>

        <a href="{{ route('cbt.akun_siswa.index') }}" class="flex flex-col items-center {{ request()->routeIs('cbt.akun_siswa.*') ? 'text-primary-600 bg-primary-50' : 'text-slate-500 hover:text-primary-600' }} py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="ri ri-user-settings-line text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Akun</span>
        </a>

        <button type="button" onclick="handleLogoutAction()" class="flex flex-col items-center text-rose-500 hover:text-rose-600 py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="ri ri-logout-box-r-line text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Keluar</span>
        </button>
    </nav>
    @endunless

    @include('partials._notifications')
    @include('partials._profil_wajib_siswa')

    <script>
        function isExamActivePage() {
            return window.location.pathname.includes('/cbt/ujian');
        }

        function BlokirKeluar() {
            window.cbtAlert('Anda sedang berada dalam sesi pengerjaan ujian. Selesaikan ujian terlebih dahulu sebelum keluar.', {
                title : 'Peringatan Ujian Aktif!',
                icon  : 'warning',
                okText: 'Kembali Mengerjakan'
            });
        }

        function handleLogoutAction() {
            if (isExamActivePage()) {
                BlokirKeluar();
            } else {
                confirmLogout();
            }
        }

        function confirmLogout() {
            window.cbtConfirm('Anda akan keluar dari sesi ujian peserta.', {
                title     : 'Keluar Aplikasi?',
                icon      : 'warning',
                okText    : 'Ya, Keluar!',
                cancelText: 'Batal'
            }).then((confirmed) => {
                if (confirmed) {
                    document.getElementById('form-logout')?.submit();
                }
            });
        }

    </script>
    @stack('scripts')
</body>
</html>
