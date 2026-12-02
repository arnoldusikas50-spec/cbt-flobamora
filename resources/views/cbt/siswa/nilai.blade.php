@extends('layouts.cbt_student')

@section('title')Daftar Nilai Siswa - {{ \App\Models\AppSetting::instance()->school_name ?? 'CBT' }}@endsection

@section('content')
<div class="space-y-4 sm:space-y-6" x-data="nilaiSiswa()">

    <!-- ══ TOP ACTION BAR (Konsisten dengan /cbt/siswa/jadwal & /cbt/siswa/akun) ══ -->
    <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-3 bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-1.5 sm:gap-2 px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-xs font-bold transition min-h-[36px]">
            <i class="ri ri-arrow-left-line text-primary-600"></i>
            <span>Kembali</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-primary-600 hover:bg-primary-700 text-white rounded-full text-xs font-bold shadow-xs transition min-h-[36px]">
                <i class="ri ri-edit-box-line"></i>
                <span class="sm:hidden">Ujian</span>
                <span class="hidden sm:inline">Daftar Ujian</span>
            </a>
            <button type="button" @click="reloadPage()" class="inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-full text-xs font-bold shadow-xs transition min-h-[36px] cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
                <i class="ri ri-refresh-line text-primary-600"></i>
                <span class="hidden sm:inline">Perbarui</span>
            </button>
        </div>
    </div>

    <!-- ══ STUDENT BIODATA SUMMARY CARD ══ -->
    <div class="bg-gradient-to-br from-primary-600 to-[#00238f] rounded-2xl sm:rounded-3xl p-4 sm:p-6 text-white shadow-md relative overflow-hidden">
        <div aria-hidden="true"
             class="pointer-events-none select-none absolute inset-0 bg-white opacity-[0.07]"
             style="-webkit-mask-image: url('{{ asset('assets/img/logo-card.png') }}'); mask-image: url('{{ asset('assets/img/logo-card.png') }}'); -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; -webkit-mask-position: top right; mask-position: top right; -webkit-mask-size: 220px; mask-size: 220px;">
        </div>
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1 min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-[11px] font-bold bg-white/15 text-blue-50 backdrop-blur-xs">
                    <i class="ri ri-award-fill"></i> Laporan Capaian Belajar Siswa
                </span>
                <h2 class="text-lg sm:text-2xl font-black tracking-tight uppercase truncate">{{ $student->name }}</h2>
                <p class="text-[11px] sm:text-xs text-blue-100/90 font-medium flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span>NIS: <span class="font-mono">{{ $student->nis }}</span></span>
                    <span class="hidden sm:inline">&bull; NISN: <span class="font-mono">{{ $student->nisn ?? '-' }}</span></span>
                    <span>&bull; Kelas: <strong>{{ $student->classroom?->name ?? 'Semua Kelas' }}</strong></span>
                </p>
            </div>

            @php
                $totalExams = $stat['total'];
                $avgScore = (float) $stat['avg'];
                $passedCount = $stat['passed'];
                $remedialCount = $stat['remedial'];
            @endphp

            <div class="hidden sm:flex items-center gap-3">
                <div class="bg-white/10 backdrop-blur-xs border border-white/20 rounded-2xl p-3 text-center min-w-[84px]">
                    <span class="block text-xl font-black font-mono tabular-nums">{{ $totalExams }}</span>
                    <span class="text-[10px] uppercase font-bold text-blue-100">Total Ujian</span>
                </div>
                <div class="bg-white/10 backdrop-blur-xs border border-white/20 rounded-2xl p-3 text-center min-w-[84px]">
                    <span class="block text-xl font-black font-mono text-emerald-300 tabular-nums">{{ number_format($avgScore, 1) }}</span>
                    <span class="text-[10px] uppercase font-bold text-blue-100">Rata-rata</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ 4 STAT SUMMARY CARDS ══ -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-file-check-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-slate-800 font-mono tabular-nums leading-tight">{{ $totalExams }}</span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 truncate block">Ujian Diikuti</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-speed-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-slate-800 font-mono tabular-nums leading-tight">{{ number_format($avgScore, 1) }}</span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 truncate block">Rata-rata Nilai</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-checkbox-circle-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-emerald-600 font-mono tabular-nums leading-tight">{{ $passedCount }}</span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 truncate block">Tuntas / Lulus</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="ri ri-refresh-line"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-base sm:text-lg font-black text-rose-600 font-mono tabular-nums leading-tight">{{ $remedialCount }}</span>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 truncate block">Perlu Remedial</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ DAFTAR HASIL NILAI TABEL & RINCIAN ══ -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-base font-bold">
                    <i class="ri ri-trophy-fill"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">Daftar Nilai Asesmen & Ujian</h3>
                    <p class="text-xs text-slate-400 hidden sm:block">Rekapitulasi nilai dan status kelulusan kriteria ketuntasan minimal</p>
                </div>
            </div>
        </div>

        {{-- Tampilan Kartu Mobile (< md) --}}
        <div class="space-y-3 md:hidden">
            @forelse($attempts as $attempt)
                @php
                    $res = $attempt->result;
                    $score = $res ? (float) $res->final_score : 0.0;
                    $passed = $res ? (bool) $res->is_passed : false;
                    $kkm = $attempt->examSchedule?->kkmEfektif() ?? (float) config('cbt.nilai.kkm', 75);
                    $statusLabel = ! $res
                        ? (['in_progress' => 'Mengerjakan', 'blocked' => 'Diblokir'][$attempt->status] ?? 'Belum Dinilai')
                        : ($passed ? 'Tuntas' : 'Remedial');
                    $statusClass = ! $res
                        ? (['in_progress' => 'bg-amber-50 text-amber-700', 'blocked' => 'bg-rose-50 text-rose-700'][$attempt->status] ?? 'bg-slate-100 text-slate-600')
                        : ($passed ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700');
                @endphp
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-slate-900 leading-snug">{{ $attempt->examSchedule?->title ?? '-' }}</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $attempt->examSchedule?->questionBank?->name ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70 text-[11px]">
                        <div class="text-slate-500 flex items-center gap-1.5 min-w-0">
                            <i class="ri ri-time-line text-slate-400 shrink-0"></i>
                            <span class="truncate">{{ $attempt->completed_at?->format('d/m/Y H:i') ?? '-' }}</span>
                            <span class="text-slate-400">· KKM {{ $kkm }}</span>
                        </div>
                        <div class="font-mono font-bold shrink-0">
                            @if($res)
                                <span class="text-xs {{ $passed ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ number_format($score, 1) }}
                                </span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </div>
                    </div>

                    <div class="pt-1">
                        @if($res)
                            <a href="{{ route('cbt.view_hasil', ['attemptId' => $attempt->id]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-primary-50 hover:bg-primary-100 text-primary-700 border border-primary-200/70 rounded-full font-bold transition text-xs min-h-[38px]">
                                <i class="ri ri-eye-line"></i>
                                <span>Lihat Hasil</span>
                            </a>
                        @elseif($attempt->status === 'in_progress')
                            <a href="{{ route('cbt.view_ujian', ['attemptId' => $attempt->id]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/70 rounded-full font-bold transition text-xs min-h-[38px]">
                                <i class="ri ri-arrow-right-line"></i>
                                <span>Lanjutkan Ujian</span>
                            </a>
                        @elseif($attempt->status === 'blocked')
                            <span class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-rose-50 text-rose-700 border border-rose-200 rounded-full font-bold text-xs min-h-[38px]">
                                <i class="ri ri-lock-fill"></i>
                                <span>Terkunci</span>
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-slate-400 text-xs">
                    <i class="ri ri-inbox-line text-xl block mb-1"></i>
                    <span>Belum ada nilai ujian yang tersedia.</span>
                </div>
            @endforelse
        </div>

        {{-- Tampilan Tabel Desktop (>= md) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                        <th class="py-3 px-4">Mata Pelajaran / Jadwal</th>
                        <th class="py-3 px-4">Jenis Ujian</th>
                        <th class="py-3 px-4">Waktu Selesai</th>
                        <th class="py-3 px-4 text-center">KKM</th>
                        <th class="py-3 px-4 text-center">Skor Akhir</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attempts as $attempt)
                        @php
                            $res = $attempt->result;
                            $score = $res ? (float) $res->final_score : 0.0;
                            $passed = $res ? (bool) $res->is_passed : false;
                            $kkm = $attempt->examSchedule?->kkmEfektif() ?? (float) config('cbt.nilai.kkm', 75);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-900 block">{{ $attempt->examSchedule?->title ?? '-' }}</span>
                                <span class="text-[11px] text-slate-500 font-medium">{{ $attempt->examSchedule?->questionBank?->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $attempt->examSchedule?->examType ? 'bg-primary-50 text-primary-700 border border-primary-100' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $attempt->examSchedule?->examType?->name ?? 'Standar' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                {{ $attempt->completed_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-semibold text-slate-500">
                                {{ $kkm }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold font-mono">
                                @if($res)
                                    <span class="text-sm {{ $passed ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ number_format($score, 1) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if(! $res)
                                    @if($attempt->status === 'in_progress')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-50 text-amber-700 border border-amber-200">
                                            Mengerjakan
                                        </span>
                                    @elseif($attempt->status === 'blocked')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                                            Diblokir
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-600 border border-slate-200">
                                            Belum Dinilai
                                        </span>
                                    @endif
                                @elseif($passed)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Tuntas
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                                        Remedial
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if($res)
                                    <a href="{{ route('cbt.view_hasil', ['attemptId' => $attempt->id]) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 bg-primary-50 hover:bg-primary-100 text-primary-700 rounded-full font-bold transition text-xs">
                                        <i class="ri ri-eye-line"></i>
                                        <span>Lihat Hasil</span>
                                    </a>
                                @elseif($attempt->status === 'in_progress')
                                    <a href="{{ route('cbt.view_ujian', ['attemptId' => $attempt->id]) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-full font-bold transition text-xs">
                                        <i class="ri ri-arrow-right-line"></i>
                                        <span>Lanjut</span>
                                    </a>
                                @elseif($attempt->status === 'blocked')
                                    <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg font-semibold text-xs">
                                        <i class="ri ri-lock-fill"></i>
                                        <span>Terkunci</span>
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 space-y-2">
                                <i class="ri ri-file-close-line text-3xl text-slate-300 block"></i>
                                <p class="text-xs font-semibold text-slate-600">Belum ada nilai ujian yang tersedia.</p>
                                <p class="text-[11px]">Nilai akan otomatis muncul di sini setelah Anda menyelesaikan asesmen.</p>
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

@push('scripts')
<script>
    function nilaiSiswa() {
        return {
            reloadPage() {
                window.location.reload();
            }
        };
    }
</script>
@endpush
@endsection
