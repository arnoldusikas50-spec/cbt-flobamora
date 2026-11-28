@extends('layouts.cbt_admin')

@section('title', 'Tujuan Pembelajaran (TP)')
@section('page-title', 'Tujuan Pembelajaran (TP)')
@section('page-icon', 'bi-bullseye')

@section('page-subtitle')
    <i class="bi bi-calendar3 mr-1"></i>{{ $activeYear?->year ?? ($periode['tahun'] ?? '-') }} &mdash; Semester {{ $activeSemester?->semester ?? ($periode['semester'] ?? '-') }}
@endsection

@if($isAdmin || $isPanitia)
@section('page-actions')
    <div class="relative w-full sm:w-[260px]">
        <i class="bi bi-person-workspace pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
        <select id="id_guru_monitor" aria-label="Pantau guru" onchange="changeGuru(this.value)"
                class="w-full appearance-none rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
            <option value="">-- Pilih Guru --</option>
            @foreach ($gurus as $g)
                <option value="{{ $g->id }}" {{ (isset($idGuruSelected) && (int)$idGuruSelected === (int)$g->id) ? 'selected' : '' }}>
                    {{ $g->name }}
                </option>
            @endforeach
        </select>
        <i class="bi bi-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
    </div>
@endsection
@endif

@section('styles')
<style>
/* ============================================================
   TUJUAN PEMBELAJARAN — UI/UX Enhancements
   ============================================================ */

/* Sticky thead */
#tpTable thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    background: #f8fafc;
    box-shadow: inset 0 -2px 0 #e2e8f0;
}
/* Area gulir tabel (maks 62vh) dengan scroll horizontal di layar sempit */
.tp-table-wrap {
    max-height: 62vh;
    overflow: auto;
    -webkit-overflow-scrolling: touch;
}

