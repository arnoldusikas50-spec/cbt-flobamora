@extends('layouts.cbt_student')

@section('title')Konfirmasi Ujian - {{ $schedule->title }}@endsection

@push('styles')
<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(16px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .fade-in-up { animation: fadeInUp 0.4s ease both; }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-8px); }
        40% { transform: translateX(8px); }
        60% { transform: translateX(-6px); }
        80% { transform: translateX(6px); }
    }
    .shake-anim { animation: shake 0.5s ease-in-out; }

    .step-line-active { background: #2563eb; }
    .step-line-inactive { background: #e2e8f0; }

    .signature-canvas {
        touch-action: none;
        cursor: crosshair;
        width: 100%;
        height: 180px;
        border-radius: 0.75rem;
        background: #fff;
        display: block;
    }

    /* Blocked overlay */
    .blocked-overlay {
        position: fixed; inset: 0; z-index: 9999;
        background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 50%, #fecaca 100%);
        display: flex; align-items: center; justify-content: center;
    }
    @keyframes blockPop {
        from { opacity: 0; transform: scale(0.9) translateY(20px); }
        to   { opacity: 1; transform: scale(1) translateY(0); }
    }
    @keyframes blockPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.06); }
    }
</style>
@endpush

@section('content')
<div class="max-w-xl mx-auto" x-data="konfirmasiStepper()" x-init="init()">

    {{-- ══ BLOCKED OVERLAY ══ --}}
    <template x-if="isBlocked">
        <div class="blocked-overlay">
            <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full p-6 sm:p-8 text-center mx-4" style="animation: blockPop 0.4s cubic-bezier(0.18,0.89,0.32,1.28);">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-red-600 to-red-900 flex items-center justify-center mx-auto mb-5 shadow-lg" style="animation: blockPulse 2s infinite;">
                    <i class="ri ri-shield-keyhole-fill text-white text-4xl"></i>
                </div>
                <h2 class="text-2xl font-extrabold text-red-800 mb-3">Akses Diblokir</h2>
                <div class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-4">
                    <p class="text-red-700 font-semibold text-sm" x-text="blockedMessage"></p>
                </div>
                <p class="text-slate-500 text-xs mb-5"><i class="ri ri-information-line mr-1"></i>Silakan hubungi pengawas untuk membuka blokir, lalu tekan tombol di bawah ini.</p>
                <button @click="window.location.reload()" class="w-full py-3 px-6 rounded-2xl bg-gradient-to-r from-red-600 to-red-800 text-white font-bold shadow-lg hover:from-red-700 hover:to-red-900 transition">
                    <i class="ri ri-refresh-line mr-2"></i> Refresh Halaman
                </button>
            </div>
        </div>
    </template>

    {{-- ══ BACK LINK ══ --}}
    <div class="mb-4">
        <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold shadow-xs transition">
            <i class="ri ri-arrow-left-line text-blue-600"></i>
            <span>Kembali ke Daftar Ujian</span>
        </a>
    </div>

    {{-- ══ HEADER CARD (CI4 Parity) ══ --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden mb-4">
        {{-- Gradient Header --}}
        <div class="bg-gradient-to-r from-[#00238f] to-[#0047cc] p-5 text-white">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/15 rounded-2xl flex items-center justify-center shrink-0 backdrop-blur-sm border border-white/20">
                    <i class="ri ri-id-card-line text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold tracking-tight">Konfirmasi Tes</h2>
                    <p class="text-blue-100 text-xs mt-0.5">{{ $schedule->title }}</p>
                </div>
            </div>

            {{-- Step Indicator --}}
            <div class="flex items-center mt-5 gap-1.5">
                <template x-for="(label, idx) in steps" :key="idx">
                    <div class="flex items-center" :style="idx < steps.length - 1 ? 'flex:1' : ''">
                        <div class="flex flex-col items-center gap-1">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold transition-all"
                                 :class="step > idx + 1 ? 'bg-emerald-400 text-white shadow-sm' : (step === idx + 1 ? 'bg-white text-[#00238f] shadow-sm scale-110' : 'bg-white/20 text-white/60')">
                                <template x-if="step > idx + 1"><i class="ri ri-check-line text-xs"></i></template>
                                <template x-if="step <= idx + 1"><span x-text="idx + 1"></span></template>
                            </div>
                            <span class="text-[9px] font-bold uppercase tracking-wider hidden sm:block"
                                  :class="step === idx + 1 ? 'text-white' : 'text-white/50'"
                                  x-text="label"></span>
                        </div>
                        <template x-if="idx < steps.length - 1">
                            <div class="flex-1 h-0.5 mx-2 rounded-full transition-all"
                                 :class="step > idx + 1 ? 'bg-emerald-400' : 'bg-white/20'"></div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- ══ STEP 1: KONFIRMASI DATA PESERTA ══ --}}
        <div x-show="step === 1" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="p-4 sm:p-6 space-y-5">
            <div class="text-center">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pastikan data di bawah ini adalah data Anda</p>
            </div>

            {{-- Mata Pelajaran & Jadwal --}}
            <div class="bg-blue-50 border border-blue-200/80 rounded-2xl p-4 text-center">
                <div class="text-[10px] font-bold text-blue-600 uppercase tracking-widest">Mata Pelajaran</div>
                <h3 class="text-lg font-extrabold text-slate-900 mt-1">{{ $schedule->questionBank?->name ?? '-' }}</h3>
                <p class="text-xs text-blue-800 font-semibold mt-0.5">{{ $schedule->title }}</p>
            </div>

            {{-- Identitas Peserta --}}
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 space-y-2.5 text-xs">
                <div class="flex justify-between items-center py-1.5 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-user-fill text-blue-500"></i>Nama Peserta</span>
                    <span class="font-bold text-slate-800">{{ $student->name }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-article-line text-blue-500"></i>NIS / NISN</span>
                    <span class="font-mono font-semibold text-slate-700">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</span>
                </div>
                @if($student->participant_number)
                <div class="flex justify-between items-center py-1.5 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-hashtag text-blue-500"></i>No. Peserta</span>
                    <span class="font-mono font-bold text-blue-700">{{ $student->participant_number }}</span>
                </div>
                @endif
                @if(isset($allocation) && $allocation)
                <div class="flex justify-between items-center py-1.5 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-map-pin-line text-blue-500"></i>Ruang & Sesi</span>
                    <span class="font-semibold text-slate-800">{{ $allocation->examRoom?->name ?? '-' }} / {{ $allocation->examSession?->name ?? '-' }}</span>
                </div>
                @if($allocation->seat_number)
                <div class="flex justify-between items-center py-1.5 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-layout-column-line text-blue-500"></i>No. Meja</span>
                    <span class="font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded text-[11px]">Meja {{ $allocation->seat_number }}</span>
                </div>
                @endif
                @endif
                <div class="flex justify-between items-center py-1.5 border-b border-slate-200/60">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-time-line text-blue-500"></i>Alokasi Waktu</span>
                    <span class="font-bold text-slate-800">{{ $schedule->duration_minutes }} Menit</span>
                </div>
                <div class="flex justify-between items-center py-1.5">
                    <span class="text-slate-500 font-medium flex items-center gap-1.5"><i class="ri ri-file-text-line text-blue-500"></i>Jumlah Soal</span>
                    <span class="font-bold text-slate-800">{{ $totalSoal }} Butir Soal</span>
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
            <div class="flex gap-3 pt-2">
                <a href="{{ route('cbt.siswa.jadwal') }}" class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl text-sm font-bold transition">
                    <i class="ri ri-arrow-left-line"></i> Batal
                </a>
                <button type="button" @click="step = 2"
                        @if(isset($sessionStatus) && !$sessionStatus['is_window_valid']) disabled @endif
                        class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 bg-gradient-to-r from-blue-600 to-[#00238f] hover:from-blue-700 hover:to-blue-900 text-white rounded-2xl text-sm font-extrabold shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Lanjutkan <i class="ri ri-arrow-right-line"></i>
                </button>
            </div>
        </div>

        {{-- ══ STEP 2: VERIFIKASI IDENTITAS & TOKEN ══ --}}
        <div x-show="step === 2" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="p-4 sm:p-6 space-y-5">
            <div class="flex items-center gap-2 pb-1">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="ri ri-shield-check-line"></i>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Verifikasi Diri</h4>
                    <p class="text-[11px] text-slate-500">Konfirmasi identitas Anda sebelum memulai ujian</p>
                </div>
            </div>

            {{-- Nama Lengkap --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Ketik Nama Lengkap</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"><i class="ri ri-user-line"></i></span>
                    <input type="text" x-model="namaInput"
                           placeholder="Sesuai kartu peserta..."
                           class="w-full pl-9 pr-4 py-3 border-2 rounded-xl text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100 transition bg-slate-50"
                           :class="namaError ? 'border-red-400 bg-red-50' : 'border-slate-200'"
                           @blur="validateNama()">
                </div>
                <p x-show="namaError" x-cloak class="text-xs text-red-600 font-medium flex items-center gap-1">
                    <i class="ri ri-error-warning-fill"></i>
                    <span x-text="namaError"></span>
                </p>
            </div>

            {{-- Jenis Kelamin --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Jenis Kelamin</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"><i class="ri ri-user-line"></i></span>
                    <select x-model="jenisKelamin" class="w-full pl-9 pr-4 py-3 border-2 border-slate-200 rounded-xl text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100 transition bg-slate-50 appearance-none">
                        <option value="">Pilih...</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
            </div>

            {{-- Tanggal Lahir --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Tanggal Lahir</label>
                <div class="grid grid-cols-3 gap-2">
                    <select x-model="tgl" class="py-3 px-2 border-2 border-slate-200 rounded-xl text-sm text-center focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100 transition bg-slate-50">
                        <option value="">Tgl</option>
                        @for($i = 1; $i <= 31; $i++)
                        <option value="{{ str_pad($i, 2, '0', STR_PAD_LEFT) }}">{{ str_pad($i, 2, '0', STR_PAD_LEFT) }}</option>
                        @endfor
                    </select>
                    <select x-model="bulan" class="py-3 px-2 border-2 border-slate-200 rounded-xl text-sm text-center focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100 transition bg-slate-50">
                        <option value="">Bln</option>
                        @foreach(['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] as $k => $m)
                        <option value="{{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}">{{ $m }}</option>
                        @endforeach
                    </select>
                    <select x-model="tahun" class="py-3 px-2 border-2 border-slate-200 rounded-xl text-sm text-center focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100 transition bg-slate-50">
                        <option value="">Thn</option>
                        @for($i = 1990; $i <= date('Y'); $i++)
                        <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            {{-- Token Input (if required) --}}
            @if($schedule->require_token)
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 relative overflow-hidden" id="token-input-box">
                <div class="absolute opacity-5 right-0 bottom-0 text-blue-800 pointer-events-none" style="font-size: 8rem; transform: rotate(-15deg); line-height:1;">
                    <i class="ri ri-shield-keyhole-fill"></i>
                </div>
                <label class="block text-xs font-bold text-blue-700 uppercase tracking-wider text-center mb-3">
                    <i class="ri ri-key-fill mr-1"></i>Masukkan Token Ujian
                </label>
                <input type="text" x-model="token"
                       placeholder="KETIK TOKEN"
                       maxlength="10"
                       autocomplete="off"
                       spellcheck="false"
                       @input="token = token.toUpperCase().replace(/[^A-Z0-9]/g, ''); tokenError = ''"
                       class="w-full text-center tracking-widest font-mono text-xl font-extrabold uppercase rounded-xl border-2 border-blue-300 bg-white px-4 py-3 focus:border-blue-600 focus:outline-none focus:ring-4 focus:ring-blue-100 transition placeholder:text-blue-200 text-blue-700">
                <p x-show="tokenError" x-cloak class="text-xs text-red-600 font-medium text-center mt-2 flex items-center justify-center gap-1">
                    <i class="ri ri-close-circle-fill"></i><span x-text="tokenError"></span>
                </p>
                <p x-show="tokenOk" x-cloak class="text-xs text-emerald-600 font-bold text-center mt-2 flex items-center justify-center gap-1">
                    <i class="ri ri-checkbox-circle-fill"></i> Token benar!
                </p>
                <p class="text-[11px] text-blue-600 text-center mt-2">Mintalah token ujian kepada pengawas di ruangan Anda.</p>
            </div>
            @endif

            {{-- Error Banner --}}
            <div x-show="errorMessage" x-cloak class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                <i class="ri ri-error-warning-fill shrink-0 text-rose-500"></i>
                <span x-text="errorMessage"></span>
            </div>

            {{-- Buttons Step 2 --}}
            <div class="flex gap-3 pt-2">
                <button type="button" @click="step = 1" class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl text-sm font-bold transition">
                    <i class="ri ri-arrow-left-line"></i> Kembali
                </button>
                <button type="button" @click="goToStep3()" :disabled="loading"
                        class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 bg-gradient-to-r from-blue-600 to-[#00238f] hover:from-blue-700 hover:to-blue-900 text-white rounded-2xl text-sm font-extrabold shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <template x-if="loading">
                        <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                    </template>
                    <template x-if="!loading">
                        <span>Lanjutkan <i class="ri ri-checkbox-circle-line ml-1"></i></span>
                    </template>
                </button>
            </div>
        </div>

        {{-- ══ STEP 3: PAKTA INTEGRITAS & TANDA TANGAN DIGITAL ══ --}}
        <div x-show="step === 3" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="p-4 sm:p-6 space-y-5">
            <div class="flex items-center gap-2 pb-1">
                <div class="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                    <i class="ri ri-edit-line"></i>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Pakta Integritas & Tanda Tangan</h4>
                    <p class="text-[11px] text-slate-500">Tanda tangani pernyataan kejujuran Anda</p>
                </div>
            </div>

            {{-- Pakta Integritas --}}
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-amber-500 text-amber-950 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="ri ri-error-warning-line text-sm"></i>
                </div>
                <p class="text-sm text-amber-800 font-semibold leading-relaxed">
                    Saya mengerjakan ujian ini dengan <strong>jujur dan bertanggung jawab</strong>, tanpa bantuan orang lain atau buku catatan, sesuai ketentuan yang berlaku.
                </p>
            </div>

            {{-- Signature Pad --}}
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider text-center">Area Tanda Tangan</div>
                <div class="bg-white rounded-xl border border-slate-300 shadow-inner overflow-hidden">
                    <canvas id="sig-canvas" class="signature-canvas"></canvas>
                </div>
                <div class="flex justify-between gap-3">
                    <button type="button" @click="clearSignature()" class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition">
                        <i class="ri ri-eraser-fill"></i> Hapus
                    </button>
                    <button type="button" @click="saveSignature()" :disabled="signatureSaving"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 bg-gradient-to-r from-cyan-500 to-cyan-700 hover:from-cyan-600 hover:to-cyan-800 text-white rounded-xl text-xs font-bold shadow-xs transition disabled:opacity-50">
                        <template x-if="signatureSaving">
                            <div class="w-3 h-3 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                        </template>
                        <template x-if="!signatureSaving && !signatureSaved">
                            <span><i class="ri ri-checkbox-circle-fill"></i> Simpan</span>
                        </template>
                        <template x-if="signatureSaved">
                            <span class="text-white"><i class="ri ri-check-line"></i> Tersimpan</span>
                        </template>
                    </button>
                </div>
                <p x-show="signatureSaved" x-cloak class="text-xs text-emerald-600 font-bold text-center flex items-center justify-center gap-1">
                    <i class="ri ri-checkbox-circle-fill"></i> Tanda tangan berhasil disimpan!
                </p>
            </div>

            {{-- Error --}}
            <div x-show="errorMessage" x-cloak class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                <i class="ri ri-error-warning-fill shrink-0 text-rose-500"></i>
                <span x-text="errorMessage"></span>
            </div>

            {{-- Buttons Step 3 --}}
            <div class="flex gap-3 pt-2">
                <button type="button" @click="step = 2" class="flex items-center justify-center gap-2 py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl text-xs font-bold transition">
                    <i class="ri ri-arrow-left-line"></i>
                </button>
                <button type="button" @click="mulaiUjian()" :disabled="loading || !signatureSaved"
                        class="flex-1 inline-flex items-center justify-center gap-2 py-3.5 px-6 rounded-2xl font-extrabold text-sm shadow-lg transition text-white"
                        :class="signatureSaved ? 'bg-gradient-to-r from-emerald-500 to-emerald-700 hover:from-emerald-600 hover:to-emerald-800 shadow-emerald-500/30' : 'bg-slate-300 cursor-not-allowed'"
                        :disabled="loading || !signatureSaved">
                    <template x-if="loading">
                        <div class="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                    </template>
                    <template x-if="!loading">
                        <span><i class="ri ri-play-circle-fill mr-1"></i> Mulai Mengerjakan Tes</span>
                    </template>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/signature/signature_pad.min.js') }}"></script>
<script>
    function showBlockedOverlay(message) {
        try { clearInterval(window._statusCheckInterval); } catch(e) {}
        document.body.innerHTML = `
            <style>
                html,body{height:100%;margin:0;}
                body{background:linear-gradient(135deg,#fef2f2 0%,#fee2e2 50%,#fecaca 100%);display:flex;align-items:center;justify-content:center;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;overflow:hidden;}
                .bc{border:none;border-radius:1.5rem;box-shadow:0 20px 60px rgba(220,38,38,.18);background:#fff;max-width:480px;width:100%;animation:bp .4s cubic-bezier(.18,.89,.32,1.28);}
                @keyframes bp{from{opacity:0;transform:scale(.9) translateY(20px);}to{opacity:1;transform:scale(1) translateY(0);}}
                .iw{width:96px;height:96px;border-radius:50%;background:linear-gradient(135deg,#dc2626,#991b1b);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;box-shadow:0 12px 30px rgba(220,38,38,.35);animation:bpu 2s infinite;}
                @keyframes bpu{0%,100%{transform:scale(1);}50%{transform:scale(1.06);}}
            </style>
            <div class="bc p-5 text-center">
                <div class="iw"><i class="ri ri-shield-keyhole-fill" style="font-size:3rem;color:#fff;"></i></div>
                <h2 style="font-weight:800;color:#991b1b;letter-spacing:-.5px;" class="mb-3">Akses Diblokir</h2>
                <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:1rem;padding:1rem 1.25rem;" class="mb-4">
                    <p style="color:#dc2626;font-weight:600;font-size:1rem;margin:0;">${message}</p>
                </div>
                <p style="color:#94a3b8;font-size:.8rem;" class="mb-4"><i class="ri ri-information-line mr-1"></i>Silakan hubungi pengawas untuk membuka blokir.</p>
                <button onclick="location.reload()" style="background:linear-gradient(135deg,#dc2626,#991b1b);border:none;border-radius:50rem;padding:.85rem 2.5rem;font-weight:700;color:#fff;font-size:1rem;box-shadow:0 8px 20px rgba(220,38,38,.3);cursor:pointer;">
                    <i class="ri ri-refresh-line mr-2"></i> Refresh Halaman
                </button>
            </div>`;
    }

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
                this.$nextTick(() => {
                    this.initSignaturePad();
                });
            },

            initSignaturePad() {
                const canvas = document.getElementById('sig-canvas');
                if (!canvas) return;
                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext('2d').scale(ratio, ratio);
                this.signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgb(255,255,255)' });
                window.addEventListener('resize', () => {
                    if (!this.signaturePad) return;
                    const data = this.signaturePad.toData();
                    canvas.width = canvas.offsetWidth * ratio;
                    canvas.height = canvas.offsetHeight * ratio;
                    canvas.getContext('2d').scale(ratio, ratio);
                    this.signaturePad.clear();
                    this.signaturePad.fromData(data);
                });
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

                // Validate nama
                if (!this.validateNama()) return;

                // Validate jenis kelamin
                if (!this.jenisKelamin) {
                    this.errorMessage = 'Pilih jenis kelamin terlebih dahulu.';
                    return;
                }

                // Validate tanggal lahir
                if (!this.tgl || !this.bulan || !this.tahun) {
                    this.errorMessage = 'Lengkapi tanggal lahir Anda.';
                    return;
                }

                // Validate token if required
                if (this.requireToken) {
                    if (!this.token.trim()) {
                        this.tokenError = 'Token ujian wajib diisi.';
                        document.getElementById('token-input-box')?.classList.add('shake-anim');
                        setTimeout(() => document.getElementById('token-input-box')?.classList.remove('shake-anim'), 600);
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
                        const data = await res.json();
                        if (data.token_valid === false) {
                            this.tokenError = data.message || 'Token salah. Periksa kembali.';
                            document.getElementById('token-input-box')?.classList.add('shake-anim');
                            setTimeout(() => document.getElementById('token-input-box')?.classList.remove('shake-anim'), 600);
                            this.loading = false;
                            return;
                        }
                        this.tokenOk = true;
                    } catch(e) {
                        // Token validation not supported as separate step — proceed optimistically
                        this.tokenOk = true;
                    }
                    this.loading = false;
                }

                this.step = 3;
                this.$nextTick(() => {
                    this.signatureSaved = false;
                    setTimeout(() => this.initSignaturePad(), 100);
                });
            },

            clearSignature() {
                this.signaturePad?.clear();
                this.signatureSaved = false;
            },

            async saveSignature() {
                if (!this.signaturePad || this.signaturePad.isEmpty()) {
                    this.errorMessage = 'Silakan buat tanda tangan terlebih dahulu.';
                    return;
                }
                this.signatureSaving = true;
                this.errorMessage = '';
                // Simulate save (signature embedded in form start call)
                await new Promise(r => setTimeout(r, 600));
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

                    const data = await response.json();

                    if (data.blocked) {
                        showBlockedOverlay(data.message || 'Akses Anda telah diblokir oleh pengawas.');
                        return;
                    }

                    if (response.ok && data.success) {
                        window.location.href = `/cbt/ujian/${data.data.attempt_id}`;
                    } else {
                        this.errorMessage = data.message || 'Gagal memulai ujian. Periksa kembali token Anda.';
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
