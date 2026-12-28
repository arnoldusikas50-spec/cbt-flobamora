@extends('layouts.cbt_admin')
@section('title', 'Koreksi Jawaban')
@section('page-title', 'Koreksi Jawaban Siswa')
@section('page-icon', 'ri-edit-box-line')
@section('page-subtitle', 'Koreksi cepat isian singkat & esai/uraian; nilai akhir peserta diperbarui otomatis')

@section('content')
@php
    $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');

    $teks = function ($nilai) {
        if ($nilai === null) {
            return '';
        }

        if (is_array($nilai)) {
            $isi = array_filter(array_map(
                fn ($satu) => is_scalar($satu) ? trim((string) $satu) : '',
                $nilai
            ), fn ($satu) => $satu !== '');

            return implode("\n", $isi);
        }

        return (string) $nilai;
    };

    $isian = collect($rincian)->where('question_type', 'isian')->values();
    $esai = collect($rincian)->where('question_type', 'esai')->values();
    $jodoh = collect($rincian)->whereNotNull('menjodohkan')->values();
    $pgkk = collect($rincian)->whereNotNull('pgkk')->values();

    $sisaIsian = $isian->where('manually_graded', false)->count();
    $sisaEsai = $esai->where('manually_graded', false)->count();
    $sisaKoreksi = $sisaIsian + $sisaEsai;

    $kkm = $schedule->kkmEfektif();
    $kkmInt = (int) round($kkm);
    $nilaiDasar = $result?->raw_score;
    $katrol = $result?->katrol_points;
    $nilaiAkhir = $result?->final_score;
    $lulus = $result !== null && (float) $result->final_score >= $kkm;

    $siswa = $attempt->student;
    $quickScores = collect([0, 25, 50, 75, $kkmInt, 100])->unique()->sort()->values()->all();
@endphp

