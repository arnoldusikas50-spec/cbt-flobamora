@extends('layouts.cbt_student')

@php
    $bank = $activeSection->questionBank;
    $kategoriLabel = \App\Support\SurveiDimensi::labelKategori($bank?->kategori_bank);
    $dimensiMap = \App\Support\SurveiDimensi::dimensiUntuk((string) ($bank?->kategori_bank ?? ''));
    $itemsJson = $surveyQuestions->values()->map(function ($q, $idx) use ($dimensiMap, $savedSurveyAnswers) {
        return [
            'id' => (int) $q->id,
            'index' => $idx + 1,
            'type' => $q->question_type?->value ?? 'likert',
            'dimensi' => $dimensiMap[$q->dimensi_survei] ?? 'Refleksi',
            'content' => (string) $q->content,
            'options' => $q->opsiSurveiNormal(),
            'answer' => (string) ($savedSurveyAnswers[$q->id] ?? ''),
        ];
    });
@endphp

@section('title'){{ $kategoriLabel }} — {{ $attempt->examSchedule?->title }}@endsection

@section('content')
<div class="mx-auto max-w-4xl space-y-4 px-2 sm:px-0" x-data="surveiRunner()" x-init="init()">
    {{-- Banner Informatif & Timer Independen --}}
    <div class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                    <i class="ri-survey-line"></i>
                    <span>{{ $kategoriLabel }}</span>
                </div>
                <h1 class="mt-2 text-lg font-extrabold text-slate-900 sm:text-xl">
                    {{ $bank?->labelTampil() ?? 'Survei Reflektif' }}
                </h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Jawaban Anda bersifat reflektif dan <strong>tidak memiliki nilai benar atau salah</strong>, serta tidak memengaruhi nilai ujian utama.
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-center">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Sisa Waktu Bagian</div>
                    <div class="font-mono text-xl font-extrabold tabular-nums"
                         :class="remainingSeconds < 180 ? 'text-rose-600' : 'text-emerald-700'"
                         x-text="formatTimer(remainingSeconds)"></div>
                </div>
            </div>
        </div>

        {{-- Progress Rangkaian Bagian --}}
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 text-xs">
            @foreach ($allSections as $secIdx => $sec)
                @php
                    $isCurrent = $sec->id === $activeSection->id;
                    $isDone = $sec->status === 'completed';
                    $labelSec = $sec->isMainExam()
                        ? ($attempt->examSchedule?->title ?? 'Ujian Utama')
                        : ($sec->questionBank?->kategori_bank === 'sulingjar' ? 'Sulingjar' : 'Survei Karakter');
                @endphp
                <div class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold
                    {{ $isCurrent ? 'bg-emerald-600 text-white' : ($isDone ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500') }}">
                    <i class="{{ $isDone ? 'ri-checkbox-circle-fill' : ($isCurrent ? 'ri-loader-4-line' : 'ri-time-line') }}"></i>
                    <span>Bagian {{ $secIdx + 1 }}: {{ $labelSec }} ({{ $sec->allocated_duration_minutes }}m)</span>
                </div>
            @endforeach
        </div>

        {{-- Progress Bar Pengisian --}}
        <div class="mt-3">
            <div class="mb-1 flex items-center justify-between text-[11px] font-semibold text-slate-600">
                <span>Progres Pengisian</span>
                <span x-text="answeredCount + ' / ' + items.length + ' pernyataan'"></span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                     :style="'width: ' + progressPercent + '%'"></div>
            </div>
        </div>
    </div>

    {{-- Kartu Pernyataan Aktif --}}
    <template x-if="currentItem">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                    Pernyataan <span x-text="currentItem.index"></span> dari <span x-text="items.length"></span>
                </span>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-200"
                      x-text="currentItem.dimensi"></span>
            </div>

            <div class="prose max-w-none text-base font-medium leading-relaxed text-slate-800 sm:text-lg"
                 x-html="currentItem.content"></div>

            {{-- Pilihan Skala Ramah Sentuh (Urutan Tetap / Tidak Diacak) --}}
            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <template x-for="opt in currentItem.options" :key="opt.kode">
                    <button type="button"
                            @click="pilihJawaban(opt.kode)"
                            class="flex items-center gap-3 rounded-xl border-2 p-4 text-left transition active:scale-[0.99]"
                            :class="currentItem.answer === opt.kode
                                ? 'border-emerald-500 bg-emerald-50 text-emerald-900 shadow-xs'
                                : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:bg-slate-50'">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold"
                              :class="currentItem.answer === opt.kode
                                  ? 'border-emerald-600 bg-emerald-600 text-white'
                                  : 'border-slate-300 text-slate-500'"
                              x-text="opt.kode"></span>
                        <span class="text-sm font-semibold" x-text="opt.label"></span>
                    </button>
                </template>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <button type="button"
                        @click="prev()"
                        :disabled="currentIndex === 0"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 disabled:opacity-40">
                    <i class="ri-arrow-left-line"></i> Sebelumnya
                </button>

                <span class="text-[11px] font-medium text-slate-400" x-text="saveStatus"></span>

                <template x-if="currentIndex < items.length - 1">
                    <button type="button"
                            @click="next()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800">
                        Berikutnya <i class="ri-arrow-right-line"></i>
                    </button>
                </template>

                <template x-if="currentIndex === items.length - 1">
                    <button type="button"
                            @click="selesaikanBagian()"
                            :disabled="finishing"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60">
                        <span x-text="finishing ? 'Memproses...' : @json($nextSection ? 'Selesai & Lanjut Bagian Berikutnya' : 'Selesaikan Survei')"></span>
                        <i class="ri-arrow-right-line"></i>
                    </button>
                </template>
            </div>
        </div>
    </template>

    {{-- Navigasi Cepat Nomor --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">Daftar Pernyataan</div>
        <div class="flex flex-wrap gap-1.5">
            <template x-for="(it, i) in items" :key="it.id">
                <button type="button"
                        @click="currentIndex = i"
                        class="h-8 w-8 rounded-lg text-xs font-bold transition"
                        :class="i === currentIndex
                            ? 'bg-slate-900 text-white ring-2 ring-emerald-400'
                            : (it.answer ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200')"
                        x-text="it.index"></button>
            </template>
        </div>
    </div>
</div>

<script>
function surveiRunner() {
    const saveUrl = @json(route('cbt.answers.save'));
    const finishSectionUrl = @json(route('cbt.finish_section', ['attemptId' => $attempt->id]));
    const attemptId = {{ (int) $attempt->id }};
    const sectionId = {{ (int) $activeSection->id }};
    const sessionToken = @json($attempt->session_token);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    return {
        items: @json($itemsJson),
        currentIndex: 0,
        remainingSeconds: {{ (int) $remainingSeconds }},
        saveStatus: '',
        finishing: false,
        timerId: null,

        get currentItem() {
            return this.items[this.currentIndex] || null;
        },
        get answeredCount() {
            return this.items.filter(i => i.answer && i.answer !== '').length;
        },
        get progressPercent() {
            return this.items.length ? Math.round((this.answeredCount / this.items.length) * 100) : 0;
        },

        init() {
            this.timerId = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(this.timerId);
                    this.selesaikanBagian(true);
                }
            }, 1000);
        },

        formatTimer(sec) {
            const s = Math.max(0, Number(sec) || 0);
            const m = Math.floor(s / 60);
            const r = s % 60;
            return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
        },

        async pilihJawaban(kode) {
            if (!this.currentItem) return;
            this.currentItem.answer = kode;
            this.saveStatus = 'Menyimpan...';
            try {
                const res = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Exam-Token': sessionToken || ''
                    },
                    body: JSON.stringify({
                        attempt_id: attemptId,
                        question_id: this.currentItem.id,
                        answer: kode,
                        session_token: sessionToken
                    })
                });
                this.saveStatus = res.ok ? 'Tersimpan otomatis ✓' : 'Gagal menyimpan';
            } catch (e) {
                this.saveStatus = 'Koneksi terputus, coba lagi';
            }
        },

        prev() {
            if (this.currentIndex > 0) this.currentIndex--;
        },

        next() {
            if (this.currentIndex < this.items.length - 1) this.currentIndex++;
        },

        async selesaikanBagian(auto = false) {
            if (this.finishing) return;
            if (!auto && this.answeredCount < this.items.length) {
                const ok = confirm(`Masih ada ${this.items.length - this.answeredCount} pernyataan belum diisi. Lanjutkan ke bagian berikutnya?`);
                if (!ok) return;
            }
            this.finishing = true;
            try {
                const res = await fetch(finishSectionUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Exam-Token': sessionToken || ''
                    },
                    body: JSON.stringify({
                        section_id: sectionId,
                        session_token: sessionToken
                    })
                });
                const json = await res.json();
                if (res.ok && json.data?.redirect) {
                    window.location.href = json.data.redirect;
                } else {
                    alert(json.message || 'Gagal melanjutkan ke bagian berikutnya.');
                    this.finishing = false;
                }
            } catch (e) {
                alert('Terjadi kesalahan jaringan.');
                this.finishing = false;
            }
        }
    };
}
</script>
@endsection
