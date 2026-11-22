@extends('layouts.cbt_student')

@section('title')Daftar Ujian Siswa - {{ \App\Models\AppSetting::instance()->school_name ?? 'CBT' }}@endsection

@section('content')
<div class="space-y-6" x-data="jadwalSiswa()">

    <!-- ══ TOP ACTION BAR (CI4 Parity: Kembali + Perbarui + Ujian Praktik) ══ -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Beranda</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.praktik_siswa.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition">
                <i class="bi bi-braces-asterisk"></i>
                <span class="hidden sm:inline">Ujian Praktik</span>
            </a>
            <button type="button" @click="reloadPage()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Perbarui</span>
            </button>
        </div>
    </div>

    <!-- ══ ALOKASI RUANG & SESI BANNER (CI4 Parity) ══ -->
    @if(!$allocation)
        <div class="bg-amber-50 border border-amber-200/80 rounded-2xl p-4 flex items-center gap-3 text-amber-800 text-xs shadow-xs">
            <i class="bi bi-exclamation-triangle-fill text-amber-500 text-base shrink-0"></i>
            <span>Anda belum terdaftar dalam alokasi ruang dan sesi ujian. Hubungi panitia.</span>
        </div>
    @else
        <div class="bg-emerald-50 border border-emerald-200/80 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-emerald-800 text-xs shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div>
                    <span class="font-bold">Penugasan Ujian Terverifikasi</span>
                    <p class="text-[11px] text-emerald-600 mt-0.5">
                        Ruang: <strong>{{ $allocation->examRoom?->name ?? '-' }}</strong> • 
                        Sesi: <strong>{{ $allocation->examSession?->name ?? '-' }}</strong> • 
                        Kursi / Meja: <strong>{{ $allocation->seat_number ?? '-' }}</strong>
                    </p>
                </div>
            </div>
            <span class="px-3 py-1 bg-emerald-200/60 text-emerald-800 rounded-full font-bold text-[10px] uppercase tracking-wider">
                Siap Ujian
            </span>
        </div>
    @endif

    <!-- ══ DAFTAR UJIAN MILIK SISWA (berlingkup kelas + jendela belum lewat) ══ -->
    <div id="jadwal-section" class="space-y-4">
        <div class="flex items-center gap-2">
            <div class="w-1.5 h-6 bg-blue-600 rounded-full"></div>
            <div>
                <h3 class="text-base font-bold text-slate-800">Daftar Ujian Saya</h3>
                <p class="text-xs text-slate-400">Jadwal asesmen yang aktif dan dapat Anda kerjakan</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($jadwalSaya as $schedule)
                @php
                    $attempt = $schedule->current_attempt;
                    $isCompleted = $attempt && $attempt->status === 'completed';
                    $isInProgress = $attempt && $attempt->status === 'in_progress';
                @endphp
                <div class="group bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase {{ $schedule->examType ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-slate-100 text-slate-700' }}">
                                {{ $schedule->examType?->name ?? 'Ujian Standar' }}
                            </span>
                            @if($isCompleted)
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                                    <i class="bi bi-check-circle-fill"></i> Selesai
                                </span>
                            @elseif($isInProgress)
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 flex items-center gap-1 animate-pulse">
                                    <i class="bi bi-hourglass-split"></i> Mengerjakan
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    Tersedia
                                </span>
                            @endif
                        </div>

                        <div>
                            <h4 class="text-sm font-bold text-slate-900 group-hover:text-blue-600 transition">{{ $schedule->title }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5 font-medium">{{ $schedule->questionBank?->name }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                            <div class="flex items-center gap-1.5">
                                <i class="bi bi-clock text-slate-400"></i>
                                <span>{{ $schedule->duration_minutes }} Menit</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <i class="bi bi-journal-text text-slate-400"></i>
                                <span>{{ $schedule->questionBank?->jumlah_tampil ?? 0 }} Butir Soal</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 mt-4 border-t border-slate-100">
                        @if($isCompleted)
                            <a href="{{ route('cbt.view_hasil', ['attemptId' => $attempt->id]) }}" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-xl text-xs font-bold transition">
                                <i class="bi bi-bar-chart-fill"></i>
                                <span>Lihat Hasil Ujian</span>
                            </a>
                        @elseif($isInProgress)
                            <a href="{{ route('cbt.view_ujian', ['attemptId' => $attempt->id]) }}" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-amber-500 hover:bg-amber-600 text-amber-950 rounded-xl text-xs font-bold shadow-md shadow-amber-500/20 transition">
                                <i class="bi bi-play-circle-fill"></i>
                                <span>Lanjutkan Pengerjaan</span>
                            </a>
                        @else
                            <a href="{{ route('cbt.view_konfirmasi', ['scheduleId' => $schedule->id]) }}" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/20 transition">
                                <i class="bi bi-box-arrow-in-right"></i>
                                <span>Masuk Ujian</span>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-400 space-y-2">
                    <i class="bi bi-calendar-x text-3xl text-slate-300 block"></i>
                    <p class="text-xs font-semibold text-slate-600">Tidak ada jadwal ujian aktif untuk kelas Anda saat ini.</p>
                    <p class="text-[11px]">Silakan periksa kembali jadwal atau hubungi panitia ujian sekolah.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- ══ RIWAYAT UJIAN & SUSULAN (CI4 Parity) ══ -->
    <div id="riwayat-section" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold">
                <i class="bi bi-clock-history"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Riwayat Ujian & Hasil Nilai</h3>
                <p class="text-[11px] text-slate-400">Daftar seluruh ujian yang pernah Anda kerjakan</p>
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
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $hist->examSchedule?->title ?? '-' }}</td>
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
                                    <a href="{{ route('cbt.view_hasil', ['attemptId' => $hist->id]) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg font-semibold transition text-xs">
                                        <i class="bi bi-eye"></i>
                                        <span>Hasil</span>
                                    </a>
                                @elseif($hist->status === 'blocked')
                                    <span class="inline-flex items-center gap-1 px-3 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg font-semibold text-xs">
                                        <i class="bi bi-lock-fill"></i>
                                        <span>Terkunci</span>
                                    </span>
                                @else
                                    <a href="{{ route('cbt.view_ujian', ['attemptId' => $hist->id]) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-semibold transition text-xs">
                                        <i class="bi bi-arrow-right"></i>
                                        <span>Lanjut</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">
                                <i class="bi bi-inbox text-xl block mb-1"></i>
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
            reloadPage() {
                window.location.reload();
            }
        };
    }
</script>
@endpush
@endsection