{{-- ── Bar navigasi & ringkasan sticky (selalu terlihat saat scroll) ──────── --}}
<div class="sticky top-0 z-20 -mx-2 mb-4 rounded-xl border border-line bg-surface/95 px-3 py-2.5 shadow-sm backdrop-blur supports-[backdrop-filter]:bg-surface/90 sm:mx-0 sm:px-4">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex min-w-0 items-center gap-2.5">
            <a href="{{ route('cbt.admin.nilai', ['schedule_id' => $schedule->id]) }}"
               title="Kembali ke Rekap Nilai"
               class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface-muted text-slate-600 transition hover:border-primary/40 hover:text-primary dark:text-slate-300">
                <i class="ri ri-arrow-left-line text-base"></i>
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h4 class="truncate text-sm font-bold text-ink">
                        {{ $siswa?->name ?? 'Peserta #'.$attempt->student_id }}
                    </h4>
                    @if ($result !== null)
                        <span data-summary-status
                              class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $lulus ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300' }}">
                            <i class="ri {{ $lulus ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill' }}"></i>
                            {{ $lulus ? 'LULUS' : 'REMIDI' }}
                        </span>
                    @else
                        <span data-summary-status
                              class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            Belum ada hasil
                        </span>
                    @endif
                </div>
                <p class="truncate text-[11px] text-slate-500">
                    NIS <span class="font-mono">{{ $siswa?->nis ?? '—' }}</span>
                    · {{ $siswa?->classroom?->name ?? '—' }}
                    · {{ $schedule->title }}
                    @if (!empty($urutanPeserta) && !empty($totalPeserta))
                        · <span class="font-semibold text-slate-700 dark:text-slate-300">Peserta {{ $urutanPeserta }}/{{ $totalPeserta }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Ringkasan angka ringkas --}}
            <div class="hidden items-center divide-x divide-line rounded-lg border border-line bg-surface-muted/70 text-center md:flex">
                <div class="px-2.5 py-1">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Dasar</p>
                    <p data-summary-raw class="font-mono text-xs font-bold text-ink">{{ $nilaiDasar === null ? '—' : $angka($nilaiDasar) }}</p>
                </div>
                <div class="px-2.5 py-1">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Katrol</p>
                    <p data-summary-katrol class="font-mono text-xs font-bold {{ (float) $katrol > 0 ? 'text-sky-600 dark:text-sky-400' : ((float) $katrol < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                        {{ $katrol === null ? '—' : ((float) $katrol > 0 ? '+' : '').$angka($katrol) }}
                    </p>
                </div>
                <div class="px-2.5 py-1">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Akhir</p>
                    <p data-summary-final class="font-mono text-xs font-extrabold {{ $lulus ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        {{ $nilaiAkhir === null ? '—' : $angka($nilaiAkhir) }}
                    </p>
                </div>
                <div class="px-2.5 py-1">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">KKM</p>
                    <p class="font-mono text-xs font-bold text-slate-600 dark:text-slate-300">{{ $angka($kkm) }}</p>
                </div>
                <div class="px-2.5 py-1">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Sisa</p>
                    <p data-summary-pending class="font-mono text-xs font-extrabold {{ $sisaKoreksi > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $sisaKoreksi }}</p>
                </div>
            </div>

            {{-- Navigasi peserta --}}
            <div class="inline-flex items-center gap-1">
                @if (!empty($prevAttemptId))
                    <x-admin::button variant="outline" size="sm" icon="ri ri-arrow-left-s-line"
                                     data-nav-prev
                                     title="Peserta sebelumnya (Alt + Panah Kiri)"
                                     href="{{ route('cbt.admin.nilai.koreksi', ['id' => $schedule->id, 'attempt' => $prevAttemptId]) }}">
                        Sebelumnya
                    </x-admin::button>
                @endif
                @if (!empty($nextAttemptId))
                    <x-admin::button variant="primary" size="sm" icon="ri ri-arrow-right-s-line"
                                     data-nav-next
                                     title="Peserta berikutnya (Alt + Panah Kanan)"
                                     href="{{ route('cbt.admin.nilai.koreksi', ['id' => $schedule->id, 'attempt' => $nextAttemptId]) }}">
                        Berikutnya
                    </x-admin::button>
                @endif
            </div>
        </div>
    </div>

    {{-- Filter & pintasan cepat --}}
    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2">
        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter jenis jawaban">
            <button type="button" data-filter="semua"
                    class="koreksi-filter-btn rounded-lg border border-primary bg-primary px-2.5 py-1 text-[11px] font-semibold text-white transition">
                Semua ({{ $isian->count() + $esai->count() }})
            </button>
            <button type="button" data-filter="pending"
                    class="koreksi-filter-btn rounded-lg border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:border-amber-400 hover:text-amber-700 dark:text-slate-300">
                Perlu Koreksi
                <span data-filter-pending-count
                      class="ml-1 inline-flex items-center rounded-full px-1.5 py-0.2 font-mono text-[10px] font-bold {{ $sisaKoreksi > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                    {{ $sisaKoreksi }}
                </span>
            </button>
            <button type="button" data-filter="isian"
                    class="koreksi-filter-btn rounded-lg border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:border-primary/40 hover:text-primary dark:text-slate-300">
                Isian ({{ $isian->count() }})
            </button>
            <button type="button" data-filter="esai"
                    class="koreksi-filter-btn rounded-lg border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:border-primary/40 hover:text-primary dark:text-slate-300">
                Esai ({{ $esai->count() }})
            </button>
        </div>

        <div class="flex items-center gap-2 text-[11px] text-slate-500">
            <span data-summary-pending-detail class="font-medium">Isian {{ $sisaIsian }} · Esai {{ $sisaEsai }} belum dikoreksi</span>
            <span class="hidden sm:inline">·</span>
            <span class="hidden sm:inline"><kbd class="rounded border border-line bg-surface-muted px-1 py-0.5 font-mono text-[10px]">Enter</kbd> simpan &amp; lanjut</span>
            <span class="hidden lg:inline">· <kbd class="rounded border border-line bg-surface-muted px-1 py-0.5 font-mono text-[10px]">Alt+←/→</kbd> pindah siswa</span>
        </div>
    </div>
</div>

