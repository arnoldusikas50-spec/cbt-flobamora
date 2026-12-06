@extends('layouts.cbt_admin')

@section('title', 'Tujuan Pembelajaran (TP)')
@section('page-title', 'Tujuan Pembelajaran (TP)')
@section('page-icon', 'ri-focus-3-line')

@section('page-subtitle')
    <i class="ri ri-calendar-2-line mr-1"></i>{{ $activeYear?->year ?? ($periode['tahun'] ?? '-') }} &mdash; Semester {{ $activeSemester?->semester ?? ($periode['semester'] ?? '-') }}
@endsection

@if($isAdmin || $isPanitia)
@section('page-actions')
    <div class="relative w-full sm:w-[260px]">
        <i class="ri ri-user-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
        <select id="id_guru_monitor" aria-label="Pantau guru" onchange="changeGuru(this.value)"
                class="w-full appearance-none rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
            <option value="">-- Pilih Guru --</option>
            @foreach ($gurus as $g)
                <option value="{{ $g->id }}" {{ (isset($idGuruSelected) && (int)$idGuruSelected === (int)$g->id) ? 'selected' : '' }}>
                    {{ $g->name }}
                </option>
            @endforeach
        </select>
        <i class="ri ri-arrow-down-s-line pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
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

/* Header grup per kelas/fase */
.tp-group-row td {
    background: #f1f5f9;
    padding: 0.4rem 0.75rem;
    border-top: 2px solid #e2e8f0;
}
.tp-group-label {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: #334155;
}
.tp-group-label i { color: #6366f1; }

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
                    <i class="ri ri-book-open-line text-xl"></i>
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
                    <i class="ri ri-checkbox-circle-line"></i>Aktifkan
                </button>
                <button type="button" class="{{ $btnPill }} bg-slate-600 text-white hover:bg-slate-700 focus-visible:ring-slate-400 whitespace-nowrap" onclick="bulkToggleStatus('nonaktif')" title="Nonaktifkan TP Terpilih">
                    <i class="ri ri-close-circle-line"></i>Nonaktifkan
                </button>
                <button id="btn-bulk-delete" type="button" class="{{ $btnPill }} bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-400 whitespace-nowrap" onclick="bulkDelete()" title="Hapus TP Terpilih">
                    <i class="ri ri-delete-bin-line"></i>Hapus
                </button>
                <button type="button" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-200 hover:text-slate-700" onclick="clearTpSelection()" title="Batalkan pilihan">
                    <i class="ri ri-close-line"></i>
                </button>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <!-- Dropdown Ekspor & Impor -->
            <div class="relative" x-data="{ open: false }">
                <button class="{{ $btnGhost }}" type="button" @click="open = !open" @click.outside="open = false" :aria-expanded="open.toString()">
                    <i class="ri ri-arrow-up-down-line"></i>Ekspor / Impor
                    <i class="ri ri-arrow-down-s-line text-[0.6rem] opacity-70"></i>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     class="absolute right-0 z-50 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-2 text-[0.85rem] shadow-xl">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Ekspor Data</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.export_pdf') }}{{ $exportQs }}" target="_blank">
                        <i class="ri ri-file-pdf-2-line text-red-600"></i>Ekspor Dokumen PDF
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.export') }}{{ $exportQs }}" target="_blank">
                        <i class="ri ri-file-excel-2-line text-emerald-600"></i>Ekspor Excel (.xlsx)
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.alut_export') }}" target="_blank" title="Dokumen ATP/Sebaran Materi dari TP yang sudah dialokasikan JP">
                        <i class="ri ri-route-line text-violet-600"></i>Ekspor ATP/Sebaran Materi (ATP)
                    </a>
                    <hr class="my-1 border-slate-200">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Impor &amp; Template</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="javascript:void(0)" onclick="openImportModal()">
                        <i class="ri ri-upload-line text-primary-600"></i>Impor TP dari CSV / Excel
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.template') }}">
                        <i class="ri ri-download-line text-slate-500"></i>Unduh Format Template Excel
                    </a>
                </div>
            </div>

            <!-- Salin TP -->
            <button type="button" class="{{ $btnBase }} border border-sky-300 bg-white px-3 py-1.5 text-sky-700 hover:bg-sky-50 focus-visible:ring-sky-400" onclick="openCopyModal()" title="Salin TP dari Semester Lain">
                <i class="ri ri-file-copy-line"></i>Salin TP
            </button>

            <!-- Generate AI (CP 046) -->
            <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-primary-500/10 px-3 py-1.5 text-primary-700 hover:bg-primary-500/20 focus-visible:ring-primary-500 dark:text-primary-300" onclick="openAiTpModal()" title="Generate Tujuan Pembelajaran dengan AI sesuai CP 046">
                <i class="ri ri-star-smile-line"></i>Generate AI
            </button>

            <!-- Modal ATP/Sebaran Materi AI dari TP terpilih -->
            <button type="button" class="{{ $btnBase }} border border-violet-300 bg-violet-50 px-3 py-1.5 text-violet-700 hover:bg-violet-100 focus-visible:ring-violet-400" onclick="openAlutModal()" title="Susun ATP/Sebaran Materi dari TP yang dicentang">
                <i class="ri ri-route-line"></i>ATP/Sebaran Materi
            </button>
            <button type="button" class="{{ $btnBase }} border border-violet-300 bg-white px-3 py-1.5 text-violet-700 hover:bg-violet-50 focus-visible:ring-violet-400" onclick="openAtpManual()" title="Susun urutan, JP, dan semester ATP secara manual dari TP yang dicentang">
                <i class="ri ri-table-line"></i>ATP Manual
            </button>

            <!-- Tambah TP Utama -->
            <button type="button" class="{{ $btnBase }} bg-primary-600 px-3.5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" onclick="modalAdd()" id="btn-tambah-tp">
                <i class="ri ri-add-line"></i>Tambah TP
            </button>
        </div>
    </div>

    <!-- Filter Toolbar & Live Search -->
    <div class="border-b border-slate-200 bg-slate-50/75 px-4 py-2.5">
        <form action="{{ route('cbt.guru.tujuan.index') }}" method="get" id="filter-form" class="flex flex-wrap items-center gap-2">
            @if ($isAdmin || $isPanitia)
            {{-- Pemilihan guru ditangani oleh selector di kanan atas (page-actions) --}}
            <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">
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
                    <option value="draft" {{ $statusSelected === 'draft' ? 'selected' : '' }}>Draf</option>
                    <option value="approved" {{ $statusSelected === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ $statusSelected === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>

            <!-- Live Search Input -->
            <div>
                <div class="relative">
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text" id="live-search-tp" aria-label="Cari tujuan pembelajaran"
                           class="{{ $inpSm }} pl-7 pr-8" placeholder="Cari TP, kode, mapel... ( / )" oninput="onLiveSearchInput()" style="min-width:200px;" autocomplete="off">
                    <button type="button" id="btn-clear-search" onclick="clearLiveSearch()" title="Hapus pencarian (Esc)"
                            class="absolute right-1.5 top-1/2 hidden -translate-y-1/2 rounded-full p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <i class="ri ri-close-circle-fill"></i>
                    </button>
                </div>
            </div>

            @php
                $hasActiveFilter = (!empty($mapelSelected) || !empty($tingkatSelected) || ($semesterSelected !== '' && $semesterSelected !== null) || !empty($statusSelected) || (!empty($idGuruSelected) && ($isAdmin || $isPanitia)));
            @endphp
            @if ($hasActiveFilter)
            <div>
                <a href="{{ route('cbt.guru.tujuan.index', ($isAdmin || $isPanitia) && $idGuruSelected > 0 ? ['id_guru' => $idGuruSelected] : []) }}" class="{{ $btnPill }} border border-red-300 bg-white text-red-600 hover:bg-red-50 focus-visible:ring-red-400" title="Reset Semua Filter">
                    <i class="ri ri-arrow-go-back-line mr-1"></i>Reset Filter
                </a>
            </div>
            @endif
            
            <div class="ml-auto flex items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full border border-primary-500/30 bg-primary-50 px-3 py-2 text-xs font-semibold text-primary-700" id="filterActiveBadge">
                    <i class="ri ri-filter-fill mr-1"></i><span id="tp-count-badge">{{ $tujuanList->count() }}</span> TP Ditemukan
                </span>
            </div>
        </form>
    </div>

    @if (!empty($stats))
    <!-- Strip ringkasan: sebaran TP per mapel + filter cepat -->
    <div class="px-3 py-2 border-b bg-white flex items-center gap-2 overflow-auto" id="tp-stats-strip">
        <small class="text-slate-500 font-semibold whitespace-nowrap"><i class="ri ri-pie-chart-line mr-1"></i>Ringkasan:</small>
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

    @include("guru.tujuan.partials.cakupan-cp")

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
                                    <i class="ri ri-clipboard-line text-2xl text-primary-600"></i>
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
                                        <i class="ri ri-add-line"></i>Tambah Manual
                                    </button>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @else
                    @php $lastTpGroup = null; @endphp
                    @foreach ($tujuanList as $i => $tp)
                        @php
                            // Header grup murni per kelas (tingkat) — fase hanya
                            // badge per baris, supaya kelas yang sama tidak
                            // terbelah karena beda nilai fase di data.
                            $tpGroupLabel = $tp->tingkat
                                ? 'Kelas '.$tingkatLabel($tp->tingkat)
                                : ($tp->fase ? 'Fase '.$tp->fase : 'Tanpa Kelas/Fase');
                            if ($tpGroupLabel !== $lastTpGroup) {
                                $lastTpGroup = $tpGroupLabel;
                                echo '<tr class="tp-group-row"><td colspan="8">'
                                    .'<span class="tp-group-label"><i class="ri ri-folder-2-line"></i>'.$tpGroupLabel.'</span>'
                                    .'</td></tr>';
                            }
                            $isActive = (bool) $tp->is_active;
                            $isDraft = in_array($tp->status ?? 'approved', ['draft', 'rejected'], true);
                            $isUsed = ((int)($tp->kartu_soal_items_count ?? 0) > 0 || (int)($tp->questions_count ?? 0) > 0);
                            $mapelNama = $tp->subject?->name ?? 'Umum';
                            $searchHaystack = mb_strtolower(($tp->kode ?? '') . ' ' . $tp->deskripsi . ' ' . ($tp->materi_pokok ?? '') . ' ' . $mapelNama);
                        @endphp
                        <tr class="tp-row {{ $isUsed ? 'bg-slate-100/40' : '' }}"
                            data-id="{{ $tp->id }}"
                            data-tpgroup="{{ $tpGroupLabel }}"
                            data-mapel="{{ $tp->mapel_id }}"
                            data-tingkat="{{ $tp->tingkat }}"
                            data-status="{{ $isActive ? 'aktif' : 'nonaktif' }}"
                            data-nama="{{ e(mb_strtolower($mapelNama)) }}"
                            data-kode="{{ e(mb_strtolower($tp->kode ?? '')) }}"
                            data-search="{{ e($searchHaystack) }}"
                            data-tp-kode="{{ e($tp->kode ?? '') }}"
                            data-tp-tujuan="{{ e(\Illuminate\Support\Str::limit($tp->deskripsi, 120)) }}"
                            data-tp-jp="{{ (int) ($tp->jp ?? 0) }}"
                            data-tp-urutan="{{ (int) ($tp->urutan ?? 0) }}"
                            data-tp-semester-id="{{ (int) ($tp->atp_semester_id ?? $tp->academic_semester_id ?? 0) }}"
                            data-tp-semester="{{ e(($tp->atpSemester ?? $tp->academicSemester)?->semester ?? '') }}">
                            <td class="text-center">
                                <input type="checkbox" class="check-item h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" value="{{ $tp->id }}" {{ $isUsed ? 'data-used="1" title="Sudah digunakan di Kartu Soal / Bank Soal"' : '' }}>
                            </td>
                            <td class="text-center font-semibold text-slate-500 font-mono tp-num">{{ $i + 1 }}</td>
                            <td>
                                <div class="font-semibold text-slate-800">{{ $mapelNama }}</div>
                                @if (!empty($tp->materi_pokok))
                                    <small class="text-slate-500 block truncate" style="max-width: 170px;" title="{{ $tp->materi_pokok }}">
                                        <i class="ri ri-price-tag-3-line mr-1"></i>{{ $tp->materi_pokok }}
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
                                @if ($isDraft)
                                    @if (($tp->status ?? 'approved') === 'rejected')
                                        <span class="inline-flex items-center rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-[0.65rem] font-semibold text-red-700" title="Ditolak reviewer — edit untuk revisi lalu minta persetujuan ulang">Ditolak</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-orange-300 bg-orange-50 px-2 py-0.5 text-[0.65rem] font-semibold text-orange-700" title="Belum disetujui — belum bisa diekspor / disusun ATP">Draf</span>
                                    @endif
                                @endif
                                @if ($tp->jp || $tp->urutan)
                                    <span class="inline-flex items-center rounded-full border border-violet-300 bg-violet-50 px-2 py-0.5 text-[0.65rem] font-semibold text-violet-700" title="Alokasi ATP: urutan {{ $tp->urutan ?: '-' }}, {{ $tp->jp ?: '-' }} JP">
                                        <i class="ri ri-route-line mr-0.5"></i>#{{ $tp->urutan ?: '-' }} · {{ $tp->jp ?: '-' }} JP
                                    </span>
                                @endif
                            </td>
                            <td class="text-xs">
                                <div class="font-medium text-slate-800 tp-text" style="line-height: 1.45;" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this)" title="Klik untuk membentangkan/menciutkan">
                                    @if ($isUsed)
                                        <i class="ri ri-link text-sky-600 mr-1" title="Terdapat di Kartu Soal / Bank Soal (masih bisa diedit)"></i>
                                    @endif
                                    {{ $tp->deskripsi }}
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <button type="button" class="tp-more hidden" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this.closest('tr').querySelector('.tp-text'))">Selengkapnya</button>
                                    <button type="button" class="tp-copy" onclick="copyTpText(this)" title="Salin rumusan TP" aria-label="Salin rumusan TP"><i class="ri ri-clipboard-line"></i></button>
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
                                    @if ($isDraft && auth()->user()?->hasRole(['admin', 'panitia']))
                                        <button type="button" onclick="approveTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-edit" style="color:#059669" title="Setujui TP (hapus status Draf/Ditolak)" aria-label="Setujui TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="ri ri-checkbox-circle-line"></i>
                                        </button>
                                        @if (($tp->status ?? 'approved') === 'draft')
                                            <button type="button" onclick="rejectTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-delete" style="color:#dc2626" title="Tolak TP (kembalikan untuk perbaikan)" aria-label="Tolak TP {{ $tp->kode ?: $tp->id }}">
                                                <i class="ri ri-close-circle-line"></i>
                                            </button>
                                        @endif
                                    @endif
                                    <button type="button" onclick="duplicateTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-magic" title="Duplikat TP" aria-label="Duplikat TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="ri ri-file-copy-2-line"></i>
                                    </button>

                                    <button type="button" onclick='editTp(@json($tp))' class="tp-btn-action tp-btn-action-edit" title="Edit TP" aria-label="Edit TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="ri ri-edit-fill"></i>
                                    </button>

                                    @if ($isUsed)
                                        <button type="button" class="tp-btn-action tp-btn-action-delete" style="cursor: not-allowed;" onclick="Swal.fire('Informasi', 'Tujuan Pembelajaran yang sudah digunakan di Kartu Soal / Bank Soal tidak dapat dihapus.', 'info')" title="Terkunci (Sudah Digunakan)" aria-label="Hapus dikunci">
                                            <i class="ri ri-delete-bin-fill"></i>
                                        </button>
                                    @else
                                        <button type="button" onclick="hapus({{ $tp->id }})" class="tp-btn-action tp-btn-action-delete" title="Hapus TP" aria-label="Hapus TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="ri ri-delete-bin-fill"></i>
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
                            <i class="ri ri-search-line mb-2 text-3xl text-slate-400"></i>
                            <h6 class="mb-1 font-bold text-slate-800">Tidak ada Tujuan Pembelajaran yang cocok</h6>
                            <p class="mb-2 text-xs text-slate-500">Coba kata kunci pencarian lain atau bersihkan pencarian.</p>
                            <button type="button" class="{{ $btnGhost }}" onclick="clearLiveSearch()">
                                <i class="ri ri-close-circle-line"></i>Bersihkan pencarian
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
            {{ ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$statusSelected] ?? $statusSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter status">×</span>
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
            <i class="ri ri-information-fill text-primary-600"></i>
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
                <button type="button" data-tp-close class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="max-h-[75vh] overflow-y-auto {{ $modalBody }}">
                <input type="hidden" name="id_tujuan" id="id_tujuan">
                <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">

                <!-- Informasi Dasar -->
                <div class="mb-3 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-emerald-800">
                    <p class="text-xs"><i class="ri ri-lightbulb-line mr-1"></i><strong>TP terukur + pembelajaran mendalam:</strong> awali dengan kata kerja operasional (mis. <em>menganalisis, menjelaskan, menerapkan</em>), tulis konten/materi yang jelas, dan pastikan bermakna bagi peserta didik &mdash; <strong>berkesadaran, bermakna, menggembirakan</strong>.</p>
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
                            <button type="button" class="text-[0.72rem] font-semibold text-primary-600 hover:underline" onclick="autoGenerateNextKode()"><i class="ri ri-magic-line mr-1"></i>Auto Kode</button>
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
                                    <i class="ri ri-star-smile-line"></i>Susun dengan AI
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
                <h5 class="{{ $modalTitle }}" id="modalImportTitle"><i class="ri ri-file-excel-2-line text-emerald-600" aria-hidden="true"></i>Import TP dari CSV / Excel</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h6 class="mb-1 text-xs font-bold text-slate-800">Template Excel Resmi</h6>
                            <small class="text-slate-500">Gunakan format template agar import berjalan lancar</small>
                        </div>
                        <a href="{{ route('cbt.guru.tujuan.template') }}" class="{{ $btnGhost }} border-emerald-300 text-emerald-700 hover:bg-emerald-50 focus-visible:ring-emerald-400">
                            <i class="ri ri-download-line"></i>Unduh Template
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
                    <label class="{{ $lbl }}">Pilih File (.xlsx / .csv / .txt) <span class="text-red-600">*</span></label>
                    <input type="file" name="file_csv" id="file_csv" class="{{ $inp }} file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700" accept=".csv, .txt, .xlsx, .xls" required>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" id="btn-submit-import">
                    <i class="ri ri-upload-line"></i>Mulai Import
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
                <h5 class="{{ $modalTitle }}" id="modalCopyTitle"><i class="ri ri-file-copy-line text-sky-600" aria-hidden="true"></i>Salin TP dari Semester Lain</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 rounded-xl border border-sky-300 bg-sky-50 p-3 text-sky-800">
                    <small><i class="ri ri-information-line mr-1"></i>Fitur ini akan menyalin seluruh TP pada Mapel &amp; Semester asal ke <strong>Semester aktif</strong> Anda.</small>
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
                    <i class="ri ri-file-copy-line"></i>Proses Salin
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah TP Massal -->
<!-- Modal Generate TP AI (CP 046 / Kepka BSKAP 046/H/KR/2025) -->
<div id="modalAiTp" role="dialog" aria-modal="true" aria-labelledby="modalAiTpTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAiTp'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div id="modalAiTpPanel" class="{{ $modalPanel }} flex max-h-[90vh] max-w-xl flex-col transition-all duration-300">

        {{-- Header --}}
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/10 text-primary-600">
                    <i class="ri ri-star-smile-line text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <h5 class="{{ $modalTitle }}" id="modalAiTpTitle">Generator Tujuan Pembelajaran</h5>
                    <div class="mt-0.5 flex items-center gap-2">
                        <div class="flex items-center gap-1" aria-label="Langkah" role="list">
                            <span id="aiTpPill1" role="listitem"
                                  class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[0.65rem] font-bold ring-1 ring-inset transition-all duration-200 bg-primary-600 text-white ring-primary-600">1</span>
                            <span class="text-[0.6rem] text-slate-300" aria-hidden="true">&ndash;&ndash;</span>
                            <span id="aiTpPill2" role="listitem"
                                  class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[0.65rem] font-bold ring-1 ring-inset transition-all duration-200 bg-white text-slate-400 ring-slate-300">2</span>
                        </div>
                        <p id="aiTpSubtitle" class="text-[0.7rem] text-slate-500">Konfigurasi &mdash; pilih mapel &amp; fase</p>
                    </div>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>

        {{-- Scrollable body --}}
        <div class="min-h-0 flex-1 overflow-y-auto">


            <div id="aiTpStep1" class="{{ $modalBody }} space-y-4 text-xs">

                {{-- Bidang wajib --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ $lbl }}" for="aiTpMapel">
                            Mata Pelajaran <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <select id="aiTpMapel" class="{{ $inp }}" onchange="onAiTpMapelChange()" aria-required="true">
                            <option value="">&mdash; Pilih Mapel &mdash;</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpFase">
                            Fase CP 046 <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <select id="aiTpFase" class="{{ $inp }}" onchange="onAiTpFaseChange()" aria-required="true">
                            <option value="">&mdash; Pilih Fase &mdash;</option>
                            <option value="D">Fase D &mdash; Kls 7&ndash;9 (SMP/MTs)</option>
                            <option value="E">Fase E &mdash; Kls 10 (SMA/MA/SMK)</option>
                            <option value="F">Fase F &mdash; Kls 11&ndash;12 (SMA/MA/SMK)</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpTingkat">
                            Tingkat Kelas
                            <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <select id="aiTpTingkat" class="{{ $inp }}" onchange="syncFaseDariTingkat(); onAiTpMapelChange();">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}">Kelas {{ $tingkatLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpJumlah">Jumlah TP <span class="font-normal text-slate-400">(otomatis = AI bebas menentukan)</span></label>
                        <select id="aiTpJumlah" class="{{ $inp }}">
                            <option value="" selected>Otomatis &mdash; AI menyusun sebanyak yang dibutuhkan</option>
                            @foreach ([3, 4, 5, 6, 8, 10, 12, 15, 20] as $jml)
                                <option value="{{ $jml }}">{{ $jml }} TP</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Panel CP master (muncul setelah mapel + fase dipilih) --}}
                <div id="aiTpCpPanel" class="hidden rounded-xl border border-emerald-200 bg-emerald-50/50">
                    <div class="flex items-center justify-between gap-2 border-b border-emerald-100 px-3.5 py-2">
                        <span class="text-[0.7rem] font-bold text-emerald-800">
                            <i class="ri ri-file-list-3-line mr-1"></i>Teks CP Resmi &mdash; acuan AI
                        </span>
                        <span class="text-[0.65rem] italic text-emerald-600">read-only</span>
                    </div>
                    <div id="aiTpCpPanelBody" class="max-h-44 overflow-y-auto px-3.5 py-2.5 text-[0.72rem] leading-relaxed text-slate-700"></div>
                </div>

                {{-- Opsi lanjutan --}}
                <details id="aiTpAdvanced" class="rounded-xl border border-slate-200 bg-slate-50/60">
                    <summary class="flex cursor-pointer select-none list-none items-center justify-between gap-2 px-3.5 py-2.5 font-semibold text-slate-600">
                        <span><i class="ri ri-settings-3-line mr-1.5 text-slate-400"></i>Opsi lanjutan &amp; teks CP khusus</span>
                        <i class="ri ri-arrow-down-s-line text-slate-400 transition-transform"></i>
                    </summary>
                    <div class="space-y-3 border-t border-slate-200 px-3.5 pb-3.5 pt-3">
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
                                <input type="text" id="aiTpKodeCp" class="{{ $inpSm }}" placeholder="mis. CP-046-E1">
                            </div>
                        </div>
                        <div id="aiTpMasterWrap" class="hidden">
                            <label class="{{ $lbl }}" for="aiTpMasterSelect">Pilih dari Master CP Sekolah</label>
                            <select id="aiTpMasterSelect" class="{{ $inpSm }}" onchange="applyMasterCpOpsi()">
                                <option value="">&mdash; Generate otomatis atau pilih master CP &mdash;</option>
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="aiTpElemen">Elemen CP</label>
                            <input type="text" id="aiTpElemen" class="{{ $inpSm }}" placeholder="Kosongkan &rarr; AI menentukan elemen dari CP 046">
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="aiTpCp">Teks CP / Topik Khusus</label>
                            <textarea id="aiTpCp" class="{{ $inpSm }}" rows="2"
                                      placeholder="Tempel bunyi CP tertentu atau topik khusus (opsional)&hellip;"></textarea>
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="aiTpCatatan">Catatan untuk AI</label>
                            <input type="text" id="aiTpCatatan" class="{{ $inpSm }}"
                                   placeholder="mis. fokus konteks lokal, siswa pemula&hellip;">
                        </div>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" id="aiTpKktp" value="1" checked
                                   class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <span>Sertakan saran KKTP otomatis</span>
                        </label>
                    </div>
                </details>

                {{-- Hint --}}
                <div class="flex items-start gap-2 rounded-xl border border-primary-100 bg-primary-50/60 px-3.5 py-2.5 text-[0.72rem] text-slate-600">
                    <i class="ri ri-information-line mt-px shrink-0 text-primary-500"></i>
                    <span>Pilih <strong>Mapel</strong> dan <strong>Fase</strong> &mdash; AI menyusun TP terukur (KKO C1&ndash;C6) sesuai <strong>CP 046</strong> sebanyak yang dibutuhkan. Tinjau, sunting, lalu <strong>pilih TP yang ingin disimpan</strong>.</span>
                </div>
            </div>

            <div id="aiTpStep2" class="{{ $modalBody }} hidden space-y-3 text-xs">

                {{-- Toolbar atas --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="{{ $btnGhost }}" onclick="toggleAiTpAll()">
                            <i class="ri ri-checkbox-line"></i>
                            <span id="aiTpToggleAllText">Batal Pilih Semua</span>
                        </button>
                        <span id="aiTpSelectedBadge"
                              class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-0.5 text-[0.7rem] font-bold text-primary-700">
                            0 / 0 TP dipilih
                        </span>
                    </div>
                    <label class="flex cursor-pointer items-center gap-1.5 text-[0.72rem] text-slate-600">
                        <input type="checkbox" id="aiTpSkipDup" value="1" checked
                               class="h-3.5 w-3.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span>Lewati duplikat (&gt;85% mirip)</span>
                    </label>
                </div>

                <p class="text-[0.68rem] text-slate-400">
                    <i class="ri ri-information-line mr-1"></i>Draf disusun AI dari teks CP resmi &mdash; periksa sebelum disimpan.
                </p>

                <div id="aiTpMetaPanel" class="hidden rounded-xl border border-sky-200 bg-sky-50/60 px-3.5 py-2.5 text-[0.72rem] text-sky-900"></div>

                <div id="aiTpCoveragePanel" class="hidden rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5">
                    <div class="mb-1.5 flex flex-wrap items-center gap-3 text-[0.68rem] font-semibold">
                        <span class="text-slate-600"><i class="ri ri-file-list-3-line mr-1"></i>Cakupan CP per bagian</span>
                        <span class="inline-flex items-center gap-1 text-emerald-700">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>tercakup TP
                        </span>
                        <span class="inline-flex items-center gap-1 text-amber-700">
                            <span class="inline-block h-2 w-2 rounded-full bg-amber-400"></span>belum tercakup
                        </span>
                    </div>
                    <div id="aiTpCoverageBody" class="max-h-40 overflow-y-auto text-[0.72rem] leading-relaxed text-slate-700"></div>
                </div>

                <div id="aiTpPreviewList" class="space-y-2.5"></div>
            </div>
        </div>

        {{-- Footer: langkah 1 dan 2 dalam container terpisah agar tidak ada "ghost button" --}}
        <div class="{{ $modalFoot }} shrink-0">
            {{-- Langkah 1: Batal | Generate --}}
            <div id="aiTpFootStep1" class="flex w-full flex-wrap items-center justify-between gap-2">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">
                    <i class="ri ri-close-line"></i>Batal
                </button>
                <button type="button" id="btnAiTpGenerate"
                        class="{{ $btnBase }} bg-primary-600 px-5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500 disabled:opacity-60"
                        onclick="runGenerateTpAi()">
                    <i class="ri ri-star-smile-line"></i>Generate
                </button>
            </div>
            {{-- Langkah 2: Kembali | Simpan N TP --}}
            <div id="aiTpFootStep2" class="hidden w-full flex-wrap items-center justify-between gap-2">
                <button type="button" class="{{ $btnGhost }}" onclick="setAiTpStep(1)">
                    <i class="ri ri-arrow-left-line"></i>Kembali
                </button>
                <button type="button" id="btnAiTpSave"
                        class="{{ $btnBase }} bg-emerald-600 px-5 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500 disabled:opacity-60"
                        onclick="saveAiTpSelected()" disabled>
                    <i class="ri ri-save-line"></i>Simpan TP Terpilih
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal ATP/Sebaran Materi AI dari TP terpilih -->
<div id="modalAlut" role="dialog" aria-modal="true" aria-labelledby="modalAlutTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAlut'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} flex max-h-[90vh] max-w-2xl flex-col transition-all duration-200">
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                    <i class="ri ri-route-line"></i>
                </span>
                <div>
                    <h5 class="{{ $modalTitle }}" id="modalAlutTitle">ATP/Sebaran Materi dengan AI</h5>
                    <p class="text-[0.7rem] text-slate-400">Mengurutkan TP terpilih ke semester & alokasi JP — rumusan TP tidak diubah.</p>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
        </div>

        <div class="{{ $modalBody }} min-h-0 flex-1 space-y-3 overflow-y-auto">
            <div id="alutSetup">
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label class="{{ $lbl }}" for="alutMapel">Mata Pelajaran</label>
                        <select id="alutMapel" class="{{ $inpSm }}"></select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="alutJp">Total JP setahun</label>
                        <input type="number" id="alutJp" class="{{ $inpSm }}" min="2" max="60" value="36">
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="alutCatatan">Catatan (opsional)</label>
                        <input type="text" id="alutCatatan" class="{{ $inpSm }}" placeholder="mis. semester ganjil lebih padat">
                    </div>
                </div>
                <p id="alutCount" class="mt-2 text-[0.72rem] text-slate-500"></p>
                <p class="mt-1 text-[0.68rem] text-amber-700"><i class="ri ri-error-warning-line mr-1"></i>Centang TP yang ingin disusun ATP/Sebaran Materinya pada tabel sebelum membuka modal ini.</p>
            </div>

            <div id="alutLoading" class="hidden items-center gap-2 rounded-xl border border-violet-200 bg-violet-50 px-3.5 py-3 text-[0.78rem] text-violet-800">
                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-violet-500 border-t-transparent"></span>
                Menyusun ATP/Sebaran Materi...
            </div>

            <div id="alutResult" class="hidden space-y-3"></div>
        </div>

        <div class="{{ $modalFoot }} shrink-0">
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Tutup</button>
            <button type="button" id="btnAlutGenerate" class="{{ $btnBase }} bg-violet-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-violet-700 focus-visible:ring-violet-500" onclick="runGenerateAlut()">
                <i class="ri ri-route-line"></i>ATP/Sebaran Materi
            </button>
        </div>
    </div>
</div>

<!-- Modal ATP Manual: urutkan, atur JP & semester sendiri -->
<div id="modalAtpManual" role="dialog" aria-modal="true" aria-labelledby="modalAtpManualTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAtpManual'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} flex max-h-[90vh] max-w-4xl flex-col">
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                    <i class="ri ri-table-line"></i>
                </span>
                <div>
                    <h5 class="{{ $modalTitle }}" id="modalAtpManualTitle">Susun ATP Manual</h5>
                    <p class="text-[0.7rem] text-slate-400">Atur urutan, JP, dan semester TP terpilih. Rumusan TP tidak diubah.</p>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
        </div>
        <div class="{{ $modalBody }} min-h-0 flex-1 overflow-y-auto">
            <div id="atpManualEmpty" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-[0.78rem] text-amber-800"></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[0.75rem]">
                    <thead>
                        <tr class="border-b text-[0.65rem] uppercase tracking-wide text-slate-400">
                            <th class="px-2 py-1.5">Kode</th>
                            <th class="px-2 py-1.5">TP</th>
                            <th class="px-2 py-1.5">Semester</th>
                            <th class="px-2 py-1.5">Urutan</th>
                            <th class="px-2 py-1.5">JP</th>
                        </tr>
                    </thead>
                    <tbody id="atpManualBody"></tbody>
                </table>
            </div>
        </div>
        <div class="{{ $modalFoot }} shrink-0">
            <button type="button" class="{{ $btnGhost }}" onclick="tampilkanRiwayatAtp()"><i class="ri ri-history-line"></i>Riwayat ATP</button>
            <div class="ml-auto flex gap-2">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="button" id="btnAtpManualDraft" class="{{ $btnGhost }} border-amber-300 text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-400" onclick="kirimAtpManual(false, true)"><i class="ri ri-draft-line"></i>Simpan Draft</button>
                <button type="button" id="btnAtpManualApply" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="kirimAtpManual(false)"><i class="ri ri-save-line"></i>Terapkan ATP</button>
            </div>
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
    regenerateTp: '{{ route('cbt.guru.tujuan.regenerate_tp') }}',
    alut: '{{ route('cbt.guru.tujuan.alut') }}',
    alutApply: '{{ route('cbt.guru.tujuan.alut_apply') }}',
    atpRiwayat: '{{ route('cbt.guru.tujuan.atp_riwayat') }}',
    atpTerapkanVersi: '{{ route('cbt.guru.tujuan.atp_terapkan_versi', ['versi' => '__ID__']) }}',
    approve: '{{ url('cbt/learning-objectives') }}/',
    reject: '{{ url('cbt/learning-objectives') }}/',
    cpOpsi: '{{ route('cbt.guru.tujuan.cp_opsi') }}',
    nextKode: '{{ route('cbt.guru.tujuan.next_kode') }}',
};
const CSRF_TOKEN = '{{ csrf_token() }}';
const ID_GURU_SELECTED = '{{ $idGuruSelected ?: '' }}';

/* ---------- Vanilla JS helpers (pengganti jQuery) ---------- */
function tpEl(id) {
    return document.getElementById(id);
}
function tpVal(id) {
    const el = tpEl(id);
    return el ? el.value : '';
}
function tpVisible(el) {
    return !!el && el.style.display !== 'none';
}

// Pengganti $.ajax — data: object (form-urlencoded), json: true (JSON body),
// atau formData: FormData (multipart, mis. upload file).
async function tpApi(url, options = {}) {
    const { data, formData, json, method = 'POST', headers = {} } = options;
    const h = Object.assign(
        { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        headers
    );
    let body;
    if (formData) {
        body = formData;
    } else if (json) {
        h['Content-Type'] = 'application/json';
        body = JSON.stringify(data || {});
    } else {
        const params = new URLSearchParams();
        Object.entries(data || {}).forEach(([k, v]) => {
            if (Array.isArray(v)) {
                v.forEach(item => params.append(k + '[]', item));
            } else if (v !== null && v !== undefined) {
                params.append(k, v);
            }
        });
        h['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
        body = params.toString();
    }
    const res = await fetch(url, { method, headers: h, body, credentials: 'same-origin' });
    let jsonRes = null;
    try { jsonRes = await res.json(); } catch (e) { /* respons non-JSON */ }
    return { ok: res.ok, status: res.status, json: jsonRes };
}

// Pengganti $.get — GET dengan query string, return JSON (null bila gagal).
async function tpGet(url, params = {}) {
    const qs = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') qs.append(k, v);
    });
    const query = qs.toString();
    try {
        const res = await fetch(url + (query ? '?' + query : ''), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        return await res.json();
    } catch (e) {
        return null;
    }
}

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

function tpInit() {
    const perPage = tpEl('tp-per-page');
    if (perPage) perPage.value = tpPageSize.toString();
    renderTpTable();

    @if (!empty($peringatanGuru))
    tpToast('warning', 'Parameter diabaikan', @json($peringatanGuru), 5000);
    @endif

    const tingkatEl = tpEl('tingkat');
    if (tingkatEl) {
        tingkatEl.addEventListener('change', function() {
            const fase = getFaseFromTingkat(this.value);
            if (fase) {
                const faseEl = tpEl('fase');
                if (faseEl) faseEl.value = fase;
            }
        });
    }

    const mapelEl = tpEl('id_mapel');
    if (mapelEl) {
        mapelEl.addEventListener('change', async function() {
            const kodeEl = tpEl('kode');
            if (!kodeEl || kodeEl.value) return;
            const mapel = this.value;
            const tingkat = tpVal('tingkat');
            if (!mapel) return;
            const res = await tpGet(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED });
            if (res && (res.status || res.success) && res.kode && !kodeEl.value) {
                kodeEl.value = res.kode;
            }
        });
    }

    const tujuanEl = tpEl('tujuan');
    if (tujuanEl) {
        tujuanEl.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                const form = tpEl('formTp');
                if (form) form.requestSubmit();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        const tag = (e.target.tagName || '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            const el = tpEl('live-search-tp');
            if (el) el.focus();
        } else if (e.key === 'Escape' && document.activeElement && document.activeElement.id === 'live-search-tp') {
            clearLiveSearch();
            document.activeElement.blur();
        }
    });

    // Submit form Tambah / Edit TP
    const formTp = tpEl('formTp');
    if (formTp) {
        formTp.addEventListener('submit', async function(e) {
            e.preventDefault();
            const tujuanTxt = (tpVal('tujuan') || '').trim();
            if (tujuanTxt.length < 10) {
                Swal.fire('Belum lengkap', 'Tulis rumusan TP minimal 10 karakter: diawali kata kerja operasional + materi yang jelas.', 'warning');
                return;
            }

            const idTujuan = tpVal('id_tujuan');
            let targetUrl = ROUTES.store;

            if (idTujuan) {
                targetUrl = ROUTES.update.replace('__ID__', idTujuan);
            }

            const formData = new FormData(this);
            if (idTujuan) {
                formData.append('_method', 'PUT');
            }

            Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const res = await tpApi(targetUrl, { formData: formData });
                const data = res.json || {};
                if (data.status || data.success) {
                    tpClearDirty();
                    const peringatan = Array.isArray(data.peringatan) ? data.peringatan : [];
                    if (peringatan.length) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Tersimpan dengan catatan',
                            html: '<ul style="text-align:left">' + peringatan.map(w => '<li>' + escapeAiHtml(w) + '</li>').join('') + '</ul>',
                            confirmButtonText: 'Tinjau',
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message || 'Data berhasil disimpan', timer: 1400, showConfirmButton: false })
                            .then(() => location.reload());
                    }
                } else if (res.ok) {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                } else {
                    let msg = data.message || 'Gagal menyimpan data';
                    if (data.errors) {
                        msg = Object.values(data.errors).flat().join('<br>');
                    }
                    Swal.fire('Error', msg, 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Gagal menghubungi server', 'error');
            }
        });
    }

    // Check All Checkbox Handler
    const checkAll = tpEl('check-all');
    if (checkAll) {
        checkAll.addEventListener('change', function() {
            const isChecked = this.checked;
            document.querySelectorAll('.tp-row').forEach(function(tr) {
                if (!tpVisible(tr)) return;
                const cb = tr.querySelector('.check-item');
                if (cb) cb.checked = isChecked;
            });
            updateBulkState();
        });
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('check-item')) {
            updateBulkState();
        }
    });

    // Handler Form Import CSV
    const formImport = tpEl('formImport');
    if (formImport) {
        formImport.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = tpEl('btn-submit-import');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Mengimpor...';

            const formData = new FormData(this);
            if (ID_GURU_SELECTED) formData.append('id_guru', ID_GURU_SELECTED);

            try {
                const res = await tpApi(ROUTES.import, { formData: formData });
                const data = res.json || {};
                btn.disabled = false;
                btn.innerHTML = origText;
                if (data.status || data.success) {
                    tpToast('success', 'Import Berhasil', data.message || 'Data berhasil diimpor');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Import', data.message || 'Import gagal dilakukan', 'error');
                }
            } catch (err) {
                btn.disabled = false;
                btn.innerHTML = origText;
                Swal.fire('Error', 'Gagal menghubungi server saat import.', 'error');
            }
        });
    }

    // Handler Form Salin TP
    const formCopy = tpEl('formCopy');
    if (formCopy) {
        formCopy.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = tpEl('btn-submit-copy');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyalin...';

            try {
                const res = await tpApi(ROUTES.copyFrom, {
                    data: {
                        mapel_id: tpVal('copy-id-mapel'),
                        semester_asal: tpVal('copy-id-smt-source'),
                        id_guru: ID_GURU_SELECTED,
                        _token: CSRF_TOKEN
                    }
                });
                const data = res.json || {};
                btn.disabled = false;
                btn.innerHTML = origText;
                if (data.status || data.success) {
                    tpToast('success', 'Berhasil Menyalin', data.message || 'TP berhasil disalin');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Menyalin', data.message || 'Gagal menyalin TP', 'error');
                }
            } catch (err) {
                btn.disabled = false;
                btn.innerHTML = origText;
                Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            }
        });
    }

}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tpInit);
} else {
    tpInit();
}

