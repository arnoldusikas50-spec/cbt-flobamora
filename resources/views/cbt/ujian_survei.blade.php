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
            'saveState' => !empty($savedSurveyAnswers[$q->id]) ? 'saved' : 'idle', // idle|saving|saved|failed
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
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-center"
                     :class="remainingSeconds < 180 ? 'border-rose-300 bg-rose-50' : ''">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Sisa Waktu Bagian</div>
                    <div class="font-mono text-xl font-extrabold tabular-nums"
                         :class="remainingSeconds < 180 ? 'text-rose-600' : 'text-emerald-700'"
                         x-text="formatTimer(remainingSeconds)"></div>
                </div>
            </div>
        </div>

        {{-- Progress Rangkaian Stage --}}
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
            <div class="mb-1 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-slate-600">
                <span>Progres Pengisian</span>
                <div class="flex items-center gap-3">
                    <span x-show="failedCount > 0" x-cloak class="inline-flex items-center gap-1 font-bold text-rose-600">
                        <i class="ri-wifi-off-line"></i>
                        <span x-text="failedCount + ' belum terkirim'"></span>
                    </span>
                    <button type="button" x-show="failedCount > 0" x-cloak @click="retryFailed()"
                            class="rounded-md bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-rose-700">
                        Kirim Ulang
                    </button>
                    <span x-text="answeredCount + ' / ' + items.length + ' pernyataan'"></span>
                </div>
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
                <div class="flex items-center gap-2">
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-slate-500">
                        <input type="checkbox" x-model="autoNext" class="h-3.5 w-3.5 rounded border-slate-300 accent-emerald-600">
                        <span>Lanjut otomatis</span>
                    </label>
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-200"
                          x-text="currentItem.dimensi"></span>
                </div>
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
                                ? (currentItem.saveState === 'failed'
                                    ? 'border-amber-400 bg-amber-50 text-amber-900 shadow-xs'
                                    : 'border-emerald-500 bg-emerald-50 text-emerald-900 shadow-xs')
                                : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:bg-slate-50'">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold"
                              :class="currentItem.answer === opt.kode
                                  ? (currentItem.saveState === 'failed'
                                      ? 'border-amber-500 bg-amber-500 text-white'
                                      : 'border-emerald-600 bg-emerald-600 text-white')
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

                <span class="text-[11px] font-medium"
                      :class="saveStatusTone === 'error' ? 'text-rose-600' : (saveStatusTone === 'ok' ? 'text-emerald-600' : 'text-slate-400')"
                      x-text="saveStatus"></span>

                <template x-if="currentIndex < items.length - 1">
                    <button type="button"
                            @click="next()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800">
                        Berikutnya <i class="ri-arrow-right-line"></i>
                    </button>
                </template>

                <template x-if="currentIndex === items.length - 1">
                    <button type="button"
                            @click="bukaKonfirmasiSelesai()"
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
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Daftar Pernyataan</span>
            <button type="button"
                    x-show="unansweredCount > 0"
                    @click="lompatKeKosong()"
                    class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200 hover:bg-amber-100">
                <i class="ri-skip-forward-line"></i>
                <span x-text="'Lompat ke Belum Diisi (' + unansweredCount + ')'"></span>
            </button>
        </div>
        <div class="flex flex-wrap gap-1.5">
            <template x-for="(it, i) in items" :key="it.id">
                <button type="button"
                        @click="currentIndex = i"
                        class="h-8 w-8 rounded-lg text-xs font-bold transition"
                        :class="i === currentIndex
                            ? 'bg-slate-900 text-white ring-2 ring-emerald-400'
                            : (it.saveState === 'failed'
                                ? 'bg-amber-400 text-amber-950'
                                : (it.answer ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'))"
                        x-text="it.index"></button>
            </template>
        </div>
    </div>

    {{-- Modal Konfirmasi Selesai Bagian (Menggantikan confirm() native) --}}
    <div x-show="confirmModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl border border-slate-100 bg-white p-5 shadow-2xl"
             @click.away="confirmModalOpen = false">
            <div class="text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full text-2xl"
                     :class="(failedCount > 0 || unansweredCount > 0) ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600'">
                    <i :class="(failedCount > 0 || unansweredCount > 0) ? 'ri-error-warning-fill' : 'ri-checkbox-circle-fill'"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">
                    {{ $nextSection ? 'Lanjut ke Bagian Berikutnya?' : 'Selesaikan Survei?' }}
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    <template x-if="failedCount > 0">
                        <span class="font-semibold text-rose-600" x-text="'Ada ' + failedCount + ' jawaban belum terkirim ke server. Kirim ulang terlebih dahulu sebelum melanjutkan.'"></span>
                    </template>
                    <template x-if="failedCount === 0 && unansweredCount > 0">
                        <span x-text="'Masih ada ' + unansweredCount + ' pernyataan yang belum diisi. Anda dapat melengkapinya atau langsung melanjutkan.'"></span>
                    </template>
                    <template x-if="failedCount === 0 && unansweredCount === 0">
                        <span>Seluruh pernyataan telah terisi dan tersimpan.</span>
                    </template>
                </p>
            </div>

            <div class="mt-4 flex justify-around rounded-xl border border-slate-100 bg-slate-50 p-3 text-center text-xs">
                <div>
                    <span class="block text-slate-400">Terisi</span>
                    <span class="text-base font-extrabold text-emerald-600" x-text="answeredCount"></span>
                </div>
                <div>
                    <span class="block text-slate-400">Belum Diisi</span>
                    <span class="text-base font-extrabold text-slate-700" x-text="unansweredCount"></span>
                </div>
                <div x-show="failedCount > 0">
                    <span class="block text-rose-400">Gagal Kirim</span>
                    <span class="text-base font-extrabold text-rose-600" x-text="failedCount"></span>
                </div>
            </div>

            <p x-show="modalError" x-cloak class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700" x-text="modalError"></p>

            <div class="mt-5 flex items-center gap-2">
                <button type="button" @click="confirmModalOpen = false"
                        class="flex-1 rounded-xl border border-slate-200 bg-white py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    Kembali
                </button>
                <button type="button" x-show="failedCount > 0" @click="retryFailed()"
                        class="flex-1 rounded-xl bg-amber-500 py-2.5 text-xs font-bold text-white hover:bg-amber-600">
                    Kirim Ulang
                </button>
                <button type="button" x-show="failedCount === 0" @click="selesaikanBagian(false)" :disabled="finishing || (wajibSelesai && unansweredCount > 0)"
                        class="flex-1 rounded-xl bg-emerald-600 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <span x-text="finishing ? 'Memproses...' : ((wajibSelesai && unansweredCount > 0) ? 'Lengkapi Semua Dulu' : @json($nextSection ? 'Lanjut Sekarang' : 'Ya, Selesai'))"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function surveiRunner() {
    const saveUrl = @json(route('cbt.answers.save'));
    const statusUrl = @json(route('cbt.attempt_status', ['attemptId' => $attempt->id]));
    const finishSectionUrl = @json(route('cbt.finish_section', ['attemptId' => $attempt->id]));
    const jadwalUrl = @json(route('cbt.siswa.jadwal'));
    const hasilUrl = @json(route('cbt.view_hasil', ['attemptId' => $attempt->id]));
    const attemptId = {{ (int) $attempt->id }};
    const sectionId = {{ (int) $activeSection->id }};
    const sessionToken = @json($attempt->session_token);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    return {
        items: @json($itemsJson),
        currentIndex: 0,
        remainingSeconds: {{ (int) $remainingSeconds }},
        saveStatus: '',
        saveStatusTone: 'muted',
        autoNext: true,
        wajibSelesai: @json((bool) ($wajibSelesai ?? true)),
        finishing: false,
        confirmModalOpen: false,
        modalError: '',
        timerId: null,
        pollId: null,

        get currentItem() {
            return this.items[this.currentIndex] || null;
        },
        get answeredCount() {
            return this.items.filter(i => i.answer && i.answer !== '' && i.saveState !== 'failed').length;
        },
        get unansweredCount() {
            return this.items.filter(i => !i.answer || i.answer === '').length;
        },
        get failedCount() {
            return this.items.filter(i => i.saveState === 'failed').length;
        },
        get progressPercent() {
            return this.items.length ? Math.round((this.answeredCount / this.items.length) * 100) : 0;
        },

        init() {
            // Auto-resume ke pernyataan pertama yang belum diisi saat halaman dimuat ulang.
            const firstEmpty = this.items.findIndex(i => !i.answer || i.answer === '');
            if (firstEmpty >= 0) {
                this.currentIndex = firstEmpty;
            }

            this.timerId = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(this.timerId);
                    this.selesaikanBagian(true);
                }
            }, 1000);

            // Sinkronisasi status attempt & sisa waktu dari server agar aksi pengawas
            // (tambah waktu, blokir, paksa selesai, ulang ujian) langsung terasa.
            this.pollId = setInterval(() => this.pollStatus(), 12000);
        },

        async pollStatus() {
            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Exam-Token': sessionToken || '' }
                });
                if (!res.ok) return;
                const json = await res.json();
                const d = json.data || {};
                if (d.status === 'completed') {
                    window.location.href = hasilUrl;
                    return;
                }
                if (d.status === 'blocked' || d.status === 'not_started' || d.status === 'reset') {
                    window.location.href = jadwalUrl;
                    return;
                }
                if (typeof d.remaining_seconds === 'number') {
                    this.remainingSeconds = d.remaining_seconds;
                }
            } catch (e) {
                // Abaikan error jaringan sementara; coba lagi pada siklus berikutnya.
            }
        },

        formatTimer(sec) {
            const s = Math.max(0, Number(sec) || 0);
            const m = Math.floor(s / 60);
            const r = s % 60;
            return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
        },

        async pilihJawaban(kode) {
            if (!this.currentItem) return;
            const item = this.currentItem;
            item.answer = kode;
            item.saveState = 'saving';
            this.saveStatus = 'Menyimpan...';
            this.saveStatusTone = 'muted';

            const ok = await this.kirimItem(item);
            if (ok && this.autoNext && this.currentIndex < this.items.length - 1) {
                setTimeout(() => {
                    if (this.currentItem && this.currentItem.id === item.id) {
                        this.next();
                    }
                }, 320);
            }
        },

        async kirimItem(item) {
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
                        question_id: item.id,
                        answer: item.answer,
                        session_token: sessionToken
                    })
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok && json.success !== false) {
                    item.saveState = 'saved';
                    this.saveStatus = 'Tersimpan otomatis ✓';
                    this.saveStatusTone = 'ok';
                    if (typeof json.data?.remaining_seconds === 'number') {
                        this.remainingSeconds = json.data.remaining_seconds;
                    }
                    return true;
                }
                item.saveState = 'failed';
                this.saveStatus = json.message || 'Gagal menyimpan — periksa koneksi';
                this.saveStatusTone = 'error';
                return false;
            } catch (e) {
                item.saveState = 'failed';
                this.saveStatus = 'Koneksi terputus — klik Kirim Ulang';
                this.saveStatusTone = 'error';
                return false;
            }
        },

        async retryFailed() {
            const failed = this.items.filter(i => i.saveState === 'failed');
            for (const it of failed) {
                await this.kirimItem(it);
            }
        },

        lompatKeKosong() {
            const idx = this.items.findIndex(i => !i.answer || i.answer === '');
            if (idx >= 0) this.currentIndex = idx;
        },

        prev() {
            if (this.currentIndex > 0) this.currentIndex--;
        },

        next() {
            if (this.currentIndex < this.items.length - 1) this.currentIndex++;
        },

        bukaKonfirmasiSelesai() {
            this.modalError = '';
            this.confirmModalOpen = true;
        },

        async selesaikanBagian(auto = false) {
            if (this.finishing) return;
            this.finishing = true;
            this.modalError = '';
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
                const json = await res.json().catch(() => ({}));
                if (res.ok && json.data?.redirect) {
                    clearInterval(this.timerId);
                    clearInterval(this.pollId);
                    window.location.href = json.data.redirect;
                } else {
                    this.modalError = json.message || 'Gagal melanjutkan ke bagian berikutnya.';
                    this.confirmModalOpen = true;
                    this.finishing = false;
                }
            } catch (e) {
                this.modalError = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
                this.confirmModalOpen = true;
                this.finishing = false;
            }
        }
    };
}
</script>
@endsection