{{-- Ringkasan mobile --}}
<div class="mb-4 grid grid-cols-5 gap-2 rounded-xl border border-line bg-surface p-3 text-center md:hidden">
    <div>
        <p class="text-[10px] font-semibold uppercase text-slate-500">Dasar</p>
        <p data-summary-raw-m class="mt-0.5 font-mono text-sm font-bold text-ink">{{ $nilaiDasar === null ? '—' : $angka($nilaiDasar) }}</p>
    </div>
    <div>
        <p class="text-[10px] font-semibold uppercase text-slate-500">Katrol</p>
        <p data-summary-katrol-m class="mt-0.5 font-mono text-sm font-bold text-sky-600">{{ $katrol === null ? '—' : ((float) $katrol > 0 ? '+' : '').$angka($katrol) }}</p>
    </div>
    <div>
        <p class="text-[10px] font-semibold uppercase text-slate-500">Akhir</p>
        <p data-summary-final-m class="mt-0.5 font-mono text-sm font-extrabold {{ $lulus ? 'text-emerald-600' : 'text-rose-600' }}">{{ $nilaiAkhir === null ? '—' : $angka($nilaiAkhir) }}</p>
    </div>
    <div>
        <p class="text-[10px] font-semibold uppercase text-slate-500">KKM</p>
        <p class="mt-0.5 font-mono text-sm font-bold text-slate-600">{{ $angka($kkm) }}</p>
    </div>
    <div>
        <p class="text-[10px] font-semibold uppercase text-slate-500">Sisa</p>
        <p data-summary-pending-m class="mt-0.5 font-mono text-sm font-extrabold {{ $sisaKoreksi > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $sisaKoreksi }}</p>
    </div>
</div>

@unless ($bolehKelola)
    <div class="mb-4 flex items-center gap-2 rounded-xl border border-line bg-slate-50 px-4 py-2.5 text-xs text-slate-600 dark:bg-slate-850/60 dark:text-slate-400">
        <i class="ri ri-eye-line text-sm"></i>
        <span>Mode baca saja. Tombol simpan skor disembunyikan karena koreksi nilai dilakukan oleh guru pengampu, admin, atau panitia.</span>
    </div>
@endunless