let tpSearchTimer = null;
function onLiveSearchInput() {
    clearTimeout(tpSearchTimer);
    tpSearchTimer = setTimeout(function() {
        const q = (tpVal('live-search-tp') || '').trim();
        const clearBtn = tpEl('btn-clear-search');
        if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
        currentTpPage = 1;
        renderTpTable();
    }, 180);
}

function clearLiveSearch() {
    const searchEl = tpEl('live-search-tp');
    if (searchEl) searchEl.value = '';
    const clearBtn = tpEl('btn-clear-search');
    if (clearBtn) clearBtn.classList.add('hidden');
    currentTpPage = 1;
    renderTpTable();
}

function renderTpTable() {
    const q = (tpVal('live-search-tp') || '').toLowerCase().trim();
    const allRows = Array.from(document.querySelectorAll('.tp-row'));

    if (allRows.length === 0) {
        const pag = tpEl('tp-pagination-container');
        if (pag) pag.style.display = 'none';
        return;
    }

    filteredTpRows = [];
    allRows.forEach(function(row) {
        const searchText = row.getAttribute('data-search') || '';
        if (q === '' || searchText.indexOf(q) !== -1) {
            filteredTpRows.push(row);
        }
    });

    if (tpSortKey) {
        const attr = tpSortKey === 'nama' ? 'nama' : 'kode';
        filteredTpRows.sort(function(a, b) {
            const va = (a.dataset[attr] || '').toString();
            const vb = (b.dataset[attr] || '').toString();
            return va.localeCompare(vb, 'id', { numeric: true, sensitivity: 'base' }) * tpSortDir;
        });
    }

    const totalMatches = filteredTpRows.length;
    const countBadge = tpEl('tp-count-badge');
    if (countBadge) countBadge.textContent = totalMatches;

    const emptySearch = tpEl('tp-empty-search');
    const pagContainer = tpEl('tp-pagination-container');
    const pagNav = tpEl('tp-pagination-nav');

    if (totalMatches === 0) {
        allRows.forEach(function(r) { r.style.display = 'none'; });
        syncTpGroupRows();
        if (emptySearch) emptySearch.style.display = '';
        const pf = tpEl('pagination-from'); if (pf) pf.textContent = '0';
        const pt = tpEl('pagination-to'); if (pt) pt.textContent = '0';
        const ptt = tpEl('pagination-total'); if (ptt) ptt.textContent = '0';
        if (pagNav) pagNav.innerHTML = '';
        if (pagContainer) pagContainer.style.display = 'none';
        updateBulkState();
        return;
    } else {
        if (emptySearch) emptySearch.style.display = 'none';
        if (pagContainer) pagContainer.style.display = '';
    }

    let effectivePageSize = tpPageSize;
    if (effectivePageSize === -1) {
        effectivePageSize = totalMatches;
    }

    // Paginasi per grup: baris dikelompokkan menurut data-tpgroup (kelas/fase)
    // dan halaman diisi utuh per grup — satu kelas tidak pernah terpotong
    // di antara dua halaman.
    const tpGroups = [];
    filteredTpRows.forEach(function(row) {
        const key = row.getAttribute('data-tpgroup') || '';
        const last = tpGroups[tpGroups.length - 1];
        if (last && last.key === key) {
            last.rows.push(row);
        } else {
            tpGroups.push({ key: key, rows: [row] });
        }
    });

    const tpPages = [];
    let curPageRows = [];
    let curPageCount = 0;
    tpGroups.forEach(function(g) {
        if (curPageCount > 0 && curPageCount + g.rows.length > effectivePageSize) {
            tpPages.push(curPageRows);
            curPageRows = [];
            curPageCount = 0;
        }
        curPageRows = curPageRows.concat(g.rows);
        curPageCount += g.rows.length;
    });
    if (curPageRows.length) tpPages.push(curPageRows);

    const totalPages = tpPages.length || 1;
    if (currentTpPage > totalPages) currentTpPage = totalPages;
    if (currentTpPage < 1) currentTpPage = 1;

    let startIndex = 0;
    for (let p = 0; p < currentTpPage - 1; p++) {
        startIndex += tpPages[p] ? tpPages[p].length : 0;
    }
    const pageRows = tpPages[currentTpPage - 1] || [];
    const endIndex = startIndex + pageRows.length;

    allRows.forEach(function(r) { r.style.display = 'none'; });

    pageRows.forEach(function(row, i) {
        row.style.display = '';
        const numEl = row.querySelector('.tp-num');
        if (numEl) numEl.textContent = startIndex + i + 1;
        syncMoreLabel(row.querySelector('.tp-text'));
    });
    syncTpGroupRows();

    const pf = tpEl('pagination-from'); if (pf) pf.textContent = pageRows.length ? startIndex + 1 : 0;
    const pt = tpEl('pagination-to'); if (pt) pt.textContent = endIndex;
    const ptt = tpEl('pagination-total'); if (ptt) ptt.textContent = totalMatches;

    buildPaginationNav(totalPages, currentTpPage);
    updateBulkState();
}

