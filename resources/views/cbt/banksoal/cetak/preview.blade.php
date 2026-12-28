@extends('layouts.cbt_admin')

@php
    $docLabels = [
        'naskah' => 'Naskah Soal',
        'kisi_kisi' => 'Kisi-Kisi Penulisan Soal',
        'kartu_soal' => 'Kartu Soal',
    ];
    $docIcons = [
        'naskah' => 'ri-file-text-line',
        'kisi_kisi' => 'ri-table-line',
        'kartu_soal' => 'ri-bank-card-line',
    ];
    $orientasiLabel = $aktifDoc === 'kisi_kisi' ? 'A4 Landscape' : 'A4 Portrait';
    $docTitle = $docLabels[$aktifDoc] ?? 'Dokumen Cetak';
    $docIcon = $docIcons[$aktifDoc] ?? 'ri-file-list-3-line';
    $standaloneUrl = $docUrl . (str_contains($docUrl, '?') ? '&' : '?') . 'standalone=1';
    $embedUrl = $docUrl . (str_contains($docUrl, '?') ? '&' : '?') . 'embed=1';
    $initialHeight = $aktifDoc === 'kisi_kisi' ? '760px' : '980px';
@endphp

@section('title')Pratinjau {{ $docTitle }} — {{ $bank->name ?: $bank->code }}@endsection
@section('page-title')Pratinjau {{ $docTitle }}@endsection
@section('page-icon', $docIcon)

@section('styles')
<style>
@media print {
    body * { visibility: hidden !important; }
    #cbt-preview-frame-wrap, #cbt-preview-frame-wrap * { visibility: visible !important; }
    #cbt-preview-frame-wrap {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
    }
}
</style>
@endsection

@section('content')
<div class="space-y-4" x-data="{
    zoom: 1,
    loading: true,
    sendZoom(action, value = 0) {
        if (action === 'reset') this.zoom = 1;
        else if (action === 'delta') this.zoom = Math.max(0.5, Math.min(1.5, +(this.zoom + value).toFixed(1)));
        const frame = this.$refs.previewFrame;
        if (frame && frame.contentWindow) {
            frame.contentWindow.postMessage({ type: 'cbt-preview-zoom', action, value }, '*');
        }
    },
    printDoc() {
        const frame = this.$refs.previewFrame;
        if (frame && frame.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        } else {
            window.open(@js($standaloneUrl), '_blank', 'noopener');
        }
    },
    autoResizeFrame() {
        this.loading = false;
        const frame = this.$refs.previewFrame;
        if (!frame) return;
        try {
            const doc = frame.contentDocument || frame.contentWindow.document;
            if (doc && doc.body) {
                const h = Math.max(doc.body.scrollHeight, doc.documentElement.scrollHeight, 720);
                frame.style.height = (h + 40) + 'px';
            }
        } catch (e) {}
    }
}">
    {{-- Toolbar Sticky Pratinjau (gaya Modul Ajar) --}}
    <div class="sticky top-2 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="flex min-w-0 items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-blue-100 bg-blue-50 text-blue-600 dark:border-blue-800/50 dark:bg-blue-950/40 dark:text-blue-400">
                <i class="{{ $docIcon }} text-lg"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                    <a href="{{ route('cbt.admin.dashboard') }}" class="text-blue-600 hover:underline dark:text-blue-400">DASHBOARD</a>
                    <span class="mx-1">/</span>
                    <a href="{{ route('cbt.admin.bank_soal') }}" class="text-blue-600 hover:underline dark:text-blue-400">BANK SOAL</a>
                    <span class="mx-1">/</span>
                    <span>PRATINJAU {{ strtoupper($docTitle) }}</span>
                </div>
                <h2 class="max-w-md truncate text-sm font-bold text-slate-800 dark:text-slate-100">{{ $bank->name ?: $bank->code }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 font-mono font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        {{ $bank->code }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 font-medium text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                        <i class="ri-book-2-line text-[10px]"></i> {{ $bank->subject?->name ?? '—' }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        <i class="ri-file-copy-2-line text-[10px]"></i> {{ $orientasiLabel }} &middot; {{ count($rows) }} Soal
                    </span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            {{-- Switcher dokumen --}}
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800">
                <a href="{{ route('cbt.question_banks.cetak_naskah', $bank->id) }}"
                   class="rounded-md px-2.5 py-1 font-semibold no-underline transition {{ $aktifDoc === 'naskah' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">
                    Naskah
                </a>
                <a href="{{ route('cbt.question_banks.cetak_kisi_kisi', $bank->id) }}"
                   class="rounded-md px-2.5 py-1 font-semibold no-underline transition {{ $aktifDoc === 'kisi_kisi' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">
                    Kisi-Kisi
                </a>
                <a href="{{ route('cbt.question_banks.cetak_kartu_soal', $bank->id) }}"
                   class="rounded-md px-2.5 py-1 font-semibold no-underline transition {{ $aktifDoc === 'kartu_soal' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">
                    Kartu Soal
                </a>
            </div>

            {{-- Zoom controls --}}
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-1 py-0.5 dark:border-slate-700 dark:bg-slate-800">
                <button type="button" @click="sendZoom('delta', -0.1)" class="cursor-pointer px-2 py-1 text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">&minus;</button>
                <span class="px-2 font-semibold text-slate-700 dark:text-slate-200" x-text="Math.round(zoom * 100) + '%'">100%</span>
                <button type="button" @click="sendZoom('delta', 0.1)" class="cursor-pointer px-2 py-1 text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">+</button>
                <button type="button" @click="sendZoom('fit')" class="cursor-pointer border-l border-slate-200 px-2 py-1 font-medium text-slate-600 hover:text-slate-900 dark:border-slate-700 dark:text-slate-300 dark:hover:text-white">Fit</button>
            </div>

            <button type="button" @click="printDoc()"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white shadow-xs transition hover:bg-emerald-700">
                <i class="ri-printer-line"></i> Cetak
            </button>
            <a href="{{ $standaloneUrl }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-medium text-slate-700 no-underline transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                <i class="ri-external-link-line"></i> Tab Baru
            </a>
            <a href="{{ route('cbt.admin.bank_soal') }}"
               class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 no-underline transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700" title="Kembali ke Bank Soal">
                <i class="ri-arrow-left-line"></i>
            </a>
        </div>
    </div>

    {{-- Canvas Pratinjau Kertas A4 (di dalam layout admin) --}}
    <div id="cbt-preview-frame-wrap" class="relative overflow-hidden rounded-2xl border border-slate-200 bg-[#2b3036] shadow-inner dark:border-slate-700">
        <div x-show="loading" x-cloak
             class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center bg-[#2b3036]/90">
            <div class="flex flex-col items-center gap-2 text-slate-200">
                <i class="ri-loader-4-line animate-spin text-3xl text-blue-400"></i>
                <span class="text-xs font-semibold">Menyiapkan pratinjau {{ $docTitle }}...</span>
            </div>
        </div>
        <iframe x-ref="previewFrame"
                src="{{ $embedUrl }}"
                @load="autoResizeFrame()"
                title="Pratinjau {{ $docTitle }}"
                style="width: 100%; height: {{ $initialHeight }}; border: 0; display: block; background: #2b3036;"></iframe>
    </div>
</div>
@endsection