{{-- ── Isian singkat ─────────────────────────────────────────────────────── --}}
<section data-section="isian" class="mb-5">
    <div class="mb-2.5 flex items-center justify-between">
        <h4 class="flex items-center gap-2 text-sm font-bold text-ink">
            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary/10 text-primary">
                <i class="ri ri-survey-line text-xs"></i>
            </span>
            Isian Singkat
            <span class="text-xs font-normal text-slate-500">({{ $isian->count() }} butir · penuh hanya pada skor 100)</span>
        </h4>
    </div>

    @if ($isian->isEmpty())
        <div class="rounded-xl border border-dashed border-line bg-surface px-5 py-6 text-center text-xs text-slate-500">
            <i class="ri ri-file-close-line mr-1 text-base align-middle text-slate-300"></i>
            Tidak ada jawaban isian singkat pada attempt ini.
        </div>
    @else
        <div class="space-y-3">
            @foreach ($isian as $item)
                <article class="overflow-hidden rounded-xl border border-l-4 bg-surface shadow-xs transition {{ $item['manually_graded'] ? 'border-line border-l-emerald-500' : 'border-amber-200 border-l-amber-400 dark:border-line dark:border-l-amber-500' }}"
                         data-koreksi-item
                         data-koreksi-type="isian"
                         data-terkoreksi="{{ $item['manually_graded'] ? '1' : '0' }}"
                         data-answer-id="{{ $item['answer_id'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/60 px-4 py-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 min-w-[2rem] items-center justify-center rounded-md bg-slate-800 px-1.5 font-mono text-[11px] font-bold text-white dark:bg-slate-700">
                                No. {{ $item['question_number'] ?? $loop->iteration }}
                            </span>
                            <span class="text-xs font-semibold text-ink">Isian Singkat</span>
                            <span class="rounded bg-surface px-1.5 py-0.5 font-mono text-[10px] text-slate-500 border border-line">bobot {{ $angka($item['question_weight'] ?? 0) }}</span>
                        </div>
                        <span data-koreksi-status
                              class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $item['manually_graded'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' }}">
                            <i class="ri {{ $item['manually_graded'] ? 'ri-checkbox-circle-fill' : 'ri-time-line' }}"></i>
                            {{ $item['manually_graded'] ? 'Dikoreksi manual' : ($item['is_correct'] ? 'Benar (kunci)' : 'Belum dikoreksi') }}
                        </span>
                    </div>

                    <div class="space-y-3 p-4">
                        <div class="prose prose-sm max-w-none rounded-lg border border-line bg-slate-50/80 px-3 py-2 text-xs leading-relaxed text-slate-700 dark:bg-slate-850/70 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>

                        <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                            <div class="rounded-lg border border-primary/25 bg-primary/5 p-3">
                                <p class="mb-1 flex items-center gap-1 text-[11px] font-bold uppercase tracking-wide text-primary">
                                    <i class="ri ri-user-voice-line"></i> Jawaban Siswa
                                </p>
                                <div class="whitespace-pre-wrap font-medium leading-relaxed text-ink">{{ $teks($item['student_answer']) ?: '(Tidak dijawab)' }}</div>
                            </div>
                            <div class="rounded-lg border border-emerald-200/80 bg-emerald-50/60 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/20">
                                <p class="mb-1 flex items-center gap-1 text-[11px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
                                    <i class="ri ri-key-2-line"></i> Kunci Diterima
                                </p>
                                <div class="whitespace-pre-wrap leading-relaxed text-slate-800 dark:text-slate-200">{{ $teks($item['answer_key']) ?: '—' }}</div>
                            </div>
                        </div>

                        @if ($bolehKelola)
                            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3">
                                <div class="flex items-center gap-1.5">
                                    <label for="skor-isian-{{ $item['answer_id'] }}" class="sr-only">Skor Isian</label>
                                    <input type="number" min="0" max="100" step="1"
                                           id="skor-isian-{{ $item['answer_id'] }}"
                                           value="{{ $item['score'] === null ? '' : (int) round((float) $item['score'] * 100) }}"
                                           placeholder="0–100"
                                           data-koreksi-input
                                           class="w-20 rounded-lg border border-line bg-surface px-2 py-1.5 text-center font-mono text-xs font-extrabold text-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                </div>
                                <div class="inline-flex flex-wrap items-center gap-1">
                                    @foreach ($quickScores as $cepat)
                                        <button type="button" data-koreksi-quick="{{ $cepat }}"
                                                class="rounded-md border px-2 py-1 font-mono text-[11px] font-bold transition {{ $cepat === $kkmInt ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300' : 'border-line bg-surface-muted text-ink hover:border-primary/40 hover:bg-primary/10 hover:text-primary' }}">
                                            {{ $cepat }}
                                        </button>
                                    @endforeach
                                </div>
                                <input type="text" maxlength="500"
                                       placeholder="Catatan guru (opsional)..."
                                       data-koreksi-feedback
                                       class="min-w-[160px] flex-1 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-ink placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="button" data-koreksi-simpan>
                                    Simpan
                                </x-admin::button>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

{{-- ── Esai / uraian ─────────────────────────────────────────────────────── --}}
<section data-section="esai" class="mb-5">
    <div class="mb-2.5 flex items-center justify-between">
        <h4 class="flex items-center gap-2 text-sm font-bold text-ink">
            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary/10 text-primary">
                <i class="ri ri-article-line text-xs"></i>
            </span>
            Esai / Uraian
            <span class="text-xs font-normal text-slate-500">({{ $esai->count() }} butir · tuntas bila skor ≥ KKM {{ $angka($kkm) }})</span>
        </h4>
    </div>

    @if ($esai->isEmpty())
        <div class="rounded-xl border border-dashed border-line bg-surface px-5 py-6 text-center text-xs text-slate-500">
            <i class="ri ri-file-close-line mr-1 text-base align-middle text-slate-300"></i>
            Tidak ada jawaban esai/uraian pada attempt ini.
        </div>
    @else
        <div class="space-y-3">
            @foreach ($esai as $item)
                <article class="overflow-hidden rounded-xl border border-l-4 bg-surface shadow-xs transition {{ $item['manually_graded'] ? 'border-line border-l-emerald-500' : 'border-amber-200 border-l-amber-400 dark:border-line dark:border-l-amber-500' }}"
                         data-koreksi-item
                         data-koreksi-type="esai"
                         data-terkoreksi="{{ $item['manually_graded'] ? '1' : '0' }}"
                         data-answer-id="{{ $item['answer_id'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/60 px-4 py-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 min-w-[2rem] items-center justify-center rounded-md bg-slate-800 px-1.5 font-mono text-[11px] font-bold text-white dark:bg-slate-700">
                                No. {{ $item['question_number'] ?? $loop->iteration }}
                            </span>
                            <span class="text-xs font-semibold text-ink">Esai / Uraian</span>
                            <span class="rounded bg-surface px-1.5 py-0.5 font-mono text-[10px] text-slate-500 border border-line">bobot {{ $angka($item['question_weight'] ?? 0) }}</span>
                        </div>
                        <span data-koreksi-status
                              class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $item['manually_graded'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' }}">
                            <i class="ri {{ $item['manually_graded'] ? 'ri-checkbox-circle-fill' : 'ri-time-line' }}"></i>
                            {{ $item['manually_graded'] ? 'Dikoreksi manual' : 'Belum dikoreksi' }}
                        </span>
                    </div>

                    <div class="space-y-3 p-4">
                        <div class="prose prose-sm max-w-none rounded-lg border border-line bg-slate-50/80 px-3 py-2 text-xs leading-relaxed text-slate-700 dark:bg-slate-850/70 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>

                        <div class="grid grid-cols-1 gap-3 text-xs lg:grid-cols-2">
                            <div class="rounded-lg border border-primary/25 bg-primary/5 p-3">
                                <p class="mb-1 flex items-center gap-1 text-[11px] font-bold uppercase tracking-wide text-primary">
                                    <i class="ri ri-user-voice-line"></i> Jawaban Siswa
                                </p>
                                <div class="whitespace-pre-wrap leading-relaxed text-ink">{{ $teks($item['student_answer']) ?: '(Tidak dijawab)' }}</div>
                            </div>
                            <div class="rounded-lg border border-emerald-200/80 bg-emerald-50/60 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/20">
                                <p class="mb-1 flex items-center gap-1 text-[11px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
                                    <i class="ri ri-bookmark-3-line"></i> Rambu-rambu Kunci / Rubrik
                                </p>
                                <div class="whitespace-pre-wrap leading-relaxed text-slate-800 dark:text-slate-200">{{ $teks($item['answer_key']) ?: '—' }}</div>
                            </div>
                        </div>

                        @if ($bolehKelola)
                            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3">
                                <div class="flex items-center gap-1.5">
                                    <label for="skor-esai-{{ $item['answer_id'] }}" class="sr-only">Skor Esai</label>
                                    <input type="number" min="0" max="100" step="1"
                                           id="skor-esai-{{ $item['answer_id'] }}"
                                           value="{{ $item['score'] === null ? '' : (int) round((float) $item['score'] * 100) }}"
                                           placeholder="0–100"
                                           data-koreksi-input
                                           class="w-20 rounded-lg border border-line bg-surface px-2 py-1.5 text-center font-mono text-xs font-extrabold text-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                </div>
                                <div class="inline-flex flex-wrap items-center gap-1">
                                    @foreach ($quickScores as $cepat)
                                        <button type="button" data-koreksi-quick="{{ $cepat }}"
                                                class="rounded-md border px-2 py-1 font-mono text-[11px] font-bold transition {{ $cepat === $kkmInt ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300' : 'border-line bg-surface-muted text-ink hover:border-primary/40 hover:bg-primary/10 hover:text-primary' }}">
                                            {{ $cepat }}
                                        </button>
                                    @endforeach
                                </div>
                                <input type="text" maxlength="500"
                                       placeholder="Catatan guru (opsional)..."
                                       data-koreksi-feedback
                                       class="min-w-[160px] flex-1 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-ink placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="button" data-koreksi-simpan>
                                    Simpan
                                </x-admin::button>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

{{-- ── Jawaban Otomatis (collapsible agar fokus koreksi manual) ─────────── --}}
<div class="space-y-3">
    <details class="group overflow-hidden rounded-xl border border-line bg-surface">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-semibold text-ink hover:bg-surface-muted/60">
            <span class="flex items-center gap-2">
                <i class="ri ri-link-m text-primary"></i>
                Menjodohkan
                <span class="text-xs font-normal text-slate-500">({{ $jodoh->count() }} butir · dinilai otomatis)</span>
            </span>
            <i class="ri ri-arrow-down-s-line text-slate-400 transition group-open:rotate-180"></i>
        </summary>
        <div class="border-t border-line p-4">
            @if ($jodoh->isEmpty())
                <p class="py-4 text-center text-xs text-slate-500">Tidak ada jawaban menjodohkan pada attempt ini.</p>
            @else
                <div class="space-y-3">
                    @foreach ($jodoh as $item)
                        <div class="overflow-hidden rounded-lg border border-line bg-surface">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/60 px-3 py-2">
                                <span class="text-xs font-semibold text-ink">Soal Menjodohkan No. {{ $item['question_number'] }}</span>
                                <x-admin::badge variant="secondary" class="font-mono text-[11px]">
                                    {{ $item['menjodohkan']['total_benar'] }}/{{ $item['menjodohkan']['total'] }} benar
                                </x-admin::badge>
                            </div>
                            <div class="space-y-2 p-3">
                                <div class="prose prose-sm max-w-none text-xs text-slate-700 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse text-xs">
                                        <thead>
                                            <tr class="border-b border-line text-left text-slate-500">
                                                <th class="w-1/3 px-2 py-1.5">Pernyataan</th>
                                                <th class="w-1/3 px-2 py-1.5">Jawaban Siswa</th>
                                                <th class="w-1/3 px-2 py-1.5">Kunci</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($item['menjodohkan']['rows'] as $baris)
                                                <tr>
                                                    <td class="px-2 py-1.5">{{ $baris['no'] }}. {{ $baris['text'] }}</td>
                                                    <td class="px-2 py-1.5 font-semibold {{ $baris['benar'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                        {{ $teks($baris['dipilih']) ?: '(kosong)' }}
                                                    </td>
                                                    <td class="px-2 py-1.5 text-slate-600 dark:text-slate-400">{{ $teks($baris['kunci']) ?: '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </details>

    <details class="group overflow-hidden rounded-xl border border-line bg-surface">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-semibold text-ink hover:bg-surface-muted/60">
            <span class="flex items-center gap-2">
                <i class="ri ri-check-double-line text-primary"></i>
                Benar / Salah per Pernyataan
                <span class="text-xs font-normal text-slate-500">({{ $pgkk->count() }} butir · dinilai otomatis)</span>
            </span>
            <i class="ri ri-arrow-down-s-line text-slate-400 transition group-open:rotate-180"></i>
        </summary>
        <div class="border-t border-line p-4">
            @if ($pgkk->isEmpty())
                <p class="py-4 text-center text-xs text-slate-500">Tidak ada jawaban benar/salah per pernyataan pada attempt ini.</p>
            @else
                <div class="space-y-3">
                    @foreach ($pgkk as $item)
                        <div class="overflow-hidden rounded-lg border border-line bg-surface">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/60 px-3 py-2">
                                <span class="text-xs font-semibold text-ink">Soal Benar/Salah No. {{ $item['question_number'] }}</span>
                                <x-admin::badge variant="secondary" class="font-mono text-[11px]">
                                    {{ $item['pgkk']['total_benar'] }}/{{ $item['pgkk']['total'] }} pernyataan benar
                                </x-admin::badge>
                            </div>
                            <div class="space-y-2 p-3">
                                <div class="prose prose-sm max-w-none text-xs text-slate-700 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse text-xs">
                                        <thead>
                                            <tr class="border-b border-line text-left text-slate-500">
                                                <th class="w-1/2 px-2 py-1.5">Pernyataan</th>
                                                <th class="w-1/4 px-2 py-1.5">Jawaban Siswa</th>
                                                <th class="w-1/4 px-2 py-1.5">Kunci</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($item['pgkk']['pernyataan'] as $nyata)
                                                @php
                                                    $labelBs = fn ($nilai) => $nilai === 'B' ? 'Benar' : ($nilai === 'S' ? 'Salah' : '(kosong)');
                                                @endphp
                                                <tr>
                                                    <td class="px-2 py-1.5">{{ $nyata['kode'] }}. {{ $nyata['teks'] }}</td>
                                                    <td class="px-2 py-1.5 font-semibold {{ $nyata['benar'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                        {{ $nyata['dinilai'] === null ? '(kosong)' : $labelBs($nyata['dinilai']) }}
                                                    </td>
                                                    <td class="px-2 py-1.5 text-slate-600 dark:text-slate-400">
                                                        {{ $nyata['kunci'] === null ? '—' : $labelBs($nyata['kunci']) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </details>
</div>

@push('scripts')
<script>
(function () {
    var activeFilter = 'semua';

    function formatAngka(v) {
        return Number(v).toFixed(2).replace(/\.?0+$/, '');
    }

    function setTeks(sel, val) {
        document.querySelectorAll(sel).forEach(function (el) { el.textContent = val; });
    }

    function perbaruiRingkasan(result) {
        if (result) {
            setTeks('[data-summary-raw], [data-summary-raw-m]', formatAngka(result.raw_score));
            var k = Number(result.katrol_points || 0);
            setTeks('[data-summary-katrol], [data-summary-katrol-m]', (k > 0 ? '+' : '') + formatAngka(k));
            setTeks('[data-summary-final], [data-summary-final-m]', formatAngka(result.final_score));

            document.querySelectorAll('[data-summary-final], [data-summary-final-m]').forEach(function (el) {
                el.classList.toggle('text-emerald-600', !!result.is_passed);
                el.classList.toggle('dark:text-emerald-400', !!result.is_passed);
                el.classList.toggle('text-rose-600', !result.is_passed);
                el.classList.toggle('dark:text-rose-400', !result.is_passed);
            });

            var elStatus = document.querySelector('[data-summary-status]');
            if (elStatus) {
                elStatus.className = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold ' +
                    (result.is_passed
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                        : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300');
                elStatus.innerHTML = result.is_passed
                    ? '<i class="ri ri-checkbox-circle-fill"></i> LULUS'
                    : '<i class="ri ri-close-circle-fill"></i> REMIDI';
            }
        }

        var sisaIsian = document.querySelectorAll('[data-koreksi-item][data-koreksi-type="isian"][data-terkoreksi="0"]').length;
        var sisaEsai = document.querySelectorAll('[data-koreksi-item][data-koreksi-type="esai"][data-terkoreksi="0"]').length;
        var sisaTotal = sisaIsian + sisaEsai;

        setTeks('[data-summary-pending], [data-summary-pending-m], [data-filter-pending-count]', String(sisaTotal));
        document.querySelectorAll('[data-summary-pending], [data-summary-pending-m]').forEach(function (el) {
            el.classList.toggle('text-amber-600', sisaTotal > 0);
            el.classList.toggle('dark:text-amber-400', sisaTotal > 0);
            el.classList.toggle('text-emerald-600', sisaTotal === 0);
            el.classList.toggle('dark:text-emerald-400', sisaTotal === 0);
        });
        setTeks('[data-summary-pending-detail]', 'Isian ' + sisaIsian + ' · Esai ' + sisaEsai + ' belum dikoreksi');

        terapkanFilter(activeFilter);
    }

    function terapkanFilter(mode) {
        activeFilter = mode;
        document.querySelectorAll('.koreksi-filter-btn').forEach(function (btn) {
            var aktif = btn.dataset.filter === mode;
            btn.classList.toggle('bg-primary', aktif);
            btn.classList.toggle('border-primary', aktif);
            btn.classList.toggle('text-white', aktif);
            btn.classList.toggle('bg-surface', !aktif);
            btn.classList.toggle('border-line', !aktif);
            btn.classList.toggle('text-slate-700', !aktif);
        });

        document.querySelectorAll('[data-section]').forEach(function (sec) {
            var jenis = sec.dataset.section;
            var tampilSection = (mode === 'semua' || mode === 'pending' || mode === jenis);
            sec.classList.toggle('hidden', !tampilSection);
        });

        document.querySelectorAll('[data-koreksi-item]').forEach(function (kartu) {
            var cocok = (mode === 'semua') ||
                (mode === 'pending' && kartu.dataset.terkoreksi === '0') ||
                (mode === kartu.dataset.koreksiType);
            kartu.classList.toggle('hidden', !cocok);
        });
    }

    function fokusBerikutnya(currentKartu) {
        var semua = Array.prototype.slice.call(document.querySelectorAll('[data-koreksi-item]'));
        var idx = semua.indexOf(currentKartu);
        for (var i = idx + 1; i < semua.length; i++) {
            if (semua[i].dataset.terkoreksi === '0') {
                var nextInput = semua[i].querySelector('[data-koreksi-input]');
                if (nextInput) {
                    semua[i].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    nextInput.focus();
                    nextInput.select();
                    return;
                }
            }
        }
    }

    document.querySelectorAll('.koreksi-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            terapkanFilter(btn.dataset.filter);
        });
    });

    // Pintasan keyboard Alt + Panah Kiri/Kanan untuk pindah peserta.
    document.addEventListener('keydown', function (e) {
        if (!e.altKey) return;
        if (e.key === 'ArrowLeft') {
            var prev = document.querySelector('[data-nav-prev]');
            if (prev && prev.href) window.location.href = prev.href;
        } else if (e.key === 'ArrowRight') {
            var next = document.querySelector('[data-nav-next]');
            if (next && next.href) window.location.href = next.href;
        }
    });

    document.querySelectorAll('[data-koreksi-item]').forEach(function (kartu) {
        var tombol = kartu.querySelector('[data-koreksi-simpan]');
        var masukan = kartu.querySelector('[data-koreksi-input]');
        var feedbackEl = kartu.querySelector('[data-koreksi-feedback]');
        var status = kartu.querySelector('[data-koreksi-status]');

        if (!tombol || !masukan) {
            return;
        }

        function simpan(autoJump) {
            var nilai = parseFloat(masukan.value);
            if (!Number.isFinite(nilai) || nilai < 0 || nilai > 100) {
                cbtToast('error', 'Isi skor 0–100 lebih dahulu.');
                masukan.focus();
                return;
            }

            tombol.disabled = true;

            fetch('/cbt/grades/answers/' + kartu.dataset.answerId + '/koreksi-jawaban', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_HASH,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    score: nilai,
                    feedback: feedbackEl ? feedbackEl.value.trim() : ''
                })
            }).then(function (r) {
                return r.json().then(function (d) {
                    if (!r.ok) {
                        throw new Error(d.message || 'Skor ditolak server.');
                    }
                    return d;
                });
            }).then(function (d) {
                kartu.dataset.terkoreksi = '1';
                kartu.classList.remove('border-amber-200', 'border-l-amber-400', 'dark:border-l-amber-500');
                kartu.classList.add('border-line', 'border-l-emerald-500');

                if (status) {
                    status.innerHTML = '<i class="ri ri-checkbox-circle-fill"></i> Dikoreksi manual';
                    status.className = 'inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300';
                }

                perbaruiRingkasan(d.data && d.data.result);
                cbtToast('success', d.message || 'Skor disimpan.');

                if (autoJump) {
                    fokusBerikutnya(kartu);
                }
            }).catch(function (e) {
                cbtToast('error', 'Gagal: ' + e.message);
            }).finally(function () {
                tombol.disabled = false;
            });
        }

        kartu.querySelectorAll('[data-koreksi-quick]').forEach(function (quickBtn) {
            quickBtn.addEventListener('click', function () {
                masukan.value = quickBtn.dataset.koreksiQuick;
                simpan(true);
            });
        });

        tombol.addEventListener('click', function () {
            simpan(false);
        });

        [masukan, feedbackEl].forEach(function (el) {
            if (!el) return;
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    simpan(true);
                }
            });
        });
    });
})();
</script>
@endpush
@endsection
