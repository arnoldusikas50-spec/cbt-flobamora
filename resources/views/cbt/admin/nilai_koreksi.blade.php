@extends('layouts.cbt_admin')
@section('title', 'Koreksi Jawaban')
@section('page-title', 'Koreksi Jawaban Siswa')
@section('page-icon', 'ri-edit-box-line')
@section('page-subtitle', 'Tinjau jawaban peserta lalu koreksi isian singkat & esai/uraian; nilai akhir peserta ikut diperbarui')

@section('content')
@php
    $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');

    // Jawaban siswa/kunci bisa berupa teks, daftar pilihan, atau daftar penanda
    // (menjodohkan lama) — semuanya dicetak satu per baris, bukan "Array".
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
    $nilaiDasar = $result?->raw_score;
    $katrol = $result?->katrol_points;
    $nilaiAkhir = $result?->final_score;
    $lulus = $result !== null && (float) $result->final_score >= $kkm;

    $siswa = $attempt->student;
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <a href="{{ route('cbt.admin.nilai', ['schedule_id' => $schedule->id]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline">
        <i class="ri ri-arrow-left-line"></i> Kembali ke Rekap Nilai
    </a>
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs text-slate-500">{{ $schedule->title }}</span>
        @if (!empty($prevAttemptId) || !empty($nextAttemptId))
            <div class="inline-flex items-center gap-1">
                @if (!empty($prevAttemptId))
                    <x-admin::button variant="outline" size="sm" icon="ri ri-arrow-left-s-line"
                                     href="{{ route('cbt.admin.nilai.koreksi', ['id' => $schedule->id, 'attempt' => $prevAttemptId]) }}">
                        Sebelumnya
                    </x-admin::button>
                @endif
                @if (!empty($nextAttemptId))
                    <x-admin::button variant="outline" size="sm" icon="ri ri-arrow-right-s-line"
                                     href="{{ route('cbt.admin.nilai.koreksi', ['id' => $schedule->id, 'attempt' => $nextAttemptId]) }}">
                        Berikutnya
                    </x-admin::button>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- ── Identitas peserta & ringkasan nilai ─────────────────────────────────── --}}
<x-admin::card padding="p-0" class="mb-5">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
        <div class="min-w-0">
            <h4 class="font-semibold text-sm text-ink flex items-center gap-2">
                <i class="ri ri-user-line text-primary"></i>
                {{ $siswa?->name ?? 'Peserta #'.$attempt->student_id }}
            </h4>
            <p class="mt-1 text-xs text-slate-500">
                NIS <span class="font-mono">{{ $siswa?->nis ?? '—' }}</span>
                · Kelas {{ $siswa?->classroom?->name ?? '—' }}
                · Attempt #{{ $attempt->id }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2" data-summary-status-wrap>
            @if ($result !== null)
                @if ($lulus)
                    <x-admin::badge variant="success" data-summary-status><i class="ri ri-checkbox-circle-fill"></i> LULUS</x-admin::badge>
                @else
                    <x-admin::badge variant="danger" data-summary-status><i class="ri ri-close-circle-fill"></i> REMIDI</x-admin::badge>
                @endif
            @else
                <x-admin::badge variant="secondary" data-summary-status>Belum ada hasil</x-admin::badge>
            @endif
            @if ($bolehKelola)
                <button type="button" onclick="location.reload()"
                        class="inline-flex items-center gap-1 rounded-lg border border-line px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    <i class="ri ri-refresh-line"></i> Muat ulang ringkasan
                </button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 px-5 py-4 sm:grid-cols-3 lg:grid-cols-5">
        <div>
            <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">Nilai Dasar</p>
            <p data-summary-raw class="mt-1 font-mono text-lg font-bold text-slate-700 dark:text-slate-300">{{ $nilaiDasar === null ? '—' : $angka($nilaiDasar) }}</p>
        </div>
        <div>
            <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">Katrol</p>
            <p data-summary-katrol class="mt-1 font-mono text-lg font-bold {{ (float) $katrol > 0 ? 'text-sky-600 dark:text-sky-400' : ((float) $katrol < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                {{ $katrol === null ? '—' : ((float) $katrol > 0 ? '+' : '').$angka($katrol) }}
            </p>
        </div>
        <div>
            <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">Nilai Akhir</p>
            <p data-summary-final class="mt-1 font-mono text-lg font-bold {{ $lulus ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                {{ $nilaiAkhir === null ? '—' : $angka($nilaiAkhir) }}
            </p>
        </div>
        <div>
            <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">KKM</p>
            <p class="mt-1 font-mono text-lg font-bold text-slate-700 dark:text-slate-300">{{ $angka($kkm) }}</p>
        </div>
        <div>
            <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">Perlu Koreksi</p>
            <p data-summary-pending class="mt-1 font-mono text-lg font-bold {{ $sisaKoreksi > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $sisaKoreksi }}</p>
            <p data-summary-pending-detail class="text-[0.7rem] text-slate-500">Isian {{ $sisaIsian }} · Esai {{ $sisaEsai }}</p>
        </div>
    </div>

    @unless ($bolehKelola)
        <p class="border-t border-line bg-slate-50 px-5 py-3 text-xs text-slate-600 dark:bg-slate-850/60 dark:text-slate-400">
            <i class="ri ri-eye-line"></i> Anda membuka halaman ini sebagai pembaca. Tombol simpan skor disembunyikan —
            koreksi nilai adalah tugas guru pengampu, admin, atau panitia.
        </p>
    @endunless
