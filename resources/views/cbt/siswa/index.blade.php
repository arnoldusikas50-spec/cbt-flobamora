@extends('layouts.cbt_student')

@section('title', 'Daftar Ujian Siswa')

@section('content')
<div class="space-y-3 sm:space-y-6" x-data="studentDashboard()" x-init="initDashboard()">
    <!-- ══ WELCOME HERO CARD (Compact di Mobile, Penuh di Desktop) ══ -->
    <div class="bg-white rounded-2xl sm:rounded-[28px] border border-slate-200/90 p-3.5 sm:p-8 shadow-sm relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-3 sm:gap-6">
            <!-- Top / Left: Profile & Greeting + Compact Mobile Clock -->
            <div class="flex-1 text-left">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0">
                        <div class="inline-flex items-center gap-1.5 sm:gap-2 bg-slate-100 text-slate-700 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full mb-1.5 sm:mb-3 text-[10px] sm:text-xs font-bold tracking-wider">
                            <span class="inline-block w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-primary-600"></span>
                            <span class="uppercase">Siswa Aktif</span>
                            <span class="text-slate-400">•</span>
                            <span>{{ $student?->classroom?->name ?? 'X 1' }}</span>
                        </div>

                        <h2 class="text-lg sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                            Halo, <span class="text-primary-600 uppercase">{{ explode(' ', trim($student?->name ?? auth()->user()->name))[0] }}!</span>
                            <span class="inline-block animate-bounce">👋</span>
                        </h2>
                    </div>

                    <!-- Compact Clock Widget (Mobile only) -->
                    <div class="md:hidden shrink-0 bg-slate-50 border border-slate-200/90 px-2.5 py-1.5 rounded-xl text-right">
                        <div class="flex items-center justify-end gap-1 text-slate-500 uppercase font-bold text-[9px] tracking-wider leading-none">
                            <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span x-text="heroDate">{{ strtoupper(now()->locale('id')->translatedFormat('d M Y')) }}</span>
                        </div>
                        <div x-text="heroClock" class="text-sm font-extrabold text-primary-600 font-mono tracking-tight mt-0.5 leading-none tabular-nums">
                            {{ date('H:i:s') }}
                        </div>
                    </div>
                </div>

                <p class="hidden sm:block text-slate-500 text-xs sm:text-sm mt-1.5 max-w-xl">
                    Selamat datang di Portal Ujian. Utamakan kejujuran &amp; raih prestasi terbaik!
                </p>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:gap-6 mt-2 sm:mt-4 text-[11px] sm:text-xs font-medium text-slate-600">
                    <div class="flex items-center gap-1">
                        <i class="ri ri-id-card-line text-primary-600 text-xs sm:text-sm"></i>
                        <span>NIS <strong class="text-slate-900 font-mono font-bold">{{ $student?->nis ?? '-' }}</strong></span>
                    </div>
                    <div class="hidden sm:flex items-center gap-1.5">
                        <i class="ri ri-id-card-line text-primary-600 text-sm"></i>
                        <span>ID <strong class="text-slate-900 font-mono font-bold">{{ auth()->user()->username }}</strong></span>
                    </div>
                    @if($student?->participant_number)
                    <div class="flex items-center gap-1">
                        <i class="ri ri-hashtag text-primary-600 text-xs sm:text-sm font-bold"></i>
                        <span class="hidden sm:inline">No. Peserta</span>
                        <strong class="text-slate-900 font-mono font-bold">{{ $student->participant_number }}</strong>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Right: Digital Clock & Date Widget (Desktop/Tablet md+) -->
            <div class="hidden md:flex shrink-0 justify-center">
                <div class="min-w-[220px] bg-white border border-slate-200/90 p-5 rounded-2xl shadow-xs text-center">
                    <div class="flex items-center justify-center gap-1.5 text-slate-700 uppercase font-bold text-[11px] tracking-wider mb-1">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span x-text="heroDate">{{ strtoupper(now()->locale('id')->translatedFormat('D, d M Y')) }}</span>
                    </div>
                    <div x-text="heroClock" class="text-4xl font-extrabold text-primary-600 font-mono tracking-tight my-1 tabular-nums">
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
    <div x-show="!isExamBrowser" x-cloak class="bg-[#e0f2fe]/80 border border-sky-200 rounded-xl sm:rounded-2xl px-3.5 py-2.5 sm:p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-2.5 sm:gap-4 shadow-xs">
        <div class="flex items-center gap-2.5 sm:gap-3.5">
            <div class="w-8 h-8 sm:w-11 sm:h-11 shrink-0 rounded-full bg-primary-600 text-white flex items-center justify-center text-sm sm:text-lg shadow-xs">
                <i class="ri ri-computer-line"></i>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-slate-900">Gunakan Aplikasi Resmi CBT Exam Browser</h4>
                <p class="hidden sm:block text-xs text-slate-600 mt-0.5 leading-relaxed">Pelaksanaan ujian lebih stabil, bebas gangguan notifikasi, dan terproteksi aman dalam mode Kiosk.</p>
            </div>
        </div>
        @if ($unduhExe || $unduhZip)
            <div class="flex flex-row items-center gap-2 w-full md:w-auto shrink-0">
                @if ($unduhExe)
                    <a href="{{ asset('downloads/TKA-Exam-Browser-Setup-2.0.1-x64.exe') }}"
                       class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-1.5 sm:py-2 bg-primary-600 hover:bg-primary-700 text-white text-[11px] sm:text-xs font-bold rounded-full shadow-xs transition">
                        <i class="ri ri-download-line"></i>
                        <span>Installer (.exe)</span>
                    </a>
                @endif
                @if ($unduhZip)
                    <a href="{{ asset('downloads/TKA-Exam-Browser-Portable-2.0.1-win-x64.zip') }}"
                       class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-1.5 sm:py-2 bg-white hover:bg-slate-50 text-primary-600 border border-primary-200 text-[11px] sm:text-xs font-bold rounded-full shadow-xs transition">
                        <i class="ri ri-file-zip-line"></i>
                        <span>Portable (.zip)</span>
                    </a>
                @endif
            </div>
        @else
            <p class="hidden sm:block text-xs font-semibold text-slate-500 md:text-right shrink-0">Unduh installer melalui panitia / TIK sekolah.</p>
        @endif
    </div>

    <!-- ══ ALOKASI RUANG & SESI ══ -->
    @if ($allocation)
        <div class="bg-white border border-slate-200 rounded-xl sm:rounded-2xl px-3.5 sm:px-5 py-2.5 sm:py-3.5 flex flex-wrap items-center gap-x-3 gap-y-1 sm:gap-x-4 text-[11px] sm:text-xs text-slate-600 shadow-2xs">
            <span class="inline-flex items-center gap-1 font-bold uppercase tracking-wider text-slate-500">
                <i class="ri ri-map-pin-line text-primary-600"></i>
                <span class="sm:hidden">Penugasan:</span>
                <span class="hidden sm:inline">Penugasan Anda</span>
            </span>
            <span class="inline-flex items-center gap-1">Ruang: <strong class="text-slate-800">{{ $allocation->examRoom?->name ?? '-' }}</strong></span>
            <span class="inline-flex items-center gap-1">Sesi: <strong class="text-slate-800">{{ $allocation->examSession?->name ?? '-' }}</strong></span>
            @if ($allocation->seat_number)
                <span class="inline-flex items-center gap-1">Kursi: <strong class="text-slate-800 font-mono">{{ $allocation->seat_number }}</strong></span>
            @endif
        </div>
    @else
        <div class="bg-amber-50/80 border border-amber-200 rounded-xl sm:rounded-2xl px-3.5 sm:px-5 py-2.5 sm:py-3.5 flex items-center gap-2 text-[11px] sm:text-xs text-amber-900 shadow-2xs">
            <i class="ri ri-error-warning-fill text-amber-600 text-sm shrink-0"></i>
            <span>Anda belum terdaftar dalam alokasi ruang dan sesi ujian. Hubungi panitia.</span>
        </div>
    @endif

    <!-- Badge Kiosk Aktif -->
    <div x-show="isExamBrowser" x-cloak class="bg-emerald-50 border border-emerald-200 rounded-xl sm:rounded-2xl p-2.5 px-3.5 sm:p-3 sm:px-4 flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-2 text-emerald-800 text-[11px] sm:text-xs font-bold">
            <i class="ri ri-shield-check-fill text-base text-emerald-600"></i>
            <span>CBT Exam Browser Kiosk Aktif</span>
        </div>
        <span class="px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">Terverifikasi</span>
    </div>

    <!-- ══ 4-MENU NAVIGATION GRID ══ -->
    <div>
        <div class="mb-2.5 sm:mb-4">
            <div class="flex items-center gap-2">
                <span class="text-primary-600 font-black text-base sm:text-lg leading-none">|</span>
                <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 uppercase tracking-wider">MENU NAVIGASI UTAMA</h3>
            </div>
            <p class="hidden sm:block text-xs text-slate-500 mt-1">Pilih modul pembelajaran &amp; ujian yang ingin Anda akses</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <!-- Card 1: Absensi (Blue Accent) -->
            <a href="{{ route('cbt.absensi') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3 sm:p-5 shadow-xs hover:shadow-xl hover:border-primary-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                <div class="absolute -top-4 -right-4 w-14 h-14 sm:w-20 sm:h-20 rounded-full bg-primary-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-2.5 sm:mb-4">
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-primary-50 border border-primary-100/80 p-1.5 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/absen.png') }}" alt="Absensi" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-6 h-6 sm:w-8 sm:h-8 rounded-full bg-primary-100/60 group-hover:bg-primary-600 text-primary-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-primary-600 tracking-wide transition">ABSENSI</h4>
                    <p class="hidden sm:block text-xs text-slate-500 mt-1 leading-relaxed">Kehadiran harian, izin, dan rekap presensi siswa.</p>
                </div>
            </a>

            <!-- Card 2: Asesmen CBT (Rose/Pink Accent) -->
            <a href="{{ route('cbt.siswa.jadwal') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3 sm:p-5 shadow-xs hover:shadow-xl hover:border-rose-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 focus-visible:ring-offset-2">
                <div class="absolute -top-4 -right-4 w-14 h-14 sm:w-20 sm:h-20 rounded-full bg-rose-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-2.5 sm:mb-4">
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-rose-50 border border-rose-100/80 p-1.5 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/asesmen.png') }}" alt="Asesmen CBT" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-6 h-6 sm:w-8 sm:h-8 rounded-full bg-rose-100/60 group-hover:bg-rose-600 text-rose-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-rose-600 tracking-wide transition">ASESMEN CBT</h4>
                    <p class="hidden sm:block text-xs text-slate-500 mt-1 leading-relaxed">Ujian Berbasis Komputer</p>
                </div>
            </a>

            <!-- Card 3: Daftar Nilai (Teal Accent) -->
            <a href="{{ route('cbt.siswa.nilai') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3 sm:p-5 shadow-xs hover:shadow-xl hover:border-teal-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-2">
                <div class="absolute -top-4 -right-4 w-14 h-14 sm:w-20 sm:h-20 rounded-full bg-teal-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-2.5 sm:mb-4">
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-teal-50 border border-teal-100/80 p-1.5 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/hasil.png') }}" alt="Daftar Nilai" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-6 h-6 sm:w-8 sm:h-8 rounded-full bg-teal-100/60 group-hover:bg-teal-600 text-teal-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-teal-600 tracking-wide transition">DAFTAR NILAI</h4>
                    <p class="hidden sm:block text-xs text-slate-500 mt-1 leading-relaxed">Laporan nilai, riwayat ujian, dan evaluasi belajar.</p>
                </div>
            </a>

            <!-- Card 4: Praktikum (Amber Accent) -->
            <a href="{{ route('cbt.praktik_siswa.index') }}" class="group relative bg-white rounded-2xl sm:rounded-[24px] border border-slate-200/90 p-3 sm:p-5 shadow-xs hover:shadow-xl hover:border-amber-400 hover:-translate-y-1.5 active:scale-[0.98] transition-all duration-300 flex flex-col justify-between overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2">
                <div class="absolute -top-4 -right-4 w-14 h-14 sm:w-20 sm:h-20 rounded-full bg-amber-50/70 pointer-events-none transition-transform group-hover:scale-125 duration-300"></div>

                <div class="relative z-10 flex items-start justify-between mb-2.5 sm:mb-4">
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-100/80 p-1.5 sm:p-2.5 flex items-center justify-center transition-transform group-hover:scale-110">
                        <img src="{{ asset('assets/app/img/praktik.png') }}" alt="Praktikum" class="w-6 h-6 sm:w-8 sm:h-8 object-contain group-hover:animate-float">
                    </div>
                    <span class="w-6 h-6 sm:w-8 sm:h-8 rounded-full bg-amber-100/60 group-hover:bg-amber-600 text-amber-600 group-hover:text-white flex items-center justify-center transition-all duration-200 shadow-xs">
                        <i class="ri ri-arrow-right-up-line text-[11px] sm:text-xs"></i>
                    </span>
                </div>
                <div class="relative z-10">
                    <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-amber-600 tracking-wide transition">PRAKTIKUM</h4>
                    <p class="hidden sm:block text-xs text-slate-500 mt-1 leading-relaxed">Laboratorium digital dan materi praktik-terapan.</p>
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
