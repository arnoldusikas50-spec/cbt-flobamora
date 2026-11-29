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
        $total = $attempts->count();
        $hadir = $attempts->whereIn('status', ['in_progress', 'completed'])->count();
        $ditandatangani = $attempts->whereNotNull('signature_url')->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-lg">
                    <i class="ri ri-calendar-event-line"></i>
                </div>
                <div>
                    <span class="block text-lg font-black text-slate-800 font-mono">{{ $total }}</span>
                    <span class="text-xs font-semibold text-slate-500">Jadwal Diikuti</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                    <i class="ri ri-checkbox-circle-line"></i>
                </div>
                <div>
                    <span class="block text-lg font-black text-emerald-600 font-mono">{{ $hadir }}</span>
                    <span class="text-xs font-semibold text-slate-500">Hadir</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-lg">
                    <i class="ri ri-edit-line"></i>
                </div>
                <div>
                    <span class="block text-lg font-black text-blue-600 font-mono">{{ $ditandatangani }}</span>
                    <span class="text-xs font-semibold text-slate-500">Tanda Tangan</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Riwayat Kehadiran -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                <i class="ri ri-file-check-line"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Daftar Kehadiran Ujian</h3>
                <p class="text-[11px] text-slate-400">Rekapitulasi kehadiran dan tanda tangan digital Anda</p>
            </div>
        </div>

        <div class="overflow-x-auto">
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
    </div>
</div>
@endsection
