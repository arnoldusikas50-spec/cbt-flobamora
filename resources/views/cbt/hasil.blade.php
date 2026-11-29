@extends('layouts.cbt_student')

@section('title')Hasil Ujian - {{ $attempt->examSchedule?->title }}@endsection

@push('styles')
<style>
    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(16px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .fade-up   { animation: fadeUp 0.5s ease both; }
    .fade-up-2 { animation: fadeUp 0.5s ease 0.1s both; }
    .fade-up-3 { animation: fadeUp 0.5s ease 0.2s both; }

    @keyframes scoreCount {
        from { transform: scale(0.7); opacity: 0; }
        to   { transform: scale(1); opacity: 1; }
    }
    .score-animate { animation: scoreCount 0.6s cubic-bezier(0.18,0.89,0.32,1.28) both; }

    .hover-scale { transition: transform 0.2s ease; }
    .hover-scale:hover { transform: translateY(-2px); }

    /* Tombol "Cetak Hasil" memakai window.print(): navigasi layout siswa
       dan kontrol aksi tidak perlu ikut tercetak di kertas. */
    @media print {
        header, footer, nav, .no-print { display: none !important; }
        body { background: #fff !important; }
        main { margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        .print-card { box-shadow: none !important; border-color: #cbd5e1 !important; }
        .fade-up, .fade-up-2, .fade-up-3, .score-animate { animation: none !important; }
    }
</style>
@endpush

@push('scripts')
<script>
    function remedialPanel(attemptId) {
        return {
            sessionToken: @json($attempt->session_token),
            loading: true,
            starting: false,
            eligible: false,
            message: '',
            error: '',
            info: {},

            async check() {
                try {
                    const res = await fetch("{{ route('cbt.remedial.check') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ attempt_id: attemptId, session_token: this.sessionToken })
                    });
                    const data = await res.json();
                    this.eligible = !!data.eligible;
                    this.message = data.message || '';
                    this.info = data;
                } catch (e) {
                    this.error = 'Gagal mengecek kelayakan remedial. Periksa koneksi Anda.';
                } finally {
                    this.loading = false;
                }
            },

            async mulai() {
                this.starting = true;
                this.error = '';
                try {
                    const res = await fetch("{{ route('cbt.remedial.start') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ attempt_id: attemptId, session_token: this.sessionToken })
                    });
                    const data = await res.json();
                    if (data.success && data.data && data.data.redirect) {
                        window.location.href = data.data.redirect;
                    } else {
                        this.error = data.message || 'Gagal memulai remedial.';
                        this.starting = false;
                    }
                } catch (e) {
                    this.error = 'Gagal menghubungi server. Periksa koneksi internet Anda.';
                    this.starting = false;
                }
            }
        }
    }
</script>
@endpush

@section('content')
@php
    $result = $attempt->result ?? null;
    $nilai       = $result ? (float) $result->final_score : 0;
    $kkm         = $attempt->examSchedule?->kkmEfektif() ?? (float) config('cbt.nilai.kkm', 75);
    $isLulus     = $result ? (bool) $result->is_passed : false;
    $totalSoal   = $result ? (int) $result->total_questions : 0;
    $jumlahBenar = $result ? (int) $result->total_correct : 0;
    $jumlahJawab = $result ? (int) $result->total_answered : 0;
    $jumlahSalah = max(0, $jumlahJawab - $jumlahBenar);
    $jumlahKosong= max(0, $totalSoal - $jumlahJawab);
    $showResult  = (bool) $attempt->examSchedule?->show_results;
@endphp

<div class="max-w-xl mx-auto space-y-5">

    {{-- ══ BACK BUTTON ══ --}}
    <div class="flex flex-wrap items-center justify-between gap-2 no-print">
        <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold shadow-xs transition hover-scale">
            <i class="ri ri-arrow-left-line text-blue-600"></i> Kembali ke Daftar Ujian
        </a>
        <a href="{{ route('cbt.siswa.nilai') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-teal-700 border border-teal-200 rounded-xl text-xs font-bold shadow-xs transition hover-scale">
            <i class="ri ri-trophy-fill text-teal-600"></i> Semua Nilai
        </a>
    </div>

    {{-- ══ MAIN RESULT CARD (CI4 Parity) ══ --}}
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden fade-up-2 print-card">

        {{-- Header --}}
        <div class="bg-gradient-to-r from-[#00238f] to-[#0047cc] p-5 sm:p-6 text-white text-center relative overflow-hidden">
            <div class="absolute inset-0 opacity-10" style="background: url('{{ asset('assets/img/header-bg.png') }}') center/cover no-repeat;"></div>
            <div class="relative z-10">
                @if($isLulus)
                    <div class="w-20 h-20 bg-emerald-400/30 rounded-3xl flex items-center justify-center mx-auto mb-3 border border-emerald-300/50 shadow-sm">
                        <i class="ri ri-medal-fill text-4xl text-emerald-300"></i>
                    </div>
                @else
                    <div class="w-20 h-20 bg-amber-400/30 rounded-3xl flex items-center justify-center mx-auto mb-3 border border-amber-300/50 shadow-sm">
                        <i class="ri ri-clipboard-fill text-4xl text-amber-300"></i>
                    </div>
                @endif
                <h2 class="text-xl font-extrabold tracking-tight">Ujian Telah Selesai!</h2>
                <p class="text-blue-100 text-xs mt-1.5">{{ $attempt->examSchedule?->questionBank?->name }}</p>
                <p class="text-blue-200 text-[11px]">{{ $attempt->examSchedule?->title }}</p>
            </div>
        </div>

        <div class="p-4 sm:p-6 space-y-6">

            {{-- ══ SKOR RAKSASA (CI4 Parity: display-1) ══ --}}
            @if($showResult && $result)
            <div class="text-center space-y-3 fade-up">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest">Nilai Akhir Anda</p>

                <div class="score-animate">
                    <span class="font-extrabold font-mono leading-none tracking-tight text-[3.5rem] sm:text-[5rem] {{ $isLulus ? 'text-emerald-600' : 'text-slate-800' }}">
                        {{ number_format($nilai, 1) }}
                    </span>
                </div>

                {{-- Status Badge KKM --}}
                @if($isLulus)
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-extrabold bg-emerald-100 text-emerald-700 border border-emerald-300 shadow-xs">
                        <i class="ri ri-checkbox-circle-fill"></i> TUNTAS / LULUS <span class="text-emerald-500 font-normal">(KKM: {{ $kkm }})</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-extrabold bg-rose-100 text-rose-700 border border-rose-300 shadow-xs">
                        <i class="ri ri-close-circle-fill"></i> PERLU REMEDIAL <span class="text-rose-500 font-normal">(KKM: {{ $kkm }})</span>
                    </span>
                @endif

                {{-- ══ 4-BOX STATISTIK (CI4 Parity) ══ --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 fade-up-2">
                    <div class="bg-slate-50 rounded-2xl p-3 text-center border border-slate-200">
                        <div class="text-2xl font-extrabold text-slate-800">{{ $totalSoal }}</div>
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-0.5">Soal</div>
                    </div>
                    <div class="bg-emerald-50 rounded-2xl p-3 text-center border border-emerald-200">
                        <div class="text-2xl font-extrabold text-emerald-700">{{ $jumlahBenar }}</div>
                        <div class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mt-0.5">Benar</div>
                    </div>
                    <div class="bg-rose-50 rounded-2xl p-3 text-center border border-rose-200">
                        <div class="text-2xl font-extrabold text-rose-700">{{ $jumlahSalah }}</div>
                        <div class="text-[10px] font-bold text-rose-600 uppercase tracking-wider mt-0.5">Salah</div>
                    </div>
                    <div class="bg-amber-50 rounded-2xl p-3 text-center border border-amber-200">
                        <div class="text-2xl font-extrabold text-amber-700">{{ max(0, $jumlahKosong) }}</div>
                        <div class="text-[10px] font-bold text-amber-600 uppercase tracking-wider mt-0.5">Kosong</div>
                    </div>
                </div>
            </div>
            @else
            <div class="text-center py-4 fade-up">
                <div class="w-16 h-16 bg-blue-50 rounded-3xl flex items-center justify-center mx-auto mb-3">
                    <i class="ri ri-medal-fill text-3xl text-blue-600"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800">Ujian Telah Diselesaikan!</h3>
                <p class="text-sm text-slate-500 mt-1.5">Seluruh jawaban Anda telah disimpan dengan aman.</p>
                <div class="mt-4 p-3.5 bg-blue-50 border border-blue-100 text-blue-800 text-xs rounded-xl flex items-center justify-center gap-2">
                    <i class="ri ri-information-fill"></i>
                    <span>Nilai ujian tidak ditampilkan langsung dan akan diumumkan secara resmi oleh guru / panitia ujian.</span>
                </div>
            </div>
            @endif

            {{-- ══ INFO UJIAN ══ --}}
            <div class="bg-slate-50 rounded-2xl border border-slate-100 divide-y divide-slate-100 text-xs fade-up-2">
                <div class="flex justify-between items-center px-4 py-3">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-user-fill text-blue-500"></i>Nama Peserta</span>
                    <span class="font-bold text-slate-800">{{ $attempt->student?->name }}</span>
                </div>
                @if($attempt->student?->participant_number)
                <div class="flex justify-between items-center px-4 py-3">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-hashtag text-blue-500"></i>No. Peserta</span>
                    <span class="font-mono font-bold text-blue-600">{{ $attempt->student?->participant_number }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center px-4 py-3">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-time-line text-blue-500"></i>Waktu Selesai</span>
                    <span class="text-slate-700 font-semibold">{{ $attempt->completed_at ? $attempt->completed_at->format('d/m/Y H:i').' WIB' : '-' }}</span>
                </div>
            </div>

            {{-- ══ PANEL REMEDIAL (G18 / FR-EX-05) ══ --}}
            @if($result && !$result->is_passed)
            <div x-data="remedialPanel({{ $attempt->id }})" x-init="check()" class="fade-up-3 no-print">
                <div class="bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center gap-2 text-amber-800">
                        <div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center">
                            <i class="ri ri-refresh-line text-amber-600 text-lg"></i>
                        </div>
                        <div>
                            <div class="font-extrabold text-sm">Program Remedial</div>
                            <div class="text-[11px] text-amber-600">Kesempatan memperbaiki nilai di bawah KKM</div>
                        </div>
                    </div>

                    <template x-if="loading">
                        <p class="text-xs text-amber-700 flex items-center gap-2">
                            <i class="ri ri-refresh-line animate-spin"></i>
                            <span>Mengecek kelayakan remedial...</span>
                        </p>
                    </template>

                    <template x-if="!loading && eligible">
                        <div class="space-y-3">
                            <p class="text-xs text-amber-800 leading-relaxed" x-text="message"></p>
                            <div class="grid grid-cols-2 gap-2 text-xs text-amber-900 bg-white/70 rounded-xl px-3 py-3 border border-amber-200">
                                <div class="flex justify-between">
                                    <span class="text-amber-600">Nilai:</span>
                                    <strong x-text="info.nilai"></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-amber-600">KKM:</span>
                                    <strong x-text="info.kkm"></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-amber-600">Salah/Kosong:</span>
                                    <strong x-text="(info.jumlah_salah || 0) + '/' + (info.total_soal || 0)"></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-amber-600">Sisa Kesempatan:</span>
                                    <strong x-text="info.sisa_remedial"></strong>
                                </div>
                            </div>
                            <button type="button" @click="mulai()" :disabled="starting"
                                    class="w-full bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold py-3 px-6 rounded-xl text-sm flex items-center justify-center gap-2 shadow-md transition disabled:opacity-50">
                                <template x-if="starting"><div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div></template>
                                <template x-if="!starting"><i class="ri ri-play-circle-fill"></i></template>
                                <span x-text="starting ? 'Memulai sesi...' : 'Mulai Remedial Sekarang'"></span>
                            </button>
                        </div>
                    </template>

                    <template x-if="!loading && !eligible && message">
                        <p class="text-xs text-amber-700"><i class="ri ri-information-line mr-1"></i><span x-text="message"></span></p>
                    </template>

                    <template x-if="!loading && error">
                        <p class="text-xs text-red-600"><i class="ri ri-error-warning-line mr-1"></i><span x-text="error"></span></p>
                    </template>
                </div>
            </div>
            @endif

            {{-- ══ ACTION BUTTONS ══ --}}
            <div class="flex flex-col sm:flex-row gap-3 pt-2 fade-up-3 no-print">
                <a href="{{ route('cbt.siswa.dashboard') }}" class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 bg-gradient-to-r from-[#00238f] to-blue-700 hover:from-blue-800 hover:to-blue-900 text-white font-extrabold rounded-2xl text-sm shadow-md transition hover-scale">
                    <i class="ri ri-home-gear-line"></i>
                    <span>Kembali</span>
                </a>
                @if($showResult && $result)
                <button type="button" x-data @click="window.print()" class="sm:flex-none inline-flex items-center justify-center gap-2 py-3 px-4 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold rounded-2xl text-sm shadow-xs transition hover-scale">
                    <i class="ri ri-printer-fill text-blue-600"></i>
                    <span>Cetak Hasil</span>
                </button>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
