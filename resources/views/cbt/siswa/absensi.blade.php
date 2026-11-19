@extends('layouts.cbt_student')

@section('title', 'Absensi Ujian')

@section('header-right')
    <a href="{{ route('cbt.siswa.jadwal') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-bold shadow-xs transition">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar Ujian
    </a>
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Page Header (CI4 Parity) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-2 border-b border-slate-200/80">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <i class="bi bi-journal-check text-blue-600"></i>
                <span>Absensi Ujian</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi kehadiran dan tanda tangan digital keikutsertaan ujian Anda</p>
        </div>
        <div>
            <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs transition">
                <i class="bi bi-house-door-fill"></i>
                <span>Beranda</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Presensi -->
    @php
        $total = $attempts->count();
        $hadir = $attempts->whereIn('status', ['in_progress', 'completed'])->count();
        $ditandatangani = $attempts->whereNotNull('signature_url')->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-3xl border border-slate-200 p-5 text-center shadow-sm hover:border-slate-300 transition">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="bi bi-calendar-event"></i>
            </div>
            <div class="text-3xl font-extrabold text-slate-800">{{ $total }}</div>
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Jadwal Diikuti</div>
        </div>
        <div class="bg-white rounded-3xl border border-slate-200 p-5 text-center shadow-sm hover:border-emerald-300 transition">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="bi bi-check2-circle"></i>
            </div>
            <div class="text-3xl font-extrabold text-emerald-600">{{ $hadir }}</div>
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Hadir</div>
        </div>
        <div class="bg-white rounded-3xl border border-slate-200 p-5 text-center shadow-sm hover:border-blue-300 transition">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="bi bi-pen"></i>
            </div>
            <div class="text-3xl font-extrabold text-blue-600">{{ $ditandatangani }}</div>
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Tanda Tangan</div>
        </div>
    </div>

    <!-- Daftar Riwayat Kehadiran -->
    <div class="space-y-4">
        <div class="flex items-center gap-2">
            <span class="w-1.5 h-4 bg-blue-600 rounded-full"></span>
            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Daftar Kehadiran Ujian</h3>
        </div>

        @forelse($attempts as $attempt)
            @php
                $schedule = $attempt->examSchedule;
                $statusText = [
                    'completed' => 'Hadir (Selesai)',
                    'in_progress' => 'Hadir (Mengerjakan)',
                    'blocked' => 'Sesi Diblokir',
                ][$attempt->status] ?? ucfirst((string) $attempt->status);
                $statusBadge = [
                    'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'blocked' => 'bg-rose-50 text-rose-700 border-rose-200',
                ][$attempt->status] ?? 'bg-slate-100 text-slate-600 border-slate-200';
            @endphp
            <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 shrink-0 rounded-2xl flex items-center justify-center text-white shadow-sm
                        {{ $attempt->status === 'blocked' ? 'bg-gradient-to-br from-rose-500 to-rose-600' : (in_array($attempt->status, ['in_progress', 'completed']) ? 'bg-gradient-to-br from-emerald-500 to-emerald-600' : 'bg-slate-300') }}">
                        <i class="bi {{ $attempt->status === 'blocked' ? 'bi-lock-fill' : (in_array($attempt->status, ['in_progress', 'completed']) ? 'bi-check2-circle' : 'bi-x-circle') }} text-xl"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-900 text-sm sm:text-base">{{ $schedule?->title ?? 'Jadwal #' . $attempt->exam_schedule_id }}</h4>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                            <span class="font-semibold text-blue-600">{{ $schedule?->questionBank?->name ?? '-' }}</span>
                            <span>&bull;</span>
                            <span><i class="bi bi-clock mr-1"></i>{{ $schedule?->start_time?->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 mt-3 text-xs font-bold">
                            <span class="px-3 py-1 rounded-full border {{ $statusBadge }}">
                                {{ $statusText }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex md:flex-col items-center justify-between md:justify-center border-t md:border-t-0 md:border-l border-slate-100 pt-3 md:pt-0 md:pl-6 text-center">
                    @if($attempt->signature_url)
                        <img src="{{ $attempt->signature_url }}" alt="Tanda tangan" class="h-12 max-w-[120px] object-contain mx-auto border border-slate-200 rounded-xl bg-white p-1 shadow-2xs">
                        <span class="text-[11px] font-bold text-emerald-600 block mt-1.5"><i class="bi bi-check-circle-fill mr-1"></i>Ditandatangani</span>
                    @else
                        <div class="h-12 w-28 flex items-center justify-center bg-slate-50 border border-dashed border-slate-300 rounded-xl text-slate-400">
                            <i class="bi bi-pen text-lg"></i>
                        </div>
                        <span class="text-[11px] font-bold text-slate-400 block mt-1.5">Belum tanda tangan</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-400 shadow-sm">
                <i class="bi bi-journal-x text-4xl block mb-3 text-slate-300"></i>
                <p class="font-bold text-slate-600">Belum ada riwayat ujian</p>
                <p class="text-xs text-slate-400 mt-1">Riwayat presensi dan tanda tangan akan tampil otomatis setelah Anda mengikuti ujian.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