/* Filter chips — badges for active filters with remove */
.tp-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.72rem;
    font-weight: 600;
    color: #1e293b;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    padding: 0.15rem 0.6rem 0.15rem 0.35rem;
    margin: 0.2rem 0.3rem 0.2rem 0;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.tp-filter-chip:hover {
    background: #e0e7ff;
    border-color: #c7d2fe;
    color: #3730a3;
}
.tp-filter-chip-remove {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #64748b;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    line-height: 1;
    cursor: pointer;
    transition: background 0.15s;
}
.tp-filter-chip-remove:hover { background: #ef4444; }

/* Toast notification system */
#tp-toast-container {
    position: fixed;
    top: 1.5rem;
    right: 1.5rem;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    pointer-events: none;
}
.tp-toast {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.85rem 1rem;
    border-radius: 10px;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
    min-width: 300px;
    max-width: 450px;
    animation: tpSlideIn 0.3s ease-out, tpSlideOut 0.3s ease-in 2.7s forwards;
    pointer-events: auto;
    font-size: 0.85rem;
}
.tp-toast-info { background: #dbeafe; border-left: 4px solid #2563eb; color: #1e3a8a; }
.tp-toast-success { background: #dcfce7; border-left: 4px solid #16a34a; color: #14532d; }
.tp-toast-warning { background: #fef3c7; border-left: 4px solid #d97706; color: #92400e; }
.tp-toast-error { background: #fee2e2; border-left: 4px solid #dc2626; color: #991b1b; }
.tp-toast-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    flex: none;
}
.tp-toast-info .tp-toast-icon { background: #bfdbfe; color: #2563eb; }
.tp-toast-success .tp-toast-icon { background: #bbf7d0; color: #16a34a; }
.tp-toast-warning .tp-toast-icon { background: #fde68a; color: #d97706; }
.tp-toast-error .tp-toast-icon { background: #fecaca; color: #dc2626; }
.tp-toast-msg { font-weight: 600; }
.tp-toast-close {
    background: none;
    border: 0;
    cursor: pointer;
    padding: 0.2rem;
    margin-left: auto;
    opacity: 0.6;
    transition: opacity 0.15s;
}
.tp-toast-close:hover { opacity: 1; }

@keyframes tpSlideIn {
    from { transform: translateX(120%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
@keyframes tpSlideOut {
    to { transform: translateX(120%); opacity: 0; }
}

/* Keyboard shortcut hint */
.tp-kbd-hint {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 0.1rem 0.4rem;
    font-size: 0.7rem;
    color: #475569;
    font-family: ui-monospace, SFMono-Regular, monospace;
}
.tp-kbd-hint kbd {
    background: #e2e8f0;
    border-radius: 3px;
    padding: 0.05rem 0.25rem;
    font-size: 0.65rem;
    font-weight: 700;
}

/* Keyboard shortcut help modal */
.tp-shortcut-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.75rem;
}
.tp-shortcut-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0.75rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.85rem;
}
.tp-shortcut-item .tp-kbd-hint { font-size: 0.65rem; }

/* Row status visual indicators */
.tp-row[data-status="nonaktif"] {
    opacity: 0.7;
    filter: grayscale(0.3);
}
/* Action button group */
.tp-btn-action-group {
    display: flex;
    gap: 0.2rem;
    justify-content: center;
}
.tp-btn-action {
    width: 34px; height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid transparent;
    background: #f1f5f9;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s;
    font-size: 0.85rem;
}
.tp-btn-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
}
.tp-btn-action-magic:hover { background: #dbeafe; color: #2563eb; border-color: #bfdbfe; }
.tp-btn-action-edit:hover { background: #dcfce7; color: #16a34a; border-color: #bbf7d0; }
.tp-btn-action-delete:hover { background: #fee2e2; color: #dc2626; border-color: #fecaca; }
.tp-btn-action.is-disabled { opacity: 0.5; cursor: not-allowed; }

/* Bulk actions slide-in */
@keyframes tpSlideDown {
    from { transform: translateY(-10px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
#bulk-actions {
    animation: tpSlideDown 0.2s ease-out;
}

/* Status switch tunggal: satu kontrol jelas */
.tp-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    cursor: pointer;
    user-select: none;
    border: 0;
    background: transparent;
    padding: 0.25rem 0.2rem;
    border-radius: 999px;
}
.tp-switch:focus-visible {
    outline: 2px solid #4f46e5;
    outline-offset: 2px;
}
.tp-switch .track {
    position: relative;
    width: 44px;
    height: 24px;
    border-radius: 999px;
    background: #cbd5e1;
    transition: background 0.2s ease;
    flex: none;
}
.tp-switch .track::after {
    content: "";
    position: absolute;
    top: 3px;
    left: 3px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.25);
    transition: transform 0.2s ease;
}
.tp-switch[aria-checked="true"] .track { background: linear-gradient(135deg, #22c55e, #16a34a); }
.tp-switch[aria-checked="true"] .track::after { transform: translateX(20px); }
.tp-switch .lbl { font-size: 0.75rem; font-weight: 600; color: #475569; min-width: 58px; text-align: left; }
.tp-switch[aria-checked="true"] .lbl { color: #15803d; }
.tp-switch.is-locked { cursor: not-allowed; opacity: 0.65; }
.tp-switch.is-busy { pointer-events: none; opacity: 0.6; }

/* Rumusan panjang: clamp 3 baris, klik untuk bentang */
.tp-text {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    cursor: pointer;
}
.tp-row.expanded .tp-text {
    -webkit-line-clamp: unset;
    display: block;
}
.tp-more {
    font-size: 0.72rem;
    font-weight: 600;
    color: #4f46e5;
    background: none;
    border: 0;
    padding: 0;
    margin-top: 2px;
}
.tp-more:hover { text-decoration: underline; }

/* Baris terpilih */
.tp-row.row-selected { background-color: #eef2ff !important; }
.tp-row.row-selected:hover { background-color: #e0e7ff !important; }

/* Strip ringkasan per mapel */
#tp-stats-strip { scrollbar-width: thin; }
.tp-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    white-space: nowrap;
    font-size: 0.75rem;
    font-weight: 600;
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    padding: 0.25rem 0.7rem;
    transition: all 0.15s ease;
    cursor: pointer;
}
.tp-chip:hover { background: #e0e7ff; border-color: #c7d2fe; color: #3730a3; }
.tp-chip.active { background: #4f46e5; border-color: #4f46e5; color: #fff; }
.tp-chip-n {
    font-size: 0.7rem;
    font-weight: 700;
    background: rgba(0,0,0,0.08);
    border-radius: 999px;
    padding: 0 0.45rem;
    line-height: 1.5;
}
.tp-chip.active .tp-chip-n { background: rgba(255,255,255,0.25); }

/* Header sortir */
.th-sort { user-select: none; }
.th-sort:hover { color: #4f46e5 !important; }
.th-sort-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.1rem;
    font: inherit;
    color: inherit;
    background: none;
    border: 0;
    padding: 0;
    cursor: pointer;
    white-space: nowrap;
}
.th-sort-btn:focus-visible {
    outline: 2px solid #0b5fef;
    outline-offset: 2px;
    border-radius: 4px;
}
.sort-ind { font-size: 0.7rem; color: #4f46e5; margin-left: 2px; }

/* Salin rumusan */
.tp-copy {
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
    background: none;
    border: 0;
    padding: 0 2px;
    opacity: 0;
    transition: opacity 0.15s ease;
}
.tp-row:hover .tp-copy, .tp-row:focus-within .tp-copy { opacity: 1; }
.tp-copy:hover { color: #4f46e5; }
@media (hover: none) { .tp-copy { opacity: 1; } }

.kko-pick { font-size: 0.72rem; padding: 0.15rem 0.7rem; }

/* Pagination Custom Styles */
#tp-pagination-nav .tp-page-btn {
    border-radius: 8px;
    padding: 0.3rem 0.65rem;
    font-size: 0.825rem;
    font-weight: 600;
    color: #4f46e5;
    background-color: #ffffff;
    border: 1px solid #e2e8f0;
    transition: all 0.15s ease-in-out;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    text-decoration: none;
}
#tp-pagination-nav .tp-page-btn:hover {
    background-color: #eef2ff;
    border-color: #c7d2fe;
    color: #3730a3;
}
#tp-pagination-nav .tp-page-btn.is-active {
    background-color: #4f46e5;
    border-color: #4f46e5;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(79, 70, 229, 0.3);
}
#tp-pagination-nav .tp-page-btn.is-disabled {
    color: #94a3b8;
    background-color: #f8fafc;
    border-color: #e2e8f0;
    pointer-events: none;
}

#tpTable th {
    font-size: 0.78rem;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}
.tp-row:hover {
    background-color: #f8fafc !important;
}
</style>
@endsection

@section('content')
@php
    $mapelSelected = request('mapel_id') ?: request('mapel');
    $tingkatSelected = request('tingkat');
    $semesterSelected = request('semester');
    $statusSelected = request('status');

    $romawiTingkat = [
        '7' => 'VII',
        '8' => 'VIII',
        '9' => 'IX',
        '10' => 'X',
        '11' => 'XI',
        '12' => 'XII',
        '13' => 'XIII',
    ];
    $tingkatLabel = static fn ($t): string => $romawiTingkat[(string) $t] ?? (string) $t;

    $exportParams = [];
    if ($idGuruSelected > 0) $exportParams['id_guru'] = $idGuruSelected;
    if ($mapelSelected) $exportParams['mapel_id'] = $mapelSelected;
    if (!empty($tingkatSelected)) $exportParams['tingkat'] = $tingkatSelected;
    if (!empty($statusSelected)) $exportParams['status'] = $statusSelected;
    if (!empty($semesterSelected)) $exportParams['semester'] = $semesterSelected;
    $exportQs = $exportParams ? '?' . http_build_query($exportParams) : '';

    // Kelas Tailwind yang dipakai berulang di view ini.
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpSm = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpSel = 'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-full text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-slate-300 bg-white px-3 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnPill = $btnBase . ' px-2.5 py-1';
    $badgePill = 'inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-700';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3';
    $modalBody = 'p-5';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
@endphp

<!-- Main Card Container -->
<x-admin::card class="mb-4 overflow-visible" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-primary-50 text-primary-600">
                    <i class="bi bi-journal-plus text-xl"></i>
                </span>
                <div>
                    <h5 class="text-base font-bold text-slate-800">Data Tujuan Pembelajaran</h5>
                    <p class="text-xs text-slate-500">Rumuskan TP yang terukur sesuai pembelajaran mendalam</p>
                </div>
            </div>

            <!-- Bulk Actions Toolbar (Muncul saat ada checkbox terpilih) -->
            <div id="bulk-actions" class="hidden items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1">
                <span class="text-xs font-semibold text-slate-500">
                    <span id="count-checked" class="font-bold text-primary-600">0</span> dipilih:
                </span>
                <button type="button" class="{{ $btnPill }} bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500 whitespace-nowrap" onclick="bulkToggleStatus('aktif')" title="Aktifkan TP Terpilih">
                    <i class="bi bi-check-circle"></i>Aktifkan
                </button>
                <button type="button" class="{{ $btnPill }} bg-slate-600 text-white hover:bg-slate-700 focus-visible:ring-slate-400 whitespace-nowrap" onclick="bulkToggleStatus('nonaktif')" title="Nonaktifkan TP Terpilih">
                    <i class="bi bi-x-circle"></i>Nonaktifkan
                </button>
                <button id="btn-bulk-delete" type="button" class="{{ $btnPill }} bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-400 whitespace-nowrap" onclick="bulkDelete()" title="Hapus TP Terpilih">
                    <i class="bi bi-trash"></i>Hapus
                </button>
                <button type="button" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-200 hover:text-slate-700" onclick="clearTpSelection()" title="Batalkan pilihan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <!-- Dropdown Ekspor & Impor -->
            <div class="relative" x-data="{ open: false }">
                <button class="{{ $btnGhost }}" type="button" @click="open = !open" @click.outside="open = false" :aria-expanded="open.toString()">
                    <i class="bi bi-arrow-down-up"></i>Ekspor / Impor
                    <i class="bi bi-chevron-down text-[0.6rem] opacity-70"></i>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     class="absolute right-0 z-50 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-2 text-[0.85rem] shadow-xl">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Ekspor Data</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.export_pdf') }}{{ $exportQs }}" target="_blank">
                        <i class="bi bi-file-earmark-pdf text-red-600"></i>Ekspor Dokumen PDF
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.export') }}{{ $exportQs }}" target="_blank">
                        <i class="bi bi-file-earmark-excel text-emerald-600"></i>Ekspor File CSV / Excel
                    </a>
                    <hr class="my-1 border-slate-200">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Impor &amp; Template</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="javascript:void(0)" onclick="openImportModal()">
                        <i class="bi bi-upload text-primary-600"></i>Impor TP dari CSV / Excel
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.template') }}">
                        <i class="bi bi-download text-slate-500"></i>Unduh Format Template CSV
                    </a>
                </div>
            </div>

            <!-- Salin TP -->
            <button type="button" class="{{ $btnBase }} border border-sky-300 bg-white px-3 py-1.5 text-sky-700 hover:bg-sky-50 focus-visible:ring-sky-400" onclick="openCopyModal()" title="Salin TP dari Semester Lain">
                <i class="bi bi-copy"></i>Salin TP
            </button>

            <!-- Generate AI (CP 046) -->
            <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-primary-500/10 px-3 py-1.5 text-primary-700 hover:bg-primary-500/20 focus-visible:ring-primary-500 dark:text-primary-300" onclick="openAiTpModal()" title="Generate Tujuan Pembelajaran dengan AI sesuai CP 046">
                <i class="bi bi-stars"></i>Generate AI (CP 046)
            </button>

            <!-- Tambah Massal -->
            <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-white px-3 py-1.5 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" onclick="openBatchModal()" title="Tambah TP Massal">
                <i class="bi bi-list-columns"></i>Tambah Massal
            </button>

            <!-- Tambah TP Utama -->
            <button type="button" class="{{ $btnBase }} bg-primary-600 px-3.5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" onclick="modalAdd()" id="btn-tambah-tp">
                <i class="bi bi-plus-lg"></i>Tambah TP
            </button>
        </div>
    </div>

    <!-- Filter Toolbar & Live Search -->
    <div class="border-b border-slate-200 bg-slate-50/75 px-4 py-2.5">
        <form action="{{ route('cbt.guru.tujuan.index') }}" method="get" id="filter-form" class="flex flex-wrap items-center gap-2">
            @if ($isAdmin || $isPanitia)
            <div>
                <select name="id_guru" id="filter-guru" aria-label="Filter guru" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:180px;">
                    <option value="">— Semua Guru —</option>
                    @foreach ($gurus as $g)
                        <option value="{{ $g->id }}" {{ ((int)$idGuruSelected === (int)$g->id) ? 'selected' : '' }}>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <select name="mapel_id" id="filter-mapel" aria-label="Filter mata pelajaran" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:160px;">
                    <option value="">— Semua Mapel —</option>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ (string)$mapelSelected === (string)$sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="tingkat" id="filter-tingkat" aria-label="Filter kelas" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:110px;">
                    <option value="">— Semua Kelas —</option>
                    @foreach ($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string)$tingkatSelected === (string)$t ? 'selected' : '' }}>Kls {{ $tingkatLabel($t) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="semester" id="filter-semester" aria-label="Filter semester" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:125px;">
                    <option value="">— Semua Semester —</option>
                    @foreach ($semesters as $s)
                        <option value="{{ $s->id }}" {{ (string)$semesterSelected === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="status" id="filter-status" aria-label="Filter status" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:110px;">
                    <option value="">— Status —</option>
                    <option value="aktif" {{ $statusSelected === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ $statusSelected === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Live Search Input -->
            <div>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text" id="live-search-tp" aria-label="Cari tujuan pembelajaran"
                           class="{{ $inpSm }} pl-7 pr-8" placeholder="Cari TP, kode, mapel... ( / )" oninput="onLiveSearchInput()" style="min-width:200px;" autocomplete="off">
                    <button type="button" id="btn-clear-search" onclick="clearLiveSearch()" title="Hapus pencarian (Esc)"
                            class="absolute right-1.5 top-1/2 hidden -translate-y-1/2 rounded-full p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <i class="bi bi-x-circle-fill"></i>
                    </button>
                </div>
            </div>

            @php
                $hasActiveFilter = (!empty($mapelSelected) || !empty($tingkatSelected) || ($semesterSelected !== '' && $semesterSelected !== null) || !empty($statusSelected) || (!empty($idGuruSelected) && ($isAdmin || $isPanitia)));
            @endphp
            @if ($hasActiveFilter)
            <div>
                <a href="{{ route('cbt.guru.tujuan.index', ($isAdmin || $isPanitia) && $idGuruSelected > 0 ? ['id_guru' => $idGuruSelected] : []) }}" class="{{ $btnPill }} border border-red-300 bg-white text-red-600 hover:bg-red-50 focus-visible:ring-red-400" title="Reset Semua Filter">
                    <i class="bi bi-arrow-counterclockwise mr-1"></i>Reset Filter
                </a>
            </div>
            @endif
            
            <div class="ml-auto flex items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full border border-primary-500/30 bg-primary-50 px-3 py-2 text-xs font-semibold text-primary-700" id="filterActiveBadge">
                    <i class="bi bi-filter-circle-fill mr-1"></i><span id="tp-count-badge">{{ $tujuanList->count() }}</span> TP Ditemukan
                </span>
            </div>
        </form>
    </div>

    @if (!empty($stats))
    <!-- Strip ringkasan: sebaran TP per mapel + filter cepat -->
    <div class="px-3 py-2 border-b bg-white flex items-center gap-2 overflow-auto" id="tp-stats-strip">
        <small class="text-slate-500 font-semibold whitespace-nowrap"><i class="bi bi-pie-chart mr-1"></i>Ringkasan:</small>
        <button type="button" class="tp-chip {{ empty($mapelSelected) ? 'active' : '' }}" onclick="filterByMapel('')" title="Tampilkan semua mapel">
            Semua <span class="tp-chip-n">{{ $tujuanList->count() }}</span>
        </button>
        @foreach ($stats as $mid => $s)
            <button type="button" class="tp-chip {{ ((string)$mapelSelected === (string)$mid) ? 'active' : '' }}" onclick="filterByMapel('{{ $mid }}')" title="Tampilkan TP {{ $s['nama'] }}">
                {{ $s['nama'] }} <span class="tp-chip-n">{{ $s['count'] }}</span>
            </button>
        @endforeach
    </div>
    @endif

    <div class="p-0">
        <div class="tp-table-wrap">
        <table class="w-full text-sm" id="tpTable">
            <thead>
                <tr class="whitespace-nowrap">
                    <th width="40" class="py-3 text-center">
                        <input type="checkbox" id="check-all" title="Pilih semua di halaman ini"
                               class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    </th>
                    <th width="5%" class="text-center font-bold text-slate-600">No</th>
                    <th width="14%" class="font-bold text-slate-600 th-sort" data-sort-key="nama" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('nama')" title="Klik untuk mengurutkan berdasar mapel">Mata Pelajaran<span class="sort-ind" id="sort-ind-nama" aria-hidden="true"></span></button></th>
                    <th width="9%" class="font-bold text-slate-600">Kelas</th>
                    <th width="9%" class="font-bold text-slate-600 th-sort" data-sort-key="kode" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('kode')" title="Klik untuk mengurutkan berdasar kode">Kode TP<span class="sort-ind" id="sort-ind-kode" aria-hidden="true"></span></button></th>
                    <th class="font-bold text-slate-600">Rumusan Tujuan Pembelajaran</th>
                    <th width="10%" class="text-center font-bold text-slate-600">Status</th>
                    <th width="12%" class="text-center font-bold text-slate-600">Aksi</th>
                </tr>
            </thead>
            <tbody id="tpTableBody">
                @if ($tujuanList->isEmpty())
                    <tr id="tp-empty-initial">
                        <td colspan="8" class="py-5 text-center text-slate-500">
                            <div class="flex flex-col items-center">
                                <div class="mb-3 flex h-[72px] w-[72px] items-center justify-center rounded-full bg-primary-100">
                                    <i class="bi bi-clipboard-x text-2xl text-primary-600"></i>
                                </div>
                                <h6 class="mb-1 font-bold text-slate-800">
                                    @if($idGuruSelected === 0 && ($isAdmin || $isPanitia))
                                        Belum ada guru yang dipilih
                                    @else
                                        Belum ada data Tujuan Pembelajaran
                                    @endif
                                </h6>
                                <p class="mx-auto mb-3 max-w-[380px] text-xs text-slate-500">
                                    @if($idGuruSelected === 0 && ($isAdmin || $isPanitia))
                                        Pilih salah satu guru pada bilah pemantauan guru di kanan atas untuk mengelola data Tujuan Pembelajarannya.
                                    @else
                                        Rumuskan TP yang terukur: diawali kata kerja operasional + konten/materi yang jelas, sesuai pembelajaran mendalam (berkesadaran, bermakna, menggembirakan).
                                    @endif
                                </p>
                                @if(!($idGuruSelected === 0 && ($isAdmin || $isPanitia)))
                                <div class="flex gap-2">
                                    <button onclick="modalAdd()" class="{{ $btnGhost }}">
                                        <i class="bi bi-plus-lg"></i>Tambah Manual
                                    </button>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @else
                    @foreach ($tujuanList as $i => $tp)
                        @php
                            $isActive = (bool) $tp->is_active;
                            $isUsed = ((int)($tp->kartu_soal_items_count ?? 0) > 0 || (int)($tp->questions_count ?? 0) > 0);
                            $mapelNama = $tp->subject?->name ?? 'Umum';
                            $searchHaystack = mb_strtolower(($tp->kode ?? '') . ' ' . $tp->deskripsi . ' ' . ($tp->materi_pokok ?? '') . ' ' . $mapelNama);
                        @endphp
                        <tr class="tp-row {{ $isUsed ? 'bg-slate-100/40' : '' }}"
                            data-id="{{ $tp->id }}"
                            data-mapel="{{ $tp->mapel_id }}"
                            data-tingkat="{{ $tp->tingkat }}"
                            data-status="{{ $isActive ? 'aktif' : 'nonaktif' }}"
                            data-nama="{{ e(mb_strtolower($mapelNama)) }}"
                            data-kode="{{ e(mb_strtolower($tp->kode ?? '')) }}"
                            data-search="{{ e($searchHaystack) }}">
                            <td class="text-center">
                                <input type="checkbox" class="check-item h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" value="{{ $tp->id }}" {{ $isUsed ? 'data-used="1" title="Sudah digunakan di Kartu Soal / Bank Soal"' : '' }}>
                            </td>
                            <td class="text-center font-semibold text-slate-500 font-mono tp-num">{{ $i + 1 }}</td>
                            <td>
                                <div class="font-semibold text-slate-800">{{ $mapelNama }}</div>
                                @if (!empty($tp->materi_pokok))
                                    <small class="text-slate-500 block truncate" style="max-width: 170px;" title="{{ $tp->materi_pokok }}">
                                        <i class="bi bi-tag mr-1"></i>{{ $tp->materi_pokok }}
                                    </small>
                                @endif
                            </td>
                            <td>
                                @if ($tp->tingkat)
                                    <span class="{{ $badgePill }}">Kls {{ $tp->tingkat }}</span>
                                @else
                                    <span class="text-slate-500" style="font-size: 0.75rem;">—</span>
                                @endif
                                @if ($tp->fase)
                                    <span class="inline-flex items-center rounded-full border border-primary-500/30 bg-primary-50 px-2 py-0.5 text-[0.65rem] font-semibold text-primary-700">{{ $tp->fase }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 font-mono text-[0.75rem] font-semibold text-slate-700">{{ $tp->kode ?: '-' }}</span>
                                @if ($tp->level_kognitif)
                                    <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[0.65rem] font-semibold text-amber-700">{{ $tp->level_kognitif }}</span>
                                @endif
                            </td>
                            <td class="text-xs">
                                <div class="font-medium text-slate-800 tp-text" style="line-height: 1.45;" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this)" title="Klik untuk membentangkan/menciutkan">
                                    @if ($isUsed)
                                        <i class="bi bi-link-45deg text-sky-600 mr-1" title="Terdapat di Kartu Soal / Bank Soal (masih bisa diedit)"></i>
                                    @endif
                                    {{ $tp->deskripsi }}
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <button type="button" class="tp-more hidden" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this.closest('tr').querySelector('.tp-text'))">Selengkapnya</button>
                                    <button type="button" class="tp-copy" onclick="copyTpText(this)" title="Salin rumusan TP" aria-label="Salin rumusan TP"><i class="bi bi-clipboard"></i></button>
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($isUsed && $isActive)
                                    <button type="button" class="tp-switch is-locked" aria-checked="true" aria-disabled="true" title="Terkunci: sudah digunakan di Kartu Soal / Bank Soal" onclick="Swal.fire('Informasi', 'TP yang sudah digunakan di Kartu Soal / Bank Soal tidak dapat dinonaktifkan.', 'info')">
                                        <span class="track"></span><span class="lbl">Aktif</span>
                                    </button>
                                @else
                                    <button type="button" class="tp-switch" role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}" aria-label="Ubah status TP {{ $tp->kode ?: $tp->id }}" title="{{ $isActive ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}" onclick="toggleStatusSwitch(this, {{ $tp->id }})">
                                        <span class="track"></span><span class="lbl">{{ $isActive ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="tp-btn-action-group justify-center">
                                    <button type="button" onclick="duplicateTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-magic" title="Duplikat TP" aria-label="Duplikat TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="bi bi-files"></i>
                                    </button>

                                    <button type="button" onclick='editTp(@json($tp))' class="tp-btn-action tp-btn-action-edit" title="Edit TP" aria-label="Edit TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>

                                    @if ($isUsed)
                                        <button type="button" class="tp-btn-action tp-btn-action-delete" style="cursor: not-allowed;" onclick="Swal.fire('Informasi', 'Tujuan Pembelajaran yang sudah digunakan di Kartu Soal / Bank Soal tidak dapat dihapus.', 'info')" title="Terkunci (Sudah Digunakan)" aria-label="Hapus dikunci">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    @else
                                        <button type="button" onclick="hapus({{ $tp->id }})" class="tp-btn-action tp-btn-action-delete" title="Hapus TP" aria-label="Hapus TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endif

                <!-- Empty state row untuk live search -->
                <tr id="tp-empty-search" style="display: none;">
                    <td colspan="8" class="py-5 text-center text-slate-500">
                        <div class="flex flex-col items-center">
                            <i class="bi bi-search mb-2 text-3xl text-slate-400"></i>
                            <h6 class="mb-1 font-bold text-slate-800">Tidak ada Tujuan Pembelajaran yang cocok</h6>
                            <p class="mb-2 text-xs text-slate-500">Coba kata kunci pencarian lain atau bersihkan pencarian.</p>
                            <button type="button" class="{{ $btnGhost }}" onclick="clearLiveSearch()">
                                <i class="bi bi-x-circle"></i>Bersihkan pencarian
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="tp-toast-container"></div>

    <!-- Filter Chips — active filters shown as removable badges -->
    <div class="flex items-center gap-2 overflow-auto border-b border-slate-200 bg-white px-4 py-2" id="tp-filter-chips" style="display:none;">
        <small class="text-slate-500 font-semibold whitespace-nowrap">Aktif:</small>
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('all')" title="Hapus semua filter">
            Semua <span class="tp-filter-chip-remove" aria-label="Hapus filter semua">×</span>
        </button>
        @if (!empty($mapelSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('mapel')" title="Hapus filter mata pelajaran">
            Mapel: {{ $subjects->firstWhere('id', $mapelSelected)?->name ?? '—' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter mapel">×</span>
        </button>
        @endif
        @if (!empty($tingkatSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('tingkat')" title="Hapus filter kelas">
            Kelas {{ $tingkatSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter kelas">×</span>
        </button>
        @endif
        @if (!empty($semesterSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('semester')" title="Hapus filter semester">
            Semester {{ $semesters->firstWhere('id', $semesterSelected)?->semester ?? $semesterSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter semester">×</span>
        </button>
        @endif
        @if (!empty($statusSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('status')" title="Hapus filter status">
            {{ $statusSelected === 'aktif' ? 'Aktif' : 'Nonaktif' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter status">×</span>
        </button>
        @endif
        @if ($idGuruSelected > 0 && ($isAdmin || $isPanitia))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('guru')" title="Hapus filter guru">
            Guru: {{ App\Models\Teacher::find($idGuruSelected)?->name ?? '' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter guru">×</span>
        </button>
        @endif
    </div>

    <!-- Card Footer: Pagination Controls & Information -->
    <div class="border-t border-slate-200 bg-white px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-3" id="tp-pagination-container">
            <!-- Showing info + Rows per page -->
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <div>
                    Menampilkan <span id="pagination-from" class="font-bold text-slate-800">0</span> – <span id="pagination-to" class="font-bold text-slate-800">0</span> dari <span id="pagination-total" class="font-bold text-slate-800">{{ $tujuanList->count() }}</span> data TP
                </div>
                <div class="flex items-center sm:ml-2">
                    <span>Tampilkan</span>
                    <select id="tp-per-page" aria-label="Jumlah baris per halaman" class="{{ $inpSel }} mx-1 inline-block w-auto" onchange="changeTpPageSize(this.value)">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="-1">Semua</option>
                    </select>
                    <span>baris</span>
                </div>
            </div>

            <!-- Pagination Navigation Buttons -->
            <nav aria-label="Navigasi Halaman Tujuan Pembelajaran">
                <ul class="flex flex-wrap items-center gap-1" id="tp-pagination-nav">
                    <!-- Populated dynamically via JS -->
                </ul>
            </nav>
        </div>
    </div>

    <div class="rounded-b-2xl border-t border-slate-200 bg-slate-50/60 p-3">
        <small class="flex items-center gap-2 text-slate-500">
            <i class="bi bi-info-circle-fill text-primary-600"></i>
            <span>
                Rumuskan TP yang <strong>terukur</strong> (KKO + materi jelas) sesuai <strong>pembelajaran mendalam</strong>: berkesadaran, bermakna, menggembirakan.
            </span>
        </small>
    </div>
</x-admin::card>

<!-- Modal Manual Form (Tambah / Edit TP) -->
<div id="modalTp" role="dialog" aria-modal="true" aria-labelledby="modalTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalTp'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-3xl">
        <form id="formTp" action="{{ route('cbt.guru.tujuan.store') }}" method="post">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }} tp-modal-title" id="modalTitle">Tambah Tujuan Pembelajaran</h5>
                <button type="button" data-tp-close class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="max-h-[75vh] overflow-y-auto {{ $modalBody }}">
                <input type="hidden" name="id_tujuan" id="id_tujuan">
                <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">

                <!-- Informasi Dasar -->
                <div class="mb-3 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-emerald-800">
                    <p class="text-xs"><i class="bi bi-lightbulb mr-1"></i><strong>TP terukur + pembelajaran mendalam:</strong> awali dengan kata kerja operasional (mis. <em>menganalisis, menjelaskan, menerapkan</em>), tulis konten/materi yang jelas, dan pastikan bermakna bagi peserta didik &mdash; <strong>berkesadaran, bermakna, menggembirakan</strong>.</p>
                </div>

                <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $lbl }}">Mata Pelajaran <span class="text-red-600">*</span></label>
                        <select name="mapel_id" id="id_mapel" class="{{ $inp }}" required>
                            <option value="">&mdash; Pilih Mapel &mdash;</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Kelas</label>
                        <select name="tingkat" id="tingkat" class="{{ $inp }}" onchange="autoGenerateNextKode()">
                            <option value="">&mdash; Umum &mdash;</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}" {{ $t == '10' ? 'selected' : '' }}>Kelas {{ $tingkatLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Semester</label>
                        <select name="academic_semester_id" id="id_smt" class="{{ $inp }}">
                            <option value="">&mdash; Pilih &mdash;</option>
                            @foreach ($semesters as $s)
                                <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                    {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <div class="mb-1 flex items-center justify-between">
                            <label class="{{ $lbl }} mb-0">Kode TP</label>
                            <button type="button" class="text-[0.72rem] font-semibold text-primary-600 hover:underline" onclick="autoGenerateNextKode()"><i class="bi bi-magic mr-1"></i>Auto Kode</button>
                        </div>
                        <input type="text" name="kode" id="kode" class="{{ $inp }}" placeholder="Contoh: 10.1">
                    </div>
                </div>

                <!-- Inti: Rumusan TP -->
                <div class="mb-1">
                    <div class="mb-1 flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-800" for="tujuan">Rumusan Tujuan Pembelajaran (TP) <span class="text-red-600">*</span></label>
                        <button type="button" class="text-[0.72rem] font-semibold text-primary-600 hover:underline" onclick="fillContohTp()" title="Isi dengan contoh rumusan">Lihat contoh</button>
                    </div>
                    <textarea name="deskripsi" id="tujuan" class="{{ $inp }}" rows="3"
                        placeholder="Contoh: Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok" required oninput="hintKkoTp()"></textarea>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <div class="text-xs text-slate-500" id="tujuan-hint">Tips: KKO + materi jelas + dapat diamati/diukur.</div>
                        <small class="shrink-0 text-slate-500"><span id="tujuan-count">0</span> karakter</small>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-1">
                        <small class="mr-1 text-slate-500">Awalan cepat:</small>
                        @foreach (['Menganalisis', 'Menjelaskan', 'Menerapkan', 'Mengidentifikasi', 'Menilai', 'Merancang'] as $kko)
                            <button type="button" class="kko-pick rounded-full border border-primary-500/40 bg-white font-semibold text-primary-600 transition hover:bg-primary-50" onclick="pickKko('{{ $kko }}')">{{ $kko }}</button>
                        @endforeach
                    </div>
                </div>

                <!-- Opsi lanjutan -->
                <details class="mt-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-500">Opsi lanjutan (Fase, CP, materi, KKTP &mdash; opsional)</summary>
                    <div class="grid grid-cols-1 gap-3 py-3 sm:grid-cols-2">
                        <input type="hidden" name="fase" id="fase" value="E">
                        <div>
                            <label class="{{ $lbl }}">Kode CP Acuan</label>
                            <input type="text" name="kode_cp" id="kode_cp" class="{{ $inp }}" placeholder="Opsional">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Elemen CP</label>
                            <input type="text" name="elemen_cp" id="elemen_cp" class="{{ $inp }}" placeholder="Opsional">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Level Kognitif</label>
                            <select name="level_kognitif" id="level_kognitif" class="{{ $inp }}">
                                <option value="">Otomatis dari KKO</option>
                                @foreach ($levels as $lv)
                                    <option value="{{ $lv }}">{{ $lv }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Materi Pokok</label>
                            <input type="text" name="materi_pokok" id="materi_pokok" class="{{ $inp }}" placeholder="Opsional: topik/materi yang diajarkan">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lbl }}">TP Sikap (opsional)</label>
                            <textarea name="tp_sikap" id="tp_sikap" class="{{ $inp }}" rows="1" placeholder="Opsional"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lbl }}">TP Keterampilan (opsional)</label>
                            <textarea name="tp_keterampilan" id="tp_keterampilan" class="{{ $inp }}" rows="1" placeholder="Opsional"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <div class="mb-1 flex items-center justify-between">
                                <label class="{{ $lbl }} mb-0">KKTP (opsional)</label>
                                <button type="button" class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-white px-2.5 py-0.5 text-[0.72rem] font-semibold text-sky-700 transition hover:bg-sky-50" onclick="generateKktpAi(this)">
                                    <i class="bi bi-stars"></i>Susun dengan AI
                                </button>
                            </div>
                            <textarea name="kriteria_ketercapaian" id="kriteria_ketercapaian" class="{{ $inp }}" rows="2" placeholder="Opsional"></textarea>
                        </div>
                    </div>
                </details>
            </div>
            <div class="{{ $modalFoot }} justify-between">
                <small class="hidden text-slate-500 sm:block"><kbd class="rounded border border-slate-300 bg-white px-1 font-mono text-[0.65rem]">Ctrl</kbd> + <kbd class="rounded border border-slate-300 bg-white px-1 font-mono text-[0.65rem]">Enter</kbd> untuk simpan</small>
                <div class="ml-auto flex gap-2">
                    <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="{{ $btnBase }} bg-primary-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" id="btn-save-tp">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import CSV / Excel -->
<div id="modalImport" role="dialog" aria-modal="true" aria-labelledby="modalImportTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalImport'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-lg">
        <form id="formImport" enctype="multipart/form-data">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}" id="modalImportTitle"><i class="bi bi-file-earmark-excel text-emerald-600" aria-hidden="true"></i>Import TP dari CSV / Excel</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h6 class="mb-1 text-xs font-bold text-slate-800">Template CSV Resmi</h6>
                            <small class="text-slate-500">Gunakan format template agar import berjalan lancar</small>
                        </div>
                        <a href="{{ route('cbt.guru.tujuan.template') }}" class="{{ $btnGhost }} border-emerald-300 text-emerald-700 hover:bg-emerald-50 focus-visible:ring-emerald-400">
                            <i class="bi bi-download"></i>Unduh Template
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Mata Pelajaran Target <span class="text-red-600">*</span></label>
                    <select name="mapel_id" id="import-id-mapel" class="{{ $inp }}" required>
                        <option value="">&mdash; Pilih Mapel &mdash;</option>
                        @foreach ($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Pilih File CSV (.csv / .txt) <span class="text-red-600">*</span></label>
                    <input type="file" name="file_csv" id="file_csv" class="{{ $inp }} file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700" accept=".csv, .txt" required>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" id="btn-submit-import">
                    <i class="bi bi-upload"></i>Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Salin TP dari Semester Lain -->
<div id="modalCopy" role="dialog" aria-modal="true" aria-labelledby="modalCopyTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalCopy'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-lg">
        <form id="formCopy">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}" id="modalCopyTitle"><i class="bi bi-copy text-sky-600" aria-hidden="true"></i>Salin TP dari Semester Lain</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 rounded-xl border border-sky-300 bg-sky-50 p-3 text-sky-800">
                    <small><i class="bi bi-info-circle mr-1"></i>Fitur ini akan menyalin seluruh TP pada Mapel &amp; Semester asal ke <strong>Semester aktif</strong> Anda.</small>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Pilih Mata Pelajaran <span class="text-red-600">*</span></label>
                    <select name="mapel_id" id="copy-id-mapel" class="{{ $inp }}" required>
                        <option value="">&mdash; Pilih Mapel &mdash;</option>
                        @foreach ($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Salin Dari Semester <span class="text-red-600">*</span></label>
                    <select name="semester_asal" id="copy-id-smt-source" class="{{ $inp }}" required>
                        @foreach ($semesters as $s)
                            <option value="{{ $s->id }}" {{ !$s->is_active ? 'selected' : '' }}>
                                {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnBase }} bg-sky-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-sky-700 focus-visible:ring-sky-500" id="btn-submit-copy">
                    <i class="bi bi-copy"></i>Proses Salin
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah TP Massal -->
<div id="modalBatchTP" role="dialog" aria-modal="true" aria-labelledby="modalBatchTPTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalBatchTP'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-3xl">
        <form id="formBatch">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}" id="modalBatchTPTitle"><i class="bi bi-list-columns text-primary-600" aria-hidden="true"></i>Tambah TP Massal</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label class="{{ $lbl }}">Mata Pelajaran <span class="text-red-600">*</span></label>
                        <select id="batchMapel" class="{{ $inp }}" required>
                            <option value="">&mdash; Pilih Mapel &mdash;</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="{{ $lbl }}">Tingkat</label>
                        <select id="batchTingkat" class="{{ $inp }}">
                            <option value="">&mdash; Umum &mdash;</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}">Kelas {{ $tingkatLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="{{ $lbl }}">Semester</label>
                        <select id="batchSemester" class="{{ $inp }}">
                            @foreach ($semesters as $s)
                                <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                    {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="{{ $lbl }}">Rumusan TP <span class="font-normal text-slate-400">(satu rumusan per baris)</span></label>
                    <textarea id="batchTeks" class="{{ $inp }} font-mono" rows="8" placeholder="Menganalisis struktur teks eksplanasi dan kausalitas&#10;Merancang prosedur percobaan ilmiah sederhana"></textarea>
                </div>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-start gap-2 text-xs text-slate-600">
                        <input type="checkbox" id="batchSkip" value="1" checked class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span>Lewati rumusan yang sudah ada (&gt; 85% mirip)</span>
                    </label>
                    <label class="flex items-start gap-2 text-xs text-red-600">
                        <input type="checkbox" id="batchReplace" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-400">
                        <span>Timpa TP lama pada tingkat ini (TP terpakai tetap dilindungi)</span>
                    </label>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnBase }} bg-primary-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" id="btn-submit-batch">
                    <i class="bi bi-save"></i>Simpan Massal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Generate TP AI (CP 046 / Kepka BSKAP 046/H/KR/2025) -->
<div id="modalAiTp" role="dialog" aria-modal="true" aria-labelledby="modalAiTpTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAiTp'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div id="modalAiTpPanel" class="{{ $modalPanel }} flex max-h-[90vh] max-w-xl flex-col transition-all duration-200">
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/10 text-primary-600">
                    <i class="bi bi-stars text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h5 class="{{ $modalTitle }}" id="modalAiTpTitle">Generator Tujuan Pembelajaran AI</h5>
                        <span id="aiTpStepBadge" class="inline-flex items-center rounded-full bg-primary-50 px-2 py-0.5 text-[0.68rem] font-bold text-primary-700">Langkah 1 / 2</span>
                    </div>
                    <p id="aiTpSubtitle" class="mt-0.5 text-[0.72rem] text-slate-500">Susun rumusan TP terukur sesuai CP 046 (Kepka BSKAP No. 046/H/KR/2025).</p>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            {{-- Langkah 1: Konfigurasi Ringkas CP 046 --}}
            <div id="aiTpStep1" class="{{ $modalBody }} space-y-3.5 text-xs">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ $lbl }}" for="aiTpMapel">Mata Pelajaran <span class="text-red-600">*</span></label>
                        <select id="aiTpMapel" class="{{ $inp }}" onchange="loadMasterCpOpsi()">
                            <option value="">&mdash; Pilih Mapel &mdash;</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpFase">Fase CP 046 <span class="text-red-600">*</span></label>
                        <select id="aiTpFase" class="{{ $inp }}" onchange="loadMasterCpOpsi()">
                            <option value="">&mdash; Pilih Fase &mdash;</option>
                            <option value="D">Fase D (Kls 7–9)</option>
                            <option value="E">Fase E (Kls 10)</option>
                            <option value="F">Fase F (Kls 11–12)</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpTingkat">Tingkat Kelas <span class="font-normal text-slate-400">(opsional)</span></label>
                        <select id="aiTpTingkat" class="{{ $inp }}" onchange="syncFaseDariTingkat(); loadMasterCpOpsi();">
                            <option value="">Umum / Semua Tingkat</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}">Kelas {{ $tingkatLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpJumlah">Jumlah TP</label>
                        <select id="aiTpJumlah" class="{{ $inp }}">
                            @foreach ([3, 4, 5, 6, 8, 10] as $jml)
                                <option value="{{ $jml }}" {{ $jml === 5 ? 'selected' : '' }}>{{ $jml }} TP</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <details class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5">
                    <summary class="cursor-pointer select-none font-semibold text-slate-600">
                        Opsi lanjutan &amp; referensi CP khusus <span class="font-normal text-slate-400">(opsional)</span>
                    </summary>
                    <div class="mt-3 space-y-3 border-t border-slate-200 pt-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="{{ $lbl }}" for="aiTpSemester">Semester Tujuan</label>
                                <select id="aiTpSemester" class="{{ $inpSm }}">
                                    @foreach ($semesters as $s)
                                        <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                            {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $lbl }}" for="aiTpKodeCp">Kode CP</label>
                                <input type="text" id="aiTpKodeCp" class="{{ $inpSm }}" placeholder="Contoh: CP-046-E1">
                            </div>
                        </div>

                        <div id="aiTpMasterWrap" class="hidden">
                            <label class="{{ $lbl }}" for="aiTpMasterSelect">Master CP Sekolah</label>
                            <select id="aiTpMasterSelect" class="{{ $inpSm }}" onchange="applyMasterCpOpsi()">
                                <option value="">&mdash; Pilih master CP (opsional) &mdash;</option>
                            </select>
                        </div>

                        <div>
                            <label class="{{ $lbl }}" for="aiTpElemen">Elemen CP</label>
                            <input type="text" id="aiTpElemen" class="{{ $inpSm }}" placeholder="Kosongkan agar AI menentukan elemen CP 046 otomatis">
                        </div>

                        <div>
                            <label class="{{ $lbl }}" for="aiTpCp">Teks CP / Topik Khusus</label>
                            <textarea id="aiTpCp" class="{{ $inpSm }}" rows="2"
                                      placeholder="Tempel bunyi CP tertentu atau topik khusus bila diperlukan..."></textarea>
                        </div>

                        <label class="flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" id="aiTpKktp" value="1" checked class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <span>Sertakan saran KKTP otomatis</span>
                        </label>
                    </div>
                </details>

                <p class="text-[0.72rem] text-slate-500">
                    <i class="bi bi-info-circle mr-1 text-primary-600"></i>
                    Cukup pilih <strong>Mapel</strong> dan <strong>Fase</strong>. AI menyusun TP terukur (KKO C1–C6) sesuai <strong>CP 046</strong> untuk ditinjau sebelum disimpan.
                </p>
            </div>

            {{-- Langkah 2: Pratinjau, Sunting, & Simpan --}}
            <div id="aiTpStep2" class="{{ $modalBody }} hidden space-y-3 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="{{ $btnGhost }}" onclick="toggleAiTpAll()">
                            <i class="bi bi-check2-square"></i><span id="aiTpToggleAllText">Batal Pilih Semua</span>
                        </button>
                        <span id="aiTpSelectedBadge" class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-0.5 text-[0.7rem] font-bold text-primary-700">0 / 0 TP dipilih</span>
                    </div>
                    <label class="flex items-center gap-1.5 text-[0.72rem] text-slate-600">
                        <input type="checkbox" id="aiTpSkipDup" value="1" checked class="h-3.5 w-3.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span>Lewati TP duplikat (&gt; 85% mirip)</span>
                    </label>
                </div>

                <div id="aiTpPreviewList" class="space-y-2.5"></div>
            </div>
        </div>

        <div class="{{ $modalFoot }} shrink-0">
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
            <button type="button" id="btnAiTpGenerate" class="{{ $btnBase }} bg-primary-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" onclick="runGenerateTpAi()">
                <i class="bi bi-stars"></i>Generate TP AI
            </button>
            <button type="button" id="btnAiTpBack" class="{{ $btnGhost }} hidden" onclick="setAiTpStep(1)">
                <i class="bi bi-arrow-left"></i>Kembali
            </button>
            <button type="button" id="btnAiTpSave" class="{{ $btnBase }} hidden bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="saveAiTpSelected()">
                <i class="bi bi-save"></i>Simpan TP Terpilih
            </button>
        </div>
    </div>
</div>

@endsection


@push('scripts')
<script>
// State Management untuk Pagination dan Search
let currentTpPage = 1;
let tpPageSize = parseInt(localStorage.getItem('tp_page_size')) || 15;
let filteredTpRows = [];
let tpSortKey = '';
let tpSortDir = 1;

const ROUTES = {
    store: '{{ route('cbt.guru.tujuan.store') }}',
    update: '{{ url('/cbt/learning-objectives') }}/__ID__',
    destroy: '{{ url('/cbt/learning-objectives') }}/__ID__',
    bulkDestroy: '{{ route('cbt.guru.tujuan.bulk_destroy') }}',
    toggle: '{{ url('/cbt/learning-objectives') }}/__ID__/toggle',
    bulkToggle: '{{ route('cbt.guru.tujuan.bulk_toggle') }}',
    duplicate: '{{ url('/cbt/learning-objectives') }}/__ID__/duplicate',
    copyFrom: '{{ route('cbt.guru.tujuan.copy_from') }}',
    import: '{{ route('cbt.guru.tujuan.import') }}',
    batch: '{{ route('cbt.guru.tujuan.batch') }}',
    kktp: '{{ route('cbt.guru.tujuan.kktp') }}',
    generateTp: '{{ route('cbt.guru.tujuan.generate_tp') }}',
    cpOpsi: '{{ route('cbt.guru.tujuan.cp_opsi') }}',
    nextKode: '{{ route('cbt.guru.tujuan.next_kode') }}',
};
const CSRF_TOKEN = '{{ csrf_token() }}';
const ID_GURU_SELECTED = '{{ $idGuruSelected ?: '' }}';

function toggleTpSort(key) {
    if (tpSortKey !== key) {
        tpSortKey = key;
        tpSortDir = 1;
    } else if (tpSortDir === 1) {
        tpSortDir = -1;
    } else {
        tpSortKey = '';
        tpSortDir = 1;
    }
    updateSortIndicators();
    renderTpTable();
}

function updateSortIndicators() {
    const map = { nama: 'sort-ind-nama', kode: 'sort-ind-kode' };
    Object.keys(map).forEach(function(k) {
        const el = document.getElementById(map[k]);
        if (el) el.textContent = (tpSortKey === k) ? (tpSortDir === 1 ? ' ▲' : ' ▼') : '';

        const th = document.querySelector('th[data-sort-key="' + k + '"]');
        if (th) {
            th.setAttribute('aria-sort', tpSortKey === k
                ? (tpSortDir === 1 ? 'ascending' : 'descending')
                : 'none');
        }
    });
}

function filterByMapel(mid) {
    const sel = document.getElementById('filter-mapel');
    if (sel) {
        sel.value = mid;
        sel.form.submit();
    } else {
        const url = new URL(window.location.href);
        if (mid) url.searchParams.set('mapel_id', mid);
        else url.searchParams.delete('mapel_id');
        window.location.href = url.toString();
    }
}

function showModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.Alpine && Alpine.store('modals')) {
        Alpine.store('modals').show('#' + id);
    }
    setTimeout(function() {
        if (id !== 'modalTp') return;
        const mapel = document.getElementById('id_mapel');
        const tujuan = document.getElementById('tujuan');
        const target = (mapel && !mapel.value) ? mapel : tujuan;
        if (target) target.focus();
    }, 60);
}

function hideModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.Alpine && Alpine.store('modals')) {
        Alpine.store('modals').hide();
    }
}

function getFaseFromTingkat(tingkat) {
    const t = parseInt(tingkat);
    if (t === 1 || t === 2) return 'A';
    if (t === 3 || t === 4) return 'B';
    if (t === 5 || t === 6) return 'C';
    if (t === 7 || t === 8 || t === 9) return 'D';
    if (t === 10) return 'E';
    if (t === 11 || t === 12) return 'F';
    return '';
}

$(document).ready(function() {
    $('#tp-per-page').val(tpPageSize.toString());
    renderTpTable();

    $(document).on('change', '#tingkat', function() {
        const val = $(this).val();
        const fase = getFaseFromTingkat(val);
        if (fase) {
            $('#fase').val(fase);
        }
    });

    $(document).on('change', '#id_mapel', function() {
        if (!$('#kode').val()) {
            const mapel = $(this).val();
            const tingkat = $('#tingkat').val();
            if (!mapel) return;
            $.get(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED }, function(res) {
                if ((res.status || res.success) && res.kode && !$('#kode').val()) {
                    $('#kode').val(res.kode);
                }
            });
        }
    });

    $(document).on('keydown', '#tujuan', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            $('#formTp').trigger('submit');
        }
    });

    $(document).on('keydown', function(e) {
        const tag = (e.target.tagName || '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            $('#live-search-tp').trigger('focus');
        } else if (e.key === 'Escape' && document.activeElement && document.activeElement.id === 'live-search-tp') {
            clearLiveSearch();
            $('#live-search-tp').trigger('blur');
        }
    });

    // Submit form Tambah / Edit TP
    $('#formTp').submit(function(e) {
        e.preventDefault();
        const tujuanTxt = ($('#tujuan').val() || '').trim();
        if (tujuanTxt.length < 10) {
            Swal.fire('Belum lengkap', 'Tulis rumusan TP minimal 10 karakter: diawali kata kerja operasional + materi yang jelas.', 'warning');
            return;
        }

        const idTujuan = $('#id_tujuan').val();
        let targetUrl = ROUTES.store;
        let method = 'POST';

        if (idTujuan) {
            targetUrl = ROUTES.update.replace('__ID__', idTujuan);
            method = 'POST'; // Laravel route can receive PUT or POST with _method
        }

        const formData = $(this).serializeArray();
        if (idTujuan) {
            formData.push({ name: '_method', value: 'PUT' });
        }

        Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        $.ajax({
            url: targetUrl,
            type: 'POST',
            data: $.param(formData),
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            success: function(res) {
                if (res.status || res.success) {
                    tpClearDirty();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message || 'Data berhasil disimpan', timer: 1400, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                }
            },
            error: function(xhr) {
                let msg = 'Gagal menyimpan data';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // Check All Checkbox Handler
    $(document).on('change', '#check-all', function() {
        const isChecked = this.checked;
        $('.tp-row:visible .check-item').prop('checked', isChecked);
        updateBulkState();
    });

    $(document).on('change', '.check-item', function() {
        updateBulkState();
    });

    // Handler Form Import CSV
    $('#formImport').submit(function(e) {
        e.preventDefault();
        const btn = $('#btn-submit-import');
        const origText = btn.html();
        btn.prop('disabled', true).html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Mengimpor...');

        const formData = new FormData(this);
        if (ID_GURU_SELECTED) formData.append('id_guru', ID_GURU_SELECTED);

        $.ajax({
            url: ROUTES.import,
            type: 'POST',
            data: formData,
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            processData: false,
            contentType: false,
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status || res.success) {
                    tpToast('success', 'Import Berhasil', res.message || 'Data berhasil diimpor');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Import', res.message || 'Import gagal dilakukan', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origText);
                const msg = xhr.responseJSON?.message || 'Gagal menghubungi server saat import.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // Handler Form Salin TP
    $('#formCopy').submit(function(e) {
        e.preventDefault();
        const btn = $('#btn-submit-copy');
        const origText = btn.html();
        btn.prop('disabled', true).html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyalin...');

        $.ajax({
            url: ROUTES.copyFrom,
            type: 'POST',
            data: {
                mapel_id: $('#copy-id-mapel').val(),
                semester_asal: $('#copy-id-smt-source').val(),
                id_guru: ID_GURU_SELECTED,
                _token: CSRF_TOKEN
            },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status || res.success) {
                    tpToast('success', 'Berhasil Menyalin', res.message || 'TP berhasil disalin');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Menyalin', res.message || 'Gagal menyalin TP', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origText);
                const msg = xhr.responseJSON?.message || 'Gagal menghubungi server.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // Handler Form Tambah Massal
    $('#formBatch').submit(function(e) {
        e.preventDefault();
        const mapelId = $('#batchMapel').val();
        const tingkat = $('#batchTingkat').val();
        const semesterId = $('#batchSemester').val();
        const teks = $('#batchTeks').val() || '';

        const baris = teks.split('\n').map(s => s.trim()).filter(s => s.length > 0);
        if (baris.length === 0) {
            Swal.fire('Peringatan', 'Tuliskan minimal satu rumusan TP pada kotak isian.', 'warning');
            return;
        }

        const dataArray = baris.map((deskripsi, idx) => ({
            mapel_id: mapelId,
            tingkat: tingkat || null,
            academic_semester_id: semesterId || null,
            deskripsi: deskripsi
        }));

        const btn = $('#btn-submit-batch');
        const origText = btn.html();
        btn.prop('disabled', true).html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...');

        $.ajax({
            url: ROUTES.batch,
            type: 'POST',
            data: JSON.stringify({
                data: dataArray,
                skip_duplicates: $('#batchSkip').is(':checked'),
                replace: $('#batchReplace').is(':checked'),
                id_guru: ID_GURU_SELECTED
            }),
            contentType: 'application/json',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status || res.success) {
                    tpToast('success', 'Berhasil!', res.message || 'Data massal berhasil disimpan');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan massal', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origText);
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan sistem.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });
});

let tpSearchTimer = null;
function onLiveSearchInput() {
    clearTimeout(tpSearchTimer);
    tpSearchTimer = setTimeout(function() {
        const q = ($('#live-search-tp').val() || '').trim();
        if (q.length > 0) {
            $('#btn-clear-search').removeClass('hidden');
        } else {
            $('#btn-clear-search').addClass('hidden');
        }
        currentTpPage = 1;
        renderTpTable();
    }, 180);
}

function clearLiveSearch() {
    $('#live-search-tp').val('');
    $('#btn-clear-search').addClass('hidden');
    currentTpPage = 1;
    renderTpTable();
}

function renderTpTable() {
    const q = ($('#live-search-tp').val() || '').toLowerCase().trim();
    const allRows = $('.tp-row');
    
    if (allRows.length === 0) {
        $('#tp-pagination-container').hide();
        return;
    }

    filteredTpRows = [];
    allRows.each(function() {
        const searchText = $(this).attr('data-search') || '';
        if (q === '' || searchText.indexOf(q) !== -1) {
            filteredTpRows.push(this);
        }
    });

    if (tpSortKey) {
        const attr = tpSortKey === 'nama' ? 'nama' : 'kode';
        filteredTpRows.sort(function(a, b) {
            const va = ($(a).data(attr) || '').toString();
            const vb = ($(b).data(attr) || '').toString();
            return va.localeCompare(vb, 'id', { numeric: true, sensitivity: 'base' }) * tpSortDir;
        });
    }

    const totalMatches = filteredTpRows.length;
    $('#tp-count-badge').text(totalMatches);

    if (totalMatches === 0) {
        allRows.hide();
        $('#tp-empty-search').show();
        $('#pagination-from').text('0');
        $('#pagination-to').text('0');
        $('#pagination-total').text('0');
        $('#tp-pagination-nav').html('');
        $('#tp-pagination-container').hide();
        updateBulkState();
        return;
    } else {
        $('#tp-empty-search').hide();
        $('#tp-pagination-container').show();
    }

    let effectivePageSize = tpPageSize;
    if (effectivePageSize === -1) {
        effectivePageSize = totalMatches;
    }

    const totalPages = Math.ceil(totalMatches / effectivePageSize) || 1;
    if (currentTpPage > totalPages) currentTpPage = totalPages;
    if (currentTpPage < 1) currentTpPage = 1;

    const startIndex = (currentTpPage - 1) * effectivePageSize;
    const endIndex = Math.min(startIndex + effectivePageSize, totalMatches);

    allRows.hide();

    for (let i = startIndex; i < endIndex; i++) {
        const row = filteredTpRows[i];
        $(row).show();
        $(row).find('.tp-num').text(i + 1);
        syncMoreLabel($(row).find('.tp-text')[0]);
    }

    $('#pagination-from').text(startIndex + 1);
    $('#pagination-to').text(endIndex);
    $('#pagination-total').text(totalMatches);

    buildPaginationNav(totalPages, currentTpPage);
    updateBulkState();
}

function buildPaginationNav(totalPages, page) {
    const $nav = $('#tp-pagination-nav');
    $nav.empty();

    if (totalPages <= 1) return;

    const btn = function (label, target, state) {
        state = state || {};
        const cls = 'tp-page-btn' + (state.active ? ' is-active' : '') + (state.disabled ? ' is-disabled' : '');
        const title = state.title ? ' title="' + state.title + '"' : '';
        return '<li><a class="' + cls + '" href="javascript:void(0)"' + title + ' onclick="goToTpPage(' + target + ')">' + label + '</a></li>';
    };
    const gap = '<li><span class="tp-page-btn is-disabled">&hellip;</span></li>';

    const prevDisabled = page <= 1;
    $nav.append(btn('<i class="bi bi-chevron-double-left"></i>', 1, { disabled: prevDisabled, title: 'Halaman Pertama' }));
    $nav.append(btn('<i class="bi bi-chevron-left"></i>', page - 1, { disabled: prevDisabled, title: 'Halaman Sebelumnya' }));

    let startPage = Math.max(1, page - 2);
    let endPage = Math.min(totalPages, page + 2);

    if (startPage > 1) {
        $nav.append(btn('1', 1));
        if (startPage > 2) $nav.append(gap);
    }

    for (let p = startPage; p <= endPage; p++) {
        $nav.append(btn(p, p, { active: p === page }));
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) $nav.append(gap);
        $nav.append(btn(totalPages, totalPages));
    }

    const nextDisabled = page >= totalPages;
    $nav.append(btn('<i class="bi bi-chevron-right"></i>', page + 1, { disabled: nextDisabled, title: 'Halaman Selanjutnya' }));
    $nav.append(btn('<i class="bi bi-chevron-double-right"></i>', totalPages, { disabled: nextDisabled, title: 'Halaman Terakhir' }));
}

function goToTpPage(page) {
    currentTpPage = page;
    renderTpTable();

    const tableEl = document.getElementById('tpTable');
    if (tableEl) {
        const rect = tableEl.getBoundingClientRect();
        if (rect.top < 0) {
            tableEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

function changeTpPageSize(size) {
    tpPageSize = parseInt(size);
    localStorage.setItem('tp_page_size', size);
    currentTpPage = 1;
    renderTpTable();
}

function updateBulkState() {
    const checkedItems = $('.check-item:checked');
    const count = checkedItems.length;
    const totalVisible = $('.tp-row:visible .check-item').length;

    $('#count-checked').text(count);

    const $bulkActions = $('#bulk-actions');
    if (count > 0) {
        $bulkActions.removeClass('hidden').addClass('flex');
    } else {
        $bulkActions.addClass('hidden').removeClass('flex');
    }

    $('.tp-row').removeClass('row-selected');
    checkedItems.each(function() {
        $(this).closest('tr').addClass('row-selected');
    });

    const checkedVisibleCount = $('.tp-row:visible .check-item:checked').length;
    if (totalVisible > 0 && checkedVisibleCount === totalVisible) {
        $('#check-all').prop('checked', true).prop('indeterminate', false);
    } else if (checkedVisibleCount > 0) {
        $('#check-all').prop('checked', false).prop('indeterminate', true);
    } else {
        $('#check-all').prop('checked', false).prop('indeterminate', false);
    }
}

function hintKkoTp() {
    const txt = ($('#tujuan').val() || '').trim();
    $('#tujuan-count').text(txt.length);
    const kko = ['menyebutkan','mengidentifikasi','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menghitung','menerapkan','menggunakan','melaksanakan','menganalisis','membedakan','menghubungkan','menilai','menyimpulkan','membuktikan','mengevaluasi','merancang','merumuskan','menciptakan','menyusun','membuat','mendeskripsikan','menguraikan','memecahkan'];
    const lower = txt.toLowerCase();
    const found = kko.find(k => lower.startsWith(k) || lower.includes(' ' + k + ' '));
    const hint = $('#tujuan-hint');
    if (!txt) {
        hint.text('Tips: KKO + materi jelas + dapat diamati/diukur.');
    } else if (!found) {
        hint.html('<span class="text-amber-600">Belum terdeteksi kata kerja operasional di awal kalimat. Contoh: <em>Menganalisis ..., Menjelaskan ..., Menerapkan ...</em></span>');
    } else if (txt.length < 20) {
        hint.html('<span class="text-amber-600">Tambahkan konten/materi yang jelas agar terukur. Contoh: <em>"... struktur teks eksplanasi melalui diskusi kelompok"</em></span>');
    } else {
        hint.html('<span class="text-emerald-600">Bagus — TP diawali KKO (' + found + ') dan cukup spesifik.</span>');
    }
}

function autoGenerateNextKode() {
    const mapel = $('#id_mapel').val();
    const tingkat = $('#tingkat').val();

    if (!mapel) {
        Swal.fire('Pemberitahuan', 'Pilih Mata Pelajaran terlebih dahulu.', 'info');
        return;
    }

    $.get(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED }, function(res) {
        if ((res.status || res.success) && res.kode) {
            $('#kode').val(res.kode);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Kode disarankan: ' + res.kode, timer: 1500, showConfirmButton: false });
        }
    });
}

function duplicateTp(id) {
    Swal.fire({
        title: 'Duplikat TP Ini?',
        text: 'Salinan TP baru akan dibuat secara otomatis.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Duplikat!',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#4f46e5'
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Menduplikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.ajax({
                url: ROUTES.duplicate.replace('__ID__', id),
                type: 'POST',
                data: { id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    if (resp.status || resp.success) {
                        tpToast('success', 'Berhasil', resp.message || 'TP berhasil diduplikasi');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal menduplikasi TP', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menduplikasi TP.', 'error');
                }
            });
        }
    });
}

function modalAdd() {
    $('#formTp')[0].reset();
    $('#id_tujuan').val('');
    $('#tingkat').val('10').trigger('change');
    $('#id_smt').val('{{ $periode['semester'] ?? '' }}');
    $('#fase').val(getFaseFromTingkat('10'));
    $('#modalTitle').text('Tambah Tujuan Pembelajaran');
    hintKkoTp();
    showModalById('modalTp');
}

function editTp(data) {
    $('#formTp')[0].reset();
    $('#id_tujuan').val(data.id || data.id_tujuan || '');
    $('#id_mapel').val(data.mapel_id || data.id_mapel || '');
    $('#tingkat').val(data.tingkat || '');
    $('#id_smt').val(data.academic_semester_id || data.id_smt || '');
    $('#fase').val(data.fase || getFaseFromTingkat(data.tingkat || '10'));
    $('#kode').val(data.kode || '');
    $('#kode_cp').val(data.kode_cp || '');
    $('#elemen_cp').val(data.elemen_cp || '');
    $('#level_kognitif').val(data.level_kognitif || '');
    $('#materi_pokok').val(data.materi_pokok || '');
    $('#tujuan').val(data.deskripsi || data.tujuan || '');
    $('#tp_sikap').val(data.tp_sikap || '');
    $('#tp_keterampilan').val(data.tp_keterampilan || '');
    $('#kriteria_ketercapaian').val(data.kriteria_ketercapaian || '');
    $('#modalTitle').text('Edit Tujuan Pembelajaran');
    hintKkoTp();
    showModalById('modalTp');
}

function hapus(id) {
    Swal.fire({
        title: 'Hapus Tujuan Pembelajaran?',
        text: 'Data yang dihapus tidak dapat dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            $.ajax({
                url: ROUTES.destroy.replace('__ID__', id),
                type: 'POST',
                data: { _method: 'DELETE', id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    if (resp.status || resp.success) {
                        tpToast('success', 'Terhapus', resp.message || 'TP berhasil dihapus');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menghapus TP', 'error');
                }
            });
        }
    });
}

function bulkDelete() {
    let selected = [];
    let usedItems = 0;
    $('.check-item:checked').each(function() {
        if ($(this).data('used')) {
            usedItems++;
        } else {
            selected.push($(this).val());
        }
    });

    if (selected.length === 0) {
        if (usedItems > 0) {
            Swal.fire('Informasi', 'Semua TP yang dipilih sedang digunakan dan tidak dapat dihapus.', 'info');
        } else {
            Swal.fire('Peringatan', 'Silakan pilih data yang akan dihapus.', 'warning');
        }
        return;
    }

    let warningText = `Anda akan menghapus ${selected.length} data Tujuan Pembelajaran.`;
    if (usedItems > 0) {
        warningText += ` (${usedItems} data lainnya diabaikan karena sedang digunakan)`;
    }
    warningText += " Tindakan ini tidak dapat dikembalikan!";

    Swal.fire({
        title: 'Hapus Terpilih?',
        text: warningText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus Semua!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            $.ajax({
                url: ROUTES.bulkDestroy,
                type: 'POST',
                data: { ids: selected, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    if (resp.status || resp.success) {
                        tpToast('success', 'Terhapus', resp.message || 'Data berhasil dihapus');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan sistem saat menghapus data.', 'error');
                }
            });
        }
    });
}

function toggleStatusSwitch(el, id) {
    const btn = $(el);
    const tr = btn.closest('tr');
    const currentlyOn = btn.attr('aria-checked') === 'true';
    const newStatus = currentlyOn ? 'nonaktif' : 'aktif';
    const willBeOn = !currentlyOn;

    btn.attr('aria-checked', willBeOn ? 'true' : 'false');
    btn.find('.lbl').text(willBeOn ? 'Aktif' : 'Nonaktif');
    btn.attr('title', willBeOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
    btn.addClass('is-busy');
    tr.attr('data-status', newStatus);

    function rollback() {
        btn.attr('aria-checked', currentlyOn ? 'true' : 'false');
        btn.find('.lbl').text(currentlyOn ? 'Aktif' : 'Nonaktif');
        btn.attr('title', currentlyOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
        tr.attr('data-status', currentlyOn ? 'aktif' : 'nonaktif');
    }

    $.ajax({
        url: ROUTES.toggle.replace('__ID__', id),
        type: 'POST',
        data: { status: newStatus, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        success: function(resp) {
            btn.removeClass('is-busy');
            if (resp.status || resp.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: resp.message || 'Status TP diperbarui',
                    timer: 1200,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            } else {
                rollback();
                Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
            }
        },
        error: function(xhr) {
            btn.removeClass('is-busy');
            rollback();
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengubah status', 'error');
        }
    });
}

function clearTpSelection() {
    $('.check-item').prop('checked', false);
    updateBulkState();
}

function syncMoreLabel(textEl) {
    if (!textEl) return;
    const moreBtn = textEl.parentElement.querySelector('.tp-more');
    if (!moreBtn) return;
    const expanded = textEl.closest('tr').classList.contains('expanded');
    const clamped = textEl.scrollHeight > textEl.clientHeight + 2;
    if (expanded) {
        moreBtn.classList.remove('hidden');
        moreBtn.textContent = 'Ciutkan';
    } else if (clamped) {
        moreBtn.classList.remove('hidden');
        moreBtn.textContent = 'Selengkapnya';
    } else {
        moreBtn.classList.add('hidden');
    }
}

function fillContohTp() {
    const contoh = 'Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok';
    const cur = ($('#tujuan').val() || '').trim();
    if (cur) {
        Swal.fire({
            title: 'Ganti dengan contoh?',
            text: 'Isi rumusan saat ini akan diganti dengan contoh.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, ganti',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                $('#tujuan').val(contoh);
                hintKkoTp();
                $('#tujuan').trigger('focus');
            }
        });
    } else {
        $('#tujuan').val(contoh);
        hintKkoTp();
    }
}

function pickKko(word) {
    const ta = $('#tujuan');
    const cur = (ta.val() || '').trim();
    const known = ['menyebutkan','mengidentifikasi','mendaftar','mengenali','memilih','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menguraikan','mendeskripsikan','menafsirkan','menghitung','menerapkan','menggunakan','melaksanakan','melakukan','memecahkan','mengoperasikan','menganalisis','membedakan','mengorganisasikan','menghubungkan','mengkategorikan','menilai','mengkritisi','menyimpulkan','membuktikan','mempertahankan','mengevaluasi','mengkritik','merancang','menghasilkan','merumuskan','menciptakan','membangun','mengembangkan','menyusun','membuat'];
    if (!cur) {
        ta.val(word + ' ');
    } else {
        const parts = cur.split(/\s+/);
        if (known.includes(parts[0].toLowerCase())) {
            parts[0] = word;
            ta.val(parts.join(' '));
        } else {
            ta.val(word + ' ' + cur.charAt(0).toLowerCase() + cur.slice(1));
        }
    }
    hintKkoTp();
    ta.trigger('focus');
}

function copyTpText(btn) {
    const textEl = btn.closest('tr').querySelector('.tp-text');
    const txt = (textEl ? textEl.innerText : '').trim();
    if (!txt) return;
    function done() {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'bi bi-check-lg text-emerald-600';
            setTimeout(function() { icon.className = 'bi bi-clipboard'; }, 1200);
        }
        Swal.fire({ icon: 'success', title: 'Disalin', text: 'Rumusan TP disalin ke clipboard.', timer: 1000, showConfirmButton: false, toast: true, position: 'top-end' });
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(done, function() { fallbackCopyTp(txt); done(); });
    } else {
        fallbackCopyTp(txt);
        done();
    }
}

function fallbackCopyTp(txt) {
    const tmp = document.createElement('textarea');
    tmp.value = txt;
    tmp.style.position = 'fixed';
    tmp.style.opacity = '0';
    document.body.appendChild(tmp);
    tmp.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(tmp);
}

function bulkToggleStatus(status) {
    const statusText = status === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
    const statusLabel = status === 'aktif' ? 'Aktifkan' : 'Nonaktifkan';

    let selected = [];
    let usedItems = 0;
    $('.check-item:checked').each(function() {
        if (status === 'nonaktif' && $(this).data('used')) {
            usedItems++;
        } else {
            selected.push($(this).val());
        }
    });

    if (selected.length === 0) {
        if (usedItems > 0) {
            Swal.fire('Informasi', 'Semua TP yang dipilih sedang digunakan dan tidak dapat dinonaktifkan.', 'info');
        } else {
            Swal.fire('Peringatan', 'Silakan pilih data yang akan diubah statusnya.', 'warning');
        }
        return;
    }

    let warningText = `Anda akan ${statusText} ${selected.length} data Tujuan Pembelajaran.`;
    if (status === 'nonaktif' && usedItems > 0) {
        warningText += ` (${usedItems} data lainnya diabaikan karena sedang digunakan)`;
    }

    Swal.fire({
        title: `${statusLabel} Terpilih?`,
        text: warningText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: status === 'aktif' ? '#22c55e' : '#64748b',
        cancelButtonColor: '#64748b',
        confirmButtonText: `Ya, ${statusLabel}!`,
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                text: `Sedang ${statusText} ${selected.length} TP`,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: ROUTES.bulkToggle,
                type: 'POST',
                data: { ids: selected, status: status, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                success: function(resp) {
                    Swal.close();
                    if (resp.status || resp.success) {
                        tpToast('success', 'Berhasil!', resp.message || 'Status berhasil diperbarui');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan sistem saat mengubah status.', 'error');
                }
            });
        }
    });
}

function openImportModal() {
    $('#formImport')[0].reset();
    showModalById('modalImport');
}

function openCopyModal() {
    $('#formCopy')[0].reset();
    showModalById('modalCopy');
}

function openBatchModal() {
    $('#formBatch')[0].reset();
    showModalById('modalBatchTP');
}

let aiTpItems = [];
let aiTpMasterList = [];

function faseDariTingkatJs(t) {
    const n = parseInt(t, 10);
    if (n >= 7 && n <= 9) return 'D';
    if (n === 10) return 'E';
    if (n >= 11 && n <= 13) return 'F';
    return '';
}

function syncFaseDariTingkat() {
    const fase = faseDariTingkatJs($('#aiTpTingkat').val());
    if (fase) {
        $('#aiTpFase').val(fase);
    }
}

function setAiTpStep(step) {
    const isStep2 = step === 2;
    $('#aiTpStep1').toggleClass('hidden', isStep2);
    $('#aiTpStep2').toggleClass('hidden', !isStep2);
    $('#btnAiTpGenerate').toggleClass('hidden', isStep2);
    $('#btnAiTpBack').toggleClass('hidden', !isStep2);
    $('#btnAiTpSave').toggleClass('hidden', !isStep2);
    $('#modalAiTpPanel').toggleClass('max-w-xl', !isStep2).toggleClass('max-w-4xl', isStep2);
    $('#aiTpStepBadge').text(isStep2 ? 'Langkah 2 / 2' : 'Langkah 1 / 2');
    $('#aiTpSubtitle').text(isStep2
        ? 'Tinjau, sunting, dan pilih rumusan TP sebelum disimpan ke daftar.'
        : 'Susun rumusan TP terukur sesuai CP 046 (Kepka BSKAP No. 046/H/KR/2025).');
}

function openAiTpModal() {
    aiTpItems = [];
    const filterMapel = $('#filter-mapel').val();
    const filterTingkat = $('#filter-tingkat').val();
    if (filterMapel) $('#aiTpMapel').val(filterMapel);
    if (filterTingkat) {
        $('#aiTpTingkat').val(filterTingkat);
        syncFaseDariTingkat();
    }
    setAiTpStep(1);
    loadMasterCpOpsi();
    showModalById('modalAiTp');
}

function loadMasterCpOpsi() {
    const mapelId = $('#aiTpMapel').val();
    const fase = $('#aiTpFase').val() || faseDariTingkatJs($('#aiTpTingkat').val());
    const $wrap = $('#aiTpMasterWrap');
    const $sel = $('#aiTpMasterSelect');
    if (!mapelId) {
        $wrap.addClass('hidden');
        aiTpMasterList = [];
        return;
    }

    $.get(ROUTES.cpOpsi, { mapel_id: mapelId, fase: fase }, function(res) {
        aiTpMasterList = (res && res.success && Array.isArray(res.data)) ? res.data : [];
        $sel.empty().append('<option value="">— Generate otomatis dari Mapel &amp; Fase atau pilih master CP —</option>');
        aiTpMasterList.forEach(function(cp, idx) {
            const label = (cp.kode ? cp.kode + ' — ' : '') + (cp.elemen_cp ? '[' + cp.elemen_cp + '] ' : '') + (cp.deskripsi || '').slice(0, 90);
            $sel.append($('<option>').val(idx).text(label));
        });
        $wrap.toggleClass('hidden', aiTpMasterList.length === 0);
    });
}

function applyMasterCpOpsi() {
    const idx = $('#aiTpMasterSelect').val();
    if (idx === '' || !aiTpMasterList[idx]) return;
    const cp = aiTpMasterList[idx];
    if (cp.kode) $('#aiTpKodeCp').val(cp.kode);
    if (cp.elemen_cp) $('#aiTpElemen').val(cp.elemen_cp);
    if (cp.deskripsi) $('#aiTpCp').val(cp.deskripsi);
}

function runGenerateTpAi() {
    const mapelId = $('#aiTpMapel').val();
    const tingkat = $('#aiTpTingkat').val();
    const fase = $('#aiTpFase').val() || faseDariTingkatJs(tingkat);
    const cpText = ($('#aiTpCp').val() || '').trim();
    const elemen = ($('#aiTpElemen').val() || '').trim();

    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih Mata Pelajaran terlebih dahulu.', 'warning');
        return;
    }
    if (!fase && !tingkat) {
        Swal.fire('Peringatan', 'Pilih Fase CP 046 (atau Tingkat Kelas) terlebih dahulu.', 'warning');
        return;
    }

    const $btn = $('#btnAiTpGenerate');
    const orig = $btn.html();
    $btn.prop('disabled', true).html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun AI...');

    $.ajax({
        url: ROUTES.generateTp,
        type: 'POST',
        data: {
            mapel_id: mapelId,
            tingkat: tingkat,
            fase: fase,
            kode_cp: ($('#aiTpKodeCp').val() || '').trim(),
            elemen_cp: elemen,
            cp: cpText,
            jumlah: $('#aiTpJumlah').val(),
            sertakan_kktp: $('#aiTpKktp').is(':checked') ? 1 : 0,
            _token: CSRF_TOKEN
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        success: function(res) {
            $btn.prop('disabled', false).html(orig);
            if (!res || !res.success || !Array.isArray(res.data) || res.data.length === 0) {
                Swal.fire('Pemberitahuan', res?.message || 'AI tidak menghasilkan TP.', 'info');
                return;
            }
            aiTpItems = res.data.map(function(item) {
                return {
                    selected: true,
                    kode: item.kode || '',
                    elemen_cp: item.elemen_cp || elemen,
                    tujuan: item.tujuan || '',
                    level_kognitif: item.level_kognitif || 'C4',
                    materi_pokok: item.materi_pokok || '',
                    kriteria_ketercapaian: item.kriteria_ketercapaian || ''
                };
            });
            renderAiTpPreview();
            setAiTpStep(2);
        },
        error: function(xhr) {
            $btn.prop('disabled', false).html(orig);
            const msg = xhr.responseJSON?.message || 'Gagal menghubungi generator AI.';
            Swal.fire('Error AI', msg, 'error');
        }
    });
}

function escapeAiHtml(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function updateAiTpSelectionBadge() {
    const total = aiTpItems.length;
    const selected = aiTpItems.filter(i => i.selected).length;
    $('#aiTpSelectedBadge').text(selected + ' / ' + total + ' TP dipilih');
    $('#aiTpToggleAllText').text(selected === total && total > 0 ? 'Batal Pilih Semua' : 'Pilih Semua');
    $('#btnAiTpSave').prop('disabled', selected === 0).html('<i class="bi bi-save"></i>Simpan ' + selected + ' TP Terpilih');
}

function toggleAiTpAll() {
    const allSelected = aiTpItems.every(i => i.selected);
    aiTpItems.forEach(function(item, idx) {
        item.selected = !allSelected;
        const cb = document.getElementById('aiTpChk_' + idx);
        if (cb) cb.checked = item.selected;
    });
    updateAiTpSelectionBadge();
}

function renderAiTpPreview() {
    const $list = $('#aiTpPreviewList').empty();
    const levels = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];

    aiTpItems.forEach(function(item, idx) {
        const levelOpts = levels.map(lv =>
            '<option value="' + lv + '"' + (item.level_kognitif === lv ? ' selected' : '') + '>' + lv + '</option>'
        ).join('');

        const kktpBlock = item.kriteria_ketercapaian !== '' || $('#aiTpKktp').is(':checked')
            ? '<div class="mt-2">'
              + '<label class="mb-1 block text-[0.68rem] font-semibold text-slate-500">KKTP (opsional)</label>'
              + '<textarea rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700" oninput="aiTpItems[' + idx + '].kriteria_ketercapaian = this.value">' + escapeAiHtml(item.kriteria_ketercapaian) + '</textarea>'
              + '</div>'
            : '';

        const card = ''
            + '<div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">'
            + '  <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">'
            + '    <label class="flex cursor-pointer items-center gap-2">'
            + '      <input type="checkbox" id="aiTpChk_' + idx + '" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"' + (item.selected ? ' checked' : '') + ' onchange="aiTpItems[' + idx + '].selected = this.checked; updateAiTpSelectionBadge();">'
            + '      <span class="font-bold text-slate-800">TP #' + (idx + 1) + '</span>'
            + '    </label>'
            + '    <div class="flex flex-wrap items-center gap-2">'
            + '      <input type="text" class="w-20 rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs font-bold text-slate-700" value="' + escapeAiHtml(item.kode) + '" placeholder="Kode" oninput="aiTpItems[' + idx + '].kode = this.value">'
            + '      <select class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs font-bold text-slate-700" onchange="aiTpItems[' + idx + '].level_kognitif = this.value">' + levelOpts + '</select>'
            + '    </div>'
            + '  </div>'
            + '  <div class="mb-2 grid grid-cols-1 gap-2 sm:grid-cols-2">'
            + '    <div>'
            + '      <label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Elemen CP</label>'
            + '      <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-700" value="' + escapeAiHtml(item.elemen_cp) + '" oninput="aiTpItems[' + idx + '].elemen_cp = this.value">'
            + '    </div>'
            + '    <div>'
            + '      <label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Materi Pokok</label>'
            + '      <input type="text" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-700" value="' + escapeAiHtml(item.materi_pokok) + '" oninput="aiTpItems[' + idx + '].materi_pokok = this.value">'
            + '    </div>'
            + '  </div>'
            + '  <div>'
            + '    <label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Rumusan Tujuan Pembelajaran</label>'
            + '    <textarea rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700" oninput="aiTpItems[' + idx + '].tujuan = this.value">' + escapeAiHtml(item.tujuan) + '</textarea>'
            + '  </div>'
            + kktpBlock
            + '</div>';

        $list.append(card);
    });

    updateAiTpSelectionBadge();
}

function saveAiTpSelected() {
    const chosen = aiTpItems.filter(i => i.selected && (i.tujuan || '').trim().length >= 10);
    if (chosen.length === 0) {
        Swal.fire('Peringatan', 'Pilih minimal satu TP dengan rumusan yang valid (min. 10 karakter).', 'warning');
        return;
    }

    const mapelId = $('#aiTpMapel').val();
    const tingkat = $('#aiTpTingkat').val() || null;
    const fase = $('#aiTpFase').val() || faseDariTingkatJs(tingkat) || null;
    const semesterId = $('#aiTpSemester').val() || null;
    const kodeCp = ($('#aiTpKodeCp').val() || '').trim() || null;

    const dataArray = chosen.map(function(item) {
        return {
            mapel_id: mapelId,
            tingkat: tingkat,
            fase: fase,
            academic_semester_id: semesterId,
            kode: (item.kode || '').trim(),
            kode_cp: kodeCp,
            elemen_cp: (item.elemen_cp || '').trim() || null,
            deskripsi: (item.tujuan || '').trim(),
            level_kognitif: item.level_kognitif || null,
            materi_pokok: (item.materi_pokok || '').trim() || null,
            kriteria_ketercapaian: (item.kriteria_ketercapaian || '').trim() || null
        };
    });

    const $btn = $('#btnAiTpSave');
    const orig = $btn.html();
    $btn.prop('disabled', true).html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...');

    $.ajax({
        url: ROUTES.batch,
        type: 'POST',
        data: JSON.stringify({
            data: dataArray,
            skip_duplicates: $('#aiTpSkipDup').is(':checked'),
            replace: false,
            id_guru: ID_GURU_SELECTED
        }),
        contentType: 'application/json',
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        success: function(res) {
            $btn.prop('disabled', false).html(orig);
            if (res.status || res.success) {
                tpToast('success', 'Berhasil!', res.message || 'TP hasil AI berhasil disimpan');
                setTimeout(() => location.reload(), 1000);
            } else {
                Swal.fire('Gagal', res.message || 'Gagal menyimpan TP', 'error');
            }
        },
        error: function(xhr) {
            $btn.prop('disabled', false).html(orig);
            const msg = xhr.responseJSON?.message || 'Terjadi kesalahan saat menyimpan TP.';
            Swal.fire('Error', msg, 'error');
        }
    });
}

function generateKktpAi(btn) {
    const deskripsi = ($('#tujuan').val() || '').trim();
    if (deskripsi.length < 10) {
        Swal.fire('Peringatan', 'Isi rumusan TP terlebih dahulu (minimal 10 karakter) sebelum menyusun KKTP.', 'warning');
        return;
    }

    const $b = $(btn);
    const orig = $b.html();
    $b.prop('disabled', true).html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun AI...');

    $.ajax({
        url: ROUTES.kktp,
        type: 'POST',
        data: {
            deskripsi: deskripsi,
            level_kognitif: $('#level_kognitif').val(),
            materi_pokok: $('#materi_pokok').val(),
            id_guru: ID_GURU_SELECTED,
            _token: CSRF_TOKEN
        },
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        success: function(res) {
            $b.prop('disabled', false).html(orig);
            if ((res.status || res.success) && res.kktp) {
                $('#kriteria_ketercapaian').val(res.kktp);
                Swal.fire({ icon: 'success', title: 'KKTP Tersusun', text: 'KKTP berhasil disusun dengan AI.', timer: 1500, showConfirmButton: false });
            } else {
                Swal.fire('Pemberitahuan', res.message || 'Tidak ada respons dari AI', 'info');
            }
        },
        error: function(xhr) {
            $b.prop('disabled', false).html(orig);
            const msg = xhr.responseJSON?.message || 'Gagal menghubungi generator AI.';
            Swal.fire('Error AI', msg, 'error');
        }
    });
}

function changeGuru(idGuru) {
    const url = new URL(window.location.href);
    if (idGuru) {
        url.searchParams.set('id_guru', idGuru);
    } else {
        url.searchParams.delete('id_guru');
    }
    window.location.href = url.toString();
}

/* ============================================================
   UI/UX Enhancements — Toast, Dirty Forms, Keyboard Shortcuts
   ============================================================ */

let tpDirtyForm = false;

/* ---------- Toast Notification ---------- */
function tpToast(type, title, msg, duration = 3000) {
    const container = document.getElementById('tp-toast-container');
    if (!container) return;
    const el = document.createElement('div');
    el.className = `tp-toast tp-toast-${type}`;
    const iconMap = { info: 'ℹ️', success: '✅', warning: '⚠️', error: '❌' };
    el.innerHTML = `
        <div class="tp-toast-icon">${iconMap[type] || 'ℹ️'}</div>
        <div>
            <div class="tp-toast-msg">${title}</div>
            <div style="font-size:0.78rem;opacity:0.85;">${msg}</div>
        </div>
        <button class="tp-toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">✕</button>
    `;
    container.appendChild(el);
    setTimeout(() => el.remove(), duration);
}

/* ---------- Dirty Form Tracking ---------- */
function tpMarkDirty() {
    tpDirtyForm = true;
    const badge = document.querySelector('.tp-dirty-badge');
    if (badge) badge.style.display = 'flex';
    const title = document.querySelector('#modalTp .tp-modal-title');
    if (title && !title.textContent.includes('●')) {
        title.textContent = '● ' + title.textContent;
    }
    window.onbeforeunload = (e) => {
        e.preventDefault();
        e.returnValue = 'Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman ini?';
    };
}
function tpClearDirty() {
    tpDirtyForm = false;
    const badge = document.querySelector('.tp-dirty-badge');
    if (badge) badge.style.display = 'none';
    const title = document.querySelector('#modalTp .tp-modal-title');
    if (title) title.textContent = title.textContent.replace('● ', '');
    window.onbeforeunload = null;
}
function tpInitDirtyTracking() {
    const modal = document.getElementById('modalTp');
    if (!modal) return;
    modal.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('input', tpMarkDirty);
        input.addEventListener('change', tpMarkDirty);
    });
    const form = document.getElementById('formTp');
    if (form) {
        form.addEventListener('submit', tpClearDirty);
    }
    modal.querySelectorAll('[data-tp-close]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (tpDirtyForm) {
                e.preventDefault();
                Swal.fire({
                    title: 'Ada perubahan yang belum disimpan',
                    text: 'Yakin ingin membatalkan? Perubahan akan hilang.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, buang perubahan',
                    cancelButtonText: 'Tetap edit',
                    confirmButtonColor: '#ef4444',
                }).then(res => {
                    if (res.isConfirmed) {
                        tpClearDirty();
                        hideModalById('modalTp');
                    }
                });
            }
        });
    });
}

/* ---------- Keyboard Shortcuts ---------- */
document.addEventListener('keydown', (e) => {
    const tag = (e.target.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if (e.key === '?' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) {
        e.preventDefault();
        showShortcutHelp();
    }
    if ((e.ctrlKey || e.metaKey) && e.key === 'k' && !typing) {
        e.preventDefault();
        const el = document.getElementById('live-search-tp');
        if (el) el.focus();
    }
});

function showShortcutHelp() {
    const html = `
    <div class="tp-shortcut-list">
        <div class="tp-shortcut-item"><span>Cari TP</span><span class="tp-kbd-hint"><kbd>/</kbd></span></div>
        <div class="tp-shortcut-item"><span>Fokus pencarian</span><span class="tp-kbd-hint"><kbd>⌘K</kbd> / <kbd>CtrlK</kbd></span></div>
        <div class="tp-shortcut-item"><span>Simpan TP (dalam modal)</span><span class="tp-kbd-hint"><kbd>⌘Enter</kbd> / <kbd>CtrlEnter</kbd></span></div>
        <div class="tp-shortcut-item"><span>Bersihkan pencarian</span><span class="tp-kbd-hint"><kbd>Esc</kbd></span></div>
        <div class="tp-shortcut-item"><span>Buka bantuan ini</span><span class="tp-kbd-hint"><kbd>?</kbd></span></div>
    </div>
    `;
    Swal.fire({
        title: 'Pintasan Keyboard',
        html: html,
        icon: 'info',
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#4f46e5',
        width: '520px',
    });
}

/* ---------- Filter Chips ---------- */
function updateFilterChips() {
    const chips = document.getElementById('tp-filter-chips');
    if (!chips) return;
    const mapel = document.getElementById('filter-mapel');
    const tingkat = document.getElementById('filter-tingkat');
    const semester = document.getElementById('filter-semester');
    const status = document.getElementById('filter-status');
    const guru = document.getElementById('filter-guru');
    const hasMapel = mapel && mapel.value;
    const hasTingkat = tingkat && tingkat.value;
    const hasSemester = semester && semester.value;
    const hasStatus = status && status.value;
    const hasGuru = guru && guru.value;
    const anyActive = hasMapel || hasTingkat || hasSemester || hasStatus || hasGuru;
    chips.style.display = anyActive ? 'flex' : 'none';
}

function removeTpFilter(type) {
    const url = new URL(window.location.href);
    if (type === 'all') {
        url.searchParams.delete('mapel_id');
        url.searchParams.delete('tingkat');
        url.searchParams.delete('semester');
        url.searchParams.delete('status');
        url.searchParams.delete('id_guru');
    } else if (type === 'mapel') {
        url.searchParams.delete('mapel_id');
    } else if (type === 'tingkat') {
        url.searchParams.delete('tingkat');
    } else if (type === 'semester') {
        url.searchParams.delete('semester');
    } else if (type === 'status') {
        url.searchParams.delete('status');
    } else if (type === 'guru') {
        url.searchParams.delete('id_guru');
    }
    window.location.href = url.toString();
}

/* ---------- Hook into existing $(document).ready ---------- */
$(document).ready(function() {
    updateFilterChips();
    tpInitDirtyTracking();
});
</script>
@endpush
