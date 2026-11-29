@extends('layouts.cbt_student')

@section('title', 'Daftar Ujian Siswa')

@section('content')
<div class="space-y-4 sm:space-y-6" x-data="studentDashboard()" x-init="initDashboard()">
    <!-- ══ WELCOME HERO CARD (CI4 Parity - Identik dengan Screenshot) ══ -->
    <div class="bg-white rounded-2xl sm:rounded-[28px] border border-slate-200/90 p-4 sm:p-8 shadow-sm relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sm:gap-6">
            <!-- Left: Profile & Greeting -->
            <div class="flex-1 text-center md:text-left">
                <div class="inline-flex items-center gap-2 bg-slate-100 text-slate-700 px-3 py-1 rounded-full mb-2.5 sm:mb-3 text-[11px] sm:text-xs font-bold tracking-wider">
                    <span class="inline-block w-2 h-2 rounded-full bg-primary-600"></span>
                    <span class="uppercase">Siswa Aktif</span>
                    <span class="text-slate-400">•</span>
                    <span>{{ $student?->classroom?->name ?? 'X 1' }}</span>
                </div>

                <h2 class="text-xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                    Halo, <span class="text-primary-600 uppercase">{{ explode(' ', trim($student?->name ?? auth()->user()->name))[0] }}!</span>
                    <span class="inline-block animate-bounce">👋</span>
                </h2>
                <p class="text-slate-500 text-xs sm:text-sm mt-1.5 max-w-xl mx-auto md:mx-0">
                    Selamat datang di Portal Ujian. Utamakan kejujuran &amp; raih prestasi terbaik!
                </p>

                <div class="flex flex-wrap items-center justify-center md:justify-start gap-x-4 gap-y-2 sm:gap-6 mt-3.5 sm:mt-4 text-[11px] sm:text-xs font-medium text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <i class="ri ri-id-card-line text-primary-600 text-sm"></i>
                        <span>NIS <strong class="text-slate-900 font-mono font-bold">{{ $student?->nis ?? '-' }}</strong></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <i class="ri ri-id-card-line text-primary-600 text-sm"></i>
                        <span>ID <strong class="text-slate-900 font-mono font-bold">{{ auth()->user()->username }}</strong></span>
                    </div>
                    @if($student?->participant_number)
                    <div class="flex items-center gap-1.5">
                        <i class="ri ri-hashtag text-primary-600 text-sm font-bold"></i>
                        <span>No. Peserta <strong class="text-slate-900 font-mono font-bold">{{ $student->participant_number }}</strong></span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Right: Digital Clock & Date Widget -->
            <div class="w-full md:w-auto shrink-0 flex justify-center">
                <div class="w-full sm:w-auto sm:min-w-[220px] bg-slate-50/80 sm:bg-white border border-slate-200/90 p-3.5 sm:p-5 rounded-xl sm:rounded-2xl shadow-xs text-center">
                    <div class="flex items-center justify-center gap-1.5 text-slate-700 uppercase font-bold text-[10px] sm:text-[11px] tracking-wider mb-0.5 sm:mb-1">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span x-text="heroDate">{{ strtoupper(now()->locale('id')->translatedFormat('D, d M Y')) }}</span>
                    </div>
                    <div x-text="heroClock" class="text-2xl sm:text-4xl font-extrabold text-primary-600 font-mono tracking-tight my-0.5 sm:my-1">
                        {{ date('H:i:s') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Subtle Background Glow -->
        <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-primary-500/5 rounded-full blur-2xl pointer-events-none"></div>
    </div>

    {{-- ══ RUNNING TEXT / PENGUMUMAN (CI4 Parity) ══ --}}
    @if(!empty($runningText) && !empty($runningText->text))
    <div class="bg-white border border-sky-200 rounded-2xl flex items-center gap-3 py-2.5 px-4 shadow-xs">
        <div class="w-9 h-9 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center shrink-0 text-sm">
            <i class="ri ri-megaphone-fill"></i>
        </div>
        <div class="flex-1 overflow-hidden relative">
            <div class="text-xs font-bold text-sky-800 uppercase tracking-wider mb-0.5">Pengumuman</div>
            <div class="overflow-hidden whitespace-nowrap">
                <span x-text="marqueeText" class="inline-block text-sm text-slate-700 font-medium animate-[marqueeScroll_20s_linear_infinite] whitespace-nowrap">
                    {{ $runningText->text }}
                </span>
            </div>
        </div>
    </div>
    @endif

    <!-- ══ EXAM BROWSER STATUS & DOWNLOAD BANNER (Persis Screenshot) ══ -->
    @php
        $unduhExe = file_exists(public_path('downloads/TKA-Exam-Browser-Setup-2.0.1-x64.exe'));
        $unduhZip = file_exists(public_path('downloads/TKA-Exam-Browser-Portable-2.0.1-win-x64.zip'));
    @endphp
    <div x-show="!isExamBrowser" x-cloak class="bg-[#e0f2fe]/80 border border-sky-200 rounded-2xl p-3.5 sm:p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-3.5 sm:gap-4 shadow-xs">
        <div class="flex items-start sm:items-center gap-3 sm:gap-3.5">
            <div class="w-9 h-9 sm:w-11 sm:h-11 shrink-0 rounded-full bg-primary-600 text-white flex items-center justify-center text-base sm:text-lg shadow-xs">
                <i class="ri ri-computer-line"></i>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-slate-900">Gunakan Aplikasi Resmi CBT Exam Browser</h4>
                <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 leading-relaxed">Pelaksanaan ujian lebih stabil, bebas gangguan notifikasi, dan terproteksi aman dalam mode Kiosk.</p>
            </div>
        </div>
        @if ($unduhExe || $unduhZip)
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto shrink-0">
                @if ($unduhExe)
                    <a href="{{ asset('downloads/TKA-Exam-Browser-Setup-2.0.1-x64.exe') }}"
                       class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold rounded-full shadow-xs transition">
                        <i class="ri ri-download-line"></i>
                        <span>Installer (.exe)</span>
                    </a>
                @endif
                @if ($unduhZip)
                    <a href="{{ asset('downloads/TKA-Exam-Browser-Portable-2.0.1-win-x64.zip') }}"
                       class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-primary-600 border border-primary-200 text-xs font-bold rounded-full shadow-xs transition">
                        <i class="ri ri-file-zip-line"></i>
                        <span>Portable (.zip)</span>
                    </a>
                @endif
            </div>
        @else
            <p class="text-[11px] sm:text-xs font-semibold text-slate-500 md:text-right shrink-0">Unduh installer melalui panitia / TIK sekolah.</p>
        @endif
    </div>

    <!-- ══ ALOKASI RUANG & SESI ══ -->
    @if ($allocation)
        <div class="bg-white border border-slate-200 rounded-2xl px-4 sm:px-5 py-3 sm:py-3.5 flex flex-wrap items-center gap-2 gap-x-4 text-xs text-slate-600 shadow-2xs">
            <span class="inline-flex items-center gap-1.5 font-bold uppercase tracking-wider text-slate-500 w-full sm:w-auto">
                <i class="ri ri-map-pin-line text-primary-600"></i> Penugasan Anda
            </span>
            <span class="inline-flex items-center gap-1.5">Ruang: <strong class="text-slate-800">{{ $allocation->examRoom?->name ?? '-' }}</strong></span>
            <span class="inline-flex items-center gap-1.5">Sesi: <strong class="text-slate-800">{{ $allocation->examSession?->name ?? '-' }}</strong></span>
            @if ($allocation->seat_number)
                <span class="inline-flex items-center gap-1.5">Kursi: <strong class="text-slate-800 font-mono">{{ $allocation->seat_number }}</strong></span>
            @endif
        </div>
    @else
        <div class="bg-amber-50/80 border border-amber-200 rounded-2xl px-4 sm:px-5 py-3 sm:py-3.5 flex items-start sm:items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
            <i class="ri ri-error-warning-fill text-amber-600 text-sm shrink-0 mt-0.5 sm:mt-0"></i>
            <span>Anda belum terdaftar dalam alokasi ruang dan sesi ujian. Hubungi panitia.</span>
        </div>
    @endif

    <!-- Badge Kiosk Aktif -->
    <div x-show="isExamBrowser" x-cloak class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3 px-4 flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-2 text-emerald-800 text-xs font-bold">
            <i class="ri ri-shield-check-fill text-base text-emerald-600"></i>
            <span>Lingkungan Ujian Terproteksi: <strong>CBT Exam Browser Kiosk Aktif</strong></span>
        </div>
        <span class="px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">Terverifikasi</span>
    </div>

    <!-- ══ 4-MENU NAVIGATION GRID (Persis Screenshot dengan Ornamen Aksial & Arrow) ══ -->
    <div>
        <div class="mb-3 sm:mb-4">
            <div class="flex items-center gap-2">
                <span class="text-primary-600 font-black text-lg leading-none">|</span>
                <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wider">MENU NAVIGASI UTAMA</h3>
            </div>
            <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1">Pilih modul pembelajaran &amp; ujian yang ingin Anda akses</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Card 1: Absensi (Blue Accent) -->
            <a href="{{ route('cbt.absensi') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3.5 sm:p-5 shadow-xs hover:shadow-xl hover:border-primary-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                <!-- Circular Accent Corner -->
                <div class="absolute -top-4 -right-4 w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-primary-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-3 sm:mb-4">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-primary-50 border border-primary-100/80 p-2 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/absen.png') }}" alt="Absensi" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-primary-100/60 group-hover:bg-primary-600 text-primary-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-primary-600 tracking-wide transition">ABSENSI</h4>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-1 leading-snug sm:leading-relaxed line-clamp-2 sm:line-clamp-none">Kehadiran harian, izin, dan rekap presensi siswa.</p>
                </div>
            </a>

            <!-- Card 2: Asesmen CBT (Rose/Pink Accent) -->
            <a href="{{ route('cbt.siswa.jadwal') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3.5 sm:p-5 shadow-xs hover:shadow-xl hover:border-rose-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 focus-visible:ring-offset-2">
                <!-- Circular Accent Corner -->
                <div class="absolute -top-4 -right-4 w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-rose-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-3 sm:mb-4">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-rose-50 border border-rose-100/80 p-2 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/asesmen.png') }}" alt="Asesmen CBT" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-rose-100/60 group-hover:bg-rose-600 text-rose-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-rose-600 tracking-wide transition">ASESMEN CBT</h4>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-1 leading-snug sm:leading-relaxed line-clamp-2 sm:line-clamp-none">Ujian Berbasis Komputer</p>
                </div>
            </a>

            <!-- Card 3: Daftar Nilai (Teal Accent) -->
            <a href="{{ route('cbt.siswa.nilai') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3.5 sm:p-5 shadow-xs hover:shadow-xl hover:border-teal-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-2">
                <!-- Circular Accent Corner -->
                <div class="absolute -top-4 -right-4 w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-teal-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-3 sm:mb-4">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-teal-50 border border-teal-100/80 p-2 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/hasil.png') }}" alt="Daftar Nilai" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-teal-100/60 group-hover:bg-teal-600 text-teal-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-teal-600 tracking-wide transition">DAFTAR NILAI</h4>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-1 leading-snug sm:leading-relaxed line-clamp-2 sm:line-clamp-none">Laporan nilai, riwayat ujian, dan evaluasi belajar.</p>
                </div>
            </a>

            <!-- Card 4: Praktikum (Amber Accent) -->
            <a href="{{ route('cbt.praktik_siswa.index') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3.5 sm:p-5 shadow-xs hover:shadow-xl hover:border-amber-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2">
                <!-- Circular Accent Corner -->
                <div class="absolute -top-4 -right-4 w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-amber-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-3 sm:mb-4">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-100/80 p-2 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/praktik.png') }}" alt="Praktikum" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-amber-100/60 group-hover:bg-amber-600 text-amber-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-amber-600 tracking-wide transition">PRAKTIKUM</h4>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-1 leading-snug sm:leading-relaxed line-clamp-2 sm:line-clamp-none">Laboratorium digital dan materi praktik-terapan.</p>
                </div>
            </a>
        </div>
    </div>

</div>

@push('scripts')
<script>
    function studentDashboard() {
        return {
            isExamBrowser: false,
            heroClock: '',
            heroDate: '',
            marqueeText: '{{ $runningText->text ?? '' }}',
            serverTimeMs: {{ now()->getTimestampMs() }},
            clientTimeMs: Date.now(),

            initDashboard() {
                this.detectExamBrowser();
                this.startClock();
            },

            detectExamBrowser() {
                this.isExamBrowser = !!(
                    window.isExamBrowser ||
                    window.TKA_EXAM_BROWSER ||
                    window.EXAM_BROWSER ||
                    window.exambrowser ||
                    window.Exambro ||
                    window.Android ||
                    (typeof navigator !== 'undefined' && navigator.userAgent && (
                        navigator.userAgent.indexOf('TKAExamBrowser') !== -1 ||
                        navigator.userAgent.indexOf('TKA-Exam') !== -1 ||
                        navigator.userAgent.indexOf('ExamBrowser') !== -1 ||
                        navigator.userAgent.indexOf('Exambro') !== -1 ||
                        navigator.userAgent.indexOf('CandyExam') !== -1 ||
                        navigator.userAgent.indexOf('Electron') !== -1
                    ))
                );
            },

            startClock() {
                const updateClock = () => {
                    const now = new Date(this.serverTimeMs + (Date.now() - this.clientTimeMs));
                    this.heroClock = now.toLocaleTimeString('id-ID', {
                        hour12: false,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        timeZone: 'Asia/Jakarta'
                    }).replace(/\./g, ':');
                    this.heroDate = now.toLocaleDateString('id-ID', {
                        weekday: 'short',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        timeZone: 'Asia/Jakarta'
                    }).toUpperCase();
                };
                updateClock();
                setInterval(updateClock, 1000);
            }
        };
    }
</script>
@endpush
@endsection
