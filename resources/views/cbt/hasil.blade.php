@extends('layouts.cbt_student')

@section('title')Hasil Ujian - {{ $attempt->examSchedule?->title }}@endsection

@push('styles')
<style>
    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(12px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .fade-up   { animation: fadeUp 0.45s ease both; }
    .fade-up-2 { animation: fadeUp 0.45s ease 0.08s both; }
    .fade-up-3 { animation: fadeUp 0.45s ease 0.16s both; }

    @keyframes scoreCount {
        from { transform: scale(0.82); opacity: 0; }
        to   { transform: scale(1); opacity: 1; }
    }
    .score-animate { animation: scoreCount 0.5s cubic-bezier(0.18,0.89,0.32,1.28) both; }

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
                            'X-Exam-Token': this.sessionToken ?? '',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ attempt_id: attemptId, session_token: this.sessionToken })
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data) {
                        this.error = (data && data.message) ? data.message : 'Gagal mengecek kelayakan remedial.';
                        return;
                    }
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
                            'X-Exam-Token': this.sessionToken ?? '',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ attempt_id: attemptId, session_token: this.sessionToken })
                    });
                    const data = await res.json().catch(() => null);
                    if (res.ok && data && data.success && data.data && data.data.redirect) {
                        window.location.href = data.data.redirect;
                    } else {
                        this.error = (data && data.message) ? data.message : 'Gagal memulai remedial.';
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
    $result      = $attempt->result ?? null;
    $nilai       = $result ? (float) $result->final_score : 0;
    $kkm         = $attempt->examSchedule?->kkmEfektif() ?? (float) config('cbt.nilai.kkm', 75);
    $isLulus     = $result ? (bool) $result->is_passed : false;
    $totalSoal   = $result ? (int) $result->total_questions : 0;
    $jumlahBenar = $result ? (int) $result->total_correct : 0;
    $jumlahJawab = $result ? (int) $result->total_answered : 0;
    $jumlahSalah = max(0, $jumlahJawab - $jumlahBenar);
    $jumlahKosong= max(0, $totalSoal - $jumlahJawab);
    $showResult  = (bool) $attempt->examSchedule?->show_results;
    $examBank    = $attempt->examSchedule?->questionBank;
    $subjectName = $examBank?->subject?->name ?? $examBank?->name ?? $attempt->examSchedule?->title ?? 'Ujian';
@endphp

<div id="main-content" class="relative" role="main" aria-label="Hasil ujian">
    <!-- Outer Result Card (konsisten dengan card utama /cbt/ujian/) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-md border border-slate-200/80 p-4 sm:p-6 lg:p-7 relative overflow-hidden fade-up print-card">
        <!-- Watermark -->
        <img src="{{ asset('assets/img/logo-card.png') }}" alt="" aria-hidden="true"
             class="pointer-events-none select-none absolute top-0 right-0 w-48 sm:w-80 h-auto opacity-[0.05] z-0"
             onerror="this.style.display='none'">

        <div class="relative z-10">
            <!-- Top Header (konsisten dengan /cbt/ujian/) -->
            <div class="mb-4 sm:mb-5 pb-3.5 border-b border-slate-200/90">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center justify-center sm:justify-start gap-2.5">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ ($showResult && $result) ? ($isLulus ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-amber-50 text-amber-600 border border-amber-200') : 'bg-primary-50 text-primary-600 border border-primary-200' }}">
                            <i class="ri {{ ($showResult && $result) ? ($isLulus ? 'ri-medal-fill' : 'ri-clipboard-fill') : 'ri-checkbox-circle-fill' }} text-lg"></i>
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-800 leading-tight">Ujian Telah Selesai!</h2>
                    </div>

                    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2 no-print">
                        <a href="{{ route('cbt.siswa.jadwal') }}"
                           class="inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-1.5 rounded-full text-xs shadow-xs transition-all min-h-[36px]">
                            <i class="ri ri-arrow-left-line text-primary-600"></i>
                            <span>Daftar Ujian</span>
                        </a>
                        <a href="{{ route('cbt.siswa.nilai') }}"
                           class="inline-flex items-center justify-center gap-1.5 bg-primary-700 hover:bg-primary-800 text-white font-bold px-4 py-1.5 rounded-full text-xs shadow-xs transition-all min-h-[36px]">
                            <i class="ri ri-trophy-fill"></i>
                            <span>Semua Nilai</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Inner Result Card (berborder halus + garis oranye di atas + watermark logo-card) -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs relative overflow-hidden fade-up-2 print-card">
                <!-- Background watermark card -->
                <img src="{{ asset('assets/img/logo-card.png') }}" alt="" aria-hidden="true"
                     class="pointer-events-none select-none absolute inset-0 m-auto w-56 sm:w-72 h-auto opacity-[0.06] z-0"
                     onerror="this.style.display='none'">

                <!-- Orange accent bar top -->
                <div class="h-1 w-full bg-amber-400 relative z-10"></div>

                <div class="relative z-10 p-5 sm:p-7 space-y-6">
                    @if(filled($attempt->proctor_note) && str_contains($attempt->proctor_note, 'Diselesaikan paksa'))
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 flex items-start gap-2.5">
                            <i class="ri ri-information-fill text-base text-amber-600 shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-bold">Catatan Pengawas</p>
                                <p class="mt-0.5">{{ $attempt->proctor_note }}</p>
                            </div>
                        </div>
                    @endif

                    {{-- ══ SKOR RAKSASA ══ --}}
                    @if($showResult && $result)
                    <div class="text-center space-y-3">
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest">Nilai Akhir Anda</p>

                        <div class="score-animate">
                            <span class="font-extrabold font-mono tabular-nums leading-none tracking-tight text-[3.5rem] sm:text-[4.75rem] {{ $isLulus ? 'text-emerald-600' : 'text-slate-800' }}">
                                {{ number_format($nilai, 1) }}
                            </span>
                        </div>

                        {{-- Status Badge KKM --}}
                        <div>
                            @if($isLulus)
                                <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs sm:text-sm font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-xs">
                                    <i class="ri ri-checkbox-circle-fill"></i>
                                    <span>TUNTAS / LULUS</span>
                                    <span class="text-emerald-600/80 font-semibold">(KKM: {{ $kkm }})</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs sm:text-sm font-extrabold bg-rose-50 text-rose-700 border border-rose-200 shadow-xs">
                                    <i class="ri ri-close-circle-fill"></i>
                                    <span>PERLU REMEDIAL</span>
                                    <span class="text-rose-600/80 font-semibold">(KKM: {{ $kkm }})</span>
                                </span>
                            @endif
                        </div>

                        {{-- ══ 4-BOX STATISTIK ══ --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2">
                            <div class="bg-slate-50/90 rounded-2xl p-3 text-center border border-slate-200/80">
                                <div class="text-2xl font-extrabold text-slate-800 tabular-nums">{{ $totalSoal }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mt-0.5">Soal</div>
                            </div>
                            <div class="bg-emerald-50/80 rounded-2xl p-3 text-center border border-emerald-200/80">
                                <div class="text-2xl font-extrabold text-emerald-700 tabular-nums">{{ $jumlahBenar }}</div>
                                <div class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mt-0.5">Benar</div>
                            </div>
                            <div class="bg-rose-50/80 rounded-2xl p-3 text-center border border-rose-200/80">
                                <div class="text-2xl font-extrabold text-rose-700 tabular-nums">{{ $jumlahSalah }}</div>
                                <div class="text-[10px] font-bold text-rose-600 uppercase tracking-wider mt-0.5">Salah</div>
                            </div>
                            <div class="bg-amber-50/80 rounded-2xl p-3 text-center border border-amber-200/80">
                                <div class="text-2xl font-extrabold text-amber-700 tabular-nums">{{ max(0, $jumlahKosong) }}</div>
                                <div class="text-[10px] font-bold text-amber-600 uppercase tracking-wider mt-0.5">Kosong</div>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="text-center py-4 space-y-3">
                        <div class="w-16 h-16 bg-primary-50 border border-primary-100 rounded-2xl flex items-center justify-center mx-auto">
                            <i class="ri ri-medal-fill text-3xl text-primary-600"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-800">Ujian Telah Diselesaikan!</h3>
                        <p class="text-sm text-slate-500">Seluruh jawaban Anda telah disimpan dengan aman.</p>
                        <div class="p-3.5 bg-primary-50/80 border border-primary-100 text-primary-800 text-xs rounded-xl flex items-center justify-center gap-2">
                            <i class="ri ri-information-fill shrink-0"></i>
                            <span>Nilai ujian tidak ditampilkan langsung dan akan diumumkan secara resmi oleh guru / panitia ujian.</span>
                        </div>
                    </div>
                    @endif

                    @if($attempt->examSchedule?->sections && $attempt->examSchedule->sections->isNotEmpty())
                    <div class="p-3.5 bg-emerald-50/90 border border-emerald-200 text-emerald-900 text-xs rounded-xl flex items-start gap-2.5">
                        <i class="ri ri-survey-line shrink-0 text-base text-emerald-600 mt-0.5"></i>
                        <div>
                            <p class="font-bold">Terima kasih telah mengisi survei!</p>
                            <p class="mt-0.5 text-emerald-800/90">Jawaban Survei Karakter / Sulingjar Anda bersifat reflektif dan <strong>tidak memengaruhi nilai ujian utama</strong>.</p>
                        </div>
                    </div>
                    @endif

                    {{-- ══ INFO PESERTA & UJIAN ══ --}}
                    <div class="bg-slate-50/90 rounded-2xl border border-slate-200/80 divide-y divide-slate-200/70 text-xs">
                        {{-- Jenis Ujian (prioritas utama) --}}
                        @if($attempt->examSchedule?->examType?->name)
                        <div class="flex justify-between items-center gap-3 px-4 py-3">
                            <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                <i class="ri ri-medal-line text-primary-500"></i>Jenis Ujian
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-primary-50 text-primary-700 border border-primary-100">
                                {{ $attempt->examSchedule->examType->name }}
                            </span>
                        </div>
                        @endif
                        <div class="flex justify-between items-center gap-3 px-4 py-3">
                            <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                <i class="ri ri-book-open-fill text-primary-500"></i>Mata Pelajaran
                            </span>
                            <span class="font-bold text-slate-800 text-right">{{ $subjectName }}</span>
                        </div>
                        @if($examBank?->code)
                        <div class="flex justify-between items-center gap-3 px-4 py-3">
                            <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                <i class="ri ri-barcode-box-line text-primary-500"></i>Kode Paket / Mapel
                            </span>
                            <span class="font-mono font-bold text-slate-800 text-right">{{ $examBank->code }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between items-center gap-3 px-4 py-3">
                            <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                <i class="ri ri-user-fill text-primary-500"></i>Nama Peserta
                            </span>
                            <span class="font-bold text-slate-800 text-right">{{ $attempt->student?->name }}</span>
                        </div>
                        @if($attempt->student?->participant_number)
                        <div class="flex justify-between items-center gap-3 px-4 py-3">
                            <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                <i class="ri ri-hashtag text-primary-500"></i>No. Peserta
                            </span>
                            <span class="font-mono font-bold text-primary-600 text-right">{{ $attempt->student?->participant_number }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between items-center gap-3 px-4 py-3">
                            <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                <i class="ri ri-time-line text-primary-500"></i>Waktu Selesai
                            </span>
                            <span class="text-slate-700 font-semibold text-right">{{ format_tanggal_waktu_id($attempt->completed_at, 'd/m/Y H:i') }}</span>
                        </div>
                    </div>

                    {{-- ══ PANEL REMEDIAL (G18 / FR-EX-05) ══ --}}
                    @if($result && !$result->is_passed)
                    <div x-data="remedialPanel({{ $attempt->id }})" x-init="check()" class="fade-up-3 no-print">
                        <div class="bg-amber-50/80 border border-amber-200 rounded-2xl p-4 sm:p-5 space-y-4">
                            <div class="flex items-center gap-2.5 text-amber-900">
                                <div class="w-9 h-9 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center shrink-0">
                                    <i class="ri ri-refresh-line text-amber-600 text-lg"></i>
                                </div>
                                <div>
                                    <div class="font-extrabold text-sm">Program Remedial</div>
                                    <div class="text-[11px] text-amber-700">Kesempatan memperbaiki nilai di bawah KKM</div>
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
                                    <div class="grid grid-cols-2 gap-2 text-xs text-amber-900 bg-white/80 rounded-xl px-3.5 py-3 border border-amber-200/80">
                                        <div class="flex justify-between gap-2">
                                            <span class="text-amber-700">Nilai:</span>
                                            <strong class="tabular-nums" x-text="info.nilai"></strong>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span class="text-amber-700">KKM:</span>
                                            <strong class="tabular-nums" x-text="info.kkm"></strong>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span class="text-amber-700">Salah/Kosong:</span>
                                            <strong class="tabular-nums" x-text="(info.jumlah_salah || 0) + '/' + (info.total_soal || 0)"></strong>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span class="text-amber-700">Sisa Kesempatan:</span>
                                            <strong class="tabular-nums" x-text="info.sisa_remedial"></strong>
                                        </div>
                                    </div>
                                    <button type="button" @click="mulai()" :disabled="starting"
                                            class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 px-6 rounded-full text-xs sm:text-sm flex items-center justify-center gap-2 shadow-sm transition-all min-h-[42px] disabled:opacity-50">
                                        <template x-if="starting"><div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div></template>
                                        <template x-if="!starting"><i class="ri ri-play-circle-fill"></i></template>
                                        <span x-text="starting ? 'Memulai sesi...' : 'Mulai Remedial Sekarang'"></span>
                                    </button>
                                </div>
                            </template>

                            <template x-if="!loading && !eligible && message">
                                <p class="text-xs text-amber-800"><i class="ri ri-information-line mr-1"></i><span x-text="message"></span></p>
                            </template>

                            <template x-if="!loading && error">
                                <p class="text-xs text-rose-600"><i class="ri ri-error-warning-line mr-1"></i><span x-text="error"></span></p>
                            </template>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Bottom Action Bar (konsisten dengan navigasi bawah /cbt/ujian/) -->
            <div class="mt-5 pt-5 border-t border-slate-200/90 flex flex-wrap items-center justify-between gap-3 fade-up-3 no-print">
                <a href="{{ route('cbt.siswa.dashboard') }}"
                   class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px]">
                    <i class="ri ri-home-gear-line text-base"></i>
                    <span>Kembali</span>
                </a>

                @if($showResult && $result)
                <button type="button" x-data @click="window.print()"
                        class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-xs transition-all min-h-[42px]">
                    <i class="ri ri-printer-fill text-primary-600 text-base"></i>
                    <span>Cetak Hasil</span>
                </button>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
