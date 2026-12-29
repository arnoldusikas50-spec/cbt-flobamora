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
@include('guru.tujuan.partials.styles')
@endsection

@section('content')
@php
    $mapelSelected = request('mapel_id') ?: request('mapel');
    $tingkatSelected = request('tingkat');
    $semesterSelected = request('semester');
    $statusSelected = request('status');
    $approvalSelected = request('approval_status');
    $activeSelected = request('is_active');
    $belumPilihGuru = ($isAdmin || $isPanitia) && (int) ($idGuruSelected ?? 0) === 0;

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
    if (!empty($approvalSelected)) $exportParams['approval_status'] = $approvalSelected;
    if ($activeSelected !== null && $activeSelected !== '') $exportParams['is_active'] = $activeSelected;
    if (!empty($semesterSelected)) $exportParams['semester'] = $semesterSelected;
    $exportQs = $exportParams ? '?' . http_build_query($exportParams) : '';
    $exportDraftQs = '?' . http_build_query(array_merge($exportParams, ['include_draft' => 1]));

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

@if(!empty($alur))
    @php
        $alurParams = array_filter([
            'id_guru' => ($idGuruSelected ?? 0) > 0 ? $idGuruSelected : null,
            'mapel_id' => $mapelSelected ?: null,
            'tingkat' => $tingkatSelected ?: null,
            'semester_id' => $semesterSelected ?: null,
        ]);
    @endphp
    <div class="mb-4">
        @include('guru.kurikulum_pipeline.stepper', ['alurTahap' => $alur['tahap'], 'alurParams' => $alurParams])
    </div>
@endif

<x-admin::card class="mb-4 overflow-visible" padding="p-0">
@include('guru.tujuan.partials.kartu-atas')
@include('guru.tujuan.partials.tabel-tp')
@include('guru.tujuan.partials.footer-kartu')
</x-admin::card>
@include('guru.tujuan.partials.modal-manual')
@include('guru.tujuan.partials.modal-impor')
@include('guru.tujuan.partials.modal-salin')
@include('guru.tujuan.partials.modal-ai')
@include('guru.tujuan.partials.modal-atp')
@endsection

@push('scripts')
@include('guru.tujuan.partials.scripts-1')
@include('guru.tujuan.partials.scripts-2')
@include('guru.tujuan.partials.scripts-3')
@include('guru.tujuan.partials.scripts-4')
@endpush
