@extends('layouts.cbt_student')

@section('title')Ujian Berlangsung - {{ $attempt->examSchedule?->title }}@endsection

@section('header-right')
<!-- Timer & Palette Toggle in Header -->
<div class="flex items-center gap-2 sm:gap-4">
    <button type="button" onclick="document.body.classList.toggle('high-contrast'); this.setAttribute('aria-pressed', document.body.classList.contains('high-contrast'));" aria-pressed="false" aria-label="Aktifkan kontras tinggi" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2.5 py-1.5 rounded-xl text-xs shadow-sm transition-all">
        <i class="ri ri-checkbox-blank-circle-line"></i>
    </button>
    <!-- Remedial Mode Badge (G18 / FR-EX-05) -->
    @if($isRemedial ?? false)
    <div class="flex items-center gap-1.5 bg-amber-100 text-amber-800 border border-amber-300 px-3 py-1.5 rounded-xl text-xs font-bold shadow-sm">
        <i class="ri ri-refresh-line"></i>
        <span class="hidden sm:inline">Mode Remedial</span>
    </div>
    @endif

    <!-- Server Countdown Timer -->
    <div class="flex items-center gap-2 bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-xl font-mono text-sm sm:text-base font-bold shadow-inner"
         :class="{'text-red-600 bg-red-50 border-red-200 animate-pulse': remainingSeconds < 300, 'text-slate-800': remainingSeconds >= 300}">
        <i class="ri ri-history-line"></i>
        <span x-text="formatTime(remainingSeconds)">00:00:00</span>
    </div>

    <!-- Toggle Daftar Soal Button -->
    <button type="button" 
            @click="paletteOpen = !paletteOpen"
            class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-3 py-1.5 rounded-xl text-xs sm:text-sm flex items-center gap-1.5 shadow-sm transition-all">
        <i class="ri ri-grid-fill"></i>
        <span class="hidden sm:inline">Daftar Soal</span>
    </button>
</div>
@endsection

{{-- Komponen Alpine dipasang di <body> agar timer dan tombol Daftar Soal di header
     ikut terbaca; lihat section 'body-alpine-attrs' pada layouts.cbt_student. --}}
@section('body-alpine-attrs')
    x-data="ujianSiswa()" x-init="initExam()"
@endsection