// Header grup per kelas/fase hanya tampil bila ada baris TP-nya yang terlihat
// pada halaman aktif — grup tanpa baris tersembunyi otomatis.
function syncTpGroupRows() {
    const tbody = tpEl('tpTableBody');
    if (!tbody) return;
    tbody.querySelectorAll('.tp-group-row').forEach(function(g) {
        let el = g.nextElementSibling;
        let visible = false;
        while (el && !el.classList.contains('tp-group-row')) {
            if (el.classList.contains('tp-row') && el.style.display !== 'none') {
                visible = true;
                break;
            }
            el = el.nextElementSibling;
        }
        g.style.display = visible ? '' : 'none';
    });
}

function buildPaginationNav(totalPages, page) {
    const nav = tpEl('tp-pagination-nav');
    if (!nav) return;
    nav.innerHTML = '';

    if (totalPages <= 1) return;

    const btn = function (label, target, state) {
        state = state || {};
        const cls = 'tp-page-btn' + (state.active ? ' is-active' : '') + (state.disabled ? ' is-disabled' : '');
        const title = state.title ? ' title="' + state.title + '"' : '';
        return '<li><a class="' + cls + '" href="javascript:void(0)"' + title + ' onclick="goToTpPage(' + target + ')">' + label + '</a></li>';
    };
    const gap = '<li><span class="tp-page-btn is-disabled">&hellip;</span></li>';

    let html = '';
    const prevDisabled = page <= 1;
    html += btn('<i class="ri ri-arrow-left-double-line"></i>', 1, { disabled: prevDisabled, title: 'Halaman Pertama' });
    html += btn('<i class="ri ri-arrow-left-s-line"></i>', page - 1, { disabled: prevDisabled, title: 'Halaman Sebelumnya' });

    let startPage = Math.max(1, page - 2);
    let endPage = Math.min(totalPages, page + 2);

    if (startPage > 1) {
        html += btn('1', 1);
        if (startPage > 2) html += gap;
    }

    for (let p = startPage; p <= endPage; p++) {
        html += btn(p, p, { active: p === page });
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += gap;
        html += btn(totalPages, totalPages);
    }

    const nextDisabled = page >= totalPages;
    html += btn('<i class="ri ri-arrow-right-s-line"></i>', page + 1, { disabled: nextDisabled, title: 'Halaman Selanjutnya' });
    html += btn('<i class="ri ri-arrow-right-double-line"></i>', totalPages, { disabled: nextDisabled, title: 'Halaman Terakhir' });

    nav.innerHTML = html;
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
    const checkedItems = Array.from(document.querySelectorAll('.check-item:checked'));
    const count = checkedItems.length;
    const visibleChecks = Array.from(document.querySelectorAll('.tp-row'))
        .filter(tpVisible)
        .map(tr => tr.querySelector('.check-item'))
        .filter(Boolean);
    const totalVisible = visibleChecks.length;

    const countEl = tpEl('count-checked');
    if (countEl) countEl.textContent = count;

    const bulkActions = tpEl('bulk-actions');
    if (bulkActions) {
        bulkActions.classList.toggle('hidden', count === 0);
        bulkActions.classList.toggle('flex', count > 0);
    }

    document.querySelectorAll('.tp-row').forEach(tr => tr.classList.remove('row-selected'));
    checkedItems.forEach(function(cb) {
        const tr = cb.closest('tr');
        if (tr) tr.classList.add('row-selected');
    });

    const checkedVisibleCount = visibleChecks.filter(cb => cb.checked).length;
    const checkAll = tpEl('check-all');
    if (checkAll) {
        checkAll.checked = totalVisible > 0 && checkedVisibleCount === totalVisible;
        checkAll.indeterminate = checkedVisibleCount > 0 && checkedVisibleCount < totalVisible;
    }
}

