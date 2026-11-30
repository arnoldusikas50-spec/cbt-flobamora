@extends('layouts.cbt_student')

@section('title')Konfirmasi Ujian - {{ $schedule->title }}@endsection

@push('styles')
<style>
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-8px); }
        40% { transform: translateX(8px); }
        60% { transform: translateX(-6px); }
        80% { transform: translateX(6px); }
    }
    .shake-anim { animation: shake 0.45s ease-in-out; }

    .signature-canvas {
        touch-action: none;
        cursor: crosshair;
        width: 100%;
        height: 160px;
        border-radius: 0.75rem;
        background: #fff;
        display: block;
    }
    @media (min-width: 640px) {
        .signature-canvas { height: 180px; }
    }

    .blocked-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 50%, #fecdd3 100%);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    @keyframes blockPop {
        from { opacity: 0; transform: scale(0.92) translateY(16px); }
        to   { opacity: 1; transform: scale(1) translateY(0); }
    }
    @keyframes blockPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.06); }
    }
</style>
@endpush

@section('content')
<div id="main-content" class="relative" role="main" aria-label="Konfirmasi ujian"
     x-data="konfirmasiStepper()" x-init="init()">

    {{-- ══ BLOCKED OVERLAY ══ --}}
    <template x-if="isBlocked">
        <div class="blocked-overlay" role="alertdialog" aria-modal="true" aria-labelledby="blocked-title">
            <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full p-6 sm:p-8 text-center mx-4 border border-rose-100" style="animation: blockPop 0.35s cubic-bezier(0.18,0.89,0.32,1.28);">
                <div class="w-20 h-20 rounded-full bg-gradient-to-br from-rose-600 to-rose-800 flex items-center justify-center mx-auto mb-5 shadow-lg shadow-rose-600/25" style="animation: blockPulse 2s infinite;">
                    <i class="ri ri-shield-keyhole-fill text-white text-3xl"></i>
                </div>
                <h2 id="blocked-title" class="text-xl font-extrabold text-rose-800 mb-3">Akses Diblokir</h2>
                <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 mb-4">
                    <p class="text-rose-700 font-semibold text-sm" x-text="blockedMessage"></p>
                </div>
                <p class="text-slate-500 text-xs mb-5">
                    <i class="ri ri-information-line mr-1"></i>Silakan hubungi pengawas untuk membuka blokir, lalu muat ulang halaman.
                </p>
                <button type="button" @click="window.location.reload()" class="w-full py-3 px-6 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold shadow-md shadow-rose-600/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 focus-visible:ring-offset-2">
                    <i class="ri ri-refresh-line mr-1.5"></i> Refresh Halaman
                </button>
            </div>
        </div>
    </template>

    <!-- Outer Confirmation Card (konsisten dengan /cbt/ujian/ dan /cbt/hasil/) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-md border border-slate-200/80 p-4 sm:p-6 lg:p-7 relative overflow-hidden">
        <!-- Watermark -->
        <img src="{{ asset('assets/img/logo-card.png') }}" alt="" aria-hidden="true"
             class="pointer-events-none select-none absolute top-0 right-0 w-48 sm:w-80 h-auto opacity-[0.05] z-0"
             onerror="this.style.display='none'">

        <div class="relative z-10">
            <!-- Top Header (konsisten dengan /cbt/ujian/ dan /cbt/hasil/) -->
            <div class="mb-4 sm:mb-5 pb-4 border-b border-slate-200/90 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center justify-center sm:justify-start gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 border border-primary-200 flex items-center justify-center shrink-0">
                            <i class="ri ri-id-card-line text-lg"></i>
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-800 leading-tight">Konfirmasi Tes</h2>
                    </div>

                    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-primary-50 text-primary-700 border border-primary-200/80 min-h-[36px]">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary-600"></span>
                            <span>Langkah <span class="tabular-nums" x-text="step">1</span> dari 3</span>
                        </span>
                        <a href="{{ route('cbt.siswa.jadwal') }}"
                           class="inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-1.5 rounded-full text-xs shadow-xs transition-all min-h-[36px]">
                            <i class="ri ri-arrow-left-line text-primary-600"></i>
                            <span>Daftar Ujian</span>
                        </a>
                    </div>
                </div>

                {{-- Step Indicator (bersih di atas background putih, selaras dengan palet ujian) --}}
                <div class="flex items-center max-w-xl mx-auto pt-1" role="navigation" aria-label="Tahapan konfirmasi ujian">
                    <template x-for="(label, idx) in steps" :key="idx">
                        <div class="flex items-center" :style="idx < steps.length - 1 ? 'flex:1' : ''">
                            <button type="button"
                                    @click="goToStep(idx + 1)"
                                    :disabled="idx + 1 >= step"
                                    class="flex flex-col items-center gap-1.5 group focus:outline-none disabled:cursor-default"
                                    :class="idx + 1 < step ? 'cursor-pointer' : ''">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-extrabold transition-all border-2"
                                     :class="step > idx + 1
                                         ? 'bg-emerald-500 border-emerald-500 text-white shadow-xs group-hover:scale-105'
                                         : (step === idx + 1
                                             ? 'bg-primary-500 border-primary-500 text-white ring-4 ring-primary-100 shadow-xs'
                                             : 'bg-white border-slate-300 text-slate-400')">
                                    <template x-if="step > idx + 1"><i class="ri ri-check-line text-xs"></i></template>
                                    <template x-if="step <= idx + 1"><span x-text="idx + 1"></span></template>
                                </div>
                                <span class="text-[10px] font-bold uppercase tracking-wider"
                                      :class="step === idx + 1 ? 'text-primary-700' : (step > idx + 1 ? 'text-emerald-600' : 'text-slate-400')"
                                      x-text="label"></span>
                            </button>
                            <template x-if="idx < steps.length - 1">
                                <div class="flex-1 h-0.5 mx-2 sm:mx-4 -mt-5 rounded-full transition-all"
                                     :class="step > idx + 1 ? 'bg-emerald-500' : 'bg-slate-200'"></div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Inner Stepper Card (berborder halus + garis oranye di atas + watermark logo-card) -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs relative overflow-hidden">
                <!-- Background watermark card -->
                <img src="{{ asset('assets/img/logo-card.png') }}" alt="" aria-hidden="true"
                     class="pointer-events-none select-none absolute inset-0 m-auto w-56 sm:w-72 h-auto opacity-[0.06] z-0"
                     onerror="this.style.display='none'">

                <!-- Orange accent bar top -->
                <div class="h-1 w-full bg-amber-400 relative z-10"></div>

                <div class="relative z-10">
                    {{-- ══ STEP 1: KONFIRMASI DATA PESERTA ══ --}}
                    <div x-show="step === 1"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="p-4 sm:p-6 lg:p-7 space-y-5">

                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 border border-primary-100 flex items-center justify-center shrink-0">
                                <i class="ri ri-user-search-line text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Data Peserta &amp; Jadwal</h3>
                                <p class="text-[11px] text-slate-500">Pastikan seluruh data di bawah ini sesuai dengan identitas Anda</p>
                            </div>
                        </div>

                        {{-- Grid 2 Kolom di Desktop agar seimbang dengan layout /cbt/ujian/ --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                            {{-- Kolom Kiri: Info Ujian & Alokasi Waktu --}}
                            <div class="space-y-4">
                                <div class="bg-primary-50/70 border border-primary-200/80 rounded-2xl p-4 sm:p-5 text-center">
                                    <div class="text-[10px] font-bold text-primary-600 uppercase tracking-widest">Mata Pelajaran / Paket</div>
                                    <h4 class="text-base sm:text-lg font-extrabold text-slate-900 mt-1">{{ $schedule->questionBank?->name ?? '-' }}</h4>
                                    <p class="text-xs text-primary-800 font-semibold mt-0.5">{{ $schedule->title }}</p>
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-3.5 flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-primary-100/70 text-primary-600 flex items-center justify-center shrink-0">
                                            <i class="ri ri-time-line text-lg"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-[11px] text-slate-500 font-medium">Alokasi Waktu</p>
                                            <p class="font-extrabold text-slate-800 tabular-nums">{{ $schedule->duration_minutes }} Menit</p>
                                        </div>
                                    </div>
                                    <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-3.5 flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-primary-100/70 text-primary-600 flex items-center justify-center shrink-0">
                                            <i class="ri ri-file-text-line text-lg"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-[11px] text-slate-500 font-medium">Jumlah Soal</p>
                                            <p class="font-extrabold text-slate-800 tabular-nums">{{ $totalSoal }} Butir Soal</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Kolom Kanan: Identitas Peserta --}}
                            <div class="bg-slate-50/90 rounded-2xl px-4 py-1 border border-slate-200/80 divide-y divide-slate-200/70 text-xs flex flex-col justify-center">
                                <div class="flex justify-between items-center gap-3 py-3">
                                    <span class="text-slate-500 font-medium flex items-center gap-2 shrink-0"><i class="ri ri-user-fill text-primary-500"></i>Nama Peserta</span>
                                    <span class="font-bold text-slate-800 text-right min-w-0 break-words">{{ $student->name }}</span>
                                </div>
                                <div class="flex justify-between items-center gap-3 py-3">
                                    <span class="text-slate-500 font-medium flex items-center gap-2 shrink-0"><i class="ri ri-article-line text-primary-500"></i>NIS / NISN</span>
                                    <span class="font-mono font-semibold text-slate-700 text-right min-w-0 break-words">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</span>
                                </div>
                                @if($student->participant_number)
                                <div class="flex justify-between items-center gap-3 py-3">
                                    <span class="text-slate-500 font-medium flex items-center gap-2 shrink-0"><i class="ri ri-hashtag text-primary-500"></i>No. Peserta</span>
                                    <span class="font-mono font-bold text-primary-600 text-right min-w-0 break-words">{{ $student->participant_number }}</span>
                                </div>
                                @endif
                                @if(isset($allocation) && $allocation)
                                <div class="flex justify-between items-center gap-3 py-3">
                                    <span class="text-slate-500 font-medium flex items-center gap-2 shrink-0"><i class="ri ri-map-pin-line text-primary-500"></i>Ruang &amp; Sesi</span>
                                    <span class="font-semibold text-slate-800 text-right min-w-0 break-words">{{ $allocation->examRoom?->name ?? '-' }} / {{ $allocation->examSession?->name ?? '-' }}</span>
                                </div>
                                @if($allocation->seat_number)
                                <div class="flex justify-between items-center gap-3 py-3">
                                    <span class="text-slate-500 font-medium flex items-center gap-2 shrink-0"><i class="ri ri-layout-column-line text-primary-500"></i>No. Meja</span>
                                    <span class="font-bold text-primary-700 bg-primary-100 px-2.5 py-0.5 rounded-full text-[11px]">Meja {{ $allocation->seat_number }}</span>
                                </div>
                                @endif
                                @endif
                            </div>
                        </div>

                        @if(isset($sessionStatus) && !$sessionStatus['is_window_valid'])
                        <div class="p-3.5 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl flex items-start gap-2.5">
                            <i class="ri ri-history-line text-amber-600 text-base shrink-0 mt-0.5"></i>
                            <div>
                                <strong class="font-semibold block text-amber-900">Di Luar Waktu Sesi Ujian</strong>
                                <span>{{ $sessionStatus['message'] }}</span>
                            </div>
                        </div>
                        @endif

                        {{-- Buttons Step 1 --}}
                        <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
                            <a href="{{ route('cbt.siswa.jadwal') }}"
                               class="inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-xs transition-all min-h-[42px]">
                                <i class="ri ri-arrow-left-line"></i>
                                <span>Batal</span>
                            </a>
                            <button type="button" @click="goToStep(2)"
                                    @if(isset($sessionStatus) && !$sessionStatus['is_window_valid']) disabled @endif
                                    class="inline-flex items-center justify-center gap-1.5 bg-primary-500 hover:bg-primary-600 text-white font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px] disabled:opacity-50 disabled:cursor-not-allowed">
                                <span>Lanjutkan</span>
                                <i class="ri ri-arrow-right-s-line text-base"></i>
                            </button>
                        </div>
                    </div>

                    {{-- ══ STEP 2: VERIFIKASI IDENTITAS & TOKEN ══ --}}
                    <div x-show="step === 2" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="p-4 sm:p-6 lg:p-7 space-y-5">

                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 border border-primary-100 flex items-center justify-center shrink-0">
                                <i class="ri ri-shield-check-line text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Verifikasi Diri</h3>
                                <p class="text-[11px] text-slate-500">Konfirmasi identitas Anda sebelum memulai ujian</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 {{ $schedule->require_token ? 'md:grid-cols-2' : '' }} gap-5 items-start">
                            {{-- Kolom Kiri: Data Verifikasi Diri --}}
                            <div class="space-y-4">
                                {{-- Nama Lengkap --}}
                                <div class="space-y-1.5">
                                    <label for="verif-nama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Ketik Nama Lengkap</label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-user-line"></i></span>
                                        <input id="verif-nama" type="text" x-model="namaInput"
                                               placeholder="Sesuai kartu peserta..."
                                               @input="namaError = ''; errorMessage = ''"
                                               @blur="validateNama()"
                                               @keydown.enter.prevent="goToStep3()"
                                               class="w-full pl-9 pr-4 py-2.5 border rounded-xl text-base sm:text-sm focus:border-primary-500 focus:outline-none focus:ring-4 focus:ring-primary-100 transition bg-slate-50 text-slate-800"
                                               :class="namaError ? 'border-rose-400 bg-rose-50' : 'border-slate-300'">
                                    </div>
                                    <p x-show="namaError" x-cloak class="text-xs text-rose-600 font-medium flex items-center gap-1">
                                        <i class="ri ri-error-warning-fill"></i>
                                        <span x-text="namaError"></span>
                                    </p>
                                </div>

                                {{-- Jenis Kelamin --}}
                                <div class="space-y-1.5">
                                    <label for="verif-jk" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Jenis Kelamin</label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-user-line"></i></span>
                                        <select id="verif-jk" x-model="jenisKelamin"
                                                @change="errorMessage = ''"
                                                class="w-full pl-9 pr-9 py-2.5 border border-slate-300 rounded-xl text-base sm:text-sm focus:border-primary-500 focus:outline-none focus:ring-4 focus:ring-primary-100 transition bg-slate-50 text-slate-800 appearance-none">
                                            <option value="">Pilih jenis kelamin...</option>
                                            <option value="L">Laki-laki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-arrow-down-s-line text-base"></i></span>
                                    </div>
                                </div>

                                {{-- Tanggal Lahir --}}
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Tanggal Lahir</label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <div class="relative">
                                            <select aria-label="Tanggal lahir" x-model="tgl" @change="errorMessage = ''"
                                                    class="w-full py-2.5 pl-3 pr-7 border border-slate-300 rounded-xl text-base sm:text-sm text-center focus:border-primary-500 focus:outline-none focus:ring-4 focus:ring-primary-100 transition bg-slate-50 text-slate-800 appearance-none">
                                                <option value="">Tgl</option>
                                                @for($i = 1; $i <= 31; $i++)
                                                <option value="{{ str_pad($i, 2, '0', STR_PAD_LEFT) }}">{{ str_pad($i, 2, '0', STR_PAD_LEFT) }}</option>
                                                @endfor
                                            </select>
                                            <span class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-arrow-down-s-line text-sm"></i></span>
                                        </div>
                                        <div class="relative">
                                            <select aria-label="Bulan lahir" x-model="bulan" @change="errorMessage = ''"
                                                    class="w-full py-2.5 pl-3 pr-7 border border-slate-300 rounded-xl text-base sm:text-sm text-center focus:border-primary-500 focus:outline-none focus:ring-4 focus:ring-primary-100 transition bg-slate-50 text-slate-800 appearance-none">
                                                <option value="">Bln</option>
                                                @foreach(['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] as $k => $m)
                                                <option value="{{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}">{{ $m }}</option>
                                                @endforeach
                                            </select>
                                            <span class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-arrow-down-s-line text-sm"></i></span>
                                        </div>
                                        <div class="relative">
                                            <select aria-label="Tahun lahir" x-model="tahun" @change="errorMessage = ''"
                                                    class="w-full py-2.5 pl-3 pr-7 border border-slate-300 rounded-xl text-base sm:text-sm text-center focus:border-primary-500 focus:outline-none focus:ring-4 focus:ring-primary-100 transition bg-slate-50 text-slate-800 appearance-none">
                                                <option value="">Thn</option>
                                                @for($i = 1990; $i <= date('Y'); $i++)
                                                <option value="{{ $i }}">{{ $i }}</option>
                                                @endfor
                                            </select>
                                            <span class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-arrow-down-s-line text-sm"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Kolom Kanan: Token Input (if required) --}}
                            @if($schedule->require_token)
                            <div class="bg-primary-50/70 border border-primary-200 rounded-2xl p-5 relative overflow-hidden" id="token-input-box">
                                <div class="absolute opacity-5 right-0 bottom-0 text-primary-800 pointer-events-none" style="font-size: 8rem; transform: rotate(-15deg); line-height:1;">
                                    <i class="ri ri-shield-keyhole-fill"></i>
                                </div>
                                <label for="verif-token" class="block text-xs font-bold text-primary-700 uppercase tracking-wider text-center mb-3">
                                    <i class="ri ri-key-fill mr-1"></i>Masukkan Token Ujian
                                </label>
                                <input id="verif-token" type="text" x-model="token"
                                       placeholder="KETIK TOKEN"
                                       maxlength="10"
                                       autocomplete="off"
                                       spellcheck="false"
                                       @input="token = token.toUpperCase().replace(/[^A-Z0-9]/g, ''); tokenError = ''; errorMessage = ''"
                                       @keydown.enter.prevent="goToStep3()"
                                       class="w-full text-center tracking-widest font-mono text-xl font-extrabold uppercase rounded-xl border-2 border-primary-300 bg-white px-4 py-3 focus:border-primary-600 focus:outline-none focus:ring-4 focus:ring-primary-100 transition placeholder:text-primary-200 text-primary-700">
                                <p x-show="tokenError" x-cloak class="text-xs text-rose-600 font-medium text-center mt-2 flex items-center justify-center gap-1">
                                    <i class="ri ri-close-circle-fill"></i><span x-text="tokenError"></span>
                                </p>
                                <p x-show="tokenOk" x-cloak class="text-xs text-emerald-600 font-bold text-center mt-2 flex items-center justify-center gap-1">
                                    <i class="ri ri-checkbox-circle-fill"></i> Token benar!
                                </p>
                                <p class="text-[11px] text-primary-600 text-center mt-2">Mintalah token ujian kepada pengawas di ruangan Anda.</p>
                            </div>
                            @endif
                        </div>

                        {{-- Error Banner --}}
                        <div x-show="errorMessage" x-cloak class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                            <i class="ri ri-error-warning-fill shrink-0 text-rose-500 text-base"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        {{-- Buttons Step 2 --}}
                        <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
                            <button type="button" @click="goToStep(1)"
                                    class="inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-xs transition-all min-h-[42px]">
                                <i class="ri ri-arrow-left-s-line text-base"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="goToStep3()" :disabled="loading"
                                    class="inline-flex items-center justify-center gap-1.5 bg-primary-500 hover:bg-primary-600 text-white font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px] disabled:opacity-50 disabled:cursor-not-allowed">
                                <template x-if="loading">
                                    <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                                </template>
                                <template x-if="!loading">
                                    <span class="inline-flex items-center gap-1">Lanjutkan <i class="ri ri-arrow-right-s-line text-base"></i></span>
                                </template>
                            </button>
                        </div>
                    </div>

                    {{-- ══ STEP 3: PAKTA INTEGRITAS & TANDA TANGAN DIGITAL ══ --}}
                    <div x-show="step === 3" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="p-4 sm:p-6 lg:p-7 space-y-5">

                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 border border-primary-100 flex items-center justify-center shrink-0">
                                <i class="ri ri-edit-line text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Pakta Integritas &amp; Tanda Tangan</h3>
                                <p class="text-[11px] text-slate-500">Tanda tangani pernyataan kejujuran Anda sebelum memulai</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
                            {{-- Kolom Kiri: Pakta Integritas --}}
                            <div class="bg-amber-50/90 border border-amber-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-amber-400 text-amber-950 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="ri ri-shield-flash-line text-base"></i>
                                </div>
                                <div class="space-y-1.5">
                                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-amber-900">Pakta Integritas Peserta</h4>
                                    <p class="text-xs sm:text-sm text-amber-900 font-medium leading-relaxed">
                                        Saya mengerjakan ujian ini dengan <strong class="font-bold">jujur dan bertanggung jawab</strong>, tanpa bantuan orang lain atau buku catatan, sesuai ketentuan yang berlaku.
                                    </p>
                                </div>
                            </div>

                            {{-- Kolom Kanan: Signature Pad --}}
                            <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Area Tanda Tangan</span>
                                    <span x-show="signatureSaved" x-cloak class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">
                                        <i class="ri ri-checkbox-circle-fill"></i> Tersimpan
                                    </span>
                                </div>
                                <div class="relative bg-white rounded-xl border-2 overflow-hidden transition"
                                     :class="signatureSaved ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-300'">
                                    <canvas id="sig-canvas" class="signature-canvas"></canvas>
                                    <div x-show="!hasDrawn && !signatureSaved" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-slate-300 select-none">
                                        <i class="ri ri-quill-pen-line text-2xl mb-1"></i>
                                        <span class="text-xs font-medium">Coretkan tanda tangan Anda di sini</span>
                                    </div>
                                </div>
                                <div class="flex gap-2.5">
                                    <button type="button" @click="clearSignature()"
                                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-4 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-full text-xs font-bold transition min-h-[38px]">
                                        <i class="ri ri-eraser-fill"></i> Hapus
                                    </button>
                                    <button type="button" @click="saveSignature()" :disabled="signatureSaving"
                                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-4 text-white rounded-full text-xs font-bold shadow-xs transition disabled:opacity-50 min-h-[38px]"
                                            :class="signatureSaved ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-primary-600 hover:bg-primary-700'">
                                        <template x-if="signatureSaving">
                                            <div class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                                        </template>
                                        <template x-if="!signatureSaving && !signatureSaved">
                                            <span><i class="ri ri-checkbox-circle-fill mr-1"></i> Simpan Tanda Tangan</span>
                                        </template>
                                        <template x-if="!signatureSaving && signatureSaved">
                                            <span><i class="ri ri-check-line mr-1"></i> Tersimpan</span>
                                        </template>
                                    </button>
                                </div>
                                <p x-show="signatureSaved" x-cloak class="text-xs text-emerald-600 font-bold text-center flex items-center justify-center gap-1">
                                    <i class="ri ri-checkbox-circle-fill"></i> Tanda tangan berhasil disimpan! Tekan tombol di bawah untuk mulai.
                                </p>
                            </div>
                        </div>

                        {{-- Error --}}
                        <div x-show="errorMessage" x-cloak class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                            <i class="ri ri-error-warning-fill shrink-0 text-rose-500 text-base"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        {{-- Buttons Step 3 --}}
                        <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
                            <button type="button" @click="goToStep(2)"
                                    class="inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-xs transition-all min-h-[42px]">
                                <i class="ri ri-arrow-left-s-line text-base"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="mulaiUjian()" :disabled="loading || !signatureSaved"
                                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full font-bold text-xs sm:text-sm shadow-sm transition-all min-h-[42px] text-white"
                                    :class="signatureSaved ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-300 text-slate-500 shadow-none cursor-not-allowed'">
                                <template x-if="loading">
                                    <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                                </template>
                                <template x-if="!loading">
                                    <span class="inline-flex items-center gap-1.5"><i class="ri ri-play-circle-fill"></i> Mulai Mengerjakan Tes</span>
                                </template>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script defer src="{{ asset('assets/plugins/signature/signature_pad.min.js') }}"></script>
<script>
    function konfirmasiStepper() {
        return {
            step: 1,
            steps: ['Konfirmasi', 'Verifikasi', 'Tanda Tangan'],
            isBlocked: false,
            blockedMessage: '',

            // Step 2 fields
            namaInput: '',
            namaError: '',
            jenisKelamin: '',
            tgl: '',
            bulan: '',
            tahun: '',
            token: '',
            tokenError: '',
            tokenOk: false,

            // Step 3
            signaturePad: null,
            hasDrawn: false,
            signatureSaved: false,
            signatureSaving: false,

            // Global
            loading: false,
            errorMessage: '',

            scheduleId: {{ $schedule->id }},
            studentId: {{ $student->id }},
            studentName: @js($student->name),
            requireToken: {{ $schedule->require_token ? 'true' : 'false' }},

            init() {
                window.addEventListener('pageshow', (event) => {
                    if (event.persisted) {
                        window.location.reload();
                    }
                });
                window.addEventListener('resize', () => {
                    if (this.step === 3 && this.signaturePad) {
                        this.resizeSignaturePad();
                    }
                });
            },

            goToStep(targetStep) {
                this.errorMessage = '';
                this.step = targetStep;
                if (targetStep === 3) {
                    this.$nextTick(() => {
                        setTimeout(() => this.ensureSignaturePad(), 60);
                    });
                }
            },

            ensureSignaturePad() {
                const canvas = document.getElementById('sig-canvas');
                if (!canvas) return;

                if (this.signaturePad) {
                    this.resizeSignaturePad();
                    return;
                }

                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext('2d').scale(ratio, ratio);

                this.signaturePad = new SignaturePad(canvas, {
                    backgroundColor: 'rgb(255,255,255)'
                });
                this.signaturePad.addEventListener('beginStroke', () => {
                    this.hasDrawn = true;
                    this.signatureSaved = false;
                    this.errorMessage = '';
                });
            },

            resizeSignaturePad() {
                const canvas = document.getElementById('sig-canvas');
                if (!canvas || !this.signaturePad || canvas.offsetWidth === 0) return;

                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                const data = this.signaturePad.toData();
                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext('2d').scale(ratio, ratio);
                this.signaturePad.clear();
                this.signaturePad.fromData(data);
            },

            validateNama() {
                if (!this.namaInput.trim()) {
                    this.namaError = 'Nama tidak boleh kosong.';
                    return false;
                }
                if (this.namaInput.trim().toLowerCase() !== this.studentName.trim().toLowerCase()) {
                    this.namaError = 'Nama tidak sesuai. Ketik: ' + this.studentName;
                    return false;
                }
                this.namaError = '';
                return true;
            },

            async goToStep3() {
                this.errorMessage = '';
                this.tokenError = '';
                this.tokenOk = false;

                if (!this.validateNama()) return;

                if (!this.jenisKelamin) {
                    this.errorMessage = 'Pilih jenis kelamin terlebih dahulu.';
                    return;
                }

                if (!this.tgl || !this.bulan || !this.tahun) {
                    this.errorMessage = 'Lengkapi tanggal lahir Anda.';
                    return;
                }

                if (this.requireToken) {
                    if (!this.token.trim()) {
                        this.tokenError = 'Token ujian wajib diisi.';
                        document.getElementById('token-input-box')?.classList.add('shake-anim');
                        setTimeout(() => document.getElementById('token-input-box')?.classList.remove('shake-anim'), 500);
                        return;
                    }

                    this.loading = true;
                    try {
                        const res = await fetch("{{ route('cbt.start') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                schedule_id: this.scheduleId,
                                student_id: this.studentId,
                                token: this.token,
                                validate_only: true,
                                device_fingerprint: navigator.userAgent + '-' + screen.width + 'x' + screen.height
                            })
                        });
                        const data = await res.json().catch(() => null);
                        if (!res.ok || (data && data.token_valid === false)) {
                            this.tokenError = (data && data.message) ? data.message : 'Token salah atau gagal divalidasi. Periksa kembali.';
                            document.getElementById('token-input-box')?.classList.add('shake-anim');
                            setTimeout(() => document.getElementById('token-input-box')?.classList.remove('shake-anim'), 500);
                            this.loading = false;
                            return;
                        }
                        this.tokenOk = true;
                    } catch (e) {
                        this.errorMessage = 'Gagal menghubungi server untuk validasi token. Periksa koneksi Anda.';
                        this.loading = false;
                        return;
                    }
                    this.loading = false;
                }

                this.goToStep(3);
            },

            clearSignature() {
                this.signaturePad?.clear();
                this.hasDrawn = false;
                this.signatureSaved = false;
                this.errorMessage = '';
            },

            async saveSignature() {
                if (!this.signaturePad || this.signaturePad.isEmpty()) {
                    this.errorMessage = 'Silakan buat tanda tangan terlebih dahulu.';
                    return;
                }
                this.signatureSaving = true;
                this.errorMessage = '';
                await new Promise(r => setTimeout(r, 350));
                this.signatureSaved = true;
                this.signatureSaving = false;
            },

            async mulaiUjian() {
                if (!this.signatureSaved) {
                    this.errorMessage = 'Simpan tanda tangan Anda terlebih dahulu.';
                    return;
                }
                this.loading = true;
                this.errorMessage = '';
                try {
                    const sigData = this.signaturePad ? this.signaturePad.toDataURL('image/png') : '';
                    const response = await fetch("{{ route('cbt.start') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            schedule_id: this.scheduleId,
                            student_id: this.studentId,
                            token: this.token,
                            nama_peserta: this.namaInput,
                            jenis_kelamin: this.jenisKelamin,
                            tgl_lahir: this.tahun + '-' + this.bulan + '-' + this.tgl,
                            signature_data: sigData,
                            device_fingerprint: navigator.userAgent + '-' + screen.width + 'x' + screen.height
                        })
                    });

                    const data = await response.json().catch(() => null);

                    if (data && data.blocked) {
                        this.isBlocked = true;
                        this.blockedMessage = data.message || 'Akses Anda telah diblokir oleh pengawas.';
                        return;
                    }

                    if (response.ok && data && data.success) {
                        window.location.replace(data.data?.redirect || "{{ route('cbt.view_ujian_aktif') }}");
                    } else {
                        this.errorMessage = (data && data.message) ? data.message : 'Gagal memulai ujian. Periksa kembali token Anda.';
                    }
                } catch (err) {
                    this.errorMessage = 'Terjadi kesalahan koneksi jaringan. Coba lagi.';
                } finally {
                    this.loading = false;
                }
            }
        }
    }
</script>
@endpush