@section('content')
<div id="main-content" class="relative" role="main" aria-label="Konten ujian"
     @keydown.window="handleExamKeydown($event)">
    <!-- Screen reader live region -->
    <div aria-live="polite" aria-atomic="true" class="sr-only" x-text="srAnnouncement"></div>
    
    <!-- Top Progress Indicator -->
    <div class="mb-4 flex items-center justify-between text-xs text-slate-500 font-medium">
        <div>
            Mata Pelajaran: <span class="font-bold text-slate-800">{{ $attempt->examSchedule?->questionBank?->name }}</span>
        </div>
        <div class="flex items-center gap-1.5">
            <span class="inline-block w-2.5 h-2.5 rounded-full" :class="isOnline ? 'bg-emerald-500' : 'bg-amber-500 animate-ping'"></span>
            <span x-text="!isOnline ? ('Menyimpan Lokal (Offline' + (antreanJumlah ? ' · ' + antreanJumlah + ' tertunda' : '') + ')') : (antreanJumlah ? 'Menyinkronkan ' + antreanJumlah + ' jawaban...' : 'Tersambung (Online)')"></span>
        </div>
    </div>

    <!-- Banner Mode Remedial (G18) -->
    <template x-if="isRemedial">
        <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-3 text-xs flex flex-wrap items-center justify-between gap-2">
            <span><i class="ri ri-information-fill mr-1"></i>Mode Remedial: kerjakan kembali soal yang salah atau kosong. Soal yang sudah benar terkunci.</span>
            <span class="font-bold" x-text="remedialSummary"></span>
        </div>
    </template>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-6 items-start">
        
        <!-- Left: Question Content & Options (3 Cols) -->
        <div class="lg:col-span-3 bg-white rounded-3xl shadow-sm border border-slate-200/90 p-5 sm:p-8 space-y-6 relative overflow-hidden">
            <!-- CI4 Watermark Logo -->
            <img src="{{ asset('assets/img/logo-card.png') }}" alt="" class="absolute top-0 right-0 w-80 h-auto opacity-5 pointer-events-none z-0" onerror="this.style.display='none'">
            
            <div class="relative z-10 space-y-6">
                <!-- Question Number Header -->
                <div class="flex flex-wrap items-center justify-between pb-4 border-b border-slate-100 gap-3">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-slate-500">Soal Nomor</span>
                        <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-700 font-extrabold flex items-center justify-center text-base border border-blue-200"
                              x-text="currentIndex + 1">1</span>
                        <span class="text-xs text-slate-400 font-normal">dari <span x-text="questions.length"></span> butir</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <!-- Font Size Resizer (Consistent with CI4 A- / A / A+) -->
                        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl p-1 text-xs">
                            <span class="text-[10px] text-slate-400 font-bold uppercase px-1">Ukuran:</span>
                            <button type="button" @click="fontSize = 'small'" :aria-pressed="fontSize === 'small'" aria-label="Perkecil ukuran huruf soal" :class="fontSize === 'small' ? 'bg-white font-bold shadow-xs text-blue-600' : 'text-slate-500'" class="px-2 py-0.5 rounded text-xs transition">A-</button>
                            <button type="button" @click="fontSize = 'normal'" :aria-pressed="fontSize === 'normal'" aria-label="Ukuran huruf soal normal" :class="fontSize === 'normal' ? 'bg-white font-bold shadow-xs text-blue-600' : 'text-slate-500'" class="px-2 py-0.5 rounded text-xs transition">A</button>
                            <button type="button" @click="fontSize = 'large'" :aria-pressed="fontSize === 'large'" aria-label="Perbesar ukuran huruf soal" :class="fontSize === 'large' ? 'bg-white font-bold shadow-xs text-blue-600' : 'text-slate-500'" class="px-2 py-0.5 rounded text-xs transition">A+</button>
                        </div>

                        <div x-show="isDoubtful" x-cloak class="flex items-center gap-1 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-xl">
                            <i class="ri ri-flag-fill"></i>
                            <span>Ragu-Ragu</span>
                        </div>
                    </div>
                </div>

            <!-- Stimulus bersama (item set / AKM) -->
            <template x-if="currentQuestion.stimulus">
                <div class="prose max-w-none text-slate-800 leading-relaxed mb-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5"
                     :class="{'text-sm': fontSize === 'small', 'text-base': fontSize === 'normal', 'text-lg': fontSize === 'large'}"
                     x-html="currentQuestion.stimulus">
                </div>
            </template>

            <!-- Simulasi interaktif (STEM) -->
            <template x-if="currentQuestion.simulation_url">
                <div class="mb-4 rounded-2xl border border-slate-200 overflow-hidden bg-slate-50">
                    <div class="px-3 py-2 text-xs font-bold text-slate-600 border-b border-slate-200 flex items-center gap-2">
                        <i class="ri ri-play-circle-fill text-primary-600"></i> Simulasi Interaktif
                    </div>
                    <iframe :src="currentQuestion.simulation_url" class="w-full" style="height:420px;border:0;" loading="lazy" allowfullscreen></iframe>
                </div>
            </template>

            <!-- Hotspot (klik pada gambar) -->
            <template x-if="currentQuestion.interaction_type === 'hotspot' && currentQuestion.interaction_data">
                <div class="mb-4">
                    <p class="text-xs font-bold text-slate-500 mb-2">Klik pada area yang benar pada gambar:</p>
                    <div class="relative inline-block border border-slate-200 rounded-xl overflow-hidden">
                        <img :src="currentQuestion.interaction_data.image_url" alt="Hotspot" class="max-w-full" @click="onHotspotClick($event)" style="cursor:crosshair;">
                        <template x-for="r in (currentQuestion.interaction_data.regions || [])" :key="r.id">
                            <div class="absolute border-2 border-transparent hover:border-blue-500 rounded" :style="regionStyle(r)" @click.stop="pilihHotspot(r.id)"></div>
                        </template>
                    </div>
                    <p class="mt-2 text-xs text-slate-500" x-show="selectedAnswer">Terpilih: <span class="font-bold" x-text="selectedAnswer"></span></p>
                </div>
            </template>

            <!-- Number line -->
            <template x-if="currentQuestion.interaction_type === 'numberline' && currentQuestion.interaction_data">
                <div class="mb-4">
                    <p class="text-xs font-bold text-slate-500 mb-2">Masukkan nilai pada garis bilangan:</p>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-bold text-slate-500" x-text="currentQuestion.interaction_data.min"></span>
                        <input type="range" :min="currentQuestion.interaction_data.min" :max="currentQuestion.interaction_data.max" :step="currentQuestion.interaction_data.step || 1"
                               :value="textAnswer || currentQuestion.interaction_data.min"
                               @input="textAnswer = $event.target.value; selectedAnswer = $event.target.value; autosave()"
                               class="flex-1 accent-blue-600">
                        <span class="text-xs font-bold text-slate-500" x-text="currentQuestion.interaction_data.max"></span>
                    </div>
                    <div class="mt-2 text-center">
                        <input type="number" x-model="textAnswer" @change="selectedAnswer = textAnswer; autosave()" class="w-24 text-center border border-slate-200 rounded-lg px-2 py-1 text-sm" :min="currentQuestion.interaction_data.min" :max="currentQuestion.interaction_data.max">
                    </div>
                </div>
            </template>

            <!-- Question Text / Stimulus -->
            <div class="prose max-w-none text-slate-800 leading-relaxed"
                 :class="{'text-sm': fontSize === 'small', 'text-base': fontSize === 'normal', 'text-lg': fontSize === 'large'}"
                 x-html="currentQuestion.content || 'Memuat butir soal...'">
            </div>

            <!-- Answer Options List (Single Choice / Multiple Choice) -->
            <template x-if="currentQuestion.options && !currentQuestion.menjodohkan">
                <div class="space-y-3 pt-4">
                    <template x-for="(optText, optKey) in currentQuestion.options" :key="optKey">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 transition-all cursor-pointer select-none"
                               :class="isSelected(optKey) ? 'border-blue-600 bg-blue-50/50 shadow-sm' : 'border-slate-200 hover:border-slate-300 bg-white'">
                            <input :type="currentQuestion.type === 'pgk' ? 'checkbox' : 'radio'" 
                                   :name="'soal_' + currentQuestion.id"
                                   :value="optKey"
                                   :checked="isSelected(optKey)"
                                   @change="pilihJawaban(optKey)"
                                   class="sr-only peer">
                            
                            <!-- Circle Option Letter (A, B, C, D, E) matching CI4 -->
                            <div class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center font-bold text-xs uppercase transition-all peer-focus-visible:ring-2 peer-focus-visible:ring-blue-400 peer-focus-visible:ring-offset-2"
                                 :class="isSelected(optKey) ? 'bg-blue-600 text-white shadow-sm ring-2 ring-blue-300' : 'bg-slate-100 text-slate-700 border border-slate-300'">
                                <span x-text="optKey"></span>
                            </div>
                            
                            <div class="flex-1 text-sm leading-normal pt-0.5"
                                 :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}">
                                <span class="text-slate-800" x-html="optText"></span>
                            </div>
                        </label>
                    </template>
                </div>
            </template>

            <!-- Menjodohkan: Tarik Garis (Line) atau Matriks Tabel (Table) -->
            <template x-if="currentQuestion.menjodohkan">
                <div class="space-y-3 pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5">
                        <p class="text-xs font-semibold text-slate-600">
                            <i class="ri mr-1" :class="currentQuestion.menjodohkan?.display_mode === 'table' ? 'ri-table-line' : 'ri-git-commit-line'"></i>
                            <span x-text="currentQuestion.menjodohkan?.display_mode === 'table'
                                ? (currentQuestion.menjodohkan?.type === 'checkbox'
                                    ? 'Centang satu atau lebih pilihan jawaban untuk setiap pernyataan pada tabel.'
                                    : 'Pilih satu jawaban yang paling sesuai untuk setiap pernyataan pada tabel.')
                                : (currentQuestion.menjodohkan?.type === 'checkbox'
                                    ? 'Klik pernyataan di kiri lalu klik satu atau lebih pilihan di kanan untuk menarik garis pasangan.'
                                    : 'Klik pernyataan di kiri lalu klik satu pilihan di kanan untuk menarik garis pasangan.')"></span>
                        </p>
                        <span class="text-[.68rem] font-bold text-slate-500" x-text="ringkasanJodoh()"></span>
                    </div>

                    <!-- MODE 1: TARIK GARIS (LINE) -->
                    <div x-show="currentQuestion.menjodohkan?.display_mode !== 'table'"
                         class="relative rounded-xl border border-slate-200 bg-white p-3 sm:p-4"
                         id="ujian-matching-wrap">
                        <svg id="ujian-matching-svg"
                             class="pointer-events-none absolute inset-0 z-10 h-full w-full overflow-visible"
                             aria-hidden="true"></svg>

                        <div class="grid grid-cols-2 gap-6 sm:gap-10">
                            <!-- Kolom Kiri: Pernyataan -->
                            <div class="space-y-2.5" id="ujian-matching-left">
                                <template x-for="(baris, bIdx) in currentQuestion.menjodohkan?.rows || []" :key="baris.no">
                                    <div @click="pilihBarisJodohLine(baris.no)"
                                         :data-row-no="baris.no"
                                         class="ujian-m-left relative cursor-pointer select-none rounded-xl border-2 px-3 py-2.5 transition-all"
                                         :class="activeJodohLeft === baris.no
                                             ? 'ring-2 ring-blue-400/50 bg-blue-50/40'
                                             : (barisTerjawab(baris.no) ? 'bg-white shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300')"
                                         :style="activeJodohLeft === baris.no
                                             ? 'border-color:#2563eb'
                                             : (barisTerjawab(baris.no) ? 'border-color:' + jodohLineColor(bIdx) : '')">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-6 h-6 shrink-0 rounded-md bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center"
                                                  x-text="baris.no"></span>
                                            <div class="flex-1 text-slate-800 leading-relaxed [&>p]:m-0"
                                                 :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                                 x-html="baris.text"></div>
                                            <span class="ujian-m-dot-l w-3 h-3 shrink-0 rounded-full transition-transform"
                                                  :class="activeJodohLeft === baris.no ? 'scale-125' : ''"
                                                  :style="'background:' + (barisTerjawab(baris.no) || activeJodohLeft === baris.no ? jodohLineColor(bIdx) : '#cbd5e1')"></span>
                                        </div>
                                        <!-- Chip pasangan terpilih + tombol hapus cepat -->
                                        <div x-show="jodohTerpilihList(baris.no).length > 0" class="mt-2 flex flex-wrap gap-1 pl-8">
                                            <template x-for="kode in jodohTerpilihList(baris.no)" :key="kode">
                                                <span @click.stop="hapusJodoh(baris.no, kode)"
                                                      title="Klik untuk memutus garis"
                                                      class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.65rem] font-bold text-white cursor-pointer hover:opacity-80"
                                                      :style="'background:' + jodohLineColor(bIdx)">
                                                    <span x-text="kode"></span>
                                                    <span>×</span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Kolom Kanan: Pilihan Jawaban -->
                            <div class="space-y-2.5" id="ujian-matching-right">
                                <template x-for="opsi in currentQuestion.menjodohkan?.pool || []" :key="opsi.kode">
                                    <div @click="pilihOpsiJodohLine(opsi.kode)"
                                         :data-opt-kode="opsi.kode"
                                         class="ujian-m-right cursor-pointer select-none rounded-xl border-2 px-3 py-2.5 transition-all flex items-center gap-2.5"
                                         :class="activeJodohLeft !== null
                                             ? (isTerpilihJodoh(activeJodohLeft, opsi.kode)
                                                 ? 'border-blue-500 bg-blue-50/50 shadow-sm'
                                                 : 'border-slate-200 bg-white hover:border-blue-400 hover:bg-blue-50/20')
                                             : (opsiDipakaiJodoh(opsi.kode) ? 'border-emerald-500 bg-emerald-50/30 shadow-sm' : 'border-slate-200 bg-white')">
                                        <span class="ujian-m-dot-r w-3 h-3 shrink-0 rounded-full"
                                              :style="'background:' + (opsiDipakaiJodoh(opsi.kode) ? '#059669' : '#cbd5e1')"></span>
                                        <div class="flex-1 text-slate-800 leading-relaxed [&>p]:m-0"
                                             :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                             x-html="opsi.text"></div>
                                        <span class="ml-auto w-6 h-6 shrink-0 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-bold flex items-center justify-center"
                                              x-text="opsi.kode"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <p class="mt-3 text-[0.68rem] text-slate-400" x-show="activeJodohLeft === null">
                            <i class="ri ri-cursor-line mr-1"></i> Pilih satu pernyataan di sebelah kiri terlebih dahulu, lalu klik pilihan jawaban di sebelah kanan.
                        </p>
                        <p class="mt-3 text-[0.68rem] font-semibold text-blue-600" x-show="activeJodohLeft !== null">
                            <i class="ri ri-links-line mr-1"></i> Pernyataan No. <span x-text="activeJodohLeft"></span> aktif — klik pilihan di kanan untuk menghubungkan atau memutus garis.
                        </p>
                    </div>

                    <!-- MODE 2: MATRIKS TABEL (TABLE) -->
                    <div x-show="currentQuestion.menjodohkan?.display_mode === 'table'"
                         class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                        <table class="w-full border-collapse text-sm">
                            <thead>
                                <tr class="border-b-2 border-slate-200 bg-slate-50">
                                    <th class="px-3.5 py-3 text-left text-xs font-bold text-slate-600">Pernyataan</th>
                                    <template x-for="opsi in currentQuestion.menjodohkan?.pool || []" :key="'th_' + opsi.kode">
                                        <th class="min-w-[110px] px-3 py-3 text-center text-xs font-bold text-slate-700">
                                            <span class="mr-1 inline-block rounded bg-emerald-100 px-1.5 py-0.5 text-[0.68rem] text-emerald-700"
                                                  x-text="opsi.kode"></span>
                                            <span class="[&>p]:inline [&>p]:m-0" x-html="opsi.text"></span>
                                        </th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="baris in currentQuestion.menjodohkan?.rows || []" :key="'tr_' + baris.no">
                                    <tr class="border-b border-slate-200/80 transition-colors"
                                        :class="barisTerjawab(baris.no) ? 'bg-blue-50/30' : 'hover:bg-slate-50/60'">
                                        <td class="px-3.5 py-3 text-slate-800">
                                            <div class="flex items-start gap-2.5">
                                                <span class="w-6 h-6 shrink-0 rounded-md bg-white border border-slate-300 text-slate-700 text-xs font-bold flex items-center justify-center"
                                                      x-text="baris.no"></span>
                                                <div class="leading-relaxed [&>p]:m-0"
                                                     :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                                     x-html="baris.text"></div>
                                            </div>
                                        </td>
                                        <template x-for="opsi in currentQuestion.menjodohkan?.pool || []" :key="'td_' + baris.no + '_' + opsi.kode">
                                            <td class="px-3 py-3 text-center">
                                                <label class="inline-flex cursor-pointer items-center justify-center p-1.5 rounded-lg hover:bg-blue-50">
                                                    <input :type="currentQuestion.menjodohkan?.type === 'checkbox' ? 'checkbox' : 'radio'"
                                                           :name="'jodoh_tbl_' + currentQuestion.id + '_' + baris.no"
                                                           :checked="isTerpilihJodoh(baris.no, opsi.kode)"
                                                           @change="pilihJodoh(baris.no, opsi.kode)"
                                                           class="h-4 w-4 cursor-pointer accent-blue-600">
                                                </label>
                                            </td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- PG Kompleks Benar/Salah: tiap pernyataan dinilai terpisah (paritas CI4 pgkk) -->
            <template x-if="currentQuestion.pgkk">
                <div class="space-y-3 pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5">
                        <p class="text-xs font-semibold text-slate-600">
                            <i class="ri ri-checkbox-line mr-1"></i>
                            <span>Tandai Benar atau Salah pada setiap pernyataan. Setiap baris dinilai terpisah.</span>
                        </p>
                        <span class="text-[.68rem] font-bold text-slate-500" x-text="ringkasanPgkk()"></span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="nyata in currentQuestion.pgkk?.pernyataan || []" :key="nyata.kode">
                            <div class="rounded-xl border-2 transition-colors px-3.5 py-3"
                                 :class="pgkkTerjawab(nyata.kode) ? 'border-blue-300 bg-blue-50/40' : 'border-slate-200 bg-white'">
                                <div class="flex items-start gap-3">
                                    <span class="w-7 h-7 shrink-0 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold flex items-center justify-center"
                                          x-text="nyata.kode"></span>
                                    <div class="flex-1 text-sm leading-relaxed text-slate-800"
                                         :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                         x-html="nyata.teks"></div>
                                </div>

                                <div class="flex flex-wrap gap-2 pl-10 pt-3">
                                    <template x-for="nilai in ['B', 'S']" :key="nilai">
                                        <label class="flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold cursor-pointer select-none transition-colors"
                                               :class="isTerpilihPgkk(nyata.kode, nilai)
                                                   ? (nilai === 'B' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-rose-600 bg-rose-50 text-rose-700')
                                                   : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'">
                                            <input type="radio"
                                                   :name="'pgkk_' + currentQuestion.id + '_' + nyata.kode"
                                                   :value="nilai"
                                                   :checked="isTerpilihPgkk(nyata.kode, nilai)"
                                                   @change="pilihPgkk(nyata.kode, nilai)"
                                                   class="accent-blue-600">
                                            <span x-text="nilai === 'B' ? 'Benar' : 'Salah'"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Short Answer (Isian) or Essay Textarea -->
            <template x-if="currentQuestion.id && !currentQuestion.options && !currentQuestion.menjodohkan && !currentQuestion.pgkk">
                <div class="pt-4 space-y-2">
                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Jawaban Anda:</label>
                    <textarea x-model="textAnswer"
                              @input.debounce.800ms="simpanTeks()"
                              rows="4" 
                              placeholder="Tuliskan jawaban Anda di sini..."
                              class="w-full p-3.5 border-2 border-slate-200 rounded-xl focus:border-blue-600 focus:ring-4 focus:ring-blue-100 outline-none text-sm leading-relaxed"></textarea>
                </div>
            </template>

            <!-- Navigation Bar (Prev, Ragu, Next, Finish - CI4 Pill Parity) -->
            <div class="pt-6 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <!-- Previous Button -->
                <button type="button" 
                        @click="prevQuestion()"
                        :disabled="currentIndex === 0"
                        class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-4 sm:px-5 py-2.5 rounded-full text-xs sm:text-sm flex items-center gap-1.5 disabled:opacity-40 disabled:cursor-not-allowed shadow-sm transition-all">
                    <i class="ri ri-arrow-left-s-line"></i>
                    <span>Soal Sebelumnya</span>
                </button>

                <!-- Toggle Ragu-Ragu Button (tidak berlaku saat remedial) -->
                <button type="button" 
                        @click="toggleRagu()"
                        x-show="!isRemedial"
                        class="font-bold px-4 sm:px-5 py-2.5 rounded-full text-xs sm:text-sm flex items-center gap-1.5 transition-all shadow-sm"
                        :class="isDoubtful ? 'bg-amber-500 hover:bg-amber-600 text-amber-950' : 'bg-amber-400 hover:bg-amber-500 text-amber-950'">
                    <i class="ri ri-flag-fill"></i>
                    <span x-text="isDoubtful ? 'Batal Ragu' : 'Ragu-Ragu'"></span>
                </button>

                <!-- Next or Finish Button -->
                <template x-if="currentIndex < questions.length - 1">
                    <button type="button" 
                            @click="nextQuestion()"
                            class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 sm:px-6 py-2.5 rounded-full text-xs sm:text-sm flex items-center gap-1.5 shadow-sm transition-all">
                        <span>Soal Berikutnya</span>
                        <i class="ri ri-arrow-right-s-line"></i>
                    </button>
                </template>

                <template x-if="currentIndex === questions.length - 1">
                    <button type="button" 
                            @click="modalFinishOpen = true"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 sm:px-6 py-2.5 rounded-full text-xs sm:text-sm flex items-center gap-1.5 shadow-sm transition-all animate-pulse">
                        <i class="ri ri-checkbox-circle-fill"></i>
                        <span x-text="isRemedial ? 'Selesai Remedial' : 'Selesai Ujian'"></span>
                    </button>
                </template>
            </div>
            </div> <!-- End relative z-10 -->
        </div>

        <!-- Right / Drawer: Question Number Palette (1 Col on Desktop, Overlay on Mobile) -->
        <div class="lg:col-span-1"
             :class="paletteOpen ? 'fixed inset-0 z-50 bg-slate-900/60 lg:bg-transparent lg:static flex justify-end' : 'hidden lg:block'">
            
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 w-[85vw] sm:w-80 lg:w-full max-h-[85vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800 text-sm">Nomor Soal</h3>
                    <button type="button" class="lg:hidden text-slate-400 hover:text-slate-600 text-lg" @click="paletteOpen = false">
                        <i class="ri ri-close-line"></i>
                    </button>
                </div>

                <!-- Number Grid -->
                <div class="grid grid-cols-5 gap-2">
                    <template x-for="(qId, idx) in questions" :key="qId">
                        <button type="button" 
                                @click="jumpTo(idx); paletteOpen = false"
                                class="h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all border"
                                :class="getPaletteClass(idx, qId)">
                            <span x-text="idx + 1"></span>
                        </button>
                    </template>
                </div>

                <!-- Legend -->
                <div class="pt-4 border-t border-slate-100 space-y-2 text-xs text-slate-600">
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-md bg-blue-600 border border-blue-700 inline-block"></span>
                        <span>Sudah dijawab</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-md bg-amber-400 border border-amber-500 inline-block"></span>
                        <span>Ragu-ragu</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-md bg-slate-100 border border-slate-300 inline-block"></span>
                        <span>Belum dijawab</span>
                    </div>
                </div>

                <!-- Direct Finish Button in Palette -->
                <button type="button" 
                        @click="modalFinishOpen = true; paletteOpen = false"
                        class="w-full mt-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs flex items-center justify-center gap-2 shadow-sm transition-all">
                    <i class="ri ri-logout-box-r-line"></i>
                    <span>Selesaikan Ujian</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Selesai Ujian -->
    <div x-show="modalFinishOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl border border-slate-100" @click.away="modalFinishOpen = false">
            <div class="text-center space-y-2">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                    <i class="ri ri-question-fill"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-900" x-text="isRemedial ? 'Konfirmasi Selesai Remedial' : 'Konfirmasi Selesai'"></h3>
                <p class="text-xs text-slate-500" x-text="isRemedial
                    ? 'Nilai Anda akan dihitung ulang setelah remedial selesai. Pastikan seluruh soal remedial telah dijawab.'
                    : 'Apakah Anda yakin ingin mengakhiri ujian ini? Pastikan seluruh soal telah dijawab.'"></p>
            </div>

            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 flex justify-around text-center text-xs">
                <div>
                    <span class="block text-slate-400">Terjawab</span>
                    <span class="text-base font-bold text-blue-600" x-text="countAnswered()">0</span>
                </div>
                <div>
                    <span class="block text-slate-400">Ragu-ragu</span>
                    <span class="text-base font-bold text-amber-500" x-text="countDoubtful()">0</span>
                </div>
                <div>
                    <span class="block text-slate-400">Belum</span>
                    <span class="text-base font-bold text-slate-400" x-text="questions.length - countAnswered()">0</span>
                </div>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="button" @click="modalFinishOpen = false" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs">
                    Periksa Kembali
                </button>
                <button type="button" @click="selesaiUjian()" :disabled="finishing" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-500/20 disabled:opacity-50">
                    <span x-text="finishing ? 'Menyimpan...' : (isRemedial ? 'Ya, Selesai Remedial' : 'Ya, Selesai')"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Sesi dikunci pengawas/system: tidak ada jalan keluar selain menghubungi pengawas. --}}
    <div x-show="modalBlockedOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80">
        <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 space-y-4 shadow-xl border border-red-100">
            <div class="w-12 h-12 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto text-2xl">
                <i class="ri ri-lock-fill"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 text-center">Sesi Ujian Terkunci</h3>
            <p class="text-xs text-slate-500 text-center" x-text="blockedMessage"></p>
            <p class="text-[.68rem] text-slate-400 text-center">
                Jawaban yang sudah tersimpan tetap aman. Pengawas ruang dapat membuka sesi ini.
            </p>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function ujianSiswa() {
        return {
            attemptId: {{ $attempt->id }},
            sessionToken: @json($attempt->session_token),
            isRemedial: {{ ($isRemedial ?? false) ? 'true' : 'false' }},
            remedialItems: {}, // peta soal remedial: { questionId: {content, options, saved_answer, editable} }
            remedialSummary: '',
            remainingSeconds: {{ ($isRemedial ?? false) ? $attempt->getRemedialRemainingSeconds() : $attempt->getRemainingSeconds() }},
            questions: @json($attempt->question_order_seed ?? []),
            currentIndex: 0,
            currentQuestion: {},
            selectedAnswer: null,
            textAnswer: '',
            jodohJawaban: {}, // { nomorBaris: 'A' | ['A','B'] } — kode huruf, bukan teks
            activeJodohLeft: null,
            jodohColors: ['#7c3aed','#d97706','#059669','#dc2626','#0284c7','#db2777','#0891b2','#65a30d'],
            pgkkJawaban: {}, // { huruf: 'B' | 'S' } — penilaian per pernyataan
            isDoubtful: false,
            fontSize: 'normal',
            srAnnouncement: '',
            paletteOpen: false,
            modalFinishOpen: false,
            modalBlockedOpen: false,
            blockedMessage: '',
            timerInterval: null,
            retryInterval: null,
            finishing: false,
            isOnline: navigator.onLine,
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,
            // Jadwal dapat mematikan penilaian pelanggaran; jejak aktivitas tetap dikirim.
            monitorPelanggaran: {{ ($attempt->examSchedule?->monitor_pelanggaran ?? true) ? 'true' : 'false' }},
            userAnswers: {}, // Cache map: { questionId: { answer: ..., is_doubtful: ... } }
            antreanSimpan: {}, // { questionId: payload } — dipertahankan sampai server menerima
            antreanVersi: {}, // penghitung per soal; objek Alpine terbungkus Proxy sehingga identitas tidak bisa dipakai
            sedangSinkron: false,

            get antreanJumlah() {
                return Object.keys(this.antreanSimpan).length;
            },

            get kunciAntrean() {
                return 'cbt-antrean-' + this.attemptId;
            },

            simpanAntreanLokal() {
                try {
                    localStorage.setItem(this.kunciAntrean, JSON.stringify(this.antreanSimpan));
                } catch (e) {}
            },

            pulihkanAntreanLokal() {
                try {
                    const mentah = localStorage.getItem(this.kunciAntrean);
                    if (!mentah) return;
                    const data = JSON.parse(mentah) || {};
                    Object.keys(data).forEach(qId => {
                        const p = data[qId];
                        if (!p || Number(p.attempt_id) !== this.attemptId) return;
                        this.antreanSimpan[qId] = p;
                        this.antreanVersi[qId] = 1;
                        this.userAnswers[qId] = { answer: p.answer, is_doubtful: p.is_doubtful };
                    });
                } catch (e) {}
            },

            hapusAntreanLokal() {
                try {
                    localStorage.removeItem(this.kunciAntrean);
                } catch (e) {}
            },

            async initExam() {
                // Antrean dari sesi sebelumnya harus hidup lagi sebelum soal dimuat.
                this.pulihkanAntreanLokal();

                // 1. Setup timer + muat soal sesuai mode (normal / remedial G18)
                if (this.isRemedial) {
                    await this.initRemedial();
                } else {
                    this.startTimer();
                    if (this.questions.length > 0) {
                        await this.loadQuestion(this.questions[0]);
                    }
                }

                // 2. Online/Offline events — antrean dikirim ulang saat koneksi pulih
                window.addEventListener('online', () => {
                    this.isOnline = true;
                    this.flushAntrean();
                });
                window.addEventListener('offline', () => this.isOnline = false);
                this.retryInterval = setInterval(() => this.flushAntrean(), 15000);

                // 3. Anti-cheat activity loggers (FR-DL-06) — hanya ujian normal
                if (!this.isRemedial) {
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            this.logViolation('tab_switch');
                        }
                    });
                    window.addEventListener('blur', () => {
                        this.logViolation('window_blur');
                    });
                    // Keluar fullscreen dicatat terpisah: browser tidak selalu memantik blur.
                    document.addEventListener('fullscreenchange', () => {
                        if (!document.fullscreenElement) {
                            this.logViolation('fullscreen_exit');
                        }
                    });
                }
            },

            // Muat daftar soal remedial (hanya soal salah/kosong yang editable).
            async initRemedial() {
                try {
                    const res = await fetch("{{ route('cbt.remedial.questions') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ attempt_id: this.attemptId, session_token: this.sessionToken })
                    });
                    const data = await res.json();

                    if (!data.success) {
                        await cbtAlert(data.message || 'Sesi remedial tidak aktif.', { title: 'Sesi Remedial', icon: 'warning' });
                        window.location.href = `/cbt/hasil/${this.attemptId}`;
                        return;
                    }

                    data.data.questions.forEach(q => this.remedialItems[q.id] = q);
                    this.remedialSummary = `${data.data.total_benar} benar terkunci · ${data.data.total_salah} soal dikerjakan`;
                    this.questions = data.data.questions.filter(q => q.editable).map(q => q.id);
                    this.remainingSeconds = data.data.remaining_seconds;

                    this.startTimer();

                    if (this.questions.length > 0) {
                        await this.loadQuestion(this.questions[0]);
                    } else {
                        await cbtAlert('Tidak ada soal yang perlu dikerjakan pada remedial ini.', { title: 'Info Remedial', icon: 'info' });
                        window.location.href = `/cbt/hasil/${this.attemptId}`;
                    }
                } catch (e) {
                    console.error('Gagal memuat soal remedial:', e);
                    await cbtAlert('Gagal memuat soal remedial. Periksa koneksi internet Anda.', { title: 'Koneksi Terputus', icon: 'error' });
                    window.location.href = `/cbt/hasil/${this.attemptId}`;
                }
            },

            startTimer() {
                this.timerInterval = setInterval(() => {
                    if (this.remainingSeconds > 0) {
                        this.remainingSeconds--;
                    } else {
                        clearInterval(this.timerInterval);
                        if (this.isRemedial) {
                            cbtAlert('Waktu remedial telah habis! Sistem akan menutup sesi remedial Anda.', { title: 'Waktu Habis', icon: 'warning' }).then(() => {
                                window.location.href = `/cbt/hasil/${this.attemptId}`;
                            });
                        } else {
                            cbtAlert('Waktu ujian telah habis! Sistem akan menyelesaikan pengerjaan Anda.', { title: 'Waktu Habis', icon: 'warning' }).then(() => {
                                this.selesaiUjian();
                            });
                        }
                    }
                }, 1000);
            },

            formatTime(seconds) {
                const h = Math.floor(seconds / 3600);
                const m = Math.floor((seconds % 3600) / 60);
                const s = seconds % 60;
                return [h, m, s].map(v => v < 10 ? '0' + v : v).join(':');
            },

            async loadQuestion(questionId) {
                // Mode remedial: data soal sudah lengkap dari /cbt/remedial/questions
                // (attempt berstatus completed sehingga endpoint soal normal tidak berlaku).
                if (this.isRemedial) {
                    const q = this.remedialItems[questionId];
                    if (!q) return;

                    this.currentQuestion = {
                        id: q.id,
                        type: q.type,
                        number: q.number,
                        stimulus: q.stimulus || null,
                        simulation_url: q.simulation_url || null,
                        interaction_type: q.interaction_type || null,
                        interaction_data: q.interaction_data || null,
                        content: q.content,
                        options: q.options && Object.keys(q.options).length > 0 ? q.options : null,
                        menjodohkan: q.menjodohkan || null,
                        pgkk: q.pgkk || null,
                    };
                    this.selectedAnswer = q.saved_answer ?? null;
                    this.textAnswer = (typeof q.saved_answer === 'string') ? q.saved_answer : '';
                    this.isiJodohDariJawaban();
                    this.isiPgkkDariJawaban();
                    this.isDoubtful = false;

                    this.$nextTick(() => {
                        if (window.renderMathInElement) {
                            window.renderMathInElement(document.body, {
                                delimiters: [
                                    {left: '$$', right: '$$', display: true},
                                    {left: '$', right: '$', display: false}
                                ]
                            });
                        }
                    });
                    return;
                }

                try {
                    const res = await fetch(`/cbt/attempts/${this.attemptId}/questions/${questionId}?session_token=${encodeURIComponent(this.sessionToken ?? '')}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.currentQuestion = data.data;
                        this.srAnnouncement = 'Soal nomor ' + (data.data.number || '') + ' dimuat.';
                        this.selectedAnswer = data.data.saved_answer;
                        this.textAnswer = (typeof data.data.saved_answer === 'string') ? data.data.saved_answer : '';
                        this.isiJodohDariJawaban();
                        this.isiPgkkDariJawaban();
                        this.isDoubtful = data.data.is_doubtful;

                        // Save to local cache
                        this.userAnswers[questionId] = {
                            answer: this.selectedAnswer,
                            is_doubtful: this.isDoubtful
                        };

                        this.$nextTick(() => {
                            if (window.renderMathInElement) {
                                window.renderMathInElement(document.body, {
                                    delimiters: [
                                        {left: '$$', right: '$$', display: true},
                                        {left: '$', right: '$', display: false}
                                    ]
                                });
                            }
                        });
                    }
                } catch (e) {
                    console.error('Error fetching question:', e);
                }
            },

            isSelected(optKey) {
                if (!this.selectedAnswer) return false;
                if (Array.isArray(this.selectedAnswer)) {
                    return this.selectedAnswer.includes(optKey);
                }
                return this.selectedAnswer === optKey;
            },

            async pilihJawaban(optKey) {
                if (this.currentQuestion.type === 'pgk') {
                    let current = Array.isArray(this.selectedAnswer) ? [...this.selectedAnswer] : [];
                    const idx = current.indexOf(optKey);
                    if (idx > -1) {
                        current.splice(idx, 1);
                    } else {
                        current.push(optKey);
                    }
                    this.selectedAnswer = current;
                } else {
                    this.selectedAnswer = optKey;
                }

                await this.autosave();
            },

            async simpanTeks() {
                this.selectedAnswer = this.textAnswer;
                await this.autosave();
            },

            /* ---------- Menjodohkan (paritas CI4: baris kiri + kumpulan kanan) ---------- */

            // Jawaban tersimpan dipetakan server ke kode huruf tampilan; tanpa pemetaan
            // ini reload halaman akan mengosongkan kembali pasangan yang sudah dipilih.
            isiJodohDariJawaban() {
                const m = this.currentQuestion.menjodohkan;
                this.jodohJawaban = {};
                this.activeJodohLeft = null;
                if (!m) return;

                Object.entries(m.terpilih || {}).forEach(([no, kode]) => {
                    this.jodohJawaban[no] = Array.isArray(kode) ? [...kode] : kode;
                });

                if (Object.keys(this.jodohJawaban).length > 0) {
                    this.selectedAnswer = this.bentukJawabanJodoh();
                }

                this.$nextTick(() => this.drawUjianMatchingLines());
            },

            jodohLineColor(idx) {
                return this.jodohColors[idx % this.jodohColors.length];
            },

            opsiDipakaiJodoh(kode) {
                return Object.values(this.jodohJawaban).some(v =>
                    Array.isArray(v) ? v.includes(kode) : v === kode
                );
            },

            pilihBarisJodohLine(no) {
                this.activeJodohLeft = (this.activeJodohLeft === no) ? null : no;
            },

            async pilihOpsiJodohLine(kode) {
                if (this.activeJodohLeft === null) return;
                const no = this.activeJodohLeft;
                await this.pilihJodoh(no, kode);
                if (this.currentQuestion.menjodohkan?.type !== 'checkbox') {
                    this.activeJodohLeft = null;
                }
            },

            drawUjianMatchingLines() {
                const svg = document.getElementById('ujian-matching-svg');
                const wrap = document.getElementById('ujian-matching-wrap');
                if (!svg || !wrap) return;
                svg.innerHTML = '';

                const m = this.currentQuestion.menjodohkan;
                if (!m || m.display_mode === 'table') return;

                const wrapRect = wrap.getBoundingClientRect();
                if (wrapRect.width === 0 || wrapRect.height === 0) return;

                (m.rows || []).forEach((baris, bIdx) => {
                    const terpilih = this.jodohTerpilihList(baris.no);
                    if (terpilih.length === 0) return;

                    const leftEl = wrap.querySelector('.ujian-m-left[data-row-no="' + baris.no + '"]');
                    const lDot = leftEl ? leftEl.querySelector('.ujian-m-dot-l') : null;
                    if (!lDot) return;

                    const lRect = lDot.getBoundingClientRect();
                    const x1 = lRect.left + lRect.width / 2 - wrapRect.left;
                    const y1 = lRect.top + lRect.height / 2 - wrapRect.top;
                    const color = this.jodohLineColor(bIdx);

                    terpilih.forEach(kode => {
                        const rightEl = wrap.querySelector('.ujian-m-right[data-opt-kode="' + kode + '"]');
                        const rDot = rightEl ? rightEl.querySelector('.ujian-m-dot-r') : null;
                        if (!rDot) return;

                        const rRect = rDot.getBoundingClientRect();
                        const x2 = rRect.left + rRect.width / 2 - wrapRect.left;
                        const y2 = rRect.top + rRect.height / 2 - wrapRect.top;
                        const cx = (x1 + x2) / 2;

                        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                        path.setAttribute('d', `M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}`);
                        path.setAttribute('stroke', color);
                        path.setAttribute('stroke-width', '2.5');
                        path.setAttribute('fill', 'none');
                        path.setAttribute('stroke-linecap', 'round');
                        svg.appendChild(path);
                    });
                });
            },

            teksDariKode(kode) {
                const opsi = (this.currentQuestion.menjodohkan?.pool || []).find(p => p.kode === kode);
                return opsi ? opsi.text : '';
            },

            // Bentuk payload sama dengan CI4: { jawaban: { nomor: pasangan }, model, type }.
            bentukJawabanJodoh() {
                const m = this.currentQuestion.menjodohkan;
                if (!m) return null;

                const jawaban = {};
                Object.entries(this.jodohJawaban).forEach(([no, isi]) => {
                    const teks = (Array.isArray(isi) ? isi : [isi]).map(this.teksDariKode.bind(this)).filter(Boolean);
                    if (teks.length === 0) return;
                    jawaban[no] = m.type === 'checkbox' ? teks : teks[0];
                });

                return Object.keys(jawaban).length
                    ? { jawaban, model: m.model, type: m.type }
                    : null;
            },

            isTerpilihJodoh(nomor, kode) {
                const isi = this.jodohJawaban[nomor];
                return Array.isArray(isi) ? isi.includes(kode) : isi === kode;
            },

            jodohTerpilihList(nomor) {
                const m = this.currentQuestion.menjodohkan;
                if (!m || !m.pool) return [];
                return (m.pool || [])
                    .map(o => o.kode)
                    .filter(kode => this.isTerpilihJodoh(nomor, kode));
            },

            onDragStartJodoh(event, kode) {
                try { event.dataTransfer.setData('text/plain', kode); } catch (e) {}
                event.dataTransfer.effectAllowed = 'move';
            },

            onDropJodoh(event, nomor) {
                let kode = '';
                try { kode = event.dataTransfer.getData('text/plain'); } catch (e) {}
                if (!kode) return;
                this.pilihJodoh(nomor, kode);
            },

            async hapusJodoh(nomor, kode) {
                if (this.currentQuestion.menjodohkan?.type === 'checkbox') {
                    await this.pilihJodoh(nomor, kode); // toggle off
                } else {
                    this.jodohJawaban[nomor] = null;
                    this.selectedAnswer = this.bentukJawabanJodoh();
                    this.$nextTick(() => this.drawUjianMatchingLines());
                    await this.autosave();
                }
            },

            regionStyle(r) {
                if (!r || !r.shape) return '';
                if (r.shape === 'rect' && Array.isArray(r.coords) && r.coords.length === 4) {
                    const [x1, y1, x2, y2] = r.coords;
                    return `left:${x1}px;top:${y1}px;width:${x2-x1}px;height:${y2-y1}px;`;
                }
                if (r.shape === 'circle' && Array.isArray(r.coords) && r.coords.length === 3) {
                    const [cx, cy, rad] = r.coords;
                    return `left:${cx-rad}px;top:${cy-rad}px;width:${rad*2}px;height:${rad*2}px;border-radius:50%;`;
                }
                return '';
            },

            pilihHotspot(regionId) {
                this.selectedAnswer = regionId;
                this.textAnswer = regionId;
                this.autosave();
            },

            onHotspotClick(event) {
                // fallback: no-op; region click handles selection
            },

            handleExamKeydown(event) {
                // Jangan intersep saat mengetik di input/textarea
                const tag = (event.target && event.target.tagName) ? event.target.tagName.toLowerCase() : '';
                if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

                if (event.key === 'ArrowRight') {
                    const idx = this.questions.indexOf(this.currentQuestion.id);
                    if (idx >= 0 && idx < this.questions.length - 1) {
                        this.goToQuestion(this.questions[idx + 1]);
                        event.preventDefault();
                    }
                } else if (event.key === 'ArrowLeft') {
                    const idx = this.questions.indexOf(this.currentQuestion.id);
                    if (idx > 0) {
                        this.goToQuestion(this.questions[idx - 1]);
                        event.preventDefault();
                    }
                } else if (event.key === 'Escape') {
                    this.paletteOpen = false;
                }
            },

            goToQuestion(qid) {
                const idx = this.questions.indexOf(qid);
                if (idx < 0) return;
                this.currentIndex = idx;
                this.loadQuestion(qid);
                this.srAnnouncement = 'Soal nomor ' + (idx + 1) + ' dari ' + this.questions.length;
            },

            announceQuestion() {
                if (this.currentQuestion && this.currentQuestion.number) {
                    this.srAnnouncement = 'Soal nomor ' + this.currentQuestion.number;
                }
            },

            barisTerjawab(nomor) {
                const isi = this.jodohJawaban[nomor];
                return Array.isArray(isi) ? isi.length > 0 : Boolean(isi);
            },

            ringkasanJodoh() {
                const m = this.currentQuestion.menjodohkan;
                if (!m) return '';
                const sudah = (m.rows || []).filter(b => this.barisTerjawab(b.no)).length;
                return `${sudah}/${(m.rows || []).length} baris terjawab`;
            },

            async pilihJodoh(nomor, kode) {
                if (this.currentQuestion.menjodohkan?.type === 'checkbox') {
                    const current = Array.isArray(this.jodohJawaban[nomor]) ? [...this.jodohJawaban[nomor]] : [];
                    const idx = current.indexOf(kode);
                    if (idx > -1) {
                        current.splice(idx, 1);
                    } else {
                        current.push(kode);
                    }
                    this.jodohJawaban[nomor] = current;
                } else {
                    this.jodohJawaban[nomor] = kode;
                }

                this.selectedAnswer = this.bentukJawabanJodoh();
                this.$nextTick(() => this.drawUjianMatchingLines());
                await this.autosave();
            },

            /* ---------- PG Kompleks Benar/Salah (paritas CI4: tiap pernyataan B|S) ---------- */

            // Jawaban tersimpan dipetakan server ke huruf pernyataan; tanpa pemetaan ini
            // reload halaman akan mengosongkan kembali tanda yang sudah dipilih.
            isiPgkkDariJawaban() {
                this.pgkkJawaban = {};
                const m = this.currentQuestion.pgkk;
                if (!m) return;

                Object.entries(m.terpilih || {}).forEach(([huruf, nilai]) => {
                    this.pgkkJawaban[huruf] = nilai;
                });

                if (Object.keys(this.pgkkJawaban).length > 0) {
                    this.selectedAnswer = this.bentukJawabanPgkk();
                }
            },

            // Bentuk payload sama dengan CI4: { huruf: 'B'|'S' }, hanya pernyataan yang ditandai.
            bentukJawabanPgkk() {
                const jawaban = {};
                Object.entries(this.pgkkJawaban).forEach(([huruf, nilai]) => {
                    if (nilai === 'B' || nilai === 'S') jawaban[huruf] = nilai;
                });

                return Object.keys(jawaban).length ? jawaban : null;
            },

            isTerpilihPgkk(huruf, nilai) {
                return this.pgkkJawaban[huruf] === nilai;
            },

            pgkkTerjawab(huruf) {
                return this.pgkkJawaban[huruf] === 'B' || this.pgkkJawaban[huruf] === 'S';
            },

            ringkasanPgkk() {
                const m = this.currentQuestion.pgkk;
                if (!m) return '';
                const daftar = m.pernyataan || [];
                return `${daftar.filter(n => this.pgkkTerjawab(n.kode)).length}/${m.total ?? daftar.length} pernyataan ditandai`;
            },

            async pilihPgkk(huruf, nilai) {
                this.pgkkJawaban[huruf] = nilai;
                this.selectedAnswer = this.bentukJawabanPgkk();
                await this.autosave();
            },

            async toggleRagu() {
                if (this.isRemedial) return; // penanda ragu-ragu tidak berlaku pada remedial
                this.isDoubtful = !this.isDoubtful;
                await fetch("{{ route('cbt.toggle_ragu') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken
                    },
                    body: JSON.stringify({
                        attempt_id: this.attemptId,
                        question_id: this.currentQuestion.id,
                        is_doubtful: this.isDoubtful,
                        session_token: this.sessionToken
                    })
                });

                if (this.userAnswers[this.currentQuestion.id]) {
                    this.userAnswers[this.currentQuestion.id].is_doubtful = this.isDoubtful;
                }
            },

            async autosave() {
                const qId = this.currentQuestion.id;
                this.userAnswers[qId] = {
                    answer: this.selectedAnswer,
                    is_doubtful: this.isDoubtful
                };

                const payload = {
                    attempt_id: this.attemptId,
                    question_id: qId,
                    answer: this.selectedAnswer,
                    is_doubtful: this.isDoubtful,
                    session_token: this.sessionToken
                };

                // Isian terbaru menggantikan yang lama: server hanya butuh nilai akhir.
                this.antreanSimpan[qId] = payload;
                this.antreanVersi[qId] = (this.antreanVersi[qId] || 0) + 1;
                this.simpanAntreanLokal();

                if (!navigator.onLine) {
                    return;
                }

                await this.flushAntrean();
            },

            async kirimJawaban(payload) {
                const url = this.isRemedial
                    ? "{{ route('cbt.remedial.save_answer') }}"
                    : "{{ route('cbt.save_answer') }}";

                let res;
                try {
                    res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                } catch (err) {
                    return { sementara: true, alasan: 'jaringan' };
                }

                // 5xx/429/408 memang layak dicoba lagi; 4xx lain adalah penolakan
                // sesi/validasi yang tidak akan berubah walau dikirim ulang.
                if (res.ok) {
                    return { sementara: false, sukses: true };
                }
                if (res.status === 408 || res.status === 429 || res.status >= 500) {
                    return { sementara: true, alasan: 'status ' + res.status };
                }

                let pesan = 'status ' + res.status;
                try {
                    const data = await res.json();
                    pesan = data.message || pesan;
                } catch (err) {}
                return { sementara: false, sukses: false, alasan: pesan };
            },

            async flushAntrean() {
                if (this.sedangSinkron || !navigator.onLine) {
                    return;
                }
                this.sedangSinkron = true;
                try {
                    const ids = Object.keys(this.antreanSimpan);
                    for (const qId of ids) {
                        const payload = this.antreanSimpan[qId];
                        if (!payload) {
                            continue;
                        }
                        const versi = this.antreanVersi[qId];

                        const hasil = await this.kirimJawaban(payload);
                        if (hasil.sukses) {
                            // Jangan hapus bila siswa sudah mengetik nilai yang lebih baru.
                            if (this.antreanVersi[qId] === versi) {
                                delete this.antreanSimpan[qId];
                                delete this.antreanVersi[qId];
                            }
                            continue;
                        }
                        if (hasil.sementara) {
                            break;
                        }
                        console.error('Jawaban soal ' + qId + ' ditolak server:', hasil.alasan);
                        if (this.antreanVersi[qId] === versi) {
                            delete this.antreanSimpan[qId];
                            delete this.antreanVersi[qId];
                        }
                    }
                } finally {
                    this.sedangSinkron = false;
                    this.simpanAntreanLokal();
                }
            },

            async jumpTo(index) {
                if (index >= 0 && index < this.questions.length) {
                    this.currentIndex = index;
                    await this.loadQuestion(this.questions[index]);
                }
            },

            async nextQuestion() {
                if (this.currentIndex < this.questions.length - 1) {
                    await this.jumpTo(this.currentIndex + 1);
                }
            },

            async prevQuestion() {
                if (this.currentIndex > 0) {
                    await this.jumpTo(this.currentIndex - 1);
                }
            },

            getPaletteClass(idx, qId) {
                const isCurrent = idx === this.currentIndex;
                const cached = this.userAnswers[qId];

                if (isCurrent) {
                    return 'border-2 border-blue-600 bg-blue-50 text-blue-700 ring-2 ring-blue-300';
                }
                if (cached && cached.is_doubtful) {
                    return 'bg-amber-400 text-white border-amber-500';
                }
                if (cached && cached.answer && (Array.isArray(cached.answer) ? cached.answer.length > 0 : cached.answer !== '')) {
                    return 'bg-blue-600 text-white border-blue-700';
                }
                return 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200';
            },

            countAnswered() {
                return Object.values(this.userAnswers).filter(item => {
                    if (!item || !item.answer) return false;
                    return Array.isArray(item.answer) ? item.answer.length > 0 : item.answer !== '';
                }).length;
            },

            countDoubtful() {
                return Object.values(this.userAnswers).filter(item => item && item.is_doubtful).length;
            },

            async logViolation(eventType) {
                // Jadwal yang mematikan pemantauan tidak perlu di-bommi laporan.
                if (!this.monitorPelanggaran) return;
                try {
                    const res = await fetch("{{ route('cbt.log_violation') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            attempt_id: this.attemptId,
                            event_type: eventType,
                            session_token: this.sessionToken,
                            payload: { timestamp: new Date().toISOString() }
                        })
                    });
                    const d = await res.json().catch(() => ({}));
                    // Kunci otomatis dari server: hentikan timer supaya siswa tidak
                    // melanjutkan soal yang toh akan ditolak saat autosave.
                    if (d.diblokir) {
                        this.blockedMessage = d.message || 'Sesi ujian terkunci. Hubungi pengawas ruang.';
                        if (this.timerInterval) clearInterval(this.timerInterval);
                        this.modalFinishOpen = false;
                        this.modalBlockedOpen = true;
                    }
                } catch (e) {}
            },

            async selesaiUjian() {
                this.finishing = true;
                try {
                    // Jawaban yang tertunda harus dicoba dulu; bila masih offline,
                    // server toh akan menolak finalisasi dan siswa diberi tahu.
                    await this.flushAntrean();
                    if (this.antreanJumlah > 0) {
                        await cbtAlert('Masih ada ' + this.antreanJumlah + ' jawaban yang belum terkirim. Sambungkan internet lalu coba selesaikan lagi.', { title: 'Jawaban Belum Terkirim', icon: 'warning' });
                        return;
                    }

                    // Mode remedial: finalisasi + hitung ulang nilai via endpoint remedial
                    if (this.isRemedial) {
                        const res = await fetch("{{ route('cbt.remedial.finish') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ attempt_id: this.attemptId, session_token: this.sessionToken })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.hapusAntreanLokal();
                            window.location.href = data.data.redirect || `/cbt/hasil/${this.attemptId}`;
                        } else {
                            await cbtAlert(data.message || 'Gagal menyelesaikan remedial.', { title: 'Gagal', icon: 'error' });
                        }
                        return;
                    }

                    const res = await fetch(`/cbt/attempts/${this.attemptId}/finish?session_token=${encodeURIComponent(this.sessionToken ?? '')}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.hapusAntreanLokal();
                        window.location.href = `/cbt/hasil/${this.attemptId}`;
                    } else {
                        await cbtAlert(data.message || 'Gagal menyelesaikan ujian.', { title: 'Gagal', icon: 'error' });
                    }
                } catch (err) {
                    await cbtAlert('Gagal menghubungi server. Periksa koneksi internet Anda.', { title: 'Koneksi Terputus', icon: 'error' });
                } finally {
                    this.finishing = false;
                }
            }
        }
    }
