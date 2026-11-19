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
    <script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.js') }}"></script>

    <!-- Tailwind CSS (local build via Vite) -->
    @vite(['resources/css/app.css'])
    
    <!-- Bootstrap Icons (salinan lokal, sama seperti layout admin) -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap-icon/bootstrap-icons.css') }}">

    <!-- KaTeX for Math Expressions (salinan lokal 0.16.10 — font-nya ikut di plugins/katex/fonts) -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/katex/katex.css') }}">
    <script defer src="{{ asset('assets/plugins/katex/katex.min.js') }}"></script>
    <script defer src="{{ asset('assets/plugins/katex/contrib/auto-render.min.js') }}"
            onload="renderMathInElement(document.body, {delimiters: [{left: '$$', right: '$$', display: true}, {left: '$', right: '$', display: false}]});"></script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            background-color: #f4f5fb;
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.04) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(92, 106, 196, 0.03) 0px, transparent 50%);
            -webkit-user-select: none;
            user-select: none;
        }
        .header-bg-ci4 {
            background: url('{{ asset('assets/img/header-bg.png') }}') left center / auto 100% no-repeat, linear-gradient(135deg, #4f5bd5 0%, #4338ca 100%);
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
            background-color: #6366f1;
            animation: pulseLive 1.8s infinite ease-in-out;
        }
        @keyframes pulseLive {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(0.6); opacity: 0.35; }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col font-sans pb-16 lg:pb-0"@yield('body-alpine-attrs')>
    
    <!-- Top Navigation Header (CI4 Authentic Deep Blue Theme with Background Pattern) -->
    <header class="header-bg-ci4 text-white shadow-md relative z-10 pt-4 pb-20 sm:pb-24 border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('cbt.siswa.dashboard') }}" class="flex items-center gap-2.5 group" title="Beranda CBT">
                    <img src="{{ asset('assets/img/logo_cbt.png') }}" 
                         alt="Logo CBT" 
                         class="h-11 sm:h-14 w-auto object-contain transition group-hover:scale-105" 
                         onerror="this.src='{{ asset('assets/img/favicon.png') }}'; this.onerror=null;">
                    <div class="hidden sm:block">
                        <h1 class="text-sm sm:text-base font-extrabold text-white tracking-wide leading-tight">
                            {{ \App\Models\AppSetting::instance()->app_name ?? 'Sumatif Akhir Semester (SAS)' }}
                        </h1>
                        <p class="text-[11px] text-blue-100 uppercase tracking-wider font-medium">
                            {{ \App\Models\AppSetting::instance()->school_name ?? 'SMA NEGERI 2 AMFOANG TIMUR' }}
                        </p>
                    </div>
                </a>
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

                <!-- Tombol Akun Saya (CI4 Parity Screenshot) -->
                @if(!View::hasSection('header-right'))
                <a href="{{ route('cbt.akun_siswa.index') }}" class="hidden md:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-semibold shadow-2xs transition">
                    <i class="bi bi-person-circle"></i>
                    <span>Akun Saya</span>
                </a>
                @endif

                <!-- Student Profile / Logout Pill (CI4 Parity) -->
                <div class="flex items-center gap-3 pl-1 sm:pl-2">
                    <div class="hidden sm:block text-right">
                        <span class="block text-xs font-extrabold text-white leading-tight uppercase tracking-wide">{{ $fullName }}</span>
                        <span class="block text-[11px] text-blue-100 font-medium mt-0.5">NISN: {{ $loggedStudent?->nisn ?? '-' }} • Kelas: {{ $className }}</span>
                    </div>

                    <div class="flex flex-col items-center">
                        <div class="w-10 h-10 rounded-full border-2 border-amber-300 p-0.5 bg-white/20 flex items-center justify-center shadow-xs overflow-hidden shrink-0">
                            @if($loggedStudent?->foto_url)
                                <img src="{{ $loggedStudent->foto_url }}" alt="Foto Siswa" class="w-full h-full object-cover rounded-full">
                            @else
                                <img src="{{ asset('assets/img/siswa.png') }}" alt="Foto Siswa" class="w-full h-full object-contain rounded-full" onerror="this.onerror=null; this.src='{{ asset('assets/img/favicon.png') }}';">
                            @endif
                        </div>
                        <span class="text-[9px] font-bold text-white opacity-90 sm:hidden uppercase tracking-wider mt-0.5">{{ $firstName }}</span>
                    </div>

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
        &copy; {{ date('Y') }} <strong>CBT</strong> by {{ \App\Models\AppSetting::instance()->school_name ?? 'IKASMEDIA' }} &bull; All Rights Reserved. Waktu Server: <span id="server-clock" class="font-mono font-bold text-slate-700">{{ now()->format('H:i:s') }}</span> WIB
    </footer>

    <!-- Mobile Bottom Navigation Bar (CI4 Parity) -->
    <nav class="fixed bottom-0 left-0 w-full lg:hidden bg-white border-t border-slate-200 shadow-lg z-40 py-2 px-3 flex justify-around items-center">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="flex flex-col items-center {{ request()->routeIs('cbt.siswa.dashboard') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-500 hover:text-indigo-600' }} py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="bi bi-house-door-fill text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Beranda</span>
        </a>

        <a href="{{ route('cbt.siswa.jadwal') }}" class="flex flex-col items-center {{ request()->routeIs('cbt.siswa.jadwal', 'cbt.view_konfirmasi', 'cbt.view_ujian', 'cbt.view_hasil', 'cbt.praktik_siswa.*') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-500 hover:text-indigo-600' }} py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="bi bi-pencil-square text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Ujian</span>
        </a>

        <a href="{{ route('cbt.akun_siswa.index') }}" class="flex flex-col items-center {{ request()->routeIs('cbt.akun_siswa.*') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-500 hover:text-indigo-600' }} py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="bi bi-person-gear text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Akun</span>
        </a>

        <button type="button" onclick="handleLogoutAction()" class="flex flex-col items-center text-rose-500 hover:text-rose-600 py-1 px-3 rounded-xl transition text-center min-w-[56px]">
            <i class="bi bi-box-arrow-right text-base"></i>
            <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5">Keluar</span>
        </button>
    </nav>

    <script>
        function isExamActivePage() {
            return window.location.pathname.includes('/cbt/ujian');
        }

        function BlokirKeluar() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Peringatan Ujian Aktif!',
                    text: 'Anda sedang berada dalam sesi pengerjaan ujian. Selesaikan ujian terlebih dahulu sebelum keluar.',
                    icon: 'warning',
                    confirmButtonColor: '#4f5bd5',
                    confirmButtonText: 'Kembali Mengerjakan'
                });
            } else {
                alert('Anda sedang berada dalam sesi ujian. Selesaikan ujian terlebih dahulu.');
            }
        }

        function handleLogoutAction() {
            if (isExamActivePage()) {
                BlokirKeluar();
            } else {
                confirmLogout();
            }
        }

        function confirmLogout() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Keluar Aplikasi?',
                    text: 'Anda akan keluar dari sesi ujian peserta.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#4f5bd5',
                    cancelButtonColor: '#94a3b8',
                    confirmButtonText: 'Ya, Keluar!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('form-logout')?.submit();
                    }
                });
            } else {
                if (confirm('Keluar dari aplikasi?')) {
                    document.getElementById('form-logout')?.submit();
                }
            }
        }

        // Footer berlabel "Waktu Server": disemai dari jam server lalu dihitung naik,
        // supaya jam perangkat siswa yang meleset tidak tampil sebagai waktu ujian.
        const jamServerAwal = {{ now()->getTimestampMs() }};
        const jamKlienAwal = Date.now();
        setInterval(() => {
            const now = new Date(jamServerAwal + (Date.now() - jamKlienAwal));
            const el = document.getElementById('server-clock');
            if (el) {
                el.innerText = now.toLocaleTimeString('id-ID', {
                    hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta'
                }).replace(/\./g, ':');
            }
        }, 1000);
    </script>
    @stack('scripts')
</body>
</html>