</x-admin::card>

{{-- ── Isian singkat ─────────────────────────────────────────────────────── --}}
<x-admin::card padding="p-0" class="mb-5">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5">
        <div class="flex items-center gap-2">
            <i class="ri ri-text-box-line text-primary"></i>
            <h4 class="font-semibold text-sm text-ink">Isian Singkat</h4>
        </div>
        <span class="text-xs text-slate-500">{{ $isian->count() }} butir dijawab</span>
    </div>

    @if ($isian->isEmpty())
        <div class="px-5 py-8 text-center">
            <i class="ri ri-file-close-line text-2xl text-slate-300 mb-1 block"></i>
            <p class="text-sm text-slate-500">Tidak ada jawaban isian singkat pada attempt ini.</p>
        </div>
    @else
        <div class="space-y-4 p-5">
            @foreach ($isian as $item)
                <div class="overflow-hidden rounded-xl border border-line bg-surface"
                     data-koreksi-item data-koreksi-type="isian" data-terkoreksi="{{ $item['manually_graded'] ? '1' : '0' }}" data-answer-id="{{ $item['answer_id'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 px-4 py-2.5 dark:bg-slate-850/60">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Soal Isian No. {{ $item['question_number'] ?? $loop->iteration }}
                            <span class="ml-1 font-mono font-normal text-slate-500">bobot {{ $angka($item['question_weight'] ?? 0) }}</span>
                        </span>
                        <span data-koreksi-status
                              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item['manually_graded'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                            {{ $item['manually_graded'] ? 'Dikoreksi manual' : ($item['is_correct'] ? 'Benar (kunci)' : 'Belum sesuai kunci') }}
                        </span>
                    </div>
                    <div class="space-y-3 p-4">
                        <div class="prose prose-sm max-w-none rounded-lg border border-line bg-slate-50 p-3 text-xs leading-relaxed text-slate-800 dark:bg-slate-850 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>

                        <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                            <div>
                                <p class="mb-1 font-medium text-slate-500">Jawaban Siswa:</p>
                                <div class="whitespace-pre-wrap rounded-lg border border-line bg-slate-50 p-2.5 leading-relaxed text-slate-900 dark:bg-slate-850 dark:text-slate-100">{{ $teks($item['student_answer']) ?: '(Tidak dijawab)' }}</div>
                            </div>
                            <div>
                                <p class="mb-1 font-medium text-slate-500">Kunci yang diterima:</p>
                                <div class="whitespace-pre-wrap rounded-lg border border-line bg-slate-50 p-2.5 leading-relaxed text-slate-700 dark:bg-slate-850 dark:text-slate-300">{{ $teks($item['answer_key']) ?: '—' }}</div>
                            </div>
                        </div>

                        @if ($bolehKelola)
                            <div class="flex flex-wrap items-end gap-3 border-t border-line pt-3">
                                <div>
                                    <label for="skor-isian-{{ $item['answer_id'] }}" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Skor (0–100)</label>
                                    <input type="number" min="0" max="100" step="1"
                                           id="skor-isian-{{ $item['answer_id'] }}"
                                           value="{{ $item['score'] === null ? '' : (int) round((float) $item['score'] * 100) }}"
                                           data-koreksi-input
                                           class="w-24 rounded-lg border border-line bg-surface px-2.5 py-1 text-center font-mono text-xs font-bold text-primary focus:border-primary focus:ring-1 focus:ring-primary">
                                </div>
                                <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="button" data-koreksi-simpan>Simpan</x-admin::button>
                                <div class="inline-flex items-center gap-1">
                                    @foreach ([0, 50, 75, 100] as $cepat)
                                        <button type="button" data-koreksi-quick="{{ $cepat }}"
                                                class="rounded-md border border-line bg-surface-muted px-2 py-1 font-mono text-[11px] font-semibold text-ink hover:bg-primary/10 hover:text-primary transition-colors">
                                            {{ $cepat }}
                                        </button>
                                    @endforeach
                                </div>
                                <p class="text-[0.7rem] text-slate-500">Nilai penuh hanya pada skor 100.</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-admin::card>

{{-- ── Esai / uraian ─────────────────────────────────────────────────────── --}}
<x-admin::card padding="p-0" class="mb-5">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5">
        <div class="flex items-center gap-2">
            <i class="ri ri-article-line text-primary"></i>
            <h4 class="font-semibold text-sm text-ink">Esai / Uraian</h4>
        </div>
        <span class="text-xs text-slate-500">{{ $esai->count() }} butir dijawab · ambang benar skor ≥ KKM {{ $angka($kkm) }}</span>
    </div>

    @if ($esai->isEmpty())
        <div class="px-5 py-8 text-center">
            <i class="ri ri-file-close-line text-2xl text-slate-300 mb-1 block"></i>
            <p class="text-sm text-slate-500">Tidak ada jawaban esai/uraian pada attempt ini.</p>
        </div>
    @else
        <div class="space-y-4 p-5">
            @foreach ($esai as $item)
                <div class="overflow-hidden rounded-xl border border-line bg-surface"
                     data-koreksi-item data-koreksi-type="isian" data-terkoreksi="{{ $item['manually_graded'] ? '1' : '0' }}" data-answer-id="{{ $item['answer_id'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 px-4 py-2.5 dark:bg-slate-850/60">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Soal Esai No. {{ $item['question_number'] ?? $loop->iteration }}
                            <span class="ml-1 font-mono font-normal text-slate-500">bobot {{ $angka($item['question_weight'] ?? 0) }}</span>
                        </span>
                        <span data-koreksi-status
                              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item['manually_graded'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                            {{ $item['manually_graded'] ? 'Dikoreksi manual' : 'Belum dikoreksi' }}
                        </span>
                    </div>
                    <div class="space-y-3 p-4">
                        <div class="prose prose-sm max-w-none rounded-lg border border-line bg-slate-50 p-3 text-xs leading-relaxed text-slate-800 dark:bg-slate-850 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>

                        <div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Jawaban Siswa:</p>
                            <div class="whitespace-pre-wrap rounded-lg border border-line bg-slate-50 p-2.5 text-xs leading-relaxed text-slate-900 dark:bg-slate-850 dark:text-slate-100">{{ $teks($item['student_answer']) ?: '(Tidak dijawab)' }}</div>
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Rambu-rambu kunci:</p>
                            <div class="whitespace-pre-wrap rounded-lg border border-line bg-slate-50 p-2.5 text-xs leading-relaxed text-slate-700 dark:bg-slate-850 dark:text-slate-300">{{ $teks($item['answer_key']) ?: '—' }}</div>
                        </div>

                        @if ($bolehKelola)
                            <div class="flex flex-wrap items-end gap-3 border-t border-line pt-3">
                                <div>
                                    <label for="skor-esai-{{ $item['answer_id'] }}" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Skor (0–100)</label>
                                    <input type="number" min="0" max="100" step="1"
                                           id="skor-esai-{{ $item['answer_id'] }}"
                                           value="{{ $item['score'] === null ? '' : (int) round((float) $item['score'] * 100) }}"
                                           data-koreksi-input
                                           class="w-24 rounded-lg border border-line bg-surface px-2.5 py-1 text-center font-mono text-xs font-bold text-primary focus:border-primary focus:ring-1 focus:ring-primary">
                                </div>
                                <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="button" data-koreksi-simpan>Simpan</x-admin::button>
                                <div class="inline-flex items-center gap-1">
                                    @foreach ([0, 50, 75, 100] as $cepat)
                                        <button type="button" data-koreksi-quick="{{ $cepat }}"
                                                class="rounded-md border border-line bg-surface-muted px-2 py-1 font-mono text-[11px] font-semibold text-ink hover:bg-primary/10 hover:text-primary transition-colors">
                                            {{ $cepat }}
                                        </button>
                                    @endforeach
                                </div>
                                <p class="text-[0.7rem] text-slate-500">Skor ≥ KKM {{ $angka($kkm) }} dihitung tuntas.</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-admin::card>

{{-- ── Menjodohkan ───────────────────────────────────────────────────────── --}}
<x-admin::card padding="p-0" class="mb-5">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5">
        <div class="flex items-center gap-2">
            <i class="ri ri-link-m text-primary"></i>
            <h4 class="font-semibold text-sm text-ink">Menjodohkan</h4>
        </div>
        <span class="text-xs text-slate-500">{{ $jodoh->count() }} butir dijawab · dinilai otomatis</span>
    </div>

    @if ($jodoh->isEmpty())
        <div class="px-5 py-8 text-center">
            <i class="ri ri-file-close-line text-2xl text-slate-300 mb-1 block"></i>
            <p class="text-sm text-slate-500">Tidak ada jawaban menjodohkan pada attempt ini.</p>
        </div>
    @else
        <div class="space-y-4 p-5">
            @foreach ($jodoh as $item)
                <div class="overflow-hidden rounded-xl border border-line bg-surface">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 px-4 py-2.5 dark:bg-slate-850/60">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Soal Menjodohkan No. {{ $item['question_number'] }}
                        </span>
                        <x-admin::badge variant="secondary" class="font-mono text-xs">
                            {{ $item['menjodohkan']['total_benar'] }}/{{ $item['menjodohkan']['total'] }} baris benar
                        </x-admin::badge>
                    </div>
                    <div class="space-y-3 p-4">
                        <div class="prose prose-sm max-w-none rounded-lg border border-line bg-slate-50 p-3 text-xs leading-relaxed text-slate-800 dark:bg-slate-850 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>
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
</x-admin::card>

{{-- ── Benar/Salah per pernyataan ─────────────────────────────────────────── --}}
<x-admin::card padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5">
        <div class="flex items-center gap-2">
            <i class="ri ri-check-double-line text-primary"></i>
            <h4 class="font-semibold text-sm text-ink">Benar / Salah per Pernyataan</h4>
        </div>
        <span class="text-xs text-slate-500">{{ $pgkk->count() }} butir dijawab · dinilai otomatis</span>
    </div>

    @if ($pgkk->isEmpty())
        <div class="px-5 py-8 text-center">
            <i class="ri ri-file-close-line text-2xl text-slate-300 mb-1 block"></i>
            <p class="text-sm text-slate-500">Tidak ada jawaban benar/salah per pernyataan pada attempt ini.</p>
        </div>
    @else
        <div class="space-y-4 p-5">
            @foreach ($pgkk as $item)
                <div class="overflow-hidden rounded-xl border border-line bg-surface">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-slate-50/60 px-4 py-2.5 dark:bg-slate-850/60">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Soal Benar/Salah No. {{ $item['question_number'] }}
                        </span>
                        <x-admin::badge variant="secondary" class="font-mono text-xs">
                            {{ $item['pgkk']['total_benar'] }}/{{ $item['pgkk']['total'] }} pernyataan benar
                        </x-admin::badge>
                    </div>
                    <div class="space-y-3 p-4">
                        <div class="prose prose-sm max-w-none rounded-lg border border-line bg-slate-50 p-3 text-xs leading-relaxed text-slate-800 dark:bg-slate-850 dark:text-slate-200">{!! $item['question_content'] ?? '' !!}</div>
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
</x-admin::card>

@push('scripts')
<script>
(function () {
    function formatAngka(v) {
        return Number(v).toFixed(2).replace(/\.?0+$/, '');
    }

    function perbaruiRingkasan(result) {
        if (!result) return;
        var elRaw = document.querySelector('[data-summary-raw]');
        var elKatrol = document.querySelector('[data-summary-katrol]');
        var elFinal = document.querySelector('[data-summary-final]');
        var elStatus = document.querySelector('[data-summary-status]');

        if (elRaw) elRaw.textContent = formatAngka(result.raw_score);
        if (elKatrol) {
            var k = Number(result.katrol_points || 0);
            elKatrol.textContent = (k > 0 ? '+' : '') + formatAngka(k);
        }
        if (elFinal) {
            elFinal.textContent = formatAngka(result.final_score);
            elFinal.className = 'mt-1 font-mono text-lg font-bold ' + (result.is_passed ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400');
        }
        if (elStatus) {
            elStatus.innerHTML = result.is_passed
                ? '<i class="ri ri-checkbox-circle-fill"></i> LULUS'
                : '<i class="ri ri-close-circle-fill"></i> REMIDI';
        }

        var sisaIsian = document.querySelectorAll('[data-koreksi-item][data-koreksi-type="isian"][data-terkoreksi="0"]').length;
        var sisaEsai = document.querySelectorAll('[data-koreksi-item][data-koreksi-type="esai"][data-terkoreksi="0"]').length;
        var sisaTotal = sisaIsian + sisaEsai;
        var elPending = document.querySelector('[data-summary-pending]');
        var elPendingDetail = document.querySelector('[data-summary-pending-detail]');
        if (elPending) {
            elPending.textContent = String(sisaTotal);
            elPending.className = 'mt-1 font-mono text-lg font-bold ' + (sisaTotal > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400');
        }
        if (elPendingDetail) {
            elPendingDetail.textContent = 'Isian ' + sisaIsian + ' · Esai ' + sisaEsai;
        }
    }

    // Koreksi manual: satu tombol per butir. Skor dikirim 0–100, server
    // menormalkannya dan mengagregasi ulang nilai akhir lewat mesin yang sama
    // dengan submit — katrol yang sudah ditetapkan tetap dipertahankan.
    document.querySelectorAll('[data-koreksi-item]').forEach(function (kartu) {
        var tombol = kartu.querySelector('[data-koreksi-simpan]');
        var masukan = kartu.querySelector('[data-koreksi-input]');
        var status = kartu.querySelector('[data-koreksi-status]');

        if (!tombol || !masukan) {
            return;
        }

        kartu.querySelectorAll('[data-koreksi-quick]').forEach(function (quickBtn) {
            quickBtn.addEventListener('click', function () {
                masukan.value = quickBtn.dataset.koreksiQuick;
                tombol.click();
            });
        });

        tombol.addEventListener('click', function () {
            var nilai = parseFloat(masukan.value);

            if (!Number.isFinite(nilai) || nilai < 0 || nilai > 100) {
                cbtToast('error', 'Isi skor 0–100 lebih dahulu.');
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
                body: JSON.stringify({ score: nilai })
            }).then(function (r) {
                return r.json().then(function (d) {
                    if (!r.ok) {
                        throw new Error(d.message || 'Skor ditolak server.');
                    }

                    return d;
                });
            }).then(function (d) {
                kartu.dataset.terkoreksi = '1';

                if (status) {
                    status.textContent = 'Dikoreksi manual';
                    status.className = 'inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300';
                }

                perbaruiRingkasan(d.data && d.data.result);
                cbtToast('success', d.message || 'Skor disimpan.');
            }).catch(function (e) {
                cbtToast('error', 'Gagal: ' + e.message);
            }).finally(function () {
                tombol.disabled = false;
            });
        });
    });
})();
</script>
@endpush
@endsection
