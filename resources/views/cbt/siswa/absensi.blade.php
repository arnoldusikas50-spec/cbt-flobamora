@extends('layouts.cbt_student')

@section('title', 'Absensi Ujian')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar (Consistent with jadwal/nilai) -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
            <i class="ri ri-arrow-left-line"></i>
            <span>Kembali</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2">
                <i class="ri ri-edit-box-line"></i>
                <span class="hidden sm:inline">Daftar Ujian</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Presensi (Consistent with nilai page stats) -->
    @php
        $total = $stat['total'];
        $hadir = $stat['hadir'];
        $ditandatangani = $stat['signed'];
    @endphp
    <div class="grid grid-cols-3 gap-2.5 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-calendar-event-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-slate-800 font-mono">{{ $total }}</span>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 leading-tight">Jadwal Diikuti</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-checkbox-circle-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-emerald-600 font-mono">{{ $hadir }}</span>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 leading-tight">Hadir</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-edit-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-blue-600 font-mono">{{ $ditandatangani }}</span>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 leading-tight">Tanda Tangan</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Riwayat Kehadiran -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                <i class="ri ri-file-check-line"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Daftar Kehadiran Ujian</h3>
                <p class="text-[11px] text-slate-400 hidden sm:block">Rekapitulasi kehadiran dan tanda tangan digital Anda</p>
            </div>
        </div>

        {{-- Tampilan Kartu Mobile (< md) --}}
        <div class="space-y-3 md:hidden">
            @forelse($attempts as $attempt)
                @php
                    $schedule = $attempt->examSchedule;
                    $statusText = [
                        'completed' => 'Hadir (Selesai)',
                        'in_progress' => 'Hadir (Mengerjakan)',
                        'blocked' => 'Sesi Diblokir',
                    ][$attempt->status] ?? ucfirst((string) $attempt->status);
                    $statusClass = [
                        'completed' => 'bg-emerald-50 text-emerald-700',
                        'in_progress' => 'bg-blue-50 text-blue-700',
                        'blocked' => 'bg-rose-50 text-rose-700',
                    ][$attempt->status] ?? 'bg-slate-100 text-slate-600';
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-slate-900 leading-snug">{{ $schedule?->title ?? 'Jadwal #' . $attempt->exam_schedule_id }}</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $schedule?->questionBank?->name ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $statusClass }}">
                            {{ $statusText }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70 text-[11px]">
                        <div class="text-slate-500 flex items-center gap-1.5 min-w-0">
                            <i class="ri ri-calendar-2-line text-slate-400 shrink-0"></i>
                            <span class="truncate">{{ $schedule?->start_time?->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>
                        @if($attempt->signature_url)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-lg font-semibold text-[11px] shrink-0">
                                <i class="ri ri-checkbox-circle-fill"></i>
                                <span>Ditandatangani</span>
                            </span>
                        @else
                            <span class="text-slate-400 text-[11px] shrink-0">Belum tanda tangan</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-slate-400 text-xs">
                    <i class="ri ri-inbox-line text-xl block mb-1"></i>
                    <span>Belum ada riwayat ujian.</span>
                </div>
            @endforelse
        </div>

        {{-- Tampilan Tabel Desktop (>= md) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                        <th class="py-3 px-4">Judul Jadwal</th>
                        <th class="py-3 px-4">Mata Pelajaran</th>
                        <th class="py-3 px-4">Waktu Mulai</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Tanda Tangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attempts as $attempt)
                        @php
                            $schedule = $attempt->examSchedule;
                            $statusText = [
                                'completed' => 'Hadir (Selesai)',
                                'in_progress' => 'Hadir (Mengerjakan)',
                                'blocked' => 'Sesi Diblokir',
                            ][$attempt->status] ?? ucfirst((string) $attempt->status);
                            $statusClass = [
                                'completed' => 'bg-emerald-50 text-emerald-700',
                                'in_progress' => 'bg-blue-50 text-blue-700',
                                'blocked' => 'bg-rose-50 text-rose-700',
                            ][$attempt->status] ?? 'bg-slate-100 text-slate-600';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $schedule?->title ?? 'Jadwal #' . $attempt->exam_schedule_id }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ $schedule?->questionBank?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">{{ $schedule?->start_time?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statusClass }}">
                                    {{ $statusText }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($attempt->signature_url)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-lg font-semibold text-xs">
                                        <i class="ri ri-checkbox-circle-fill"></i>
                                        <span>Ditandatangani</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs">Belum</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                <i class="ri ri-inbox-line text-xl block mb-1"></i>
                                <span>Belum ada riwayat ujian.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attempts->hasPages())
            <div class="pt-1">{{ $attempts->links() }}</div>
        @endif
    </div>
</div>
@endsection