function hintKkoTp() {
    const txt = (tpVal('tujuan') || '').trim();
    const countEl = tpEl('tujuan-count');
    if (countEl) countEl.textContent = txt.length;
    const kko = ['menyebutkan','mengidentifikasi','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menghitung','menerapkan','menggunakan','melaksanakan','menganalisis','membedakan','menghubungkan','menilai','menyimpulkan','membuktikan','mengevaluasi','merancang','merumuskan','menciptakan','menyusun','membuat','mendeskripsikan','menguraikan','memecahkan'];
    const lower = txt.toLowerCase();
    const found = kko.find(k => lower.startsWith(k) || lower.includes(' ' + k + ' '));
    const hint = tpEl('tujuan-hint');
    if (!hint) return;
    if (!txt) {
        hint.textContent = 'Tips: KKO + materi jelas + dapat diamati/diukur.';
    } else if (!found) {
        hint.innerHTML = '<span class="text-amber-600">Belum terdeteksi kata kerja operasional di awal kalimat. Contoh: <em>Menganalisis ..., Menjelaskan ..., Menerapkan ...</em></span>';
    } else if (txt.length < 20) {
        hint.innerHTML = '<span class="text-amber-600">Tambahkan konten/materi yang jelas agar terukur. Contoh: <em>"... struktur teks eksplanasi melalui diskusi kelompok"</em></span>';
    } else {
        hint.innerHTML = '<span class="text-emerald-600">Bagus — TP diawali KKO (' + found + ') dan cukup spesifik.</span>';
    }
}

async function autoGenerateNextKode() {
    const mapel = tpVal('id_mapel');
    const tingkat = tpVal('tingkat');

    const faseEl = tpEl('fase');
    const faseTingkat = getFaseFromTingkat(tingkat);
    if (faseEl && faseTingkat) faseEl.value = faseTingkat;

    if (!mapel) {
        Swal.fire('Pemberitahuan', 'Pilih Mata Pelajaran terlebih dahulu.', 'info');
        return;
    }

    const res = await tpGet(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED });
    if (res && (res.status || res.success) && res.kode) {
        const kodeEl = tpEl('kode');
        if (kodeEl) kodeEl.value = res.kode;
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Kode disarankan: ' + res.kode, timer: 1500, showConfirmButton: false });
    }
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
    }).then(async (res) => {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Menduplikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const r = await tpApi(ROUTES.duplicate.replace('__ID__', id), {
                    data: { id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
                });
                const resp = r.json || {};
                if (resp.status || resp.success) {
                    tpToast('success', 'Berhasil', resp.message || 'TP berhasil diduplikasi');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal menduplikasi TP', 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Gagal menduplikasi TP.', 'error');
            }
        }
    });
}

function modalAdd() {
    const form = tpEl('formTp');
    if (form) form.reset();
    const idTujuanEl = tpEl('id_tujuan');
    if (idTujuanEl) idTujuanEl.value = '';
    const tingkatEl = tpEl('tingkat');
    if (tingkatEl) {
        tingkatEl.value = '10';
        tingkatEl.dispatchEvent(new Event('change'));
    }
    const smtEl = tpEl('id_smt');
    if (smtEl) smtEl.value = '{{ $periode['semester'] ?? '' }}';
    const faseEl = tpEl('fase');
    if (faseEl) faseEl.value = getFaseFromTingkat('10');
    const titleEl = tpEl('modalTitle');
    if (titleEl) titleEl.textContent = 'Tambah Tujuan Pembelajaran';
    hintKkoTp();
    showModalById('modalTp');
}

function editTp(data) {
    const form = tpEl('formTp');
    if (form) form.reset();
    const setVal = function(id, v) {
        const el = tpEl(id);
        if (el) el.value = v;
    };
    setVal('id_tujuan', data.id || data.id_tujuan || '');
    setVal('id_mapel', data.mapel_id || data.id_mapel || '');
    setVal('tingkat', data.tingkat || '');
    setVal('id_smt', data.academic_semester_id || data.id_smt || '');
    setVal('fase', data.fase || getFaseFromTingkat(data.tingkat || '10'));
    setVal('kode', data.kode || '');
    setVal('kode_cp', data.kode_cp || '');
    setVal('elemen_cp', data.elemen_cp || '');
    setVal('level_kognitif', data.level_kognitif || '');
    setVal('materi_pokok', data.materi_pokok || '');
    setVal('tujuan', data.deskripsi || data.tujuan || '');
    setVal('tp_sikap', data.tp_sikap || '');
    setVal('tp_keterampilan', data.tp_keterampilan || '');
    setVal('kriteria_ketercapaian', data.kriteria_ketercapaian || '');
    const titleEl = tpEl('modalTitle');
    if (titleEl) titleEl.textContent = 'Edit Tujuan Pembelajaran';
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
    }).then(async (res) => {
        if (res.isConfirmed) {
            try {
                const r = await tpApi(ROUTES.destroy.replace('__ID__', id), {
                    data: { _method: 'DELETE', id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
                });
                const resp = r.json || {};
                if (resp.status || resp.success) {
                    tpToast('success', 'Terhapus', resp.message || 'TP berhasil dihapus');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                }
            } catch (err) {
                Swal.fire('Gagal', 'Gagal menghapus TP', 'error');
            }
        }
    });
}

