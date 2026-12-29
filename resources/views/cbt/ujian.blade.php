@extends('layouts.cbt_student')

@section('title')Ujian Berlangsung - {{ $attempt->examSchedule?->title }}@endsection

{{-- Komponen Alpine dipasang di <body> agar seluruh kontrol halaman ujian ikut terbaca --}}
@section('body-alpine-attrs')
    x-data="ujianSiswa()" x-init="initExam()"
@endsection

@section('content')
@php
    $examBank = $attempt->examSchedule?->questionBank;
    $examSubjectName = $examBank?->subject?->name ?? $examBank?->name ?? $attempt->examSchedule?->title ?? 'Ujian';
    $examStudent = auth()->user()?->student;
@endphp
<div id="main-content" class="relative pb-20 sm:pb-0" role="main" aria-label="Konten ujian"
     @keydown.window="handleExamKeydown($event)"
     @resize.window.debounce.150ms="drawUjianMatchingLines()">
    <!-- Screen reader live region -->
    <div aria-live="polite" aria-atomic="true" class="sr-only" x-text="srAnnouncement"></div>

    <!-- Outer Exam Card (overlap di atas banner biru, persis referensi) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-md border border-slate-200/80 p-4 sm:p-6 lg:p-7 relative overflow-hidden">
        <!-- Watermark -->
        <img src="{{ asset('assets/img/logo-card.png') }}" alt="" class="absolute top-0 right-0 w-48 sm:w-80 h-auto opacity-[0.05] pointer-events-none z-0" onerror="this.style.display='none'">

        <div class="relative z-10">
            @if(!empty($stageInfo))
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3.5 py-2 text-xs text-emerald-900">
                    <span class="inline-flex items-center gap-1.5 font-bold">
                        <i class="ri-stack-line text-emerald-600"></i>
                        Bagian {{ $stageInfo['current_index'] }} dari {{ $stageInfo['total_stages'] }}: {{ $examSubjectName }}
                    </span>
                    @if(!empty($stageInfo['has_next_stage']))
                        <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 border border-emerald-200">
                            Berikutnya: {{ $stageInfo['next_stage_title'] }}
                        </span>
                    @endif
                </div>
            @endif
            <!-- Top Exam Header (di dalam outer card) -->
            <div class="mb-4 sm:mb-5 pb-3.5 border-b border-slate-200/90 space-y-2.5 sm:space-y-2">
                <!-- Row 1: Mobile centered stack, Desktop left-right -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-baseline justify-center sm:justify-start gap-2">
                        <span class="text-base font-bold sm:font-semibold text-slate-800 sm:text-slate-700">Soal nomor</span>
                        <span class="text-3xl font-extrabold text-primary-500 leading-none tabular-nums" x-text="currentIndex + 1">1</span>
                        <div x-show="isDoubtful" x-cloak class="ml-1 inline-flex items-center gap-1 text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                            <i class="ri ri-flag-fill"></i>
                            <span>Ragu-ragu</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2.5">
                        @if($isRemedial ?? false)
                        <div class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 border border-amber-300 px-2.5 py-1 rounded-full text-[11px] font-bold">
                            <i class="ri ri-refresh-line"></i>
                            <span class="hidden sm:inline">Remedial</span>
                        </div>
                        @endif

                        <!-- INFO SOAL (bulat ikon saja di mobile, pill + teks di sm+) -->
                        <button type="button"
                                @click="modalInfoOpen = true"
                                aria-label="Info Soal"
                                class="inline-flex items-center justify-center gap-1.5 bg-primary-700 hover:bg-primary-800 text-white font-bold w-11 h-11 sm:w-auto sm:h-auto sm:px-4 sm:py-1.5 rounded-full text-xs shadow-xs transition-all sm:min-h-[34px]">
                            <svg class="w-5 h-5 sm:w-4 sm:h-4 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <circle cx="10" cy="10" r="8.5" fill="currentColor"/>
                                <rect x="9.1" y="8.5" width="1.8" height="6" rx="0.9" fill="#0943aa"/>
                                <circle cx="10" cy="6" r="1.1" fill="#0943aa"/>
                            </svg>
                            <span class="hidden sm:inline">INFO SOAL</span>
                        </button>

                        <!-- SISA WAKTU -->
                        <div class="inline-flex items-center justify-center gap-1.5 bg-white sm:bg-slate-100 border border-slate-300 sm:border-slate-200/90 px-5 py-2 sm:px-4 sm:py-1.5 rounded-full text-xs font-bold text-slate-600 shadow-xs min-h-[44px] sm:min-h-[34px]"
                             :class="{'!bg-rose-50 !border-rose-300 animate-pulse': remainingSeconds < 300}">
                            <span class="hidden sm:inline tracking-wide">SISA WAKTU:</span>
                            <span x-text="formatTime(remainingSeconds)" class="font-mono text-sm font-extrabold text-rose-600 tabular-nums">00:00:00</span>
                        </div>

                        <!-- DAFTAR SOAL (bulat ikon saja di mobile, pill + teks di sm+) -->
                        <button type="button"
                                @click="paletteOpen = true"
                                aria-label="Buka Daftar Soal"
                                class="inline-flex items-center justify-center gap-1.5 bg-primary-700 hover:bg-primary-800 text-white font-bold w-11 h-11 sm:w-auto sm:h-auto sm:px-4 sm:py-1.5 rounded-full text-xs shadow-xs transition-all sm:min-h-[34px]">
                            <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                <rect x="1" y="1" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="6.1" y="1" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="11.2" y="1" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="1" y="6.1" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="6.1" y="6.1" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="11.2" y="6.1" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="1" y="11.2" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="6.1" y="11.2" width="3.8" height="3.8" rx="0.8"/>
                                <rect x="11.2" y="11.2" width="3.8" height="3.8" rx="0.8"/>
                            </svg>
                            <span class="hidden sm:inline">DAFTAR SOAL</span>
                        </button>
                    </div>
                </div>

                <!-- Row 2: Mobile centered stack (A A A lalu Mapel), Desktop left-right -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5 sm:gap-2">
                    <div class="flex items-center justify-center sm:justify-start gap-2 sm:gap-1">
                        <span class="hidden sm:inline text-xs text-slate-500 mr-1">Ukuran font soal:</span>
                        <button type="button" @click="fontSize = 'small'; $nextTick(() => drawUjianMatchingLines())" :aria-pressed="fontSize === 'small'" aria-label="Perkecil ukuran huruf soal"
                                :class="fontSize === 'small' ? 'text-slate-900 font-extrabold' : 'text-slate-400 hover:text-slate-600 font-normal'"
                                class="px-1.5 py-0.5 text-sm sm:text-xs transition">A</button>
                        <button type="button" @click="fontSize = 'normal'; $nextTick(() => drawUjianMatchingLines())" :aria-pressed="fontSize === 'normal'" aria-label="Ukuran huruf soal normal"
                                :class="fontSize === 'normal' ? 'text-slate-900 font-extrabold' : 'text-slate-400 hover:text-slate-600 font-normal'"
                                class="px-1.5 py-0.5 text-base sm:text-sm transition">A</button>
                        <button type="button" @click="fontSize = 'large'; $nextTick(() => drawUjianMatchingLines())" :aria-pressed="fontSize === 'large'" aria-label="Perbesar ukuran huruf soal"
                                :class="fontSize === 'large' ? 'text-slate-900 font-extrabold' : 'text-slate-400 hover:text-slate-600 font-normal'"
                                class="px-1.5 py-0.5 text-lg sm:text-base transition">A</button>
                    </div>

                    <div class="flex items-center justify-center sm:justify-end gap-2">
                        <span x-show="!isOnline || antreanJumlah > 0" x-cloak
                              class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-semibold border"
                              :class="isOnline ? 'bg-blue-50 border-blue-200 text-blue-700' : 'bg-amber-50 border-amber-300 text-amber-700'">
                            <span class="w-1.5 h-1.5 rounded-full" :class="isOnline ? 'bg-blue-500' : 'bg-amber-500 animate-ping'"></span>
                            <span x-text="!isOnline ? ('Offline' + (antreanJumlah ? ' · ' + antreanJumlah + ' tertunda' : '')) : ('Menyinkronkan ' + antreanJumlah + '...')"></span>
                        </span>
                        <span class="text-xs font-bold sm:font-semibold text-slate-600 uppercase tracking-wide text-center sm:text-right">{{ $examSubjectName }}</span>
                    </div>
                </div>
            </div>

            <!-- Banner Mode Remedial (G18) -->
            <template x-if="isRemedial">
                <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-3 text-xs flex flex-wrap items-center justify-between gap-2">
                    <span><i class="ri ri-information-fill mr-1"></i>Mode Remedial: kerjakan kembali soal yang salah atau kosong. Soal yang sudah benar terkunci.</span>
                    <span class="font-bold" x-text="remedialSummary"></span>
                </div>
            </template>

            <!-- Inner Question Card (berborder halus + garis oranye di atas) -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs relative overflow-hidden">
                <!-- Background watermark card soal -->
                <img src="{{ asset('assets/img/logo-card.png') }}" alt="" aria-hidden="true"
                     class="pointer-events-none select-none absolute inset-0 m-auto w-56 sm:w-72 h-auto opacity-[0.06] z-0"
                     onerror="this.style.display='none'">

                <!-- Orange accent bar top -->
                <div class="h-1 w-full bg-amber-400 relative z-10"></div>

                <!-- Question Body: SELALU 2 kolom dengan tinggi tetap di desktop agar tombol navigasi rata bawah -->
                <div class="relative z-10 grid grid-cols-1 md:grid-cols-2 md:h-[54vh] md:min-h-[380px] divide-y md:divide-y-0 md:divide-x md:divide-dashed divide-slate-200">

                    <!-- Kolom Kiri: Halaman Soal -->
                    <div x-ref="questionPanel" class="p-4 sm:p-6 space-y-4 overflow-y-auto md:h-full">

                <!-- Simulasi interaktif (STEM) -->
                <template x-if="isSafeUrl(currentQuestion.simulation_url)">
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                        <div class="px-3 py-2 text-xs font-bold text-slate-600 border-b border-slate-200 flex items-center gap-2">
                            <i class="ri ri-play-circle-fill text-primary-600"></i> Simulasi Interaktif
                        </div>
                        <iframe :src="currentQuestion.simulation_url"
                                sandbox="allow-scripts allow-same-origin allow-forms"
                                referrerpolicy="no-referrer"
                                class="w-full h-[280px] sm:h-[420px] border-0" loading="lazy" allowfullscreen></iframe>
                    </div>
                </template>

                <!-- Stimulus bersama (item set / AKM) -->
                <template x-if="currentQuestion.stimulus">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 sm:p-5">
                        <div class="mb-2 flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <i class="ri ri-article-line text-blue-600"></i>
                            <span x-text="currentQuestion.has_stimulus_group ? 'Wacana / Stimulus Bersama' : 'Stimulus Soal'"></span>
                        </div>
                        <div class="prose max-w-none text-slate-800 leading-relaxed"
                             :class="{'text-sm': fontSize === 'small', 'text-base': fontSize === 'normal', 'text-lg': fontSize === 'large'}"
                             x-html="sanitizeHtml(currentQuestion.stimulus)">
                        </div>
                    </div>
                </template>

                <!-- Question Text -->
                <div class="prose max-w-none text-slate-800 leading-relaxed"
                     :class="{'text-sm': fontSize === 'small', 'text-base': fontSize === 'normal', 'text-lg': fontSize === 'large'}"
                     x-html="sanitizeHtml(currentQuestion.content || 'Memuat butir soal...')">
                </div>
            </div>

            <!-- Kolom Kanan: Halaman Option / Jawaban -->
            <div x-ref="optionsPanel" class="p-4 sm:p-6 space-y-3 overflow-y-auto md:h-full">

                <!-- Interaktif AKM: Hotspot -->
                <template x-if="currentQuestion.interaction_type === 'hotspot' && currentQuestion.interaction_data">
                    <div class="space-y-3">
                        <p class="text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-100 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                            <i class="ri ri-cursor-line"></i>
                            <span>Klik salah satu area pada gambar di bawah untuk memilih jawaban Anda.</span>
                        </p>
                        <div class="relative inline-block max-w-full overflow-auto rounded-xl border border-slate-200 bg-slate-50">
                            <img :src="currentQuestion.interaction_data.image_url" alt="Hotspot" class="block max-w-none select-none" @click="onHotspotClick($event)">
                            <template x-for="r in (currentQuestion.interaction_data.regions || [])" :key="r.id">
                                <button type="button"
                                        class="absolute rounded border-2 transition-all cursor-pointer flex items-center justify-center"
                                        :class="selectedAnswer === r.id
                                            ? 'border-blue-600 bg-blue-500/25 ring-2 ring-blue-400/60'
                                            : 'border-blue-400/60 border-dashed bg-blue-500/5 hover:border-blue-600 hover:bg-blue-500/15'"
                                        :style="regionStyle(r)"
                                        @click.stop="pilihHotspot(r.id)"
                                        :aria-label="'Pilih area ' + r.id">
                                    <span x-show="selectedAnswer === r.id" class="rounded bg-blue-600 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs" x-text="r.id"></span>
                                </button>
                            </template>
                        </div>
                        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs">
                            <span class="text-slate-600">Area terpilih: <strong class="text-blue-700" x-text="selectedAnswer || 'Belum dipilih'"></strong></span>
                            <button type="button" x-show="selectedAnswer" @click="pilihHotspot('')" class="text-xs font-semibold text-red-600 hover:underline">Reset</button>
                        </div>
                    </div>
                </template>

                <!-- Interaktif AKM: Number Line -->
                <template x-if="currentQuestion.interaction_type === 'numberline' && currentQuestion.interaction_data">
                    <div class="space-y-4">
                        <p class="text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-100 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                            <i class="ri ri-git-commit-line"></i>
                            <span>Geser penanda atau ketik nilai tepat pada garis bilangan di bawah ini.</span>
                        </p>
                        <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-bold text-slate-500 min-w-[28px] text-center" x-text="currentQuestion.interaction_data.min"></span>
                                <input type="range"
                                       :min="currentQuestion.interaction_data.min"
                                       :max="currentQuestion.interaction_data.max"
                                       :step="currentQuestion.interaction_data.step || 1"
                                       :value="textAnswer !== '' ? textAnswer : currentQuestion.interaction_data.min"
                                       @input="textAnswer = $event.target.value; selectedAnswer = $event.target.value; autosave()"
                                       class="flex-1 accent-blue-600 cursor-pointer">
                                <span class="text-xs font-bold text-slate-500 min-w-[28px] text-center" x-text="currentQuestion.interaction_data.max"></span>
                            </div>
                            <div class="flex items-center justify-center gap-2">
                                <label class="text-xs font-semibold text-slate-600">Nilai Jawaban:</label>
                                <input type="number"
                                       :step="currentQuestion.interaction_data.step || 'any'"
                                       :min="currentQuestion.interaction_data.min"
                                       :max="currentQuestion.interaction_data.max"
                                       x-model="textAnswer"
                                       @change="selectedAnswer = textAnswer; autosave()"
                                       class="w-28 text-center border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-bold text-blue-700 focus:border-blue-500 focus:outline-none">
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Answer Options List (Single / Multiple Choice) -->
                <template x-if="!currentQuestion.interaction_type && currentQuestion.options && !currentQuestion.menjodohkan">
                    <div class="space-y-2.5">
                        <template x-if="currentQuestion.type === 'pgk'">
                            <p class="text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-100 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                                <i class="ri ri-checkbox-multiple-line"></i>
                                <span>Pilihan Ganda Kompleks: pilih satu atau lebih jawaban yang benar.</span>
                            </p>
                        </template>
                        <template x-for="(optText, optKey) in currentQuestion.options" :key="optKey">
                            <label class="group flex items-center gap-3.5 p-3.5 sm:p-4 min-h-[52px] rounded-xl border transition-all duration-200 ease-out cursor-pointer select-none shadow-[0_1px_2px_rgba(0,0,0,0.03)] active:scale-[0.995]"
                                   :class="isSelected(optKey) ? 'border-blue-500 bg-blue-50/80 ring-1 ring-blue-500/30 shadow-sm' : 'border-slate-200/90 hover:border-blue-300 bg-white hover:bg-slate-50/80'">
                                <input :type="currentQuestion.type === 'pgk' ? 'checkbox' : 'radio'" 
                                       :name="'soal_' + currentQuestion.id"
                                       :value="optKey"
                                       :checked="isSelected(optKey)"
                                       @change="pilihJawaban(optKey)"
                                       class="sr-only peer">
                                
                                <!-- Checkbox indicator for PG Kompleks (tanpa label huruf A/B/C) -->
                                <template x-if="currentQuestion.type === 'pgk'">
                                    <div class="w-6 h-6 rounded-lg border-2 shrink-0 flex items-center justify-center transition-all duration-200 ease-out peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500/40 peer-focus-visible:ring-offset-2"
                                         :class="isSelected(optKey)
                                             ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-500/30 scale-105'
                                             : 'bg-white border-slate-300 group-hover:border-blue-400 group-hover:bg-blue-50/40'">
                                        <svg class="w-3.5 h-3.5 transition-all duration-200 ease-out"
                                             :class="isSelected(optKey) ? 'scale-100 opacity-100' : 'scale-50 opacity-0'"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </div>
                                </template>

                                <!-- Option Letter Circle (hanya untuk Pilihan Ganda tunggal) -->
                                <template x-if="currentQuestion.type !== 'pgk'">
                                    <div class="w-7 h-7 shrink-0 flex items-center justify-center font-bold text-xs uppercase transition-all rounded-full"
                                         :class="isSelected(optKey)
                                             ? 'bg-blue-600 text-white shadow-xs'
                                             : 'bg-slate-200/80 text-slate-600'">
                                        <span x-text="optKey"></span>
                                    </div>
                                </template>
                                
                                <div class="flex-1 leading-relaxed"
                                     :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}">
                                    <span class="transition-colors duration-150"
                                          :class="isSelected(optKey) ? 'text-slate-900 font-medium' : 'text-slate-700'"
                                          x-html="sanitizeHtml(optText)"></span>
                                </div>
                            </label>
                        </template>
                    </div>
                </template>

                <!-- Menjodohkan -->
                <template x-if="currentQuestion.menjodohkan">
                    <div class="space-y-3">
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

                            <div class="grid grid-cols-2 gap-3 sm:gap-10">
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
                                                     x-html="sanitizeHtml(baris.text)"></div>
                                                <span class="ujian-m-dot-l w-3 h-3 shrink-0 rounded-full transition-transform"
                                                      :class="activeJodohLeft === baris.no ? 'scale-125' : ''"
                                                      :style="'background:' + (barisTerjawab(baris.no) || activeJodohLeft === baris.no ? jodohLineColor(bIdx) : '#cbd5e1')"></span>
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
                                                     ? 'bg-blue-50/50 shadow-sm'
                                                     : 'border-slate-200 bg-white hover:border-blue-400 hover:bg-blue-50/20')
                                                 : (opsiDipakaiJodoh(opsi.kode) ? 'bg-white shadow-sm' : 'border-slate-200 bg-white')"
                                             :style="activeJodohLeft !== null
                                                 ? (isTerpilihJodoh(activeJodohLeft, opsi.kode) ? 'border-color:' + (opsiJodohColor(opsi.kode) || '#2563eb') : '')
                                                 : (opsiJodohColor(opsi.kode) ? 'border-color:' + opsiJodohColor(opsi.kode) : '')">
                                            <span class="ujian-m-dot-r w-3 h-3 shrink-0 rounded-full"
                                                  :style="'background:' + (opsiJodohColor(opsi.kode) || '#cbd5e1')"></span>
                                            <div class="flex-1 text-slate-800 leading-relaxed [&>p]:m-0"
                                                 :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                                 x-html="sanitizeHtml(opsi.text)"></div>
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
                                                <span class="[&>p]:inline [&>p]:m-0" x-html="sanitizeHtml(opsi.text)"></span>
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
                                                         x-html="sanitizeHtml(baris.text)"></div>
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

                <!-- PG Kompleks Benar/Salah -->
                <template x-if="currentQuestion.pgkk">
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-blue-100 bg-blue-50 px-3.5 py-2">
                            <p class="flex items-center gap-1.5 text-xs font-semibold text-blue-700">
                                <i class="ri ri-checkbox-multiple-line"></i>
                                <span>Pilihan Ganda Kompleks: tentukan Benar atau Salah pada setiap pernyataan.</span>
                            </p>
                            <span class="inline-flex items-center rounded-full bg-white border border-blue-200/80 px-2.5 py-0.5 text-[11px] font-bold tabular-nums text-blue-700"
                                  x-text="ringkasanPgkk()"></span>
                        </div>

                        <div class="space-y-2.5">
                            <template x-for="nyata in currentQuestion.pgkk?.pernyataan || []" :key="nyata.kode">
                                <div class="rounded-xl border p-3.5 sm:p-4 transition-all duration-200 ease-out"
                                     :class="isTerpilihPgkk(nyata.kode, 'B')
                                         ? 'border-emerald-200 bg-emerald-50/60 shadow-sm'
                                         : (isTerpilihPgkk(nyata.kode, 'S')
                                             ? 'border-rose-200 bg-rose-50/60 shadow-sm'
                                             : 'border-slate-200/90 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.03)] hover:border-blue-300 hover:bg-slate-50/80')">
                                    <div class="leading-relaxed [&>p]:m-0 transition-colors duration-150"
                                         :class="[
                                             {'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'},
                                             pgkkTerjawab(nyata.kode) ? 'text-slate-900 font-medium' : 'text-slate-700'
                                         ]"
                                         x-html="sanitizeHtml(nyata.teks)"></div>

                                    <div class="mt-3 grid grid-cols-2 gap-2">
                                        <template x-for="nilai in ['B', 'S']" :key="nilai">
                                            <label class="flex items-center justify-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold cursor-pointer select-none transition-all duration-150 active:scale-[0.98]"
                                                   :class="isTerpilihPgkk(nyata.kode, nilai)
                                                       ? (nilai === 'B'
                                                           ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm'
                                                           : 'border-rose-600 bg-rose-600 text-white shadow-sm')
                                                       : (nilai === 'B'
                                                           ? 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700'
                                                           : 'border-slate-200 bg-white text-slate-600 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700')">
                                                <input type="radio"
                                                       :name="'pgkk_' + currentQuestion.id + '_' + nyata.kode"
                                                       :value="nilai"
                                                       :checked="isTerpilihPgkk(nyata.kode, nilai)"
                                                       @change="pilihPgkk(nyata.kode, nilai)"
                                                       class="sr-only peer">
                                                <i class="text-sm leading-none"
                                                   :class="nilai === 'B' ? 'ri ri-check-line' : 'ri ri-close-line'"
                                                   aria-hidden="true"></i>
                                                <span x-text="nilai === 'B' ? 'Benar' : 'Salah'"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- ISIAN / ESAI (di kolom kanan) -->
                {{-- ── ISIAN SINGKAT ── --}}
                <template x-if="!currentQuestion.interaction_type && currentQuestion.id && !currentQuestion.options && !currentQuestion.menjodohkan && !currentQuestion.pgkk && currentQuestion.type === 'isian'">
                    <div class="space-y-2.5">
                        <p class="text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-100 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                            <i class="ri ri-edit-line" aria-hidden="true"></i>
                            <span>Isian Singkat: cukup ketik 1–3 kata kunci jawaban.</span>
                        </p>
                        <div class="rounded-xl border border-slate-200/90 bg-white p-3.5 sm:p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)] space-y-2">
                            <label class="block text-xs font-semibold text-slate-600">Jawaban Anda:</label>
                            <div class="relative">
                                <input type="text"
                                       x-model="textAnswer"
                                       @input.debounce.600ms="simpanTeks()"
                                       @keydown.enter.prevent=""
                                       placeholder="Ketik jawaban singkat..."
                                       autocomplete="off"
                                       :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                       class="w-full px-3.5 py-2.5 pr-16 border border-slate-200/90 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none font-medium text-slate-800 bg-white transition-all">
                                <span x-show="textAnswer && textAnswer.length > 0"
                                      class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 font-medium tabular-nums pointer-events-none"
                                      x-text="textAnswer.length + ' kar'"></span>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- ── ESAI / URAIAN ── --}}
                <template x-if="!currentQuestion.interaction_type && currentQuestion.id && !currentQuestion.options && !currentQuestion.menjodohkan && !currentQuestion.pgkk && currentQuestion.type !== 'isian'">
                    <div class="space-y-2.5">
                        <p class="text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-100 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                            <i class="ri ri-article-line" aria-hidden="true"></i>
                            <span>Esai / Uraian: tuliskan jawaban dengan lengkap dan terstruktur.</span>
                        </p>
                        <div class="rounded-xl border border-slate-200/90 bg-white p-3.5 sm:p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)] space-y-2">
                            <label class="block text-xs font-semibold text-slate-600">Jawaban Anda:</label>
                            <textarea x-model="textAnswer"
                                      @input.debounce.800ms="simpanTeks()"
                                      rows="6"
                                      placeholder="Tuliskan jawaban uraian Anda di sini..."
                                      :class="{'text-xs': fontSize === 'small', 'text-sm': fontSize === 'normal', 'text-base': fontSize === 'large'}"
                                      class="w-full p-3.5 border border-slate-200/90 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-slate-800 leading-relaxed resize-y min-h-[150px] transition-all"></textarea>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Navigation Bar: fixed rapat ke bawah pada mobile, statis di dalam card pada sm+ -->
    <div class="fixed bottom-0 inset-x-0 z-30 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] bg-white/95 backdrop-blur-xs border-t border-slate-200/90 shadow-[0_-4px_12px_rgba(15,23,42,0.06)] sm:static sm:inset-auto sm:z-auto sm:mx-0 sm:px-0 sm:pb-0 sm:mt-5 sm:pt-5 sm:bg-transparent sm:shadow-none flex items-center justify-between gap-2 sm:gap-4">
        <!-- Previous Button -->
        <button type="button" 
                @click="prevQuestion()"
                :disabled="currentIndex === 0"
                class="flex items-center justify-center gap-1.5 bg-[#f45b69] hover:bg-[#e14957] disabled:bg-rose-300 disabled:text-white/80 text-white font-bold px-4 sm:px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px] disabled:cursor-not-allowed">
            <i class="ri ri-arrow-left-s-line text-base"></i>
            <span class="sm:hidden">Kembali</span>
            <span class="hidden sm:inline">Soal sebelumnya</span>
        </button>

        <!-- Toggle Ragu-Ragu Button -->
        <button type="button" 
                @click="toggleRagu()"
                x-show="!isRemedial"
                class="flex items-center justify-center gap-2 font-bold px-5 sm:px-7 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px] bg-[#f99b1c] hover:bg-[#e88b0c] text-white"
                :class="isDoubtful ? 'ring-4 ring-amber-300/70' : ''">
            <span class="w-4 h-4 rounded-sm bg-white flex items-center justify-center shrink-0">
                <i x-show="isDoubtful" class="ri ri-check-line text-[#f99b1c] text-xs font-black leading-none"></i>
            </span>
            <span>Ragu-ragu</span>
        </button>

        <!-- Next or Finish Button -->
        <template x-if="currentIndex < questions.length - 1">
            <button type="button" 
                    @click="nextQuestion()"
                    class="flex items-center justify-center gap-1.5 bg-primary-500 hover:bg-primary-600 text-white font-bold px-4 sm:px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px]">
                <span class="sm:hidden">Lanjut</span>
                <span class="hidden sm:inline">Soal Berikutnya</span>
                <i class="ri ri-arrow-right-s-line text-base"></i>
            </button>
        </template>

        <template x-if="currentIndex === questions.length - 1">
            <button type="button"
                    @click="finishStep = 1; modalFinishOpen = true"
                    :disabled="!bisaSelesai()"
                    :title="bisaSelesai() ? '' : 'Tombol aktif dalam ' + formatTungguMinimal()"
                    class="flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 sm:px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-sm transition-all min-h-[42px] disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-emerald-600">
                <i class="ri" :class="bisaSelesai() ? 'ri-checkbox-circle-fill' : 'ri-time-line'"></i>
                <span x-text="isRemedial ? 'Selesai Remedial' : @json(!empty($stageInfo['has_next_stage']) ? 'Lanjut ke ' . $stageInfo['next_stage_title'] : 'Selesai Ujian')"></span>
                <span x-show="!bisaSelesai()"
                      x-text="formatTungguMinimal()"
                      class="rounded-full bg-white/25 px-2 py-0.5 font-mono text-[11px] font-extrabold tabular-nums leading-none"></span>
            </button>
        </template>
    </div>
        </div>
    </div> <!-- End Outer Exam Card -->

    <!-- Modal INFO SOAL -->
    <div x-show="modalInfoOpen" x-cloak
         x-transition.opacity.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         @click.self="modalInfoOpen = false"
         @keydown.escape.window="modalInfoOpen = false">
        <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-slate-200/90 overflow-hidden"
             x-transition.scale.95.duration.200ms>
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50/60">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-primary-50 border border-primary-100 text-primary-700 flex items-center justify-center shrink-0">
                        <i class="ri ri-information-fill text-lg"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm sm:text-base leading-tight">Informasi Soal &amp; Peserta</h3>
                        <p class="text-[11px] text-slate-400 font-medium mt-0.5">
                            Soal ke-<span class="font-bold text-slate-600 tabular-nums" x-text="currentIndex + 1">1</span> dari <span class="font-bold text-slate-600 tabular-nums" x-text="questions.length">0</span> butir
                        </p>
                    </div>
                </div>
                <button type="button" @click="modalInfoOpen = false" aria-label="Tutup info soal"
                        class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-500 hover:text-slate-700 flex items-center justify-center text-lg transition cursor-pointer">
                    <i class="ri ri-close-line"></i>
                </button>
            </div>

            <div class="p-5 space-y-4 text-xs">
                {{-- Ringkasan Progres 3 Kartu --}}
                <div class="space-y-2.5">
                    <div class="grid grid-cols-3 gap-2.5 text-center">
                        <div class="rounded-xl bg-emerald-50/80 border border-emerald-200/70 px-2.5 py-2.5">
                            <span class="block text-[11px] font-semibold text-emerald-700/80">Terjawab</span>
                            <span class="text-lg font-extrabold text-emerald-600 tabular-nums leading-tight mt-0.5 block" x-text="countAnswered()">0</span>
                        </div>
                        <div class="rounded-xl bg-amber-50/80 border border-amber-200/70 px-2.5 py-2.5">
                            <span class="block text-[11px] font-semibold text-amber-700/80">Ragu-ragu</span>
                            <span class="text-lg font-extrabold text-amber-500 tabular-nums leading-tight mt-0.5 block" x-text="countDoubtful()">0</span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-2.5 py-2.5">
                            <span class="block text-[11px] font-semibold text-slate-500">Belum</span>
                            <span class="text-lg font-extrabold text-slate-600 tabular-nums leading-tight mt-0.5 block" x-text="questions.length - countAnswered()">0</span>
                        </div>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden" role="progressbar" :aria-valuenow="countAnswered()" :aria-valuemax="questions.length">
                        <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                             :style="'width:' + (questions.length > 0 ? Math.round((countAnswered() / questions.length) * 100) : 0) + '%'"></div>
                    </div>
                </div>

                {{-- Detail Paket & Peserta --}}
                <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/70 space-y-2.5">
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Mata Pelajaran</span>
                        <span class="font-bold text-slate-800 text-right leading-snug">{{ $examSubjectName }}</span>
                    </div>
                    @if($examBank?->code)
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Kode Paket</span>
                        <span class="font-mono font-bold text-slate-700 bg-white border border-slate-200/90 px-2 py-0.5 rounded-md text-[11px]">{{ $examBank->code }}</span>
                    </div>
                    @endif
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Tipe Soal Aktif</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200/80 font-bold text-blue-700 text-[11px]"
                              x-text="currentQuestion.menjodohkan ? 'Menjodohkan' : (currentQuestion.pgkk ? 'Benar / Salah' : (currentQuestion.type === 'pgk' ? 'PG Kompleks' : (currentQuestion.options ? 'Pilihan Ganda' : (currentQuestion.type === 'isian' ? 'Isian Singkat' : 'Esai / Uraian'))))"></span>
                    </div>
                    @if($examStudent)
                    <div class="pt-2.5 border-t border-slate-200/80 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500 shrink-0">Peserta</span>
                            <span class="font-bold text-slate-800 text-right uppercase leading-snug">{{ $examStudent->name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500 shrink-0">NISN / Kelas</span>
                            <span class="font-semibold text-slate-700 tabular-nums">{{ $examStudent->nisn ?? '-' }} &bull; {{ $examStudent->classroom?->name ?? '-' }}</span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Daftar Nomor Soal (Palette — persis referensi) -->
    <div x-show="paletteOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         @click.self="paletteOpen = false">
        <div class="bg-white rounded-2xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <!-- Modal Header -->
            <div class="flex items-center justify-between px-6 pt-4 pb-2">
                <h3 class="font-bold text-slate-800 text-base">Daftar Nomor Soal</h3>
                <button type="button"
                        @click="paletteOpen = false"
                        aria-label="Tutup daftar soal"
                        class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 flex items-center justify-center text-xl transition">
                    <i class="ri ri-close-line"></i>
                </button>
            </div>

            <!-- Number Grid — 10 columns, persis referensi -->
            <div class="px-6 pt-2.5 pb-4 overflow-y-auto max-h-[60vh]">
                <div class="grid grid-cols-5 sm:grid-cols-10 gap-2.5">
                    <template x-for="(qId, idx) in questions" :key="qId">
                        <button type="button"
                                @click="jumpTo(idx); paletteOpen = false"
                                class="relative h-11 rounded-lg font-bold text-sm flex items-center justify-center transition-all border-2"
                                :class="getPaletteClass(idx, qId)">
                            <span x-text="idx + 1"></span>
                            <!-- Badge bulat hitam di sudut kanan atas -->
                            <span x-show="userAnswers[qId] && hasAnswerValue(userAnswers[qId].answer)"
                                  class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-slate-900 text-white text-[9px] font-bold flex items-center justify-center leading-none shadow-xs"
                                  x-text="getPaletteBadge(qId)">
                            </span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Legend di tengah bawah -->
            <div class="px-6 pb-5 pt-2 flex items-center justify-center">
                <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-white border border-slate-300 inline-block"></span>
                        <span>Belum</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-emerald-500 inline-block"></span>
                        <span>Jawab</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-amber-400 inline-block"></span>
                        <span>Ragu</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-primary-500 inline-block"></span>
                        <span>Aktif</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Selesai Ujian -->
    <div x-show="modalFinishOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-xl border border-slate-100" @click.away="modalFinishOpen = false; finishStep = 1">
            {{-- Langkah 1: ringkasan hasil & peringatan soal kosong --}}
            <div x-show="finishStep === 1" class="space-y-4">
            <div class="text-center space-y-2">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                    <i class="ri ri-question-fill"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-900" x-text="isRemedial ? 'Konfirmasi Selesai Remedial' : 'Konfirmasi Selesai'"></h3>
                <p class="text-xs text-slate-500" x-text="isRemedial
                    ? 'Nilai Anda akan dihitung ulang setelah remedial selesai. Pastikan seluruh soal remedial telah dijawab.'
                    : @json(!empty($stageInfo['has_next_stage']) ? 'Bagian ini akan ditutup dan Anda akan melanjutkan ke ' . $stageInfo['next_stage_title'] . ' dengan waktu terpisah.' : 'Apakah Anda yakin ingin mengakhiri ujian ini? Pastikan seluruh soal telah dijawab.')"></p>
            </div>

            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 flex justify-around gap-2 text-center text-xs">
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
                    <span class="text-base font-bold" :class="questions.length - countAnswered() > 0 ? 'text-red-500' : 'text-slate-400'" x-text="questions.length - countAnswered()">0</span>
                </div>
                <div>
                    <span class="block text-slate-400">Sisa Waktu</span>
                    <span class="text-base font-bold text-emerald-600" x-text="formatTime(remainingSeconds)">00:00</span>
                </div>
            </div>

            {{-- Rekomendasi pengecekan ulang: soal kosong & waktu menipis --}}
            <div x-show="questions.length - countAnswered() > 0" x-cloak
                 class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800 flex items-start gap-2">
                <i class="ri ri-error-warning-line text-amber-500 text-base mt-0.5 shrink-0"></i>
                <span x-text="'Masih ada ' + (questions.length - countAnswered()) + ' soal yang belum dijawab. Disarankan periksa kembali sebelum mengakhiri — jawaban kosong bernilai nol.'"></span>
            </div>
            <div x-show="!isRemedial && remainingSeconds > 0 && remainingSeconds <= 300" x-cloak
                 class="bg-red-50 border border-red-200 rounded-xl p-3 text-xs text-red-700 flex items-start gap-2">
                <i class="ri ri-time-line text-red-500 text-base mt-0.5 shrink-0"></i>
                <span>Waktu tersisa lima menit atau kurang. Segera periksa jawaban Anda.</span>
            </div>
            <div x-show="!isRemedial && !bisaSelesai()" x-cloak
                 class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-blue-800 flex items-start gap-2">
                <i class="ri ri-time-line text-blue-500 text-base mt-0.5 shrink-0"></i>
                <span>Ujian ini memiliki durasi minimal pengerjaan soal. Anda dapat mengakhiri setelah kurang lebih <strong x-text="menitTungguMinimal()"></strong> menit lagi.</span>
            </div>

            <div class="flex flex-col gap-2 pt-1">
                <div class="flex gap-2">
                    <button type="button" @click="modalFinishOpen = false" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs">
                        Periksa Kembali
                    </button>
                    <button type="button" @click="finishStep = 2" :disabled="!isRemedial && !bisaSelesai()"
                            class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-500/20 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-emerald-600">
                        <span x-text="isRemedial ? 'Lanjutkan Konfirmasi' : 'Lanjutkan Konfirmasi'"></span>
                    </button>
                </div>
                <button type="button" x-show="questions.length - countAnswered() > 0" x-cloak
                        @click="tinjauSoalBelum()"
                        class="w-full bg-white hover:bg-amber-50 border border-amber-300 text-amber-700 font-bold py-2 rounded-xl text-xs flex items-center justify-center gap-1.5 transition">
                    <i class="ri ri-focus-3-line"></i>
                    <span x-text="'Tinjau ' + (questions.length - countAnswered()) + ' Soal Belum Dijawab'"></span>
                </button>
            </div>
            </div>

            {{-- Langkah 2: konfirmasi akhir dua kali (gaya ANBK/AKM) --}}
            <div x-show="finishStep === 2" x-cloak class="space-y-4">
                <div class="text-center space-y-2">
                    <div class="w-12 h-12 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto text-2xl font-bold">
                        <i class="ri ri-alarm-warning-fill"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900" x-text="isRemedial ? 'Akhiri Remedial?' : 'Akhiri Ujian?'"></h3>
                    <p class="text-xs text-slate-500">Ini adalah konfirmasi terakhir. Setelah dikonfirmasi, sesi
                        <span x-text="isRemedial ? 'remedial' : 'ujian'"></span> akan dikumpulkan dan
                        <span class="font-bold text-red-600">tidak dapat dilanjutkan kembali</span>.</p>
                </div>

                <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 grid grid-cols-3 gap-2 text-center text-xs">
                    <div>
                        <span class="block text-slate-400">Terjawab</span>
                        <span class="text-base font-bold text-blue-600" x-text="countAnswered()">0</span>
                    </div>
                    <div>
                        <span class="block text-slate-400">Belum</span>
                        <span class="text-base font-bold" :class="questions.length - countAnswered() > 0 ? 'text-red-500' : 'text-slate-400'" x-text="questions.length - countAnswered()">0</span>
                    </div>
                    <div>
                        <span class="block text-slate-400">Sisa Waktu</span>
                        <span class="text-base font-bold text-emerald-600" x-text="formatTime(remainingSeconds)">00:00</span>
                    </div>
                </div>

                <div x-show="questions.length - countAnswered() > 0" x-cloak
                     class="bg-red-50 border border-red-200 rounded-xl p-3 text-xs text-red-700 flex items-start gap-2">
                    <i class="ri ri-error-warning-line text-red-500 text-base mt-0.5 shrink-0"></i>
                    <span x-text="'HATI-HATI: ' + (questions.length - countAnswered()) + ' soal masih kosong dan akan bernilai nol.'"></span>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="finishStep = 1" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs">
                        Kembali &amp; Periksa
                    </button>
                    <button type="button" @click="selesaiUjian()" :disabled="finishing || (!isRemedial && !bisaSelesai())" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-2.5 rounded-xl text-xs flex items-center justify-center gap-1.5 shadow-md shadow-red-500/20 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-red-600">
                        <span x-text="finishing ? 'Menyimpan...' : 'Ya, Akhiri Ujian'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Sesi dikunci pengawas/system: tidak ada jalan keluar selain menghubungi pengawas. --}}
    <div x-show="modalBlockedOpen" x-cloak
         x-transition.opacity.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
            <div class="p-5 sm:p-6 space-y-4">
                <div class="text-center space-y-2">
                    <div class="w-14 h-14 bg-rose-50 border border-rose-200/80 text-rose-600 rounded-2xl flex items-center justify-center mx-auto text-2xl shadow-xs">
                        <i class="ri ri-lock-2-fill"></i>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                        Menunggu Pengawas
                    </span>
                    <h3 class="text-lg font-extrabold text-slate-900">Sesi Ujian Terkunci</h3>
                </div>

                <div class="rounded-xl bg-rose-50/80 border border-rose-200/80 px-3.5 py-3 text-xs text-rose-800 text-center font-medium leading-relaxed"
                     x-text="blockedMessage"></div>

                {{-- Ringkasan keamanan jawaban & sisa waktu --}}
                <div class="grid grid-cols-2 gap-2.5 text-center">
                    <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 px-3 py-2.5">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-emerald-700/80">Jawaban Aman</span>
                        <span class="text-sm font-extrabold text-emerald-700 tabular-nums mt-0.5 block">
                            <span x-text="countAnswered()">0</span>/<span x-text="questions.length">0</span> soal
                        </span>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2.5">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Sisa Waktu</span>
                        <span class="text-sm font-extrabold text-slate-700 font-mono tabular-nums mt-0.5 block"
                              x-text="formatTime(remainingSeconds)">00:00:00</span>
                    </div>
                </div>

                {{-- Langkah tindak lanjut --}}
                <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 p-3.5 text-[11px] text-slate-600 space-y-1.5">
                    <p class="font-bold text-slate-700 flex items-center gap-1.5">
                        <i class="ri ri-shield-check-fill text-emerald-600 text-sm"></i>
                        Langkah untuk melanjutkan:
                    </p>
                    <ul class="space-y-1 pl-5 list-disc text-slate-500 leading-relaxed">
                        <li>Hubungi <strong class="text-slate-700">pengawas ruang</strong> untuk membuka kunci sesi Anda.</li>
                        <li>Jawaban yang sudah tersimpan tetap aman di server.</li>
                        <li>Layar otomatis terbuka setelah dibuka kunci, atau tekan tombol di bawah.</li>
                    </ul>
                </div>

                <div class="space-y-2 pt-1">
                    <button type="button" @click="cekStatusManual()" :disabled="checkingStatus"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition disabled:opacity-60 cursor-pointer">
                        <i class="ri ri-refresh-line text-sm" :class="checkingStatus ? 'animate-spin' : ''"></i>
                        <span x-text="checkingStatus ? 'Memeriksa Status...' : 'Periksa Status Sesi'"></span>
                    </button>
                    <p x-show="blockedCheckNote" x-cloak class="text-[11px] text-center font-medium text-amber-600" x-text="blockedCheckNote"></p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function ujianSiswa() {
        return {
            attemptId: {{ $attempt->id }},
            attemptNumber: {{ (int) ($attempt->attempt_number ?? 1) }},
            sessionToken: @json($attempt->session_token),
            isRemedial: {{ ($isRemedial ?? false) ? 'true' : 'false' }},
            remedialItems: {}, // peta soal remedial: { questionId: {content, options, saved_answer, editable} }
            remedialSummary: '',
            remainingSeconds: {{ (int) ($examRemainingSeconds ?? (($isRemedial ?? false) ? $attempt->getRemedialRemainingSeconds() : $attempt->getRemainingSeconds())) }},
            minAnswerSeconds: {{ ($isRemedial ?? false) ? 0 : (int) ($attempt->examSchedule?->min_answer_minutes ?? 0) * 60 }},
            elapsedSeconds: {{ (int) ($examElapsedSeconds ?? ($attempt->started_at ? max(0, (int) $attempt->started_at->diffInSeconds(now(), false)) : 0)) }},
            questions: @json($examQuestionIds ?? ($attempt->question_order_seed ?? [])),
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
            modalInfoOpen: false,
            modalFinishOpen: false,
            finishStep: 1,
            modalBlockedOpen: false,
            blockedMessage: '',
            checkingStatus: false,
            blockedCheckNote: '',
            timerInterval: null,
            retryInterval: null,
            statusInterval: null,
            finishing: false,
            isOnline: navigator.onLine,
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,
            // Jadwal dapat mematikan penilaian pelanggaran; jejak aktivitas tetap dikirim.
            monitorPelanggaran: {{ ($attempt->examSchedule?->monitor_pelanggaran ?? true) ? 'true' : 'false' }},
            userAnswers: @json($savedAnswersMap ?? []), // Cache map: { questionId: { answer: ..., is_doubtful: ... } }
            questionCache: {}, // Cache butir soal yang sudah dimuat agar navigasi ulang instan
            prefetchingIds: {}, // Penanda prefetch berjalan agar tidak ganda
            lastViolationAt: 0, // Cooldown anti-double-fire (visibilitychange + blur)
            antreanSimpan: {}, // { questionId: payload } — dipertahankan sampai server menerima
            antreanVersi: {}, // penghitung per soal; objek Alpine terbungkus Proxy sehingga identitas tidak bisa dipakai
            sedangSinkron: false,

            isSafeUrl(url) {
                if (typeof url !== 'string') return false;
                const trimmed = url.trim();
                if (!trimmed) return false;
                if (trimmed.startsWith('/') && !trimmed.startsWith('//')) return true;
                try {
                    const parsed = new URL(trimmed, window.location.origin);
                    return parsed.protocol === 'http:' || parsed.protocol === 'https:';
                } catch (e) {
                    return false;
                }
            },

            sanitizeHtml(html) {
                if (html === null || html === undefined) return '';
                const raw = String(html);
                if (!raw || (!raw.includes('<') && !raw.includes('>'))) return raw;

                const template = document.createElement('template');
                template.innerHTML = raw;

                template.content.querySelectorAll('script, iframe, object, embed, base, meta, link').forEach(el => el.remove());

                template.content.querySelectorAll('*').forEach(el => {
                    for (const attr of Array.from(el.attributes)) {
                        const name = attr.name.toLowerCase();
                        const val = (attr.value || '').trim().toLowerCase();
                        if (name.startsWith('on')) {
                            el.removeAttribute(attr.name);
                        } else if ((name === 'href' || name === 'src' || name === 'xlink:href') &&
                            (val.startsWith('javascript:') || val.startsWith('vbscript:') || val.startsWith('data:text/html'))) {
                            el.removeAttribute(attr.name);
                        }
                    }
                });

                return template.innerHTML;
            },

            syncRemainingSeconds(serverSeconds) {
                if (this.isRemedial || typeof serverSeconds !== 'number' || Number.isNaN(serverSeconds)) return;
                this.remainingSeconds = Math.max(0, Math.floor(serverSeconds));
            },

            // Durasi minimal pengerjaan soal: tombol Selesai terkunci sampai
            // elapsed mencapai ambang — atau otomatis terbuka saat waktu habis.
            bisaSelesai() {
                if (this.isRemedial || this.minAnswerSeconds <= 0) return true;
                return this.elapsedSeconds >= this.minAnswerSeconds || this.remainingSeconds <= 0;
            },

            menitTungguMinimal() {
                return Math.max(0, Math.ceil((this.minAnswerSeconds - this.elapsedSeconds) / 60));
            },

            detikTungguMinimal() {
                return Math.max(0, Math.ceil(this.minAnswerSeconds - this.elapsedSeconds));
            },

            formatTungguMinimal() {
                const total = this.detikTungguMinimal();
                const h = Math.floor(total / 3600);
                const m = Math.floor((total % 3600) / 60);
                const s = total % 60;
                const pad = n => String(n).padStart(2, '0');
                return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
            },

            renderMath() {
                this.$nextTick(() => {
                    if (!window.renderMathInElement) return;
                    const targets = [this.$refs.questionPanel, this.$refs.optionsPanel].filter(Boolean);
                    if (targets.length === 0) return;
                    const opts = {
                        delimiters: [
                            {left: '$$', right: '$$', display: true},
                            {left: '$', right: '$', display: false}
                        ]
                    };
                    targets.forEach(el => window.renderMathInElement(el, opts));
                });
            },

            get antreanJumlah() {
                return Object.keys(this.antreanSimpan).length;
            },

            get kunciAntrean() {
                return 'cbt-antrean-' + this.attemptId + '-v' + this.attemptNumber;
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
                    localStorage.removeItem('cbt-antrean-' + this.attemptId);
                } catch (e) {}
            },

            async initExam() {
                // Nonaktifkan navigasi Back browser selama sesi ujian berlangsung
                if (window.history && window.history.pushState) {
                    window.history.pushState({ examLock: true }, '', window.location.href);
                    window.addEventListener('popstate', () => {
                        window.history.pushState({ examLock: true }, '', window.location.href);
                    });
                }
                window.addEventListener('pageshow', (event) => {
                    if (event.persisted) {
                        window.location.reload();
                    }
                });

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

                // Polling status attempt: aksi pengawas (blokir, paksa selesai,
                // ulang ujian, reset waktu) harus terasa tanpa menunggu autosave gagal.
                this.statusInterval = setInterval(() => this.pollAttemptStatus(), 20000);

                window.addEventListener('cbt:fullscreen-timeout-blocked', (e) => {
                    if (this.timerInterval) {
                        clearInterval(this.timerInterval);
                        this.timerInterval = null;
                    }
                    this.blockedMessage = e?.detail?.message || 'Sesi ujian Anda otomatis diblokir karena tidak kembali ke mode layar penuh dalam 15 detik. Hubungi pengawas ruang.';
                    this.modalFinishOpen = false;
                    this.modalBlockedOpen = true;
                });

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

                    this.userAnswers = {};
                    data.data.questions.forEach(q => {
                        this.remedialItems[q.id] = q;
                        if (q.editable) {
                            this.userAnswers[q.id] = { answer: q.saved_answer ?? null, is_doubtful: false };
                        }
                    });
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
                    this.elapsedSeconds++;
                    if (this.remainingSeconds > 0) {
                        this.remainingSeconds--;
                    } else {
                        clearInterval(this.timerInterval);
                        if (this.isRemedial) {
                            cbtAlert('Waktu remedial telah habis! Sistem akan menutup sesi remedial Anda.', { title: 'Waktu Habis', icon: 'warning' }).then(() => {
                                window.location.href = `/cbt/hasil/${this.attemptId}`;
                            });
                        } else {
                            cbtAlert('Waktu ujian telah habis! Sistem akan menyelesaikan pengerjaan Anda.', { title: 'Waktu Habis', icon: 'warning' }).then(async () => {
                                const ok = await this.selesaiUjian(true);
                                if (!ok) {
                                    // Timer sudah mati — jangan biarkan siswa terjebak di
                                    // layar ujian. Auto-close server menjamin hasil tetap
                                    // terbentuk untuk attempt in_progress yang kedaluwarsa.
                                    await cbtAlert('Finalisasi otomatis gagal dikirim. Anda akan diarahkan ke halaman hasil — nilai tetap diproses server.', { title: 'Finalisasi', icon: 'warning' });
                                    window.location.href = `/cbt/hasil/${this.attemptId}`;
                                }
                            });
                        }
                    }
                }, 1000);
            },

            // Polling status attempt dari server (otoritatif) — sinkronkan sisa
            // waktu dan arahkan keluar saat sesi ditutup/diblokir/dreset pengawas.
            async pollAttemptStatus() {
                try {
                    const res = await fetch(`/cbt/attempts/${this.attemptId}/status`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Exam-Token': this.sessionToken ?? ''
                        }
                    });
                    // Token sesi dirotasi pengawas (Reset Izin): muat ulang agar
                    // token baru ter-render dari server.
                    if (res.status === 403) {
                        window.location.reload();
                        return;
                    }
                    if (!res.ok) return;
                    const data = await res.json().catch(() => null);
                    if (!data || !data.success) return;

                    const st = data.data || {};
                    const stopPolling = () => {
                        if (this.timerInterval) {
                            clearInterval(this.timerInterval);
                            this.timerInterval = null;
                        }
                        if (this.statusInterval) {
                            clearInterval(this.statusInterval);
                            this.statusInterval = null;
                        }
                    };

                    if (this.isRemedial) {
                        if (!st.is_remedial_open) {
                            stopPolling();
                            window.location.href = `/cbt/hasil/${this.attemptId}`;
                        }
                        return;
                    }

                    this.syncRemainingSeconds(st.remaining_seconds);

                    if (st.status === 'completed') {
                        stopPolling();
                        this.hapusAntreanLokal();
                        window.location.href = `/cbt/hasil/${this.attemptId}`;
                        return;
                    }
                    if (st.status === 'blocked') {
                        // Hentikan countdown saat terkunci, tetapi pertahankan statusInterval
                        // agar layar otomatis pulih saat pengawas menekan Buka Kunci.
                        if (this.timerInterval) {
                            clearInterval(this.timerInterval);
                            this.timerInterval = null;
                        }
                        window.__cbtExamBlocked = true;
                        document.dispatchEvent(new CustomEvent('cbt:exam-blocked-changed'));
                        this.blockedMessage = 'Sesi ujian Anda dikunci oleh pengawas. Hubungi pengawas ruang.';
                        this.modalFinishOpen = false;
                        this.modalBlockedOpen = true;
                        return;
                    }
                    if (st.status === 'in_progress' && this.modalBlockedOpen) {
                        window.__cbtExamBlocked = false;
                        document.dispatchEvent(new CustomEvent('cbt:exam-blocked-changed'));
                        this.modalBlockedOpen = false;
                        this.blockedMessage = '';
                        this.blockedCheckNote = '';
                        if (!this.timerInterval) {
                            this.startTimer();
                        }
                        return;
                    }
                    if (st.status === 'not_started' || st.status === 'reset') {
                        // Ulang ujian: attempt kembali ke awal — bersihkan antrean lokal
                        // agar jawaban lama tidak terbawa ke ujian baru, lalu kembali ke jadwal.
                        stopPolling();
                        this.hapusAntreanLokal();
                        window.location.href = '/cbt/siswa/jadwal';
                    }
                } catch (e) {}
            },

            async cekStatusManual() {
                if (this.checkingStatus) return;
                this.checkingStatus = true;
                this.blockedCheckNote = '';
                try {
                    await this.pollAttemptStatus();
                    if (this.modalBlockedOpen) {
                        this.blockedCheckNote = 'Sesi masih terkunci. Tunggu pengawas membuka kunci.';
                    }
                } finally {
                    this.checkingStatus = false;
                }
            },

            formatTime(seconds) {
                const h = Math.floor(seconds / 3600);
                const m = Math.floor((seconds % 3600) / 60);
                const s = seconds % 60;
                return [h, m, s].map(v => v < 10 ? '0' + v : v).join(':');
            },

            applyLoadedQuestion(qData) {
                const isTeks = qData.type === 'isian' || qData.type === 'esai';
                const normalizedOptions = (!isTeks && qData.options && typeof qData.options === 'object' && Object.keys(qData.options).length > 0)
                    ? qData.options
                    : null;
                this.currentQuestion = { ...qData, options: normalizedOptions };
                this.srAnnouncement = 'Soal nomor ' + (qData.number || '') + ' dimuat.';
                const localState = this.userAnswers[qData.id];
                this.selectedAnswer = localState ? localState.answer : qData.saved_answer;
                this.textAnswer = (this.selectedAnswer !== null && this.selectedAnswer !== undefined && typeof this.selectedAnswer !== 'object')
                    ? String(this.selectedAnswer)
                    : '';
                this.isiJodohDariJawaban();
                this.isiPgkkDariJawaban();
                this.isDoubtful = localState ? Boolean(localState.is_doubtful) : Boolean(qData.is_doubtful);

                if (!localState) {
                    this.userAnswers[qData.id] = {
                        answer: this.selectedAnswer,
                        is_doubtful: this.isDoubtful
                    };
                }

                this.renderMath();
            },

            async prefetchNextQuestion() {
                if (this.isRemedial || !navigator.onLine) return;
                const nextId = this.questions[this.currentIndex + 1];
                if (!nextId || this.questionCache[nextId] || this.prefetchingIds[nextId]) return;

                this.prefetchingIds[nextId] = true;
                try {
                    const res = await fetch(`/cbt/attempts/${this.attemptId}/questions/${nextId}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Exam-Token': this.sessionToken ?? ''
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.success && data.data) {
                        this.questionCache[nextId] = data.data;
                    }
                } catch (e) {
                    // Prefetch bersifat opsional; abaikan jika gagal
                } finally {
                    delete this.prefetchingIds[nextId];
                }
            },

            async loadQuestion(questionId) {
                // Mode remedial: data soal sudah lengkap dari /cbt/remedial/questions
                // (attempt berstatus completed sehingga endpoint soal normal tidak berlaku).
                if (this.isRemedial) {
                    const q = this.remedialItems[questionId];
                    if (!q) return;

                    const localState = this.userAnswers[questionId];
                    this.currentQuestion = {
                        id: q.id,
                        type: q.type,
                        number: q.number,
                        stimulus: q.stimulus || null,
                        simulation_url: q.simulation_url || null,
                        interaction_type: q.interaction_type || null,
                        interaction_data: q.interaction_data || null,
                        content: q.content,
                        options: (q.type !== 'isian' && q.type !== 'esai' && q.options && Object.keys(q.options).length > 0) ? q.options : null,
                        menjodohkan: q.menjodohkan || null,
                        pgkk: q.pgkk || null,
                    };
                    this.selectedAnswer = localState ? localState.answer : (q.saved_answer ?? null);
                    this.textAnswer = (this.selectedAnswer !== null && this.selectedAnswer !== undefined && typeof this.selectedAnswer !== 'object')
                        ? String(this.selectedAnswer)
                        : '';
                    this.isiJodohDariJawaban();
                    this.isiPgkkDariJawaban();
                    this.isDoubtful = false;

                    this.renderMath();
                    return;
                }

                if (this.questionCache[questionId]) {
                    this.applyLoadedQuestion(this.questionCache[questionId]);
                    this.prefetchNextQuestion();
                    return;
                }

                try {
                    const res = await fetch(`/cbt/attempts/${this.attemptId}/questions/${questionId}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Exam-Token': this.sessionToken ?? ''
                        }
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        const msg = (data && data.message) ? data.message : 'Gagal memuat butir soal. Periksa koneksi Anda.';
                        cbtAlert(msg, { title: 'Gagal Memuat Soal', icon: 'warning' });
                        return;
                    }

                    this.questionCache[questionId] = data.data;
                    this.syncRemainingSeconds(data.data.remaining_seconds);
                    this.applyLoadedQuestion(data.data);
                    this.prefetchNextQuestion();
                } catch (e) {
                    console.error('Error fetching question:', e);
                    cbtAlert('Koneksi terputus saat memuat soal. Coba klik soal kembali.', { title: 'Koneksi Terputus', icon: 'error' });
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

            kodeDariTeks(teks) {
                const pool = this.currentQuestion.menjodohkan?.pool || [];
                const found = pool.find(o => o.text === teks);
                return found ? found.kode : null;
            },

            // Jawaban tersimpan dipetakan server ke kode huruf tampilan; jika soal dimuat
            // ulang dari cache/antrean lokal, prioritaskan this.selectedAnswer agar pasangan
            // yang baru diisi tidak hilang saat kembali ke soal ini.
            isiJodohDariJawaban() {
                const m = this.currentQuestion.menjodohkan;
                this.jodohJawaban = {};
                this.activeJodohLeft = null;
                if (!m) return;

                if (this.selectedAnswer && typeof this.selectedAnswer === 'object' && this.selectedAnswer.jawaban) {
                    Object.entries(this.selectedAnswer.jawaban).forEach(([no, teks]) => {
                        if (Array.isArray(teks)) {
                            const kodes = teks.map(t => this.kodeDariTeks(t)).filter(Boolean);
                            if (kodes.length > 0) this.jodohJawaban[no] = kodes;
                        } else if (teks) {
                            const kode = this.kodeDariTeks(teks);
                            if (kode) this.jodohJawaban[no] = kode;
                        }
                    });
                } else {
                    Object.entries(m.terpilih || {}).forEach(([no, kode]) => {
                        this.jodohJawaban[no] = Array.isArray(kode) ? [...kode] : kode;
                    });
                }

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

            opsiJodohColor(kode) {
                const rows = this.currentQuestion.menjodohkan?.rows || [];
                for (let i = 0; i < rows.length; i++) {
                    if (this.isTerpilihJodoh(rows[i].no, kode)) {
                        return this.jodohLineColor(i);
                    }
                }
                return null;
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
                    if (this.currentQuestion.menjodohkan) {
                        const copy = { ...(this.currentQuestion.menjodohkan.terpilih || {}) };
                        delete copy[nomor];
                        this.currentQuestion.menjodohkan.terpilih = copy;
                    }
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

                if (this.currentQuestion.menjodohkan) {
                    const syncTerpilih = {};
                    Object.entries(this.jodohJawaban).forEach(([k, v]) => {
                        if (Array.isArray(v) ? v.length > 0 : Boolean(v)) {
                            syncTerpilih[k] = Array.isArray(v) ? [...v] : v;
                        }
                    });
                    this.currentQuestion.menjodohkan.terpilih = syncTerpilih;
                }

                this.selectedAnswer = this.bentukJawabanJodoh();
                this.$nextTick(() => this.drawUjianMatchingLines());
                await this.autosave();
            },

            /* ---------- PG Kompleks Benar/Salah (paritas CI4: tiap pernyataan B|S) ---------- */

            // Jawaban tersimpan dipetakan server ke huruf pernyataan; jika soal dimuat
            // ulang dari cache/antrean lokal, prioritaskan this.selectedAnswer.
            isiPgkkDariJawaban() {
                this.pgkkJawaban = {};
                const m = this.currentQuestion.pgkk;
                if (!m) return;

                if (this.selectedAnswer && typeof this.selectedAnswer === 'object' && !Array.isArray(this.selectedAnswer)) {
                    Object.entries(this.selectedAnswer).forEach(([huruf, nilai]) => {
                        if (nilai === 'B' || nilai === 'S') this.pgkkJawaban[huruf] = nilai;
                    });
                } else {
                    Object.entries(m.terpilih || {}).forEach(([huruf, nilai]) => {
                        this.pgkkJawaban[huruf] = nilai;
                    });
                }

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
                const qId = this.currentQuestion.id;
                if (!qId) return;

                this.isDoubtful = !this.isDoubtful;
                if (!this.userAnswers[qId]) {
                    this.userAnswers[qId] = { answer: this.selectedAnswer ?? null, is_doubtful: this.isDoubtful };
                } else {
                    this.userAnswers[qId].is_doubtful = this.isDoubtful;
                }

                if (!navigator.onLine) {
                    await this.autosave();
                    return;
                }

                try {
                    const res = await fetch("{{ route('cbt.toggle_ragu') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            attempt_id: this.attemptId,
                            question_id: qId,
                            is_doubtful: this.isDoubtful,
                            session_token: this.sessionToken
                        })
                    });
                    if (!res.ok) {
                        await this.autosave();
                    }
                } catch (e) {
                    await this.autosave();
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
                    try {
                        const data = await res.json();
                        if (data?.data?.remaining_seconds !== undefined) {
                            this.syncRemainingSeconds(data.data.remaining_seconds);
                        }
                    } catch (err) {}
                    return { sementara: false, sukses: true };
                }
                if (res.status === 403) {
                    // Token dirotasi pengawas (Reset Izin / Ulang Ujian): tahan antrean
                    // dan sinkronkan status segera tanpa membuang jawaban lokal.
                    this.pollAttemptStatus();
                    return { sementara: true, alasan: 'sesi dirotasi' };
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

            async kirimBatch(items) {
                let res;
                try {
                    res = await fetch("{{ route('cbt.save_answers_batch') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            attempt_id: this.attemptId,
                            session_token: this.sessionToken,
                            answers: items.map(it => ({
                                question_id: it.question_id,
                                answer: it.answer,
                                is_doubtful: it.is_doubtful
                            }))
                        })
                    });
                } catch (err) {
                    return { sementara: true, alasan: 'jaringan' };
                }

                if (res.ok) {
                    let data = {};
                    try { data = (await res.json())?.data || {}; } catch (err) {}
                    if (data.remaining_seconds !== undefined) {
                        this.syncRemainingSeconds(data.remaining_seconds);
                    }
                    return { sementara: false, sukses: true, data };
                }
                if (res.status === 403) {
                    // Token dirotasi pengawas (Reset Izin / Ulang Ujian): tahan antrean
                    // dan sinkronkan status segera tanpa membuang jawaban lokal.
                    this.pollAttemptStatus();
                    return { sementara: true, alasan: 'sesi dirotasi' };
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

            // Mode lama: satu POST per butir — dipakai remedial yang volumenya kecil.
            async _flushAntreanPerSoal(ids) {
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
            },

            // Mode batch: seluruh antrean dikirim per 50 butir per request — flush
            // offline 50 jawaban menjadi 1 request, bukan 50.
            async _flushAntreanBatch(ids) {
                const BATCH_SIZE = 50;
                for (let i = 0; i < ids.length; i += BATCH_SIZE) {
                    const chunk = ids.slice(i, i + BATCH_SIZE);
                    const items = [];
                    for (const qId of chunk) {
                        const payload = this.antreanSimpan[qId];
                        if (!payload) {
                            continue;
                        }
                        items.push({
                            question_id: parseInt(qId, 10),
                            answer: payload.answer,
                            is_doubtful: payload.is_doubtful,
                            _qId: qId,
                            _versi: this.antreanVersi[qId]
                        });
                    }
                    if (items.length === 0) {
                        continue;
                    }

                    const hasil = await this.kirimBatch(items);
                    if (hasil.sukses) {
                        const data = hasil.data || {};
                        const savedSet = new Set((data.saved || []).map(Number));
                        const failedSet = new Set(Object.keys(data.failed || {}).map(Number));
                        for (const it of items) {
                            // Jangan hapus bila siswa sudah mengetik versi lebih baru.
                            if (this.antreanVersi[it._qId] !== it._versi) {
                                continue;
                            }
                            if (savedSet.has(it.question_id) || failedSet.has(it.question_id)) {
                                delete this.antreanSimpan[it._qId];
                                delete this.antreanVersi[it._qId];
                            }
                        }
                        continue;
                    }
                    if (hasil.sementara) {
                        break;
                    }
                    // Penolakan level-attempt (sesi tutup/diblokir) — buang yang terkirim,
                    // paritas dengan perilaku mode per-soal.
                    for (const it of items) {
                        if (this.antreanVersi[it._qId] === it._versi) {
                            console.error('Jawaban soal ' + it._qId + ' ditolak server:', hasil.alasan);
                            delete this.antreanSimpan[it._qId];
                            delete this.antreanVersi[it._qId];
                        }
                    }
                }
            },

            async flushAntrean() {
                if (this.sedangSinkron || !navigator.onLine) {
                    return;
                }
                this.sedangSinkron = true;
                try {
                    const ids = Object.keys(this.antreanSimpan);
                    if (this.isRemedial) {
                        await this._flushAntreanPerSoal(ids);
                    } else {
                        await this._flushAntreanBatch(ids);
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

            hasAnswerValue(ans) {
                if (ans === null || ans === undefined || ans === '') return false;
                if (Array.isArray(ans)) return ans.length > 0;
                if (typeof ans === 'object') return Object.keys(ans).length > 0;
                return true;
            },

            getPaletteClass(idx, qId) {
                const isCurrent = idx === this.currentIndex;
                const cached = this.userAnswers[qId];
                const hasAnswer = cached && this.hasAnswerValue(cached.answer);

                if (isCurrent) {
                    return 'border-primary-500 bg-primary-500 text-white ring-2 ring-primary-300 shadow-sm';
                }
                if (cached && cached.is_doubtful) {
                    return 'bg-amber-400 text-white border-amber-500';
                }
                if (hasAnswer) {
                    return 'bg-emerald-500 text-white border-emerald-500';
                }
                return 'bg-white text-amber-600 border-amber-300 hover:bg-amber-50';
            },

            getPaletteBadge(qId) {
                const ans = this.userAnswers[qId]?.answer;
                if (!this.hasAnswerValue(ans)) return '';
                if (Array.isArray(ans)) {
                    return '✓';
                }
                if (typeof ans === 'object') {
                    return '✓';
                }
                const str = String(ans).trim();
                if (/^[A-Ea-e]$/.test(str)) {
                    return str.toUpperCase();
                }
                return '✓';
            },

            countAnswered() {
                return Object.values(this.userAnswers).filter(item => item && this.hasAnswerValue(item.answer)).length;
            },

            countDoubtful() {
                return Object.values(this.userAnswers).filter(item => item && item.is_doubtful).length;
            },

            // Indeks soal pertama yang belum punya jawaban — dipakai modal
            // konfirmasi untuk "Tinjau soal belum dijawab".
            firstUnansweredIndex() {
                return this.questions.findIndex(qId => {
                    const cached = this.userAnswers[qId];
                    return !(cached && this.hasAnswerValue(cached.answer));
                });
            },

            async tinjauSoalBelum() {
                this.modalFinishOpen = false;
                const idx = this.firstUnansweredIndex();
                if (idx >= 0) {
                    await this.jumpTo(idx);
                }
            },

            async logViolation(eventType) {
                // Jadwal yang mematikan pemantauan tidak perlu di-bommi laporan.
                if (!this.monitorPelanggaran) return;
                // Cegah double-fire ketika visibilitychange & window.blur terpicu bersamaan
                const now = Date.now();
                if (now - this.lastViolationAt < 600) return;
                this.lastViolationAt = now;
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
                        window.__cbtExamBlocked = true;
                        document.dispatchEvent(new CustomEvent('cbt:exam-blocked-changed'));
                        this.blockedMessage = d.message || 'Sesi ujian terkunci. Hubungi pengawas ruang.';
                        if (this.timerInterval) {
                            clearInterval(this.timerInterval);
                            this.timerInterval = null;
                        }
                        this.modalFinishOpen = false;
                        this.modalBlockedOpen = true;
                    }
                } catch (e) {}
            },

            async selesaiUjian(autoSubmit = false) {
                this.finishing = true;
                try {
                    if (!autoSubmit && !this.isRemedial && !this.bisaSelesai()) {
                        await cbtAlert('Ujian belum mencapai durasi minimal pengerjaan soal. Sisa waktu tunggu ±' + this.menitTungguMinimal() + ' menit.', { title: 'Durasi Minimal', icon: 'warning' });
                        return false;
                    }
                    // Jawaban yang tertunda harus dicoba dulu; bila masih offline,
                    // server toh akan menolak finalisasi dan siswa diberi tahu.
                    // Mode otomatis (waktu habis): tetap lanjut — antrean yang gagal
                    // kirim tidak akan pernah berhasil selama siswa dibiarkan di sini.
                    await this.flushAntrean();
                    if (this.antreanJumlah > 0 && !autoSubmit) {
                        await cbtAlert('Masih ada ' + this.antreanJumlah + ' jawaban yang belum terkirim. Sambungkan internet lalu coba selesaikan lagi.', { title: 'Jawaban Belum Terkirim', icon: 'warning' });
                        return false;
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
                            window.location.replace(data.data.redirect || `/cbt/hasil/${this.attemptId}`);
                            return true;
                        }
                        await cbtAlert(data.message || 'Gagal menyelesaikan remedial.', { title: 'Gagal', icon: 'error' });
                        return false;
                    }

                    const res = await fetch(`/cbt/attempts/${this.attemptId}/finish`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Exam-Token': this.sessionToken ?? '',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.hapusAntreanLokal();
                        window.location.replace(data.data?.redirect || "{{ route('cbt.view_hasil_aktif') }}");
                        return true;
                    }
                    await cbtAlert(data.message || 'Gagal menyelesaikan ujian.', { title: 'Gagal', icon: 'error' });
                    return false;
                } catch (err) {
                    await cbtAlert('Gagal menghubungi server. Periksa koneksi internet Anda.', { title: 'Koneksi Terputus', icon: 'error' });
                    return false;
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
    })();
</script>
@endif

@if (!($isRemedial ?? false) && ($attempt->examSchedule?->require_fullscreen ?? true))
<script>
    // Auto fullscreen saat masuk /cbt/ujian & pemaksaan layar penuh (Desktop, Android, iOS, ExamBrowser)
    // dengan batas waktu hitung mundur 15 detik sebelum ujian diblokir otomatis saat keluar.
    (function () {
        const FS_TIMEOUT_SECONDS = 15;
        const attemptId = {{ $attempt->id }};
        const sessionToken = @json($attempt->session_token);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const blockUrl = @json(route('cbt.fullscreen_timeout_block', ['attemptId' => $attempt->id]));

        const ua = navigator.userAgent || '';
        const isIOS = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isExamBrowser = Boolean(
            window.isExamBrowser ||
            window.TKA_EXAM_BROWSER ||
            window.EXAM_BROWSER ||
            window.exambrowser ||
            window.Exambro ||
            window.Android ||
            /TKAExamBrowser|TKA-Exam|ExamBrowser|Exambro|CandyExam|Electron|SafeExamBrowser|\bSEB\b/i.test(ua)
        );
        const isStandalone = Boolean(
            isExamBrowser ||
            (window.matchMedia && (window.matchMedia('(display-mode: fullscreen)').matches || window.matchMedia('(display-mode: standalone)').matches)) ||
            window.navigator.standalone === true
        );

        let fullscreenApiBlockedByBrowser = false;
        let hasEnteredFullscreen = false;
        let mobileResumeRequired = false;
        let countdownSeconds = FS_TIMEOUT_SECONDS;
        let countdownTimer = null;
        let blockingInProgress = false;

        function supportsFullscreenApi() {
            if (isIOS || isExamBrowser) return false;
            const el = document.documentElement;
            const hasMethod = Boolean(
                el.requestFullscreen || el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen
            );
            const enabled = document.fullscreenEnabled ?? document.webkitFullscreenEnabled ?? document.mozFullScreenEnabled ?? document.msFullscreenEnabled;
            return hasMethod && enabled !== false;
        }

        function isFullscreen() {
            if (isStandalone) return true;
            return Boolean(
                document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.mozFullScreenElement ||
                document.msFullscreenElement
            );
        }

        function updateCountdownUi() {
            const boxEl = document.getElementById('fs-lock-countdown-box');
            const countEl = document.getElementById('fs-lock-countdown');
            const barEl = document.getElementById('fs-lock-progress');
            if (countEl) countEl.textContent = String(countdownSeconds);
            if (barEl) barEl.style.width = Math.max(0, Math.round((countdownSeconds / FS_TIMEOUT_SECONDS) * 100)) + '%';
            if (boxEl) {
                if (countdownTimer) {
                    boxEl.classList.remove('hidden');
                } else {
                    boxEl.classList.add('hidden');
                }
            }
        }

        function stopCountdown() {
            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
            countdownSeconds = FS_TIMEOUT_SECONDS;
            updateCountdownUi();
        }

        function triggerTimeoutBlock() {
            if (blockingInProgress || window.__cbtExamBlocked) return;
            blockingInProgress = true;
            stopCountdown();

            const overlay = document.getElementById('fullscreen-lock-overlay');
            if (overlay) overlay.classList.add('hidden');

            fetch(blockUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Exam-Token': sessionToken ?? '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ attempt_id: attemptId })
            })
                .then(function (r) { return r.json().catch(function () { return {}; }); })
                .then(function (data) {
                    window.__cbtExamBlocked = true;
                    window.dispatchEvent(new CustomEvent('cbt:fullscreen-timeout-blocked', {
                        detail: { message: data?.message }
                    }));
                })
                .catch(function () {
                    window.__cbtExamBlocked = true;
                    window.dispatchEvent(new CustomEvent('cbt:fullscreen-timeout-blocked', {
                        detail: { message: 'Sesi ujian Anda otomatis diblokir karena tidak kembali ke mode layar penuh dalam 15 detik. Hubungi pengawas ruang.' }
                    }));
                });
        }

        function startCountdownIfNeeded() {
            if (countdownTimer || blockingInProgress || window.__cbtExamBlocked) return;
            countdownSeconds = FS_TIMEOUT_SECONDS;
            countdownTimer = setInterval(function () {
                if (window.__cbtExamBlocked) {
                    stopCountdown();
                    return;
                }
                countdownSeconds--;
                updateCountdownUi();
                if (countdownSeconds <= 0) {
                    triggerTimeoutBlock();
                }
            }, 1000);
            updateCountdownUi();
        }

        function requestFullscreenMode(fromUserGesture) {
            if (!supportsFullscreenApi() || isStandalone) {
                return Promise.resolve(false);
            }
            const el = document.documentElement;
            try {
                if (el.requestFullscreen) {
                    return el.requestFullscreen({ navigationUI: 'hide' })
                        .then(function () { return true; })
                        .catch(function () {
                            return el.requestFullscreen()
                                .then(function () { return true; })
                                .catch(function () {
                                    if (fromUserGesture) fullscreenApiBlockedByBrowser = true;
                                    return false;
                                });
                        });
                }
                const fn = el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen;
                if (fn) {
                    fn.call(el);
                    return Promise.resolve(true);
                }
            } catch (e) {
                if (fromUserGesture) fullscreenApiBlockedByBrowser = true;
            }
            return Promise.resolve(false);
        }

        function syncFullscreenOverlay() {
            const overlay = document.getElementById('fullscreen-lock-overlay');
            const titleEl = document.getElementById('fs-lock-title');
            const descEl = document.getElementById('fs-lock-desc');
            const btnTextEl = document.getElementById('fs-lock-btn-text');
            if (!overlay) return;

            if (window.__cbtExamBlocked) {
                stopCountdown();
                overlay.classList.add('hidden');
                return;
            }

            const useFullscreenGuard = supportsFullscreenApi() && !isStandalone && !fullscreenApiBlockedByBrowser;

            if (useFullscreenGuard) {
                if (isFullscreen()) {
                    hasEnteredFullscreen = true;
                    stopCountdown();
                    overlay.classList.add('hidden');
                } else {
                    if (titleEl) titleEl.textContent = 'Mode Layar Penuh Wajib';
                    if (descEl) {
                        descEl.textContent = hasEnteredFullscreen
                            ? 'Anda keluar dari layar penuh. Ketuk tombol di bawah untuk kembali ke layar penuh sebelum waktu habis.'
                            : 'Ujian dikerjakan dalam mode layar penuh. Ketuk tombol di bawah untuk masuk ke layar penuh dan mulai mengerjakan.';
                    }
                    if (btnTextEl) btnTextEl.textContent = 'Masuk Layar Penuh & Lanjutkan';
                    overlay.classList.remove('hidden');
                    // Hitung mundur 15 detik hanya berjalan setelah siswa pernah masuk layar penuh
                    // lalu keluar, agar tidak memblokir siswa saat halaman baru selesai dimuat.
                    if (hasEnteredFullscreen) {
                        startCountdownIfNeeded();
                    } else {
                        stopCountdown();
                    }
                }
                return;
            }

            // Fallback khusus iOS / ExamBrowser / Standalone PWA / WebView tanpa Fullscreen API:
            // paksa konfirmasi kembali jika siswa terdeteksi berpindah aplikasi/tab.
            if (mobileResumeRequired) {
                if (titleEl) titleEl.textContent = 'Kembali ke Layar Ujian';
                if (descEl) descEl.textContent = 'Anda terdeteksi meninggalkan layar ujian. Ketuk tombol di bawah untuk melanjutkan sebelum waktu habis.';
                if (btnTextEl) btnTextEl.textContent = 'Lanjutkan Ujian';
                overlay.classList.remove('hidden');
                startCountdownIfNeeded();
            } else {
                stopCountdown();
                overlay.classList.add('hidden');
            }
        }

        window.cbtMasukLayarPenuh = function () {
            if (window.__cbtExamBlocked) return;
            mobileResumeRequired = false;
            if (isIOS || isExamBrowser || isStandalone) {
                if (isIOS) window.scrollTo(0, 1);
                stopCountdown();
                syncFullscreenOverlay();
                return;
            }
            requestFullscreenMode(true).then(function () {
                setTimeout(function () {
                    // Tangkap silent failure pada WebView/browser yang tidak me-reject Promise
                    // namun tetap tidak mengaktifkan document.fullscreenElement setelah user gesture.
                    if (!isFullscreen()) {
                        fullscreenApiBlockedByBrowser = true;
                    }
                    syncFullscreenOverlay();
                }, 150);
            });
        };

        document.addEventListener('fullscreenchange', syncFullscreenOverlay);
        document.addEventListener('webkitfullscreenchange', syncFullscreenOverlay);
        document.addEventListener('mozfullscreenchange', syncFullscreenOverlay);
        document.addEventListener('MSFullscreenChange', syncFullscreenOverlay);
        document.addEventListener('cbt:exam-blocked-changed', syncFullscreenOverlay);

        // Deteksi perpindahan aplikasi/tab di iOS, ExamBrowser, & mobile WebView
        document.addEventListener('visibilitychange', function () {
            if (document.hidden && !window.__cbtExamBlocked && (!supportsFullscreenApi() || isStandalone || fullscreenApiBlockedByBrowser)) {
                mobileResumeRequired = true;
                syncFullscreenOverlay();
            }
        });

        window.addEventListener('load', function () {
            if (isIOS || isExamBrowser || isStandalone) {
                if (isIOS) window.scrollTo(0, 1);
                return;
            }
            requestFullscreenMode(false).finally(function () {
                setTimeout(syncFullscreenOverlay, 250);
            });
        });
    })();