</script>
@if ($attempt->examSchedule?->lockdown_browser)
<script>
    // Mode ujian aman (lockdown) — integritas asesmen nasional.
    (function () {
        const disableCopyPaste = {{ ($attempt->examSchedule?->disable_copy_paste ?? true) ? 'true' : 'false' }};
        const requireFullscreen = {{ ($attempt->examSchedule?->require_fullscreen ?? true) ? 'true' : 'false' }};

        // Nonaktifkan menu konteks (klik kanan) & pintasan salin/tempel/cetak.
        document.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        if (disableCopyPaste) {
            ['copy', 'cut', 'paste'].forEach(function (ev) {
                document.addEventListener(ev, function (e) { e.preventDefault(); });
            });
            document.addEventListener('keydown', function (e) {
                const k = (e.key || '').toLowerCase();
                if ((e.ctrlKey || e.metaKey) && (k === 'c' || k === 'x' || k === 'v' || k === 'p' || k === 's' || k === 'u')) {
                    e.preventDefault();
                }
                if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (k === 'i' || k === 'j' || k === 'c'))) {
                    e.preventDefault();
                }
            });
        }

        // Paksa layar penuh saat ujian dimulai & minta kembali bila keluar.
        if (requireFullscreen) {
            function mintaFullscreen() {
                const el = document.documentElement;
                if (el.requestFullscreen) el.requestFullscreen().catch(function () {});
                else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
            }
            function cekFullscreen() {
                if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                    const banner = document.getElementById('lockdown-banner');
                    if (banner) banner.classList.remove('hidden');
                } else {
                    const banner = document.getElementById('lockdown-banner');
                    if (banner) banner.classList.add('hidden');
                }
            }
            document.addEventListener('fullscreenchange', cekFullscreen);
            document.addEventListener('webkitfullscreenchange', cekFullscreen);
            window.addEventListener('load', function () { setTimeout(mintaFullscreen, 300); });
        }
    })();
</script>
<div id="lockdown-banner" class="hidden fixed inset-0 z-[9999] bg-slate-900/90 flex items-center justify-center p-6">
    <div class="bg-white rounded-2xl p-6 max-w-md text-center shadow-2xl">
        <i class="ri ri-shield-keyhole-fill text-4xl text-red-600"></i>
        <h3 class="mt-3 font-bold text-slate-800">Mode Ujian Aman Aktif</h3>
        <p class="mt-2 text-sm text-slate-600">Ujian harus dijalankan dalam layar penuh. Klik tombol di bawah untuk melanjutkan.</p>
        <button type="button" onclick="(document.documentElement.requestFullscreen||document.documentElement.webkitRequestFullscreen).call(document.documentElement)" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-xl font-bold text-sm">Masuk Layar Penuh</button>
    </div>
</div>
@endif
@endpush
@endsection
