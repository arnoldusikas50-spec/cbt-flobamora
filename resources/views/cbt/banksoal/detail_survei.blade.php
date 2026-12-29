@extends('layouts.cbt_admin')

@php
    $questions = $bank->questions ?? collect();
    $kategoriLabel = \App\Support\SurveiDimensi::labelKategori($bank->kategori_bank);
    $dimensiMap = \App\Support\SurveiDimensi::dimensiUntuk((string) $bank->kategori_bank);
    $perTipe = $questions->groupBy(fn ($q) => $q->question_type?->value ?? 'likert');
    $perDimensi = $questions->groupBy(fn ($q) => $q->dimensi_survei ?: 'umum');
@endphp

@section('title')Detail Bank Survei — {{ $bank->code }}@endsection
@section('page-title', 'Detail Bank Survei')
@section('page-icon', 'ri-survey-line')
@section('page-subtitle'){{ $bank->labelTampil(' — ') }} &bull; {{ $kategoriLabel }}@endsection

@section('content')
<div class="fade-in-up space-y-4">
    <x-admin::card :title="'Informasi Instrumen: ' . $bank->labelTampil(' - ')" icon="ri ri-information-line">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.admin.bank_soal') }}">
                    Kembali
                </x-admin::button>
                <x-admin::button variant="primary" size="sm" icon="ri ri-edit-2-line" href="{{ route('cbt.question_banks.editor', $bank->id) }}">
                    Kelola Pernyataan
                </x-admin::button>
            </div>
        </x-slot:actions>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4 text-xs">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5">
                <div class="text-[11px] font-semibold text-emerald-700">Kategori Instrumen</div>
                <div class="mt-1 font-bold text-emerald-900">{{ $kategoriLabel }}</div>
            </div>
            <div class="rounded-xl border border-line bg-surface-muted/50 p-3.5">
                <div class="text-[11px] font-semibold text-ink-muted">Total Pernyataan</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-ink-strong">{{ $questions->count() }}</div>
            </div>
            <div class="rounded-xl border border-line bg-surface-muted/50 p-3.5">
                <div class="text-[11px] font-semibold text-ink-muted">Jumlah Dimensi Terisi</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-ink-strong">{{ $perDimensi->count() }}</div>
            </div>
            <div class="rounded-xl border border-line bg-surface-muted/50 p-3.5">
                <div class="text-[11px] font-semibold text-ink-muted">Status Penguncian</div>
                <div class="mt-1 font-bold {{ !empty($isLocked) ? 'text-rose-600' : 'text-emerald-700' }}">
                    {{ !empty($isLocked) ? 'Terkunci (Jadwal Aktif)' : 'Dapat Diedit' }}
                </div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            @foreach (['likert' => 'Skala Likert', 'frekuensi' => 'Skala Frekuensi', 'kondisi' => 'Pilihan Kondisi', 'ya_tidak' => 'Ya / Tidak'] as $tk => $tl)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-muted px-3 py-1 font-semibold text-ink-strong">
                    {{ $tl }}: <span class="font-mono font-bold">{{ $perTipe->get($tk, collect())->count() }}</span>
                </span>
            @endforeach
        </div>
    </x-admin::card>

    <x-admin::card title="Daftar Pernyataan Survei (Tanpa Kunci Benar/Salah)" icon="ri ri-list-check" padding="p-0">
        @if ($questions->isEmpty())
            <div class="p-8 text-center text-sm text-ink-muted">
                Belum ada pernyataan pada bank survei ini. Klik <strong>Kelola Pernyataan</strong> untuk mulai menambahkan.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-left text-[11px] uppercase tracking-wider text-ink-muted">
                            <th class="w-12 px-3 py-2.5 text-center">No</th>
                            <th class="w-36 px-3 py-2.5">Format</th>
                            <th class="w-48 px-3 py-2.5">Dimensi / Aspek</th>
                            <th class="px-3 py-2.5">Pernyataan &amp; Skala Jawaban</th>
                            <th class="w-28 px-3 py-2.5 text-center">Arah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($questions as $q)
                            @php $opsiList = $q->opsiSurveiNormal(); @endphp
                            <tr class="align-top hover:bg-surface-muted/40">
                                <td class="px-3 py-3 text-center font-mono font-bold text-ink-strong">{{ $q->number }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700">
                                        {{ $q->question_type?->label() ?? $q->question_type }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 font-medium text-ink-strong">
                                    {{ $dimensiMap[$q->dimensi_survei] ?? ($q->dimensi_survei ? ucwords(str_replace('_', ' ', $q->dimensi_survei)) : 'Umum') }}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-medium text-ink-strong">{!! $q->content !!}</div>
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($opsiList as $op)
                                            <span class="rounded bg-surface-muted px-2 py-0.5 text-[10px] text-ink-muted">
                                                <strong class="text-ink-strong">{{ $op['kode'] }}.</strong> {{ $op['label'] }}
                                                @if ($op['indeks'] !== null)
                                                    <span class="font-mono text-primary-600">({{ $op['indeks'] }})</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    @if ($q->arah_pernyataan === 'negatif')
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Negatif</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Positif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin::card>
</div>
@endsection