</script>

<div id="fullscreen-lock-overlay" class="hidden fixed inset-0 z-[9990] bg-slate-900/90 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="fs-lock-title">
    <div class="bg-white rounded-2xl p-6 max-w-md w-full text-center shadow-2xl border border-slate-200 space-y-4">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center text-3xl">
            <i class="ri ri-fullscreen-line"></i>
        </div>
        <div class="space-y-1.5">
            <h3 id="fs-lock-title" class="text-lg font-extrabold text-slate-800">Mode Layar Penuh Wajib</h3>
            <p id="fs-lock-desc" class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Ujian harus dikerjakan dalam mode layar penuh. Ketuk tombol di bawah untuk masuk ke layar penuh sebelum waktu habis.
            </p>
        </div>
        <div id="fs-lock-countdown-box" class="hidden rounded-xl bg-rose-50 border border-rose-200/80 px-4 py-3 space-y-2">
            <div class="flex items-center justify-between text-xs font-bold text-rose-700">
                <span>Batas waktu kembali</span>
                <span class="font-mono text-base tabular-nums"><span id="fs-lock-countdown">15</span> detik</span>
            </div>
            <div class="h-2 w-full rounded-full bg-rose-200/70 overflow-hidden">
                <div id="fs-lock-progress" class="h-full rounded-full bg-rose-600 transition-all duration-1000 ease-linear" style="width:100%"></div>
            </div>
            <p class="text-[11px] text-rose-600/90 font-medium">Ujian akan otomatis diblokir jika waktu habis.</p>
        </div>
        <button type="button" onclick="window.cbtMasukLayarPenuh()"
                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold text-sm shadow-md shadow-blue-500/20 transition cursor-pointer">
            <i class="ri ri-fullscreen-line text-base"></i>
            <span id="fs-lock-btn-text">Masuk Layar Penuh &amp; Lanjutkan</span>
        </button>
    </div>
</div>
@endif
@endpush
@endsection