function bulkDelete() {
    let selected = [];
    let usedItems = 0;
    document.querySelectorAll('.check-item:checked').forEach(function(cb) {
        if (cb.dataset.used) {
            usedItems++;
        } else {
            selected.push(cb.value);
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
    }).then(async (res) => {
        if (res.isConfirmed) {
            try {
                const r = await tpApi(ROUTES.bulkDestroy, {
                    data: { ids: selected, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
                });
                const resp = r.json || {};
                if (resp.status || resp.success) {
                    tpToast('success', 'Terhapus', resp.message || 'Data berhasil dihapus');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                }
            } catch (err) {
                Swal.fire('Gagal', 'Terjadi kesalahan sistem saat menghapus data.', 'error');
            }
        }
    });
}

function toggleStatusSwitch(el, id) {
    const btn = el;
    const tr = btn.closest('tr');
    const currentlyOn = btn.getAttribute('aria-checked') === 'true';
    const newStatus = currentlyOn ? 'nonaktif' : 'aktif';
    const willBeOn = !currentlyOn;

    btn.setAttribute('aria-checked', willBeOn ? 'true' : 'false');
    const lbl = btn.querySelector('.lbl');
    if (lbl) lbl.textContent = willBeOn ? 'Aktif' : 'Nonaktif';
    btn.setAttribute('title', willBeOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
    btn.classList.add('is-busy');
    if (tr) tr.setAttribute('data-status', newStatus);

    function rollback() {
        btn.setAttribute('aria-checked', currentlyOn ? 'true' : 'false');
        if (lbl) lbl.textContent = currentlyOn ? 'Aktif' : 'Nonaktif';
        btn.setAttribute('title', currentlyOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
        if (tr) tr.setAttribute('data-status', currentlyOn ? 'aktif' : 'nonaktif');
    }

    tpApi(ROUTES.toggle.replace('__ID__', id), {
        data: { status: newStatus, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
    }).then(function(r) {
        const resp = r.json || {};
        btn.classList.remove('is-busy');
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
    }).catch(function() {
        btn.classList.remove('is-busy');
        rollback();
        Swal.fire('Error', 'Gagal mengubah status', 'error');
    });
}

function clearTpSelection() {
    document.querySelectorAll('.check-item').forEach(function(cb) { cb.checked = false; });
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
    const cur = (tpVal('tujuan') || '').trim();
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
                const ta = tpEl('tujuan');
                if (ta) ta.value = contoh;
                hintKkoTp();
                if (ta) ta.focus();
            }
        });
    } else {
        const ta = tpEl('tujuan');
        if (ta) ta.value = contoh;
        hintKkoTp();
    }
}

function pickKko(word) {
    const ta = tpEl('tujuan');
    if (!ta) return;
    const cur = (ta.value || '').trim();
    const known = ['menyebutkan','mengidentifikasi','mendaftar','mengenali','memilih','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menguraikan','mendeskripsikan','menafsirkan','menghitung','menerapkan','menggunakan','melaksanakan','melakukan','memecahkan','mengoperasikan','menganalisis','membedakan','mengorganisasikan','menghubungkan','mengkategorikan','menilai','mengkritisi','menyimpulkan','membuktikan','mempertahankan','mengevaluasi','mengkritik','merancang','menghasilkan','merumuskan','menciptakan','membangun','mengembangkan','menyusun','membuat'];
    if (!cur) {
        ta.value = word + ' ';
    } else {
        const parts = cur.split(/\s+/);
        if (known.includes(parts[0].toLowerCase())) {
            parts[0] = word;
            ta.value = parts.join(' ');
        } else {
            ta.value = word + ' ' + cur.charAt(0).toLowerCase() + cur.slice(1);
        }
    }
    hintKkoTp();
    ta.focus();
}

function copyTpText(btn) {
    const textEl = btn.closest('tr').querySelector('.tp-text');
    const txt = (textEl ? textEl.innerText : '').trim();
    if (!txt) return;
    function done() {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'ri ri-check-line text-emerald-600';
            setTimeout(function() { icon.className = 'ri ri-clipboard-line'; }, 1200);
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
    document.querySelectorAll('.check-item:checked').forEach(function(cb) {
        if (status === 'nonaktif' && cb.dataset.used) {
            usedItems++;
        } else {
            selected.push(cb.value);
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

            tpApi(ROUTES.bulkToggle, {
                data: { ids: selected, status: status, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
            }).then(function(r) {
                const resp = r.json || {};
                Swal.close();
                if (resp.status || resp.success) {
                    tpToast('success', 'Berhasil!', resp.message || 'Status berhasil diperbarui');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
                }
            }).catch(function() {
                Swal.fire('Gagal', 'Terjadi kesalahan sistem saat mengubah status.', 'error');
            });
        }
    });
}

function openImportModal() {
    const form = tpEl('formImport');
    if (form) form.reset();
    showModalById('modalImport');
}

function openCopyModal() {
    const form = tpEl('formCopy');
    if (form) form.reset();
    showModalById('modalCopy');
}

let aiTpItems = [];
let aiTpMasterList = [];
let aiTpMeta = { cakupan_cp: '', catatan: '', cp_ref: '', terpotong: false, pecah_elemen: 0 };

function faseDariTingkatJs(t) {
    const n = parseInt(t, 10);
    if (n >= 7 && n <= 9) return 'D';
    if (n === 10) return 'E';
    if (n >= 11 && n <= 13) return 'F';
    return '';
}

function syncFaseDariTingkat() {
    const fase = faseDariTingkatJs(tpVal('aiTpTingkat'));
    if (fase) {
        const faseEl = tpEl('aiTpFase');
        if (faseEl) faseEl.value = fase;
    }
}
// -- Helper: tampilkan/sembunyikan elemen tanpa menambah flex ke div biasa --
function aiShow(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.remove('hidden');
}
function aiHide(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.add('hidden');
}
// Khusus footer row yang perlu display:flex
function aiShowFlex(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function aiHideFlex(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.remove('flex');
    el.classList.add('hidden');
}

// â”€â”€ Pill helper: set class secara eksplisit, tidak lewat regex â”€â”€
function setPillClasses(el, stateClasses) {
    const base = 'inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[0.65rem] font-bold ring-1 ring-inset transition-all duration-200';
    el.className = base + ' ' + stateClasses;
}

function setAiTpStep(step) {
    const isStep2 = step === 2;

    // Body panels (div biasa, cukup toggle hidden)
    isStep2 ? aiHide('aiTpStep1') : aiShow('aiTpStep1');
    isStep2 ? aiShow('aiTpStep2') : aiHide('aiTpStep2');

    // Footer rows (flex container)
    isStep2 ? aiHideFlex('aiTpFootStep1') : aiShowFlex('aiTpFootStep1');
    isStep2 ? aiShowFlex('aiTpFootStep2') : aiHideFlex('aiTpFootStep2');

    // Modal width
    const panel = tpEl('modalAiTpPanel');
    if (panel) {
        panel.classList.toggle('max-w-xl',  !isStep2);
        panel.classList.toggle('max-w-4xl',  isStep2);
    }

    // Pills: 1 = done/aktif-selesai saat step2, aktif saat step1
    const pill1 = tpEl('aiTpPill1');
    const pill2 = tpEl('aiTpPill2');
    if (pill1) setPillClasses(pill1, isStep2 ? 'bg-emerald-100 text-emerald-700 ring-emerald-300'     : 'bg-primary-600 text-white ring-primary-600');
    if (pill2) setPillClasses(pill2, isStep2 ? 'bg-primary-600 text-white ring-primary-600'   : 'bg-white text-slate-400 ring-slate-300');

    // Subtitle
    const subtitle = tpEl('aiTpSubtitle');
    if (subtitle) subtitle.textContent = isStep2
        ? 'Pratinjau — tinjau, sunting & pilih TP sebelum disimpan'
        : 'Konfigurasi — pilih mapel & fase';
}

function openAiTpModal() {
    aiTpItems = [];
    aiTpMeta  = { cakupan_cp: '', catatan: '', cp_ref: '', terpotong: false, pecah_elemen: 0 };

    // Pre-fill dari filter aktif di tabel
    const filterMapel   = tpVal('filter-mapel');
    const filterTingkat = tpVal('filter-tingkat');
    const mapelEl   = tpEl('aiTpMapel');
    const tingkatEl = tpEl('aiTpTingkat');
    if (mapelEl   && filterMapel)   mapelEl.value   = filterMapel;
    if (tingkatEl && filterTingkat) {
        tingkatEl.value = filterTingkat;
        syncFaseDariTingkat();
    }

    // Reset state
    const saveBtn = tpEl('btnAiTpSave');
    if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i class="ri ri-save-line"></i>Simpan TP Terpilih'; }

    setAiTpStep(1);
    loadMasterCpOpsi();
    showModalById('modalAiTp');
}

// Thin wrappers untuk onchange HTML — bisa diperluas tanpa menyentuh HTML
function onAiTpMapelChange() { loadMasterCpOpsi(); }
function onAiTpFaseChange()  { loadMasterCpOpsi(); }

// Muat daftar master CP (dari DB) lalu render panel read-only acuan AI.
// Dipanggil setiap kali mapel atau fase berubah.
async function loadMasterCpOpsi() {
    const mapelId = tpVal('aiTpMapel');
    const fase    = tpVal('aiTpFase') || faseDariTingkatJs(tpVal('aiTpTingkat'));
    const wrap    = tpEl('aiTpMasterWrap');
    const sel     = tpEl('aiTpMasterSelect');

    // Tanpa mapel: sembunyikan semua dan bersihkan list
    if (!mapelId) {
        if (wrap) wrap.classList.add('hidden');
        aiTpMasterList = [];
        renderAiTpCpPanel();
        return;
    }

    const res = await tpGet(ROUTES.cpOpsi, { mapel_id: mapelId, fase: fase });
    aiTpMasterList = (res && res.success && Array.isArray(res.data)) ? res.data : [];

    // Isi dropdown master CP (di dalam <details> opsi lanjutan)
    if (sel) {
        sel.innerHTML = '<option value="">\u2014 Generate otomatis atau pilih master CP \u2014</option>';
        aiTpMasterList.forEach(function(cp, idx) {
            const label = (cp.kode ? cp.kode + ' \u2014 ' : '')
                + (cp.elemen_cp ? '[' + cp.elemen_cp + '] ' : '')
                + (cp.deskripsi || '').slice(0, 80);
            const opt = document.createElement('option');
            opt.value       = idx;
            opt.textContent = label;
            sel.appendChild(opt);
        });
    }
    if (wrap) wrap.classList.toggle('hidden', aiTpMasterList.length === 0);

    renderAiTpCpPanel();
}

// Panel read-only teks CP resmi per elemen — guru melihat persis bahan AI.
function renderAiTpCpPanel() {
    const panel = tpEl('aiTpCpPanel');
    const body  = tpEl('aiTpCpPanelBody');
    if (!panel || !body) return;

    if (!aiTpMasterList.length) {
        panel.classList.add('hidden');
        body.innerHTML = '';
        return;
    }

    // Kelompokkan per elemen CP
    const perElemen = {};
    aiTpMasterList.forEach(function(cp) {
        const el = (cp.elemen_cp || '').trim() || 'Umum';
        (perElemen[el] = perElemen[el] || []).push(cp);
    });

    body.innerHTML = Object.keys(perElemen).map(function(el) {
        const baris = perElemen[el].map(function(cp) {
            const kodeSpan = cp.kode
                ? '<span class="mr-1 font-semibold text-emerald-700">[' + escapeAiHtml(cp.kode) + ']</span>'
                : '';
            return '<div class="flex items-start gap-1 py-0.5">'
                + '<span class="mt-0.5 mr-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400 mt-1.5"></span>'
                + kodeSpan
                + '<span>' + escapeAiHtml(cp.deskripsi || '') + '</span>'
                + '</div>';
        }).join('');
        return '<div class="mb-2">'
            + '<div class="mb-0.5 text-[0.68rem] font-bold uppercase tracking-wide text-emerald-700">' + escapeAiHtml(el) + '</div>'
            + baris
            + '</div>';
    }).join('');

    panel.classList.remove('hidden');
}

// Isi form opsi lanjutan dari master CP yang dipilih dropdown,
// lalu buka <details> agar guru langsung melihat hasilnya.
function applyMasterCpOpsi() {
    const sel = tpEl('aiTpMasterSelect');
    const idx = sel ? sel.value : '';
    if (idx === '' || !aiTpMasterList[idx]) return;
    const cp = aiTpMasterList[idx];
    const setIfVal = function(id, v) { const el = tpEl(id); if (el && v) el.value = v; };
    setIfVal('aiTpKodeCp', cp.kode);
    setIfVal('aiTpElemen', cp.elemen_cp);
    setIfVal('aiTpCp',     cp.deskripsi);
    // Buka panel opsi lanjutan agar guru melihat nilai yang terisi
    const details = tpEl('aiTpAdvanced');
    if (details && !details.open) details.open = true;
}
function runGenerateTpAi() {
    const mapelId = tpVal('aiTpMapel');
    const tingkat = tpVal('aiTpTingkat');
    const fase    = tpVal('aiTpFase') || faseDariTingkatJs(tingkat);
    const cpText  = (tpVal('aiTpCp') || '').trim();
    const elemen  = (tpVal('aiTpElemen') || '').trim();

    // Validasi dengan visual feedback pada field wajib
    const markError = function(id, hasError) {
        const el = tpEl(id);
        if (!el) return;
        if (hasError) {
            el.classList.add('ring-2', 'ring-red-400', 'border-red-400');
        } else {
            el.classList.remove('ring-2', 'ring-red-400', 'border-red-400');
        }
    };
    const mapelErr = !mapelId;
    const faseErr  = !fase && !tingkat;
    markError('aiTpMapel', mapelErr);
    markError('aiTpFase',  faseErr);
    if (mapelErr || faseErr) {
        const msg = mapelErr && faseErr
            ? 'Pilih Mata Pelajaran dan Fase CP 046 terlebih dahulu.'
            : (mapelErr ? 'Pilih Mata Pelajaran terlebih dahulu.' : 'Pilih Fase CP 046 (atau Tingkat Kelas) terlebih dahulu.');
        Swal.fire({ icon: 'warning', title: 'Kolom wajib belum diisi', text: msg, timer: 3000, showConfirmButton: false });
        return;
    }

    const btn  = tpEl('btnAiTpGenerate');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun TP&hellip;';

    const kktpEl = tpEl('aiTpKktp');
    tpApi(ROUTES.generateTp, {
        data: {
            mapel_id:      mapelId,
            tingkat:       tingkat,
            fase:          fase,
            kode_cp:       (tpVal('aiTpKodeCp') || '').trim(),
            elemen_cp:     elemen,
            cp:            cpText,
            jumlah:        tpVal('aiTpJumlah'),
            semester_id:   tpVal('aiTpSemester'),
            sertakan_kktp: kktpEl && kktpEl.checked ? 1 : 0,
            catatan:       (tpVal('aiTpCatatan') || '').trim(),
            _token:        CSRF_TOKEN
        }
    }).then(function(r) {
        const res = r.json;
        btn.disabled = false;
        btn.innerHTML = orig;
        if (!res || !res.success || !Array.isArray(res.data) || res.data.length === 0) {
            Swal.fire('Pemberitahuan', (res && res.message) || 'AI tidak menghasilkan TP.', 'info');
            return;
        }
        aiTpItems = res.data.map(function(item) {
            return {
                selected: true,
                kode:                item.kode || '',
                elemen_cp:           item.elemen_cp || elemen,
                tujuan:              item.tujuan || '',
                tp_sikap:            item.tp_sikap || '',
                tp_keterampilan:     item.tp_keterampilan || '',
                level_kognitif:      item.level_kognitif || '',
                materi_pokok:        item.materi_pokok || '',
                kriteria_ketercapaian: item.kriteria_ketercapaian || '',
                bagian_cp_terkait:   item.bagian_cp_terkait || '',
                peringatan:          Array.isArray(item.peringatan) ? item.peringatan : []
            };
        });
        aiTpMeta = {
            cakupan_cp:   res.cakupan_cp || '',
            catatan:      res.catatan    || '',
            cp_ref:       res.cp_ref     || '',
            terpotong:    !!res.terpotong,
            pecah_elemen: res.pecah_elemen || 0
        };
        renderAiTpMeta();
        renderAiTpPreview();
        setAiTpStep(2);
    }).catch(function() {
        btn.disabled = false;
        btn.innerHTML = orig;
        Swal.fire('Error AI', 'Gagal menghubungi generator AI. Periksa koneksi atau coba lagi.', 'error');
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
    const badge = tpEl('aiTpSelectedBadge');
    if (badge) badge.textContent = selected + ' / ' + total + ' TP dipilih';
    const toggleText = tpEl('aiTpToggleAllText');
    if (toggleText) toggleText.textContent = selected === total && total > 0 ? 'Batal Pilih Semua' : 'Pilih Semua';
    const saveBtn = tpEl('btnAiTpSave');
    if (saveBtn) {
        saveBtn.disabled = selected === 0;
        saveBtn.innerHTML = '<i class="ri ri-save-line"></i>Simpan ' + selected + ' TP Terpilih';
    }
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

function renderAiTpMeta() {
    const panel = tpEl('aiTpMetaPanel');
    if (!panel) return;
    const rows = [];
    if (aiTpMeta.terpotong) {
        rows.push('<div class="flex items-start gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-amber-900"><i class="ri ri-error-warning-line mt-px shrink-0"></i><span><span class="font-semibold">Keluaran AI terpotong (MAX_TOKENS):</span> TP disusun per elemen CP \u2014 periksa cakupan di bawah, lalu generate elemen yang belum tercakup.</span></div>');
    }
    if (aiTpMeta.cp_ref) {
        rows.push('<div class="flex items-start gap-1.5"><i class="ri ri-bookmark-3-line mt-px shrink-0 text-sky-500"></i><span><span class="font-semibold">Dasar hukum:</span> ' + escapeAiHtml(aiTpMeta.cp_ref) + '</span></div>');
    }
    if (aiTpMeta.cakupan_cp) {
        rows.push('<div class="flex items-start gap-1.5 mt-1.5"><i class="ri ri-file-list-3-line mt-px shrink-0 text-sky-500"></i><span><span class="font-semibold">Cakupan CP:</span> ' + escapeAiHtml(aiTpMeta.cakupan_cp) + '</span></div>');
    }
    if (aiTpMeta.catatan) {
        rows.push('<div class="flex items-start gap-1.5 mt-1.5 text-amber-800"><i class="ri ri-alert-line mt-px shrink-0"></i><span><span class="font-semibold">Catatan AI:</span> ' + escapeAiHtml(aiTpMeta.catatan) + '</span></div>');
    }
    if (!rows.length) { panel.classList.add('hidden'); panel.innerHTML = ''; return; }
    panel.innerHTML = rows.join('');
    panel.classList.remove('hidden');
}
function levelBadgeClass(level) {
    const map = { C1:'bg-slate-100 text-slate-600', C2:'bg-blue-100 text-blue-700', C3:'bg-cyan-100 text-cyan-700', C4:'bg-violet-100 text-violet-700', C5:'bg-amber-100 text-amber-700', C6:'bg-rose-100 text-rose-700' };
    return map[level] || 'bg-slate-100 text-slate-600';
}
function renderAiTpPreview() {
    const list = tpEl('aiTpPreviewList');
    if (!list) return;
    const levels = ['C1','C2','C3','C4','C5','C6'];
    const kktpOn = (function() { const el = tpEl('aiTpKktp'); return el ? el.checked : false; })();
    list.innerHTML = aiTpItems.map(function(item, idx) {
        const levelOpts = levels.map(function(lv) {
            return '<option value="' + lv + '"' + (item.level_kognitif === lv ? ' selected' : '') + '>' + lv + '</option>';
        }).join('');
        const lvBadge = '<span id="lvBadge_' + idx + '" class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-bold ' + levelBadgeClass(item.level_kognitif) + '">' + escapeAiHtml(item.level_kognitif || '-') + '</span>';
        const warningBlock = (item.peringatan && item.peringatan.length)
            ? '<div class="mb-2.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[0.68rem] leading-snug text-amber-800">'
              + item.peringatan.map(function(w) { return '<div class="flex items-start gap-1"><i class="ri ri-error-warning-line mt-px shrink-0"></i>' + escapeAiHtml(w) + '</div>'; }).join('')
              + '</div>'
            : '';
        const kktpBlock = (item.kriteria_ketercapaian !== '' || kktpOn)
            ? '<div class="mt-2.5 border-t border-slate-100 pt-2.5">'
              + '<label class="mb-1 block text-[0.68rem] font-semibold text-slate-500">KKTP</label>'
              + '<textarea rows="2" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-700 transition focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-400/40" oninput="aiTpItems[' + idx + '].kriteria_ketercapaian = this.value">' + escapeAiHtml(item.kriteria_ketercapaian) + '</textarea>'
              + '</div>'
            : '';
        const cpRef = item.bagian_cp_terkait
            ? '<div class="mt-1 flex items-start gap-1 text-[0.63rem] italic text-slate-400"><i class="ri ri-link mt-px shrink-0"></i><span>CP: &ldquo;' + escapeAiHtml(item.bagian_cp_terkait) + '&rdquo;</span></div>'
            : '';
        return ''
            + '<div class="rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-slate-300">'
            + '<div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-3.5 py-2.5">'
            + '<label class="flex cursor-pointer items-center gap-2">'
            + '<input type="checkbox" id="aiTpChk_' + idx + '" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"' + (item.selected ? ' checked' : '') + ' onchange="aiTpItems[' + idx + '].selected = this.checked; updateAiTpSelectionBadge();">'
            + '<span class="text-sm font-bold text-slate-700">TP #' + (idx + 1) + '</span>'
            + '</label>'
            + '<div class="flex flex-wrap items-center gap-1.5">'
            + '<input type="text" aria-label="Kode TP" class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" value="' + escapeAiHtml(item.kode) + '" placeholder="Kode" oninput="aiTpItems[' + idx + '].kode = this.value">'
            + '<div class="flex items-center gap-1">' + lvBadge
            + '<select aria-label="Level kognitif" class="rounded-lg border border-slate-200 bg-slate-50 py-1 pl-2 pr-6 text-xs font-bold text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" onchange="aiTpItems[' + idx + '].level_kognitif=this.value; const b=tpEl(\'lvBadge_' + idx + '\'); if(b){b.textContent=this.value; b.className=\'inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-bold \'+levelBadgeClass(this.value);}">' + levelOpts + '</select>'
            + '</div>'
            + '<div class="flex items-center gap-0.5">'
            + '<button type="button" title="Naikkan" ' + (idx===0?'disabled':'') + ' onclick="pindahAiTp(' + idx + ',-1)" class="inline-flex h-6 w-6 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-30"><i class="ri ri-arrow-up-s-line text-xs"></i></button>'
            + '<button type="button" title="Turunkan" ' + (idx===aiTpItems.length-1?'disabled':'') + ' onclick="pindahAiTp(' + idx + ',1)" class="inline-flex h-6 w-6 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-30"><i class="ri ri-arrow-down-s-line text-xs"></i></button>'
            + '</div>'
            + '<button type="button" id="btnRegen_' + idx + '" onclick="regenerateAiTp(' + idx + ')" title="Susun ulang dengan AI" class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[0.68rem] font-semibold text-sky-700 transition hover:bg-sky-100 disabled:opacity-50"><i class="ri ri-refresh-line"></i>Ulang</button>'
            + '</div></div>'
            + '<div class="space-y-2.5 px-3.5 py-3">'
            + warningBlock
            + '<div>'
            + '<label class="mb-1 block text-[0.68rem] font-semibold text-slate-500">Rumusan Tujuan Pembelajaran</label>'
            + '<textarea rows="2" class="w-full rounded-lg border border-slate-200 bg-slate-50/60 px-2.5 py-1.5 text-xs text-slate-800 transition focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-400/40" oninput="aiTpItems[' + idx + '].tujuan = this.value">' + escapeAiHtml(item.tujuan) + '</textarea>'
            + cpRef + '</div>'
            + '<div class="grid grid-cols-1 gap-2 sm:grid-cols-2">'
            + '<div><label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Elemen CP</label><input type="text" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" value="' + escapeAiHtml(item.elemen_cp) + '" oninput="aiTpItems[' + idx + '].elemen_cp = this.value"></div>'
            + '<div><label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Materi Pokok</label><input type="text" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" value="' + escapeAiHtml(item.materi_pokok) + '" oninput="aiTpItems[' + idx + '].materi_pokok = this.value"></div>'
            + '</div>'
            + kktpBlock
            + '</div></div>';
    }).join('');
    updateAiTpSelectionBadge();
    renderAiTpCoverage();
}
function renderAiTpCoverage() {
    const panel = tpEl('aiTpCoveragePanel');
    const body  = tpEl('aiTpCoverageBody');
    if (!panel || !body) return;
    let barisCp = [];
    const cpManual = (tpVal('aiTpCp') || '').trim();
    if (cpManual !== '') {
        barisCp = cpManual.split(/\n+/).flatMap(function(l) { return l.trim().length > 220 ? l.split(/\.\s+/) : [l]; }).map(function(s) { return s.trim(); }).filter(function(s) { return s.length >= 15; });
    } else {
        barisCp = aiTpMasterList.map(function(cp) { return ((cp.kode ? '[' + cp.kode + '] ' : '') + (cp.deskripsi || '')).trim(); }).filter(function(s) { return s.length >= 15; });
    }
    const norm = function(s) { return (s || '').toLowerCase().replace(/[^a-z0-9]+/g,' ').replace(/\s+/g,' ').trim(); };
    const kutipan = aiTpItems.map(function(it) { return { kode: it.kode || '?', q: norm(it.bagian_cp_terkait) }; }).filter(function(x) { return x.q.length >= 10; });
    if (!barisCp.length || !kutipan.length) { panel.classList.add('hidden'); body.innerHTML = ''; return; }
    body.innerHTML = barisCp.map(function(cpLine) {
        const n = norm(cpLine);
        const cocok = kutipan.filter(function(k) { return n.indexOf(k.q) !== -1 || (k.q.length >= 15 && k.q.indexOf(n) !== -1); });
        const cls  = cocok.length ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70';
        const dot  = cocok.length ? '<span class="mr-1.5 inline-block h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>' : '<span class="mr-1.5 inline-block h-2 w-2 shrink-0 rounded-full bg-amber-400"></span>';
        const title = cocok.length ? 'Dicakup oleh: ' + cocok.map(function(c) { return c.kode; }).join(', ') : 'Belum ada TP yang mencakup bagian ini';
        return '<div class="mb-1 flex items-start rounded-lg border px-2.5 py-1.5 ' + cls + '" title="' + escapeAiHtml(title) + '">' + dot + '<span>' + escapeAiHtml(cpLine) + '</span></div>';
    }).join('');
    panel.classList.remove('hidden');
}
function pindahAiTp(idx, arah) {
    const target = idx + arah;
    if (target < 0 || target >= aiTpItems.length) return;
    const tmp = aiTpItems[idx]; aiTpItems[idx] = aiTpItems[target]; aiTpItems[target] = tmp;
    renderAiTpPreview();
}
function regenerateAiTp(idx) {
    const item = aiTpItems[idx];
    if (!item || !(item.tujuan || '').trim()) return;
    Swal.fire({
        title: 'Susun Ulang TP #' + (idx + 1),
        html: '<p class="text-sm text-slate-600 mb-3">Ketik instruksi singkat — AI akan menyusun ulang rumusan ini.</p><input id="swalRegen" class="swal2-input" placeholder="mis. lebih sederhana, naikkan ke C5, tambah konteks lokal">',
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonText: '<i class="ri ri-refresh-line mr-1"></i>Susun Ulang',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0284c7',
        preConfirm: function() {
            const v = document.getElementById('swalRegen').value.trim();
            if (!v) { Swal.showValidationMessage('Isi instruksi terlebih dahulu.'); return false; }
            return v;
        }
    }).then(function(res) {
        if (!res.isConfirmed) return;
        const instruksi = res.value;
        const regenBtn = tpEl('btnRegen_' + idx);
        const origBtn  = regenBtn ? regenBtn.innerHTML : '';
        if (regenBtn) { regenBtn.disabled = true; regenBtn.innerHTML = '<span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>'; }
        tpApi(ROUTES.regenerateTp, {
            data: { tujuan: item.tujuan, instruksi: instruksi, mapel_id: tpVal('aiTpMapel'), tingkat: tpVal('aiTpTingkat'), fase: tpVal('aiTpFase') || faseDariTingkatJs(tpVal('aiTpTingkat')), cp: (tpVal('aiTpCp') || '').trim(), elemen_cp: (item.elemen_cp || '').trim(), kode_cp: (tpVal('aiTpKodeCp') || '').trim(), _token: CSRF_TOKEN }
        }).then(function(r) {
            const json = r.json || {};
            if (regenBtn) { regenBtn.disabled = false; regenBtn.innerHTML = origBtn; }
            if (!json.success || !json.data) { Swal.fire('Pemberitahuan', json.message || 'AI tidak menghasilkan TP baru.', 'info'); return; }
            const baru = json.data;
            aiTpItems[idx] = Object.assign({}, item, {
                kode: baru.kode || item.kode,
                elemen_cp: baru.elemen_cp || item.elemen_cp,
                tujuan: baru.tujuan || item.tujuan,
                level_kognitif: baru.level_kognitif || item.level_kognitif,
                materi_pokok: baru.materi_pokok !== undefined ? baru.materi_pokok : item.materi_pokok,
                kriteria_ketercapaian: baru.kriteria_ketercapaian !== undefined ? baru.kriteria_ketercapaian : item.kriteria_ketercapaian,
                bagian_cp_terkait: baru.bagian_cp_terkait !== undefined ? baru.bagian_cp_terkait : item.bagian_cp_terkait,
                peringatan: Array.isArray(baru.peringatan) ? baru.peringatan : []
            });
            renderAiTpPreview();
            tpToast('success', 'TP diperbarui', 'TP #' + (idx + 1) + ' telah disusun ulang oleh AI.');
        }).catch(function() {
            if (regenBtn) { regenBtn.disabled = false; regenBtn.innerHTML = origBtn; }
            Swal.fire('Error AI', 'Gagal menghubungi generator AI. Coba lagi.', 'error');
        });
    });
}
// ── Susun ATP/Sebaran Materi dari TP terpilih ──────────────────────────────────────────────
function openAlutModal() {
    const checked = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => parseInt(cb.value, 10));
    const countEl = tpEl('alutCount');
    if (countEl) {
        countEl.textContent = checked.length >= 2
            ? checked.length + ' TP terpilih akan disusun menjadi ATP/Sebaran Materi.'
            : 'Centang minimal 2 TP pada tabel untuk menyusun ATP/Sebaran Materi.';
        countEl.className = 'mt-2 text-[0.72rem] ' + (checked.length >= 2 ? 'text-emerald-700' : 'text-amber-700');
    }

    // Salin opsi mapel dari filter agar konsisten dengan mapel yang diampu.
    const src = tpEl('filter-mapel');
    const dst = tpEl('alutMapel');
    if (src && dst && !dst.options.length) {
        Array.from(src.options).forEach(function(opt) {
            dst.add(new Option(opt.text, opt.value));
        });
    }
    if (dst && dst.options.length) {
        dst.value = (src && src.value) ? src.value : (dst.options[1] ? dst.options[1].value : '');
    }

    tpEl('alutResult')?.classList.add('hidden');
    tpEl('alutSetup')?.classList.remove('hidden');
    const btn = tpEl('btnAlutGenerate');
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ri ri-route-line"></i>ATP/Sebaran Materi'; }

    showModalById('modalAlut');
}

function runGenerateAlut() {
    const checked = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => parseInt(cb.value, 10)).filter(n => n > 0);
    if (checked.length < 2) {
        Swal.fire('Peringatan', 'Centang minimal 2 TP pada tabel untuk menyusun ATP/Sebaran Materi.', 'warning');
        return;
    }
    const mapelId = tpVal('alutMapel');
    const jp = parseInt(tpVal('alutJp') || '0', 10);
    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }
    if (!(jp >= 2 && jp <= 60)) {
        Swal.fire('Peringatan', 'Total JP harus antara 2 dan 60.', 'warning');
        return;
    }

    const btn = tpEl('btnAlutGenerate');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun...';
    tpEl('alutLoading')?.classList.remove('hidden');
    tpEl('alutLoading')?.classList.add('flex');

    tpApi(ROUTES.alut, {
        json: true,
        data: {
            tp_ids: checked,
            mapel_id: mapelId,
            jp_total: jp,
            catatan: (tpVal('alutCatatan') || '').trim(),
            id_guru: ID_GURU_SELECTED
        }
    }).then(function(r) {
        const res = r.json || {};
        btn.disabled = false;
        btn.innerHTML = orig;
        tpEl('alutLoading')?.classList.add('hidden');
        tpEl('alutLoading')?.classList.remove('flex');
        if (!res.success || !res.data) {
            Swal.fire('Gagal', res.message || 'AI tidak menghasilkan ATP/Sebaran Materi.', 'error');
            return;
        }
        renderAlutResult(res.data);
    }).catch(function() {
        btn.disabled = false;
        btn.innerHTML = orig;
        tpEl('alutLoading')?.classList.add('hidden');
        tpEl('alutLoading')?.classList.remove('flex');
        Swal.fire('Error', 'Terjadi kesalahan saat menyusun ATP/Sebaran Materi.', 'error');
    });
}

let alutHasil = null;

function renderAlutResult(data) {
    const box = tpEl('alutResult');
    if (!box) return;
    alutHasil = data;
    tpEl('alutSetup')?.classList.add('hidden');
    box.classList.remove('hidden');

    const esc = escapeAiHtml;
    let html = '<div class="rounded-xl border border-violet-200 bg-violet-50/60 px-3.5 py-2.5 text-[0.75rem] text-violet-900">'
        + '<span class="font-bold">Total alokasi: ' + esc(String(data.total_jp || 0)) + ' JP</span> — disusun AI dari TP terpilih, periksa kembali sebelum dipakai.'
        + (data.catatan ? '<div class="mt-1 text-violet-700"><i class="ri ri-information-line mr-1"></i>' + esc(data.catatan) + '</div>' : '')
        + '</div>';

    const cakupan = data.cakupan_fase;
    if (cakupan) {
        const belum = Array.isArray(cakupan.belum) ? cakupan.belum : [];
        html += '<div class="rounded-xl border px-3.5 py-2.5 text-[0.75rem] ' + (belum.length ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-emerald-200 bg-emerald-50 text-emerald-900') + '">'
            + '<span class="font-bold">' + (belum.length ? 'ATP belum tuntas Fase ' : 'ATP mencakup seluruh Fase ') + esc(cakupan.fase || '') + '</span>'
            + ' <span>(' + esc(String(cakupan.terpilih || 0)) + '/' + esc(String(cakupan.total || 0)) + ' TP)</span>'
            + (belum.length
                ? '<div class="mt-1">Belum masuk: ' + belum.slice(0, 8).map(function(b) { return esc(b.kode || ('#' + b.id)); }).join(', ') + (belum.length > 8 ? ', ...' : '') + '</div>'
                : '<div class="mt-1">Seluruh TP aktif fase ini sudah tercakup.</div>')
            + '</div>';
    }

    (data.alur || []).forEach(function(sem) {
        html += '<div class="rounded-xl border border-slate-200 bg-white">'
            + '<div class="flex items-center justify-between border-b border-slate-100 px-3.5 py-2">'
            + '  <span class="text-[0.75rem] font-bold text-slate-800">Semester ' + esc(sem.semester || '-') + '</span>'
            + '  <span class="text-[0.7rem] font-semibold text-slate-500">' + esc(String(sem.total_jp || 0)) + ' JP</span>'
            + '</div>'
            + '<table class="w-full text-left text-[0.72rem]">'
            + '<thead><tr class="border-b border-slate-100 text-[0.65rem] uppercase tracking-wide text-slate-400">'
            + '<th class="px-3.5 py-1.5 font-semibold">#</th><th class="px-2 py-1.5 font-semibold">Kode</th>'
            + '<th class="px-2 py-1.5 font-semibold">TP</th><th class="px-2 py-1.5 font-semibold">JP</th>'
            + '<th class="px-3.5 py-1.5 font-semibold">Alasan</th></tr></thead><tbody>';
        (sem.items || []).forEach(function(it) {
            html += '<tr class="border-b border-slate-50 align-top">'
                + '<td class="px-3.5 py-1.5 text-slate-400">' + esc(String(it.urutan)) + '</td>'
                + '<td class="px-2 py-1.5 font-semibold text-slate-700">' + esc(it.kode || '') + '</td>'
                + '<td class="px-2 py-1.5 text-slate-600">' + esc(it.tujuan || '') + '</td>'
                + '<td class="px-2 py-1.5 font-bold text-violet-700">' + esc(String(it.jp)) + '</td>'
                + '<td class="px-3.5 py-1.5 text-slate-500">' + esc(it.alasan || '') + '</td>'
                + '</tr>';
        });
        html += '</tbody></table></div>';
    });

    html += '<div class="flex justify-end gap-2 pt-1">'
        + '<button type="button" class="{{ $btnGhost }}" onclick="alutHasil = null; tpEl(\'alutResult\')?.classList.add(\'hidden\'); tpEl(\'alutSetup\')?.classList.remove(\'hidden\');">Ubah Pengaturan</button>'
        + '<button type="button" id="btnAlutDraft" class="{{ $btnGhost }} border-amber-300 text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-400" onclick="simpanAtpDraft()"><i class="ri ri-draft-line"></i>Simpan Draft</button>'
        + '<button type="button" id="btnAlutApply" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="applyAlut()">'
        + '<i class="ri ri-save-line"></i>Terapkan ke TP</button>'
        + '</div>';

    box.innerHTML = html;
}

// Terapkan alur AI ke baris TP: isi urutan + JP, dan pindahkan periode ke
// semester Ganjil/Genap yang sesuai. Rumusan TP tidak diubah.
function applyAlut() {
    if (!alutHasil || !(alutHasil.alur || []).length) return;
    const mapelId = tpVal('alutMapel');
    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }

    const cakupan = alutHasil.cakupan_fase || null;
    const belum = cakupan && Array.isArray(cakupan.belum) ? cakupan.belum : [];

    Swal.fire({
        title: 'Terapkan ATP/Sebaran Materi?',
        text: belum.length
            ? 'ATP ini belum mencakup ' + belum.length + ' TP pada Fase ' + (cakupan.fase || '') + '. Urutan, JP, dan periode tetap akan ditimpa. Lanjutkan?'
            : 'Urutan, JP, dan periode semester TP terpilih akan ditimpa sesuai hasil ATP. Rumusan TP tidak berubah.',
        icon: belum.length ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: belum.length ? 'Ya, Terapkan Parsial' : 'Ya, Terapkan',
        cancelButtonText: 'Batal'
    }).then(function(res) {
        if (!res.isConfirmed) return;

        const btn = tpEl('btnAlutApply');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...'; }

        tpApi(ROUTES.alutApply, {
            json: true,
            data: {
                mapel_id: mapelId,
                alur: alutHasil.alur,
                jp_total: alutHasil.total_jp,
                allow_partial: belum.length > 0 ? 1 : 0,
                id_guru: ID_GURU_SELECTED
            }
        }).then(function(r) {
            const json = r.json || {};
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            if (json.success) {
                tpToast('success', 'ATP diterapkan', json.message || 'Urutan dan JP TP diperbarui.');
                setTimeout(() => location.reload(), 1200);
            } else {
                Swal.fire('Gagal', json.message || 'Gagal menerapkan ATP/Sebaran Materi.', 'error');
            }
        }).catch(function() {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            Swal.fire('Error', 'Terjadi kesalahan saat menerapkan ATP/Sebaran Materi.', 'error');
        });
    });
}

// Simpan hasil ALUT sebagai versi draft tanpa mengubah TP — bisa diterapkan
// nanti lewat Riwayat ATP setelah ditinjau.
function simpanAtpDraft() {
    if (!alutHasil || !(alutHasil.alur || []).length) return;
    const mapelId = tpVal('alutMapel');
    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }

    const btn = tpEl('btnAlutDraft');
    const orig = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...'; }

    tpApi(ROUTES.alutApply, {
        json: true,
        data: {
            mapel_id: mapelId,
            alur: alutHasil.alur,
            jp_total: alutHasil.total_jp,
            mode: 'draft',
            id_guru: ID_GURU_SELECTED
        }
    }).then(function(r) {
        const json = r.json || {};
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        if (json.success) {
            tpToast('success', 'Draft ATP tersimpan', json.message || 'ATP draft tersimpan.');
        } else {
            Swal.fire('Gagal', json.message || 'Gagal menyimpan draft ATP.', 'error');
        }
    }).catch(function() {
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        Swal.fire('Error', 'Terjadi kesalahan saat menyimpan draft ATP.', 'error');
    });
}

// ── ATP Manual: guru mengatur urutan, JP, dan semester sendiri ──────────────
function openAtpManual() {
    const rows = Array.from(document.querySelectorAll('.check-item:checked'))
        .map(cb => cb.closest('tr'))
        .filter(Boolean);

    if (!rows.length) {
        Swal.fire('Peringatan', 'Centang minimal satu TP pada tabel terlebih dahulu.', 'warning');
        return;
    }

    const mapelIds = new Set(rows.map(tr => tr.dataset.mapel || '').filter(Boolean));
    if (mapelIds.size > 1) {
        Swal.fire('Peringatan', 'ATP manual disusun per mata pelajaran. Pilih TP dari satu mapel.', 'warning');
        return;
    }

    const tingkatIds = new Set(rows.map(tr => (tr.dataset.tingkat || '').trim()).filter(Boolean));
    if (tingkatIds.size > 1) {
        Swal.fire('Peringatan', 'ATP disusun per kelas. Pilih TP dari satu tingkat kelas saja.', 'warning');
        return;
    }
    const adaUmum = rows.some(tr => !(tr.dataset.tingkat || '').trim());
    if (adaUmum && tingkatIds.size > 0) {
        Swal.fire('Peringatan', 'ATP tidak boleh mencampur TP berkelas dengan TP umum (tanpa tingkat).', 'warning');
        return;
    }

    const body = tpEl('atpManualBody');
    if (!body) return;
    const atpInp = 'w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs';

    body.innerHTML = rows.map(function(tr, idx) {
        const kode = tr.dataset.tpKode || '-';
        const tujuan = tr.dataset.tpTujuan || '';
        const jp = parseInt(tr.dataset.tpJp || '0', 10);
        const urut = parseInt(tr.dataset.tpUrutan || '0', 10);
        const smt = (tr.dataset.tpSemester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil';

        return '<tr data-tp-id="' + escapeAiHtml(tr.dataset.id) + '" data-tp-kode="' + escapeAiHtml(kode) + '" class="border-b border-slate-50 align-top">'
            + '<td class="px-2 py-1.5 font-semibold text-slate-700">' + escapeAiHtml(kode) + '</td>'
            + '<td class="px-2 py-1.5 text-slate-600">' + escapeAiHtml(tujuan) + '</td>'
            + '<td class="px-2 py-1.5"><select class="atp-semester ' + atpInp + '">'
            + '<option' + (smt === 'Ganjil' ? ' selected' : '') + '>Ganjil</option>'
            + '<option' + (smt === 'Genap' ? ' selected' : '') + '>Genap</option></select></td>'
            + '<td class="px-2 py-1.5"><input type="number" min="1" class="atp-urutan ' + atpInp + '" value="' + (urut > 0 ? urut : idx + 1) + '"></td>'
            + '<td class="px-2 py-1.5"><input type="number" min="1" max="60" class="atp-jp ' + atpInp + '" value="' + (jp > 0 ? jp : 2) + '"></td>'
            + '</tr>';
    }).join('');

    showModalById('modalAtpManual');
}

function kirimAtpManual(allowPartial, draft) {
    draft = draft === true;
    const rows = Array.from(document.querySelectorAll('#atpManualBody tr[data-tp-id]'));
    if (!rows.length) return;

    const mapelIds = new Set(Array.from(document.querySelectorAll('.check-item:checked'))
        .map(cb => cb.closest('tr')?.dataset.mapel || '')
        .filter(Boolean));
    const mapelId = mapelIds.size === 1 ? Array.from(mapelIds)[0] : (tpVal('filter-mapel') || '');

    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }

    const perSemester = { Ganjil: [], Genap: [] };
    let total = 0;
    let invalid = false;

    rows.forEach(function(tr) {
        const jp = parseInt(tr.querySelector('.atp-jp').value, 10);
        const urutan = parseInt(tr.querySelector('.atp-urutan').value, 10);
        const semester = tr.querySelector('.atp-semester').value;

        if (!(jp >= 1 && jp <= 60) || !(urutan >= 1)) {
            invalid = true;
            return;
        }

        perSemester[semester].push({
            tp_id: parseInt(tr.dataset.tpId, 10),
            kode: tr.dataset.tpKode || '',
            jp: jp,
            urutan: urutan,
        });
        total += jp;
    });

    if (invalid) {
        Swal.fire('Peringatan', 'Isi urutan minimal 1 dan JP antara 1-60 untuk setiap TP.', 'warning');
        return;
    }

    const alur = Object.keys(perSemester)
        .filter(k => perSemester[k].length)
        .map(k => ({ semester: k, items: perSemester[k] }));

    if (!alur.length) return;

    const btn = draft ? tpEl('btnAtpManualDraft') : tpEl('btnAtpManualApply');
    const orig = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...';
    }

    tpApi(ROUTES.alutApply, {
        json: true,
        data: {
            mapel_id: mapelId,
            alur: alur,
            jp_total: total,
            allow_partial: allowPartial ? 1 : 0,
            mode: draft ? 'draft' : 'apply',
            id_guru: ID_GURU_SELECTED
        }
    }).then(function(r) {
        const json = r.json || {};
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }

        if (json.success) {
            tpToast('success', draft ? 'Draft ATP tersimpan' : 'ATP diterapkan', json.message || (draft ? 'ATP draft tersimpan.' : 'ATP manual tersimpan.'));
            if (!draft) {
                setTimeout(function() { location.reload(); }, 1200);
            }
            return;
        }

        const belum = json.data && Array.isArray(json.data.tp_belum_masuk) ? json.data.tp_belum_masuk : null;

        if (!allowPartial && belum && belum.length) {
            Swal.fire({
                icon: 'warning',
                title: 'ATP belum tuntas fase',
                text: belum.length + ' TP belum masuk: ' + belum.slice(0, 5).join(', ')
                    + (belum.length > 5 ? ', ...' : '') + '. Tetap terapkan sebagai ATP parsial?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Parsial',
                cancelButtonText: 'Batal'
            }).then(function(res) {
                if (res.isConfirmed) kirimAtpManual(true);
            });
            return;
        }

        Swal.fire('Gagal', json.message || 'Gagal menerapkan ATP manual.', 'error');
    }).catch(function() {
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        Swal.fire('Error', 'Terjadi kesalahan saat menerapkan ATP manual.', 'error');
    });
}

function tampilkanRiwayatAtp() {
    const mapelId = tpVal('filter-mapel') || '';

    tpGet(ROUTES.atpRiwayat, { mapel_id: mapelId, id_guru: ID_GURU_SELECTED }).then(function(res) {
        const list = res && Array.isArray(res.data) ? res.data : [];

        if (!list.length) {
            Swal.fire('Riwayat ATP', 'Belum ada versi ATP yang diterapkan.', 'info');
            return;
        }

        const html = '<div style="text-align:left;font-size:0.8rem">' + list.map(function(v) {
            return '<div style="padding:5px 0;border-bottom:1px solid #eee">'
                + '<b>#' + escapeAiHtml(String(v.id)) + '</b> '
                + escapeAiHtml(v.nama || 'ATP')
                + (v.status === 'applied' ? ' <span style="color:#059669;font-weight:700">AKTIF</span>' : '')
                + (v.status === 'draft' ? ' <span style="color:#d97706;font-weight:700">DRAFT</span>' : '')
                + ' <button type="button" onclick="terapkanVersiAtp(' + parseInt(v.id, 10) + ')" style="margin-left:6px;color:#4f46e5;text-decoration:underline">Terapkan</button>'
                + '<div style="color:#64748b">' + (v.tingkat ? 'Kelas ' + escapeAiHtml(v.tingkat) + ' · ' : '') + 'Fase ' + escapeAiHtml(v.fase || '-') + ' · ' + escapeAiHtml(String(v.total_jp || 0)) + ' JP · '
                + escapeAiHtml(String(v.created_at || '').replace('T', ' ').slice(0, 16))
                + (v.user && v.user.name ? ' · ' + escapeAiHtml(v.user.name) : '') + '</div></div>';
        }).join('') + '</div>';

        Swal.fire({ title: 'Riwayat ATP', html: html, width: '620px' });
    }).catch(function() {
        Swal.fire('Error', 'Gagal memuat riwayat ATP.', 'error');
    });
}

function terapkanVersiAtp(id) {
    Swal.fire({
        title: 'Terapkan versi #' + id + '?',
        text: 'Urutan, JP, dan semester TP akan diganti dengan isi versi ini.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Terapkan',
        cancelButtonText: 'Batal'
    }).then(function(res) {
        if (!res.isConfirmed) return;

        tpApi(ROUTES.atpTerapkanVersi.replace('__ID__', id), {
            json: true,
            data: { id_guru: ID_GURU_SELECTED }
        }).then(function(r) {
            const json = r.json || {};
            if (json.success) {
                tpToast('success', 'ATP dipulihkan', json.message || 'Versi ATP diterapkan ulang.');
                setTimeout(function() { location.reload(); }, 1200);
            } else {
                Swal.fire('Gagal', json.message || 'Gagal menerapkan versi ATP.', 'error');
            }
        }).catch(function() {
            Swal.fire('Error', 'Terjadi kesalahan saat menerapkan versi ATP.', 'error');
        });
    });
}

function approveTp(id) {
    tpApi(ROUTES.approve + id + '/approve', { data: { id_guru: ID_GURU_SELECTED } })
        .then(function(r) {
            const res = r.json || {};
            if (res.status || res.success || res.message) {
                tpToast('success', 'Disetujui', res.message || 'TP berhasil disetujui.');
                setTimeout(() => location.reload(), 800);
            } else {
                tpToast('error', 'Gagal', res.message || 'Gagal menyetujui TP.');
            }
        })
        .catch(function() {
            tpToast('error', 'Error', 'Terjadi kesalahan saat menyetujui TP.');
        });
}

function rejectTp(id) {
    Swal.fire({
        title: 'Tolak TP ini?',
        text: 'TP akan ditandai Ditolak dan tidak bisa dipakai untuk ATP/ekspor sampai guru merevisinya.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Tolak',
        cancelButtonText: 'Batal',
    }).then(function(result) {
        if (!result.isConfirmed) return;
        tpApi(ROUTES.reject + id + '/reject', { data: { id_guru: ID_GURU_SELECTED } })
            .then(function(r) {
                const res = r.json || {};
                if (res.status || res.success || res.message) {
                    tpToast('success', 'Ditolak', res.message || 'TP berhasil ditolak.');
                    setTimeout(() => location.reload(), 800);
                } else {
                    tpToast('error', 'Gagal', res.message || 'Gagal menolak TP.');
                }
            })
            .catch(function() {
                tpToast('error', 'Error', 'Terjadi kesalahan saat menolak TP.');
            });
    });
}

function cpIdUntukItem(item) {
    const daftar = aiTpMasterList || [];
    if (!daftar.length) return null;
    const elemen = (item.elemen_cp || '').trim().toLowerCase();
    if (elemen) {
        const cocok = daftar.find(cp => (cp.elemen_cp || '').trim().toLowerCase() === elemen);
        if (cocok) return cocok.id;
    }
    const sel = tpEl('aiTpMasterSelect');
    if (sel && sel.value !== '') {
        const cp = daftar[sel.value];
        if (cp && (!elemen || (cp.elemen_cp || '').trim().toLowerCase() === elemen)) return cp.id;
    }
    return null;
}

function saveAiTpSelected() {
    const chosen = aiTpItems.filter(function(i) {
        return i.selected && (i.tujuan || '').trim().length >= 10;
    });
    if (chosen.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Belum ada TP dipilih',
            text: 'Centang minimal satu TP dengan rumusan yang valid (min. 10 karakter).',
        });
        return;
    }
    const mapelId    = tpVal('aiTpMapel');
    const tingkat    = tpVal('aiTpTingkat') || null;
    const fase       = tpVal('aiTpFase') || faseDariTingkatJs(tingkat) || null;
    const semesterId = tpVal('aiTpSemester') || null;
    const kodeCp     = (tpVal('aiTpKodeCp') || '').trim() || null;

    const dataArray = chosen.map(function(item) {
        return {
            mapel_id:             mapelId,
            cp_id:                cpIdUntukItem(item),
            tingkat:              tingkat,
            fase:                 fase,
            academic_semester_id: semesterId,
            kode:                 (item.kode || '').trim(),
            kode_cp:              kodeCp,
            elemen_cp:            (item.elemen_cp || '').trim() || null,
            deskripsi:            (item.tujuan || '').trim(),
            tp_sikap:             (item.tp_sikap || '').trim() || null,
            tp_keterampilan:      (item.tp_keterampilan || '').trim() || null,
            level_kognitif:       item.level_kognitif || null,
            materi_pokok:         (item.materi_pokok || '').trim() || null,
            kriteria_ketercapaian: (item.kriteria_ketercapaian || '').trim() || null,
            status:               'draft'
        };
    });

    const btn  = tpEl('btnAiTpSave');
    const orig = btn.innerHTML;

    const doSave = function() {
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan ' + chosen.length + ' TP...';
        const skipDupEl = tpEl('aiTpSkipDup');
        tpApi(ROUTES.batch, {
            json: true,
            data: {
                data:            dataArray,
                skip_duplicates: skipDupEl ? skipDupEl.checked : false,
                replace:         false,
                id_guru:         ID_GURU_SELECTED
            }
        }).then(function(r) {
            const res = r.json || {};
            btn.disabled = false;
            btn.innerHTML = orig;
            if (res.status || res.success) {
                tpToast('success', 'Tersimpan', res.message || chosen.length + ' TP berhasil disimpan');
                setTimeout(function() { location.reload(); }, 1200);
            } else {
                Swal.fire('Gagal Menyimpan', res.message || 'Terjadi kesalahan. Coba lagi.', 'error');
            }
        }).catch(function() {
            btn.disabled = false;
            btn.innerHTML = orig;
            Swal.fire('Error', 'Terjadi kesalahan saat menyimpan TP. Periksa koneksi.', 'error');
        });
    };

    // Konfirmasi ringkas sebelum menyimpan
    Swal.fire({
        icon: 'question',
        title: 'Simpan ' + chosen.length + ' TP?',
        text: 'TP akan tersimpan sebagai draft dan bisa diedit sebelum disetujui.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batalkan',
        confirmButtonColor: '#059669',
    }).then(function(result) {
        if (result.isConfirmed) doSave();
    });
}
function generateKktpAi(btn) {
    const deskripsi = (tpVal('tujuan') || '').trim();
    if (deskripsi.length < 10) {
        Swal.fire('Peringatan', 'Isi rumusan TP terlebih dahulu (minimal 10 karakter) sebelum menyusun KKTP.', 'warning');
        return;
    }

    const b = btn;
    const orig = b.innerHTML;
    b.disabled = true;
    b.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun AI...';

    tpApi(ROUTES.kktp, {
        data: {
            deskripsi: deskripsi,
            level_kognitif: tpVal('level_kognitif'),
            materi_pokok: tpVal('materi_pokok'),
            tujuan_id: tpVal('id_tujuan'),
            id_guru: ID_GURU_SELECTED,
            _token: CSRF_TOKEN
        }
    }).then(function(r) {
        const res = r.json || {};
        b.disabled = false;
        b.innerHTML = orig;
        if ((res.status || res.success) && res.kktp) {
            const kktpEl = tpEl('kriteria_ketercapaian');
            if (kktpEl) kktpEl.value = res.kktp;
            Swal.fire({ icon: 'success', title: 'KKTP Tersusun', text: 'KKTP berhasil disusun dengan AI.', timer: 1500, showConfirmButton: false });
        } else {
            Swal.fire('Pemberitahuan', res.message || 'Tidak ada respons dari AI', 'info');
        }
    }).catch(function() {
        b.disabled = false;
        b.innerHTML = orig;
        Swal.fire('Error AI', 'Gagal menghubungi generator AI.', 'error');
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
    const mapel    = document.getElementById('filter-mapel');
    const tingkat  = document.getElementById('filter-tingkat');
    const semester = document.getElementById('filter-semester');
    const status   = document.getElementById('filter-status');
    // Guru dipilih via page-actions selector, cek dari URL param
    const urlParams  = new URLSearchParams(window.location.search);
    const hasMapel   = mapel    && mapel.value;
    const hasTingkat = tingkat  && tingkat.value;
    const hasSemester= semester && semester.value;
    const hasStatus  = status   && status.value;
    const hasGuru    = urlParams.get('id_guru') || (typeof ID_GURU_SELECTED !== 'undefined' && ID_GURU_SELECTED > 0);
    const anyActive  = hasMapel || hasTingkat || hasSemester || hasStatus || hasGuru;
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

/* ---------- Init tambahan (chips filter & dirty tracking) ---------- */
updateFilterChips();
tpInitDirtyTracking();
</script>
@endpush
