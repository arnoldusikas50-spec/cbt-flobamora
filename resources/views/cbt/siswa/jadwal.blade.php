@extends('layouts.cbt_student')

@section('title')Daftar Ujian Siswa - {{ \App\Models\AppSetting::instance()->school_name ?? 'CBT' }}@endsection

@section('content')
<div class="space-y-4 sm:space-y-6" x-data="jadwalSiswa()">

    <!-- ══ TOP ACTION BAR (Konsisten dengan /cbt/ujian/, /cbt/konfirmasi/, /cbt/hasil/) ══ -->
    <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-3 bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-1.5 sm:gap-2 px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-xs font-bold transition min-h-[36px]">
            <i class="ri ri-arrow-left-line text-primary-600"></i>
            <span>Kembali</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.praktik_siswa.index') }}" class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-primary-700 hover:bg-primary-800 text-white rounded-full text-xs font-bold shadow-xs transition min-h-[36px]">
                <i class="ri ri-braces-line"></i>
                <span class="sm:hidden">Praktik</span>
                <span class="hidden sm:inline">Ujian Praktik</span>
            </a>
            <button type="button" @click="reloadPage()" class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-full text-xs font-bold shadow-xs transition min-h-[36px] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
                <i class="ri ri-refresh-line text-primary-600"></i>
                <span class="hidden sm:inline">Perbarui</span>
            </button>
        </div>
    </div>

    <!-- ══ ALOKASI RUANG & SESI BANNER (CI4 Parity) ══ -->
    @if(!$allocation)
        <div class="bg-amber-50 border border-amber-200/80 rounded-2xl p-3.5 sm:p-4 flex items-start sm:items-center gap-3 text-amber-800 text-xs shadow-xs">
            <i class="ri ri-error-warning-fill text-amber-500 text-base shrink-0 mt-0.5 sm:mt-0"></i>
            <span>Anda belum terdaftar dalam alokasi ruang dan sesi ujian. Hubungi panitia.</span>
        </div>
    @else
        <div class="bg-emerald-50 border border-emerald-200/80 rounded-2xl p-3.5 sm:p-4 flex flex-wrap items-center justify-between gap-2.5 sm:gap-3 text-emerald-800 text-xs shadow-xs">
            <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold shrink-0">
                    <i class="ri ri-map-pin-fill"></i>
                </div>
                <div class="min-w-0">
                    <span class="font-bold block">Penugasan Ujian Terverifikasi</span>
                    <p class="text-[11px] text-emerald-700 mt-0.5 flex flex-wrap gap-x-2.5 gap-y-0.5">
                        <span>Ruang: <strong>{{ $allocation->examRoom?->name ?? '-' }}</strong></span>
                        <span>Sesi: <strong>{{ $allocation->examSession?->name ?? '-' }}</strong></span>
                        <span>Kursi / Meja: <strong>{{ $allocation->seat_number ?? '-' }}</strong></span>
                    </p>
                </div>
            </div>
            <span class="px-3 py-1 bg-emerald-200/60 text-emerald-800 rounded-full font-bold text-[10px] uppercase tracking-wider shrink-0">
                Siap Ujian
            </span>
        </div>
    @endif

    <!-- ══ DAFTAR UJIAN MILIK SISWA (berlingkup kelas + jendela belum lewat) ══ -->
    <div id="jadwal-section" class="space-y-3.5 sm:space-y-4">
        <div class="flex items-center gap-2">
            <div class="w-1.5 h-6 bg-primary-600 rounded-full"></div>
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-800">Daftar Ujian Saya</h3>
                <p class="text-[11px] sm:text-xs text-slate-400">Jadwal asesmen yang aktif dan dapat Anda kerjakan</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @forelse($jadwalSaya as $schedule)
                @php
                    $attempt = $schedule->current_attempt;
                    $isCompleted = $attempt && $attempt->status === 'completed';
                    $isBlocked = $attempt && $attempt->status === 'blocked';
                    $isInProgress = $attempt && $attempt->status === 'in_progress' && $attempt->started_at !== null;
                    $isRetakeReady = $attempt && in_array($attempt->status, ['not_started', 'reset'], true) && ($attempt->attempt_number ?? 1) > 1;
                    $isWaiting = ! $isCompleted && ! $isBlocked && ! $isInProgress && $schedule->start_time && now()->lt($schedule->start_time);

                    $headerBg = match (true) {
                        $isCompleted => 'bg-[#0F8A54]',
                        $isBlocked => 'bg-rose-600',
                        $isInProgress => 'bg-[#F7BA00]',
                        $isWaiting => 'bg-[#666F7B]',
                        default => 'bg-primary-600',
                    };

                    $watermarkBg = match (true) {
                        $isCompleted => 'bg-[#0F8A54] opacity-[0.07]',
                        $isBlocked => 'bg-rose-600 opacity-[0.08]',
                        $isInProgress => 'bg-[#F7BA00] opacity-[0.11]',
                        $isWaiting => 'bg-[#666F7B] opacity-[0.07]',
                        default => 'bg-primary-600 opacity-[0.07]',
                    };

                    $kkmValue = $schedule->kkmEfektif();
                    $kkmDisplay = (int) $kkmValue == $kkmValue ? (int) $kkmValue : number_format($kkmValue, 1);
                    // Token hanya relevan saat jadwal mewajibkannya: centang aktif
                    // -> tampil sepanjang jendela aktif; nonaktif -> hanya saat
                    // attempt berjalan (resume). Completed/menunggu waktu tidak tampil.
                    $showToken = ! $isCompleted && ! $isWaiting && filled($schedule->token)
                        && ($schedule->require_token || $isInProgress);
                @endphp
                <div class="group bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all relative overflow-hidden flex flex-col">
                    {{-- Colored Card Header --}}
                    <div class="{{ $headerBg }} px-5 pt-4 pb-3.5 text-white relative z-10 flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h4 class="text-[15px] font-bold text-white leading-snug truncate" title="{{ $schedule->title }}">
                                {{ $schedule->title }}
                            </h4>
                            <p class="text-[11px] font-medium text-white/85 truncate mt-0.5" title="{{ $schedule->questionBank?->name }}">
                                {{ $schedule->questionBank?->name ?? ($schedule->questionBank?->subject?->name ?? '-') }}
                            </p>
                        </div>

                        <div class="shrink-0 flex flex-col items-end gap-2">
                            <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center text-white">
                                <i class="ri ri-file-list-3-line text-base"></i>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-black/20 text-white tracking-wide whitespace-nowrap">
                                Jam ke-{{ $schedule->jam_ke ?? 1 }}
                            </span>
                        </div>
                    </div>

                    {{-- Card Body + Footer --}}
                    <div class="relative flex-1 flex flex-col justify-between p-5 bg-white overflow-hidden">
                        {{-- Watermark logo-card.png seperti di /login, disesuaikan dengan warna status card --}}
                        <div aria-hidden="true"
                             class="pointer-events-none select-none absolute inset-0 z-0 {{ $watermarkBg }}"
                             style="-webkit-mask-image: url('{{ asset('assets/img/logo-card.png') }}'); mask-image: url('{{ asset('assets/img/logo-card.png') }}'); -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; -webkit-mask-position: top right; mask-position: top right; -webkit-mask-size: 220px; mask-size: 220px;">
                        </div>

                        <div class="relative z-10 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2 text-slate-500 font-medium shrink-0">
                                    <i class="ri ri-user-line text-slate-400 text-sm"></i>
                                    <span>Guru</span>
                                </span>
                                <span class="font-bold text-slate-800 text-right truncate" title="{{ $schedule->questionBank?->teacher?->name ?? '-' }}">
                                    {{ $schedule->questionBank?->teacher?->name ?? '-' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2 text-slate-500 font-medium shrink-0">
                                    <i class="ri ri-time-line text-slate-400 text-sm"></i>
                                    <span>Durasi</span>
                                </span>
                                <span class="font-bold text-slate-800 tabular-nums text-right">
                                    {{ $schedule->duration_minutes }} Menit
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2 text-slate-500 font-medium shrink-0">
                                    <i class="ri ri-list-check-2 text-slate-400 text-sm"></i>
                                    <span>Soal</span>
                                </span>
                                <span class="font-bold text-slate-800 tabular-nums text-right">
                                    {{ $schedule->questionBank?->jumlah_tampil ?? 0 }} Butir Soal
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2 text-slate-500 font-medium shrink-0">
                                    <i class="ri ri-award-line text-slate-400 text-sm"></i>
                                    <span>KKM</span>
                                </span>
                                <span class="font-bold text-slate-800 tabular-nums text-right">
                                    {{ $kkmDisplay }}
                                </span>
                            </div>

                            @if($showToken)
                                <div class="pt-3 mt-1 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 text-primary-600 font-bold shrink-0">
                                        <i class="ri ri-key-2-line text-sm"></i>
                                        <span>Token</span>
                                    </span>
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-md bg-primary-50 text-primary-700 font-mono font-bold text-xs tracking-wider border border-primary-100">
                                            {{ $schedule->token }}
                                        </span>
                                        <button type="button"
                                                @click="copyToken('{{ $schedule->token }}', {{ $schedule->id }})"
                                                class="p-1 text-slate-400 hover:text-primary-600 transition cursor-pointer"
                                                title="Salin Token"
                                                aria-label="Salin Token {{ $schedule->token }}">
                                            <i :class="copiedId === {{ $schedule->id }} ? 'ri ri-check-line text-emerald-600' : 'ri ri-file-copy-line'"></i>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="relative z-10 pt-5 mt-auto">
                            @if($isCompleted)
                                <a href="{{ route('cbt.view_hasil', ['attemptId' => $attempt->id]) }}"
                                   class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-[#0F9D58] hover:bg-[#0D8A4D] text-white rounded-full text-xs font-extrabold uppercase tracking-wide shadow-xs transition min-h-[42px]">
                                    <i class="ri ri-checkbox-circle-fill text-sm"></i>
                                    <span>Sudah Selesai</span>
                                </a>
                            @elseif($isBlocked)
                                <button type="button" disabled
                                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-rose-100 text-rose-700 border border-rose-200 rounded-full text-xs font-extrabold uppercase tracking-wide cursor-not-allowed min-h-[42px]">
                                    <i class="ri ri-lock-fill text-sm"></i>
                                    <span>Sesi Terkunci — Hubungi Pengawas</span>
                                </button>
                            @elseif($isInProgress)
                                <form method="POST" action="{{ route('cbt.prepare_konfirmasi') }}">
                                    @csrf
                                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                                    <input type="hidden" name="resume" value="1">
                                    <button type="submit"
                                            class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-[#E69500] hover:bg-[#D18700] text-white rounded-full text-xs font-extrabold uppercase tracking-wide shadow-sm transition cursor-pointer min-h-[42px]">
                                        <span>Lanjutkan</span>
                                        <i class="ri ri-arrow-right-line text-sm"></i>
                                    </button>
                                </form>
                            @elseif($isWaiting)
                                <button type="button" disabled
                                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-[#A8B2BE] text-white rounded-full text-xs font-extrabold uppercase tracking-wide cursor-not-allowed min-h-[42px]">
                                    <i class="ri ri-hourglass-2-fill text-sm"></i>
                                    <span>Menunggu Waktu</span>
                                </button>
                            @else
                                <form method="POST" action="{{ route('cbt.prepare_konfirmasi') }}">
                                    @csrf
                                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                                    <button type="submit"
                                            class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-white rounded-full text-xs font-extrabold uppercase tracking-wide shadow-sm transition cursor-pointer min-h-[42px]">
                                        <span>{{ $isRetakeReady ? 'Mulai Ulang (ke-' . ($attempt->attempt_number ?? 1) . ')' : 'Masuk Ujian' }}</span>
                                        <i class="ri ri-arrow-right-line text-sm"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 text-center text-slate-400 space-y-2">
                    <i class="ri ri-calendar-close-line text-3xl text-slate-300 block"></i>
                    <p class="text-xs font-semibold text-slate-600">Tidak ada jadwal ujian aktif untuk kelas Anda saat ini.</p>
                    <p class="text-[11px]">Silakan periksa kembali jadwal atau hubungi panitia ujian sekolah.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- ══ RIWAYAT UJIAN & SUSULAN (CI4 Parity) ══ -->
    <div id="riwayat-section" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center text-sm font-bold shrink-0">
                <i class="ri ri-history-line"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Riwayat Ujian &amp; Hasil Nilai</h3>
                <p class="text-[11px] text-slate-400">Daftar seluruh ujian yang pernah Anda kerjakan</p>
            </div>
        </div>

        {{-- Tampilan Kartu Mobile (< md) --}}
        <div class="space-y-3 md:hidden">
            @forelse($attempts as $hist)
                @php
                    $statusLabel = [
                        'completed' => 'Selesai',
                        'in_progress' => 'Mengerjakan',
                        'blocked' => 'Diblokir',
                    ][$hist->status] ?? ucfirst((string) $hist->status);
                    $statusClass = [
                        'completed' => 'bg-emerald-50 text-emerald-700',
                        'in_progress' => 'bg-amber-50 text-amber-700',
                        'blocked' => 'bg-rose-50 text-rose-700',
                    ][$hist->status] ?? 'bg-slate-100 text-slate-600';
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            @if($hist->examSchedule?->examType?->name)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-primary-50 text-primary-700 border border-primary-100">
                                    {{ $hist->examSchedule->examType->name }}
                                </span>
                            @endif
                            <p class="text-[11px] text-slate-500 leading-snug">{{ $hist->examSchedule?->questionBank?->name ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70 text-[11px]">
                        <div class="text-slate-500 flex items-center gap-1.5">
                            <i class="ri ri-calendar-2-line text-slate-400"></i>
                            <span>{{ $hist->started_at?->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>
                        <div class="font-mono font-bold">
                            @if($hist->result)
                                <span class="text-xs {{ $hist->result->is_passed ? 'text-emerald-600' : 'text-slate-800' }}">
                                    Nilai: {{ number_format($hist->result->final_score, 1) }}
                                </span>
                            @else
                                <span class="text-slate-400">Nilai: -</span>
                            @endif
                        </div>
                    </div>

                    <div class="pt-1">
                        @if($hist->status === 'completed')
                            <a href="{{ route('cbt.view_hasil', ['attemptId' => $hist->id]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-primary-50 hover:bg-primary-100 text-primary-700 rounded-lg font-semibold transition text-xs">
                                <i class="ri ri-eye-line"></i>
                                <span>Lihat Hasil</span>
                            </a>
                        @elseif($hist->status === 'blocked')
                            <span class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg font-semibold text-xs">
                                <i class="ri ri-lock-fill"></i>
                                <span>Terkunci</span>
                            </span>
                        @else
                            @if($hist->exam_schedule_id)
                                <form method="POST" action="{{ route('cbt.prepare_konfirmasi') }}">
                                    @csrf
                                    <input type="hidden" name="schedule_id" value="{{ $hist->exam_schedule_id }}">
                                    <input type="hidden" name="resume" value="1">
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-semibold transition text-xs cursor-pointer">
                                        <i class="ri ri-arrow-right-line"></i>
                                        <span>Lanjutkan Ujian</span>
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('cbt.view_ujian', ['attemptId' => $hist->id]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-semibold transition text-xs">
                                    <i class="ri ri-arrow-right-line"></i>
                                    <span>Lanjutkan Ujian</span>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-slate-400 text-xs">
                    <i class="ri ri-inbox-line text-xl block mb-1"></i>
                    <span>Belum ada riwayat pengerjaan ujian.</span>
                </div>
            @endforelse
        </div>

        {{-- Tampilan Tabel Desktop (>= md) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                        <th class="py-3 px-4">Jenis Ujian</th>
                        <th class="py-3 px-4">Mata Pelajaran</th>
                        <th class="py-3 px-4">Waktu Mulai</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Skor / Nilai</th>
                        <th class="py-3 px-4 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attempts as $hist)
                        @php
                            $statusLabel = [
                                'completed' => 'Selesai',
                                'in_progress' => 'Mengerjakan',
                                'blocked' => 'Diblokir',
                            ][$hist->status] ?? ucfirst((string) $hist->status);
                            $statusClass = [
                                'completed' => 'bg-emerald-50 text-emerald-700',
                                'in_progress' => 'bg-amber-50 text-amber-700',
                                'blocked' => 'bg-rose-50 text-rose-700',
                            ][$hist->status] ?? 'bg-slate-100 text-slate-600';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3 px-4">
                                @if($hist->examSchedule?->examType?->name)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-primary-50 text-primary-700 border border-primary-100">
                                        {{ $hist->examSchedule->examType->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $hist->examSchedule?->questionBank?->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $hist->started_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center font-bold font-mono">
                                @if($hist->result)
                                    <span class="text-sm {{ $hist->result->is_passed ? 'text-emerald-600' : 'text-slate-800' }}">
                                        {{ number_format($hist->result->final_score, 1) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                @if($hist->status === 'completed')
                                    <a href="{{ route('cbt.view_hasil', ['attemptId' => $hist->id]) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-primary-50 hover:bg-primary-100 text-primary-700 rounded-lg font-semibold transition text-xs">
                                        <i class="ri ri-eye-line"></i>
                                        <span>Hasil</span>
                                    </a>
                                @elseif($hist->status === 'blocked')
                                    <span class="inline-flex items-center gap-1 px-3 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg font-semibold text-xs">
                                        <i class="ri ri-lock-fill"></i>
                                        <span>Terkunci</span>
                                    </span>
                                @else
                                    @if($hist->exam_schedule_id)
                                        <form method="POST" action="{{ route('cbt.prepare_konfirmasi') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="schedule_id" value="{{ $hist->exam_schedule_id }}">
                                            <input type="hidden" name="resume" value="1">
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-semibold transition text-xs cursor-pointer">
                                                <i class="ri ri-arrow-right-line"></i>
                                                <span>Lanjut</span>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('cbt.view_ujian', ['attemptId' => $hist->id]) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-semibold transition text-xs">
                                            <i class="ri ri-arrow-right-line"></i>
                                            <span>Lanjut</span>
                                        </a>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">
                                <i class="ri ri-inbox-line text-xl block mb-1"></i>
                                <span>Belum ada riwayat pengerjaan ujian.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function jadwalSiswa() {
        return {
            copiedId: null,
            reloadPage() {
                window.location.reload();
            },
            copyToken(token, id) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(token).catch(() => {});
                }
                this.copiedId = id;
                setTimeout(() => {
                    if (this.copiedId === id) {
                        this.copiedId = null;
                    }
                }, 1800);
            }
        };
    }
</script>
@endpush
@endsection
