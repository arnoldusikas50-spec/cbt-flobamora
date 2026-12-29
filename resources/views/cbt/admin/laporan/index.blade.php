@extends('layouts.cbt_admin')

@section('title', 'Arsip Laporan Pelaksanaan Ujian')
@section('page-title', 'Arsip Laporan')
@section('page-icon', 'ri-file-pdf-2-fill')
@section('page-subtitle', 'Berita Acara, Pakta Integritas, dan lampiran pelaksanaan ujian')

@section('content')
@php
    $actor = auth()->user();
    $canApprove = $canApprove ?? false;
    $statusLabel = [
        \App\Models\ExamOfficialReport::STATUS_CHECKING => 'Penelaahan',
        \App\Models\ExamOfficialReport::STATUS_APPROVED => 'Disetujui',
        \App\Models\ExamOfficialReport::STATUS_CORRECTION => 'Perlu Perbaikan',
    ];
    $statusClass = [
        \App\Models\ExamOfficialReport::STATUS_CHECKING => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        \App\Models\ExamOfficialReport::STATUS_APPROVED => 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        \App\Models\ExamOfficialReport::STATUS_CORRECTION => 'border-red-300 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300',
    ];
    $badgeDefault = 'border-line bg-surface-muted text-ink-muted';
    $field = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $fieldSm = 'w-full rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $labelCls = 'mb-1 block text-xs font-semibold text-ink-muted';

    $jmlTotal = $reports->count();
    $jmlChecking = $reports->where('status', \App\Models\ExamOfficialReport::STATUS_CHECKING)->count();
    $jmlApproved = $reports->where('status', \App\Models\ExamOfficialReport::STATUS_APPROVED)->count();
    $jmlCorrection = $reports->where('status', \App\Models\ExamOfficialReport::STATUS_CORRECTION)->count();
@endphp

<div x-data="laporanArsip()" x-init="bukaDariQuery()" class="min-w-0 space-y-4">

{{-- ── Toolbar & Ringkasan ─────────────────────────────────────────────────── --}}
<x-admin::card class="min-w-0" padding="p-4">
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div class="min-w-0 text-xs text-ink-muted leading-relaxed">
            <i class="ri ri-information-line mr-1 text-primary-500"></i>
            Periode aktif: <strong class="text-ink-strong">{{ $periode }}</strong> ·
            @unless($actor->hasRole(['admin', 'panitia']))
                Menampilkan laporan milik Anda.
            @else
                Menampilkan seluruh laporan yang diarsipkan.
            @endunless
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($canApprove)
            <x-admin::button variant="outline" size="sm" icon="ri ri-calendar-line" href="{{ route('cbt.laporan.harian') }}">
                Laporan Harian
            </x-admin::button>
            @endif
            <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-file-user-line"
                             @click="{{ $pakta ? 'editPakta('.$pakta->id.')' : 'bukaPakta()' }}">
                {{ $pakta ? 'Ubah Pakta Integritas' : 'Pakta Integritas' }}
            </x-admin::button>
            <x-admin::button type="button" variant="primary" size="sm" icon="ri ri-clipboard-line" @click="bukaBeritaAcara()">
                Berita Acara
            </x-admin::button>
            <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-upload-line" @click="bukaUpload()">
                Unggah Laporan
            </x-admin::button>
        </div>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-2.5 border-t border-line pt-3 sm:grid-cols-4">
        <a href="{{ route('cbt.laporan.index') }}" class="rounded-xl border border-line bg-surface-muted/50 px-3 py-2 no-underline transition hover:border-primary-300">
            <div class="text-[11px] font-medium text-ink-muted">Total Arsip</div>
            <div class="mt-0.5 text-lg font-bold text-ink-strong">{{ $jmlTotal }}</div>
        </a>
        <a href="{{ route('cbt.laporan.index', ['status' => \App\Models\ExamOfficialReport::STATUS_CHECKING]) }}" class="rounded-xl border border-line bg-amber-50/40 px-3 py-2 no-underline transition hover:border-amber-300 dark:bg-amber-950/20">
            <div class="text-[11px] font-medium text-amber-700 dark:text-amber-300">Penelaahan</div>
            <div class="mt-0.5 text-lg font-bold text-amber-700 dark:text-amber-300">{{ $jmlChecking }}</div>
        </a>
        <a href="{{ route('cbt.laporan.index', ['status' => \App\Models\ExamOfficialReport::STATUS_APPROVED]) }}" class="rounded-xl border border-line bg-emerald-50/40 px-3 py-2 no-underline transition hover:border-emerald-300 dark:bg-emerald-950/20">
            <div class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">Disetujui</div>
            <div class="mt-0.5 text-lg font-bold text-emerald-700 dark:text-emerald-300">{{ $jmlApproved }}</div>
        </a>
        <a href="{{ route('cbt.laporan.index', ['status' => \App\Models\ExamOfficialReport::STATUS_CORRECTION]) }}" class="rounded-xl border border-line bg-rose-50/40 px-3 py-2 no-underline transition hover:border-rose-300 dark:bg-rose-950/20">
            <div class="text-[11px] font-medium text-rose-700 dark:text-rose-300">Perlu Perbaikan</div>
            <div class="mt-0.5 text-lg font-bold text-rose-700 dark:text-rose-300">{{ $jmlCorrection }}</div>
        </a>
    </div>
</x-admin::card>

@if($pakta)
    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200">
        <i class="ri ri-shield-check-line text-sky-600 dark:text-sky-400"></i>
        <span>
            Pakta Integritas Anda pada periode ini sudah tercatat
            (<a href="{{ route('cbt.laporan.cetak', $pakta->id) }}" target="_blank" rel="noopener" class="font-bold underline">#{{ $pakta->id }}</a>)
            dengan status
            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[0.7rem] font-semibold {{ $statusClass[$pakta->status] ?? $badgeDefault }}">{{ $statusLabel[$pakta->status] ?? '-' }}</span>
        </span>
    </div>
@endif

{{-- ── Filter ───────────────────────────────────────────────────────────────── --}}
<x-admin::card title="Filter Arsip Laporan" icon="ri ri-filter-3-line" class="min-w-0 overflow-hidden" padding="p-0">
    <form method="GET" action="{{ route('cbt.laporan.index') }}">
        <div class="bg-surface-muted/40 p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
                <div class="min-w-0 lg:col-span-3">
                    <label class="{{ $labelCls }}" for="filter_q">Cari Judul</label>
                    <div class="relative">
                        <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                        <input type="search" id="filter_q" name="q" class="{{ $field }} pl-8"
                               value="{{ request('q') }}" placeholder="Ketik judul laporan...">
                    </div>
                </div>
                <div class="min-w-0 lg:col-span-3">
                    <label class="{{ $labelCls }}" for="filter_type">Jenis Laporan</label>
                    <select id="filter_type" name="document_type" class="{{ $field }}" onchange="this.form.submit()">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected(request('document_type') === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0 lg:col-span-2">
                    <label class="{{ $labelCls }}" for="filter_status">Status</label>
                    <select id="filter_status" name="status" class="{{ $field }}" onchange="this.form.submit()">
                        <option value="">Semua status</option>
                        @foreach ($statusLabel as $value => $label)
                            <option value="{{ $value }}" @selected((string) request('status') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0 lg:col-span-2">
                    <label class="{{ $labelCls }}" for="filter_date">Tanggal Ujian</label>
                    <input type="date" id="filter_date" name="tanggal" class="{{ $field }}" value="{{ request('tanggal') }}" onchange="this.form.submit()">
                </div>
                <div class="min-w-0 sm:col-span-2 lg:col-span-2 flex items-center gap-1.5">
                    <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-search-line" class="flex-1 justify-center" title="Cari">
                        Cari
                    </x-admin::button>
                    @if(request()->hasAny(['q', 'document_type', 'status', 'tanggal']))
                    <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.laporan.index') }}" icon="ri ri-close-line" title="Reset filter">
                        <span class="sr-only">Bersihkan</span>
                    </x-admin::button>
                    @endif
                </div>
            </div>
        </div>
    </form>
</x-admin::card>

{{-- ── Tabel arsip ──────────────────────────────────────────────────────────── --}}
<x-admin::card title="Daftar Laporan" icon="ri ri-archive-line" class="min-w-0 overflow-hidden mb-5" padding="p-0">
    <x-slot:actions>
        <x-admin::badge variant="secondary">{{ $reports->count() }} laporan</x-admin::badge>
    </x-slot:actions>

    <div class="w-full min-w-0 overflow-x-auto">
        <table class="w-full border-collapse text-xs">
            <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                <tr>
                    <th scope="col" class="px-4 py-2.5 text-left font-semibold">Judul</th>
                    <th scope="col" class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Jenis</th>
                    <th scope="col" class="px-3 py-2.5 text-left font-semibold">Jadwal / Ruang / Sesi</th>
                    <th scope="col" class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Tanggal</th>
                    <th scope="col" class="px-3 py-2.5 text-left font-semibold">Diunggah oleh</th>
                    <th scope="col" class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Status</th>
                    <th scope="col" class="px-4 py-2.5 text-right font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($reports as $r)
                    <tr class="align-middle transition hover:bg-surface-muted">
                        <td class="px-4 py-3">
                            <div class="font-bold text-ink-strong">{{ $r->title }}</div>
                            @if($r->description)
                                <div class="text-xs text-ink-muted">{{ \Illuminate\Support\Str::limit($r->description, 90) }}</div>
                            @endif
                            @if($r->status === \App\Models\ExamOfficialReport::STATUS_CORRECTION && $r->correction_reason)
                                <div class="mt-1 text-xs text-red-600 dark:text-red-400">
                                    <i class="ri ri-error-warning-line"></i> {{ \Illuminate\Support\Str::limit($r->correction_reason, 120) }}
                                </div>
                            @endif
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                @if($r->attachment_path)
                                    <a class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink no-underline transition hover:bg-surface" href="{{ asset($r->attachment_path) }}" target="_blank" rel="noopener">
                                        <i class="ri ri-attachment-line"></i> berkas
                                    </a>
                                @endif
                                @if(count($r->photos()) > 0)
                                    <x-admin::badge variant="secondary">{{ count($r->photos()) }} foto</x-admin::badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            <x-admin::badge variant="secondary">{{ $r->document_type }}</x-admin::badge>
                        </td>
                        <td class="px-3 py-3 text-ink">
                            {{ $r->schedule?->title ?? '—' }}
                            @if($r->examRoom || $r->examSession)
                                <div class="text-ink-muted">{{ $r->examRoom?->name ?? '-' }} / {{ $r->examSession?->name ?? '-' }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-3 font-mono text-ink-muted whitespace-nowrap">{{ format_tanggal_id($r->exam_date ?? $r->created_at, 'd/m/Y') }}</td>
                        <td class="px-3 py-3 text-ink">{{ $r->uploader?->name ?? '—' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[0.7rem] font-semibold {{ $statusClass[$r->status] ?? $badgeDefault }}">
                                {{ $statusLabel[$r->status] ?? 'Penelaahan' }}
                            </span>
                            @if($r->approver)
                                <div class="mt-1 text-[0.7rem] text-ink-muted">{{ $r->approver->name }} · {{ format_tanggal_id($r->approved_at, 'd/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="inline-flex flex-wrap items-center gap-1.5 justify-end" role="group" aria-label="Aksi laporan">
                                @if($r->content)
                                    <a class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#2563eb_22%,transparent)] bg-[color-mix(in_srgb,#2563eb_12%,transparent)] text-[#2563eb] hover:border-[#2563eb] hover:bg-[#2563eb]" target="_blank" rel="noopener"
                                       href="{{ route('cbt.laporan.cetak', $r->id) }}" title="Cetak laporan">
                                        <i class="ri ri-printer-line" aria-hidden="true"></i>
                                        <span class="sr-only">Cetak laporan</span>
                                    </a>
                                @endif
                                <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#2563eb_22%,transparent)] bg-[color-mix(in_srgb,#2563eb_12%,transparent)] text-[#2563eb] hover:border-[#2563eb] hover:bg-[#2563eb]"
                                        @click="openDetail({{ $r->id }})" title="Detail laporan">
                                    <i class="ri ri-eye-line" aria-hidden="true"></i>
                                    <span class="sr-only">Detail laporan</span>
                                </button>
                                @if($r->document_type === \App\Models\ExamOfficialReport::TYPE_BERITA_ACARA && $r->isEditableBy($actor))
                                    <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Ubah berita acara"
                                            @click="editBeritaAcara({{ $r->id }})">
                                        <i class="ri ri-edit-box-line" aria-hidden="true"></i>
                                        <span class="sr-only">Ubah berita acara</span>
                                    </button>
                                @endif
                                @if($r->document_type === \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS && $r->isEditableBy($actor))
                                    <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Ubah pakta integritas"
                                            @click="editPakta({{ $r->id }})">
                                        <i class="ri ri-edit-box-line" aria-hidden="true"></i>
                                        <span class="sr-only">Ubah pakta integritas</span>
                                    </button>
                                @endif
                                @if($canApprove && $r->status === \App\Models\ExamOfficialReport::STATUS_CHECKING)
                                    <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]" title="Setujui laporan"
                                            @click="approve({{ $r->id }})">
                                        <i class="ri ri-checkbox-circle-line" aria-hidden="true"></i>
                                        <span class="sr-only">Setujui laporan</span>
                                    </button>
                                    <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Kembalikan untuk perbaikan"
                                            @click="openReject({{ $r->id }}, @js($r->title))">
                                        <i class="ri ri-close-circle-line" aria-hidden="true"></i>
                                        <span class="sr-only">Kembalikan untuk perbaikan</span>
                                    </button>
                                @endif
                                @if($r->isDeletableBy($actor))
                                    <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus laporan"
                                            @click="hapus({{ $r->id }}, @js($r->title))">
                                        <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        <span class="sr-only">Hapus laporan</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center">
                            <x-admin::empty-state icon="ri-inbox-line" title="Belum ada laporan tersimpan" message="Tidak ada laporan yang cocok dengan filter ini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

{{-- ── Modal Unggah Laporan ─────────────────────────────────────────────────── --}}
<div x-show="uploadOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs"
     @keydown.escape.window="uploadOpen = false" @click.self="uploadOpen = false">
    <div role="dialog" aria-modal="true" class="w-full max-w-[520px] overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
         x-show="uploadOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-upload-line text-primary"></i> Unggah Laporan
            </h4>
            <button type="button" @click="uploadOpen = false" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form @submit.prevent="submitUpload()">
            <div class="p-5">
                <div class="mb-3">
                    <label class="{{ $labelCls }}" for="upload_judul">Judul <span class="text-red-500">*</span></label>
                    <input type="text" id="upload_judul" class="{{ $field }}" x-model="upload.judul" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="{{ $labelCls }}" for="upload_type">Jenis laporan</label>
                    <select id="upload_type" class="{{ $field }}" x-model="upload.document_type">
                        @foreach (collect($types)->reject(fn ($t) => in_array($t, [\App\Models\ExamOfficialReport::TYPE_BERITA_ACARA, \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS], true)) as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="{{ $labelCls }}" for="upload_ket">Keterangan</label>
                    <textarea id="upload_ket" class="{{ $field }}" rows="3" x-model="upload.keterangan"></textarea>
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="upload_file">Berkas PDF <span class="text-red-500">*</span></label>
                    <input type="file" id="upload_file" class="{{ $field }}" accept="application/pdf"
                           x-ref="uploadFile"
                           @change="upload.file = $event.target.files[0]" required>
                    <p class="mt-1 text-[0.7rem] text-ink" x-show="upload.file"
                       x-text="upload.file ? upload.file.name + ' (' + (upload.file.size / 1048576).toFixed(1) + ' MB)' : ''"></p>
                    <p class="mt-1 text-[0.7rem] text-ink-muted">Maksimal 5 MB, format PDF.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-3">
                <x-admin::button type="button" variant="secondary" @click="uploadOpen = false">Batal</x-admin::button>
                <x-admin::button type="submit" variant="primary" x-bind:disabled="loading">
                    <span x-show="loading" class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Simpan
                </x-admin::button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Berita Acara ───────────────────────────────────────────────────── --}}
<div x-show="baOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs"
     @keydown.escape.window="baOpen = false" @click.self="baOpen = false">
    <div role="dialog" aria-modal="true" class="w-full max-h-[92vh] max-w-[860px] overflow-y-auto rounded-2xl border border-line bg-surface shadow-2xl"
         x-show="baOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-clipboard-line text-primary"></i>
                <span x-text="ba.id ? 'Ubah Berita Acara #' + ba.id : 'Berita Acara Pelaksanaan Ujian'"></span>
            </h4>
            <button type="button" @click="baOpen = false" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form @submit.prevent="submitBeritaAcara()">
            <div class="p-5">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $labelCls }}" for="ba_tanggal">Tanggal ujian <span class="text-red-500">*</span></label>
                        <input type="date" id="ba_tanggal" class="{{ $field }}" x-model="ba.tanggal"
                               @change="pilihTanggal()" required>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $labelCls }}" for="ba_jadwal">Mata pelajaran / jadwal <span class="text-red-500">*</span></label>
                        <select id="ba_jadwal" class="{{ $field }}" x-model="ba.schedule_id" @change="pilihJadwal()" required :disabled="baLoading">
                            <option value="">— Pilih jadwal —</option>
                            <template x-for="j in jadwal" :key="j.schedule_id">
                                <option :value="j.schedule_id" x-text="`${j.subject || j.title} (${j.start_time}–${j.end_time})`"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-[0.7rem] text-ink-muted" x-show="jadwal.length === 0 && ba.tanggal && !baLoading">
                            Tidak ada jadwal aktif pada tanggal ini.
                        </p>
                        <p class="mt-1 text-[0.7rem] text-ink-muted" x-show="baLoading"><i class="ri ri-loader-4-line animate-spin"></i> Memuat…</p>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $labelCls }}" for="ba_pair">Ruang &amp; sesi <span class="text-red-500">*</span></label>
                        <select id="ba_pair" class="{{ $field }}" x-model="ba.pair" @change="pilihPair()" required :disabled="baLoading || !ba.schedule_id">
                            <option value="">— Pilih ruang &amp; sesi —</option>
                            <template x-for="p in pairs" :key="`${p.room_id}-${p.session_id}`">
                                <option :value="`${p.room_id}-${p.session_id}`"
                                        :disabled="p.existing_report_id && p.can_edit === false"
                                        x-text="p.room_name + ' / ' + p.session_name + (p.existing_report_id ? (p.can_edit === false ? ' (sudah diisi)' : ' (sudah ada)') : '')"></option>
                            </template>
                        </select>
                    </div>

                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $labelCls }}" for="ba_mulai">Jam mulai <span class="text-red-500">*</span></label>
                        <input type="time" id="ba_mulai" class="{{ $field }}" x-model="ba.start_time" required>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $labelCls }}" for="ba_selesai">Jam selesai <span class="text-red-500">*</span></label>
                        <input type="time" id="ba_selesai" class="{{ $field }}" x-model="ba.end_time" required>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $labelCls }}" for="ba_pengawas">Nama pengawas ruang</label>
                        <input type="text" id="ba_pengawas" class="{{ $field }}" x-model="ba.proctor_name"
                               placeholder="otomatis dari penugasan">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $labelCls }}" for="ba_nip">NIP koordinator</label>
                        <input type="text" id="ba_nip" class="{{ $field }}" x-model="ba.supervisor_nip">
                    </div>

                    <div class="col-span-12">
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <label class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-ink-muted" for="ba_cari">
                                Peserta hadir pada sesi ini
                                <span class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted" x-text="`${roster.length} terdaftar`"></span>
                            </label>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="resetAbsensi()" x-show="roster.length > 0"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-md border border-line bg-surface px-2 py-1 text-[0.7rem] font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                                        title="Kosongkan semua tanda tidak hadir">
                                    <i class="ri ri-refresh-line"></i> Semua hadir
                                </button>
                                <input type="search" id="ba_cari" class="{{ $fieldSm }} w-[200px]"
                                       x-model="ba.cari" placeholder="cari nama / nomor peserta">
                            </div>
                        </div>
                        <p class="mt-1 text-[0.7rem] font-medium text-rose-600 dark:text-rose-400" x-show="baError" x-text="baError"></p>
                        <div class="max-h-[260px] overflow-y-auto rounded-lg border border-line">
                            <table class="w-full border-collapse text-xs">
                                <thead class="sticky top-0 z-[1] bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                                    <tr>
                                        <th scope="col" class="w-[20%] px-3 py-2 text-left font-bold">No. Peserta</th>
                                        <th scope="col" class="px-3 py-2 text-left font-bold">Nama</th>
                                        <th scope="col" class="w-[16%] px-3 py-2 text-left font-bold">Kelas</th>
                                        <th scope="col" class="w-[10%] px-3 py-2 text-center font-bold">Tidak Hadir?</th>
                                        <th scope="col" class="w-[20%] px-3 py-2 text-left font-bold">Alasan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    <template x-for="s in rosterFiltered" :key="s.student_id">
                                        <tr class="align-middle hover:bg-surface-muted/60">
                                            <td class="px-3 py-1.5 font-mono text-ink-muted" x-text="s.participant_number || s.nis || '-'"></td>
                                            <td class="px-3 py-1.5 font-semibold text-ink-strong" x-text="s.name"></td>
                                            <td class="px-3 py-1.5 text-ink" x-text="s.class_name || '-'"></td>
                                            <td class="px-3 py-1.5 text-center">
                                                <input class="h-4 w-4 cursor-pointer rounded border-line accent-primary" type="checkbox" role="switch"
                                                       :checked="absensi[s.student_id]"
                                                       @change="toggleAbsen(s.student_id, $event.target.checked)"
                                                       aria-label="Tandai tidak hadir">
                                            </td>
                                            <td class="px-3 py-1.5">
                                                <select class="{{ $fieldSm }}" x-show="absensi[s.student_id]"
                                                        x-model="alasan[s.student_id]" aria-label="Alasan tidak hadir">
                                                    @foreach ($reasons as $reason)
                                                        <option value="{{ $reason }}">{{ $reason }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" x-show="alasan[s.student_id] === 'Lainnya'"
                                                       class="{{ $fieldSm }} mt-1" x-model="catatan[s.student_id]"
                                                       placeholder="rinci alasan" aria-label="Rincian alasan">
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="roster.length === 0">
                                        <td colspan="5" class="px-3 py-4 text-center text-xs text-ink-muted">
                                            Pilih tanggal, jadwal, lalu ruang &amp; sesi untuk memuat daftar peserta.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-1 text-xs text-ink-muted">
                            Hadir <strong class="text-ink-strong" x-text="jumlahHadir"></strong> · Tidak hadir <strong class="text-ink-strong" x-text="jumlahAbsen"></strong>
                            dari <strong class="text-ink-strong" x-text="roster.length">0</strong> peserta. Angka ini dihitung ulang di server.
                        </p>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="ba_kendala">Kendala pelaksanaan</label>
                        <textarea id="ba_kendala" class="{{ $field }}" rows="2" x-model="ba.obstacles"
                                  placeholder="mis. listrik padam, jaringan lambat"></textarea>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="ba_solusi">Solusi / tindak lanjut</label>
                        <textarea id="ba_solusi" class="{{ $field }}" rows="2" x-model="ba.solutions"></textarea>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="ba_pengawas_list">Pengawas bertugas (opsional)</label>
                        <input type="text" id="ba_pengawas_list" class="{{ $field }}" x-model="ba.supervisorsText"
                               placeholder="Nama — NIP; Nama — NIP">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="ba_foto">Dokumentasi foto (maks 3, masing-masing 5 MB)</label>
                        <input type="file" id="ba_foto" class="{{ $field }}" accept="image/*" multiple
                               @change="ba.foto = Array.from($event.target.files).slice(0, 3)">
                        <p class="mt-1 text-[0.7rem] text-ink-muted" x-show="ba.foto.length">
                            <span x-text="ba.foto.map(f => f.name).join(', ')"></span>
                        </p>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-3">
                <x-admin::button type="button" variant="secondary" @click="baOpen = false">Batal</x-admin::button>
                <x-admin::button type="submit" variant="primary" x-bind:disabled="loading || !ba.pair">
                    <span x-show="loading" class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Simpan Berita Acara
                </x-admin::button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Pakta Integritas ───────────────────────────────────────────────── --}}
<div x-show="paktaOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs"
     @keydown.escape.window="paktaOpen = false" @click.self="paktaOpen = false">
    <div role="dialog" aria-modal="true" class="w-full max-h-[92vh] max-w-[640px] overflow-y-auto rounded-2xl border border-line bg-surface shadow-2xl"
         x-show="paktaOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-file-user-line text-primary"></i>
                <span x-text="pakta.id ? 'Ubah Pakta Integritas #' + pakta.id : 'Pakta Integritas'"></span>
            </h4>
            <button type="button" @click="paktaOpen = false" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form @submit.prevent="submitPakta()">
            <div class="p-5">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-8">
                        <label class="{{ $labelCls }}" for="pakta_nama">Nama lengkap <span class="text-red-500">*</span></label>
                        <input type="text" id="pakta_nama" class="{{ $field }}" x-model="pakta.nama" required>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $labelCls }}" for="pakta_nip">NIP</label>
                        <input type="text" id="pakta_nip" class="{{ $field }}" x-model="pakta.nip">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_jabatan">Jabatan</label>
                        <input type="text" id="pakta_jabatan" class="{{ $field }}" x-model="pakta.jabatan">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_instansi">Instansi</label>
                        <input type="text" id="pakta_instansi" class="{{ $field }}" x-model="pakta.instansi">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_hp">No. HP</label>
                        <input type="text" id="pakta_hp" class="{{ $field }}" x-model="pakta.no_hp">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_email">Email</label>
                        <input type="email" id="pakta_email" class="{{ $field }}" x-model="pakta.email">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_provinsi">Provinsi</label>
                        <input type="text" id="pakta_provinsi" class="{{ $field }}" x-model="pakta.provinsi">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_kota">Kota/Kabupaten</label>
                        <input type="text" id="pakta_kota" class="{{ $field }}" x-model="pakta.kota">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_tempat">Tempat</label>
                        <input type="text" id="pakta_tempat" class="{{ $field }}" x-model="pakta.tempat">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $labelCls }}" for="pakta_tanggal">Tanggal pelaksanaan <span class="text-red-500">*</span></label>
                        <input type="date" id="pakta_tanggal" class="{{ $field }}" x-model="pakta.tanggal_pelaksanaan" required>
                    </div>
                    <div class="col-span-12 text-xs text-ink-muted">
                        Satu paket Pakta Integritas per periode ({{ $periode }}). Isi bertanda * wajib diisi.
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-3">
                <x-admin::button type="button" variant="secondary" @click="paktaOpen = false">Batal</x-admin::button>
                <x-admin::button type="submit" variant="primary" x-bind:disabled="loading">
                    <span x-show="loading" class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Simpan Pakta
                </x-admin::button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Kembalikan Laporan ─────────────────────────────────────────────── --}}
<div x-show="rejectOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs"
     @keydown.escape.window="rejectOpen = false" @click.self="rejectOpen = false">
    <div role="dialog" aria-modal="true" class="w-full max-w-[480px] overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
         x-show="rejectOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-close-circle-line text-red-500"></i> Kembalikan Laporan
            </h4>
            <button type="button" @click="rejectOpen = false" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form @submit.prevent="submitReject()">
            <div class="p-5">
                <p class="mb-2 text-xs text-ink-muted">
                    Laporan <strong class="text-ink-strong" x-text="reject.title"></strong> dikembalikan ke pengunggah untuk diperbaiki.
                </p>
                <label class="{{ $labelCls }}" for="reject_alasan">Alasan perbaikan <span class="text-red-500">*</span></label>
                <textarea id="reject_alasan" class="{{ $field }}" rows="3" x-model="reject.alasan" required maxlength="1000"></textarea>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-3">
                <x-admin::button type="button" variant="secondary" @click="rejectOpen = false">Batal</x-admin::button>
                <x-admin::button type="submit" variant="danger" x-bind:disabled="loading">Kembalikan</x-admin::button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Detail Laporan ─────────────────────────────────────────────────── --}}
<div x-show="detailOpen" x-cloak x-transition.opacity
     class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs"
     @keydown.escape.window="detailOpen = false" @click.self="detailOpen = false">
    <div role="dialog" aria-modal="true" class="w-full max-h-[90vh] max-w-2xl overflow-y-auto rounded-2xl border border-line bg-surface shadow-2xl"
         x-show="detailOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-file-text-line text-primary"></i>
                <span x-text="detail?.title || 'Detail Laporan'"></span>
            </h4>
            <button type="button" @click="detailOpen = false" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <div class="p-5 space-y-4 text-xs" x-show="detail">
            <div class="grid grid-cols-2 gap-3 rounded-xl border border-line bg-surface-muted/40 p-3.5 sm:grid-cols-3">
                <div>
                    <div class="text-ink-muted">Jenis Dokumen</div>
                    <div class="mt-0.5 font-bold text-ink-strong" x-text="detail?.document_type || '-'"></div>
                </div>
                <div>
                    <div class="text-ink-muted">Status</div>
                    <div class="mt-0.5 font-bold text-ink-strong" x-text="detail?.status_label || '-'"></div>
                </div>
                <div>
                    <div class="text-ink-muted">Tanggal Ujian</div>
                    <div class="mt-0.5 font-mono font-semibold text-ink-strong" x-text="detail?.exam_date || '-'"></div>
                </div>
                <div>
                    <div class="text-ink-muted">Pengunggah</div>
                    <div class="mt-0.5 font-semibold text-ink-strong" x-text="detail?.uploader_name || '-'"></div>
                </div>
                <div>
                    <div class="text-ink-muted">Ruang / Sesi</div>
                    <div class="mt-0.5 font-semibold text-ink-strong" x-text="(detail?.room_name || '-') + ' / ' + (detail?.session_name || '-')"></div>
                </div>
                <div>
                    <div class="text-ink-muted">Verifikator</div>
                    <div class="mt-0.5 font-semibold text-ink-strong" x-text="detail?.approver_name || '-'"></div>
                </div>
            </div>

            <template x-if="detail?.correction_reason">
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-200">
                    <div class="font-bold mb-0.5"><i class="ri ri-error-warning-fill mr-1"></i>Catatan Perbaikan:</div>
                    <div x-text="detail.correction_reason"></div>
                </div>
            </template>

            <template x-if="detail?.description">
                <div>
                    <div class="mb-1 font-semibold text-ink-muted">Keterangan</div>
                    <div class="rounded-xl border border-line bg-surface p-3 text-ink" x-text="detail.description"></div>
                </div>
            </template>

            <template x-if="detail?.content && detail?.document_type === 'Berita Acara'">
                <div class="space-y-2">
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg border border-line bg-surface-muted/40 p-2">
                            <div class="text-ink-muted">Seharusnya</div>
                            <div class="text-base font-bold text-ink-strong" x-text="detail.content.expected ?? 0"></div>
                        </div>
                        <div class="rounded-lg border border-line bg-emerald-50/40 p-2">
                            <div class="text-emerald-700">Hadir</div>
                            <div class="text-base font-bold text-emerald-700" x-text="detail.content.present ?? 0"></div>
                        </div>
                        <div class="rounded-lg border border-line bg-rose-50/40 p-2">
                            <div class="text-rose-700">Tidak Hadir</div>
                            <div class="text-base font-bold text-rose-700" x-text="detail.content.absent ?? 0"></div>
                        </div>
                    </div>
                    <template x-if="detail.content.obstacles">
                        <div class="rounded-lg border border-line p-2.5">
                            <span class="font-semibold text-ink-strong">Kendala:</span> <span x-text="detail.content.obstacles"></span>
                        </div>
                    </template>
                    <template x-if="detail.content.solutions">
                        <div class="rounded-lg border border-line p-2.5">
                            <span class="font-semibold text-ink-strong">Solusi:</span> <span x-text="detail.content.solutions"></span>
                        </div>
                    </template>
                    <template x-if="(detail.content.absences || []).length > 0">
                        <div>
                            <div class="mb-1 font-semibold text-ink-muted">
                                Peserta Tidak Hadir (<span x-text="detail.content.absences.length"></span>)
                            </div>
                            <div class="max-h-44 overflow-y-auto rounded-lg border border-line">
                                <table class="w-full border-collapse text-xs">
                                    <tbody class="divide-y divide-line">
                                        <template x-for="(a, i) in detail.content.absences" :key="i">
                                            <tr>
                                                <td class="px-2.5 py-1.5 font-mono text-ink-muted" x-text="a.participant_number || '-'"></td>
                                                <td class="px-2.5 py-1.5 font-semibold text-ink-strong" x-text="a.name"></td>
                                                <td class="px-2.5 py-1.5 text-ink-muted" x-text="a.class_name || '-'"></td>
                                                <td class="px-2.5 py-1.5 text-right">
                                                    <span class="inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink" x-text="a.reason"></span>
                                                    <span class="text-xs text-ink-muted" x-text="a.note ? ' — ' + a.note : ''"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="detail?.attachment_url">
                <div>
                    <a :href="detail.attachment_url" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface-muted px-3 py-1.5 font-semibold text-ink-strong no-underline hover:bg-surface">
                        <i class="ri ri-file-pdf-2-line text-rose-600"></i> Buka Berkas Lampiran
                    </a>
                </div>
            </template>

            <template x-if="(detail?.photo_urls || []).length > 0">
                <div>
                    <div class="mb-1.5 font-semibold text-ink-muted">Dokumentasi Foto</div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(foto, i) in detail.photo_urls" :key="i">
                            <a :href="foto" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-line">
                                <img :src="foto" class="h-20 w-28 object-cover" alt="Dokumentasi">
                            </a>
                        </template>
                    </div>
                </div>
            </template>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-3">
            <template x-if="detail?.content">
                <a :href="'{{ route('cbt.laporan.cetak', '__ID__') }}'.replace('__ID__', detail.id)" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white no-underline hover:bg-primary-700">
                    <i class="ri ri-printer-line"></i> Cetak
                </a>
            </template>
            <x-admin::button type="button" variant="secondary" @click="detailOpen = false">Tutup</x-admin::button>
        </div>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
@php
    $endpoints = [
        'jadwal' => route('cbt.laporan.referensi.jadwal'),
        'ruangSesi' => route('cbt.laporan.referensi.ruang_sesi', ['scheduleId' => '__S__']),
        'roster' => route('cbt.laporan.referensi.roster'),
        'show' => route('cbt.laporan.show', ['id' => '__ID__']),
        'beritaAcara' => route('cbt.laporan.berita_acara.store'),
        'beritaAcaraUpdate' => route('cbt.laporan.berita_acara.update', ['id' => '__ID__']),
        'pakta' => route('cbt.laporan.pakta.store'),
        'paktaUpdate' => route('cbt.laporan.pakta.update', ['id' => '__ID__']),
        'unggah' => route('cbt.laporan.upload'),
        'approve' => route('cbt.laporan.approve', ['id' => '__ID__']),
        'reject' => route('cbt.laporan.reject', ['id' => '__ID__']),
        'delete' => route('cbt.laporan.delete', ['id' => '__ID__']),
    ];
@endphp
<script>
const LAPORAN_EP = @json($endpoints);
const PREFILL_BA = @json($prefillBa ?? null);
const laporanUrl = (key, id = null) =>
    LAPORAN_EP[key].replace('__S__', id).replace('__ID__', id);

function laporanArsip() {
    return {
        loading: false,
        uploadOpen: false,
        baOpen: false,
        paktaOpen: false,
        rejectOpen: false,
        detailOpen: false,
        detail: null,

        upload: { judul: '', document_type: 'Laporan Pelaksanaan', keterangan: '', file: null },

        jadwal: [],
        pairs: [],
        roster: [],
        absensi: {},
        alasan: {},
        catatan: {},
        baError: '',
        baLoading: false,

        ba: {
            id: null, tanggal: '', schedule_id: '', pair: '', start_time: '', end_time: '',
            proctor_name: '', supervisor_nip: '', obstacles: '', solutions: '', supervisorsText: '',
            foto: [], cari: '',
        },

        pakta: {
            id: null, nama: '{{ $actor->name }}', nip: '', jabatan: '', instansi: '', no_hp: '',
            email: '{{ $actor->email }}', provinsi: '', kota: '', tempat: '', tanggal_pelaksanaan: '',
        },

        reject: { id: null, title: '', alasan: '' },

        get rosterFiltered() {
            const q = (this.ba.cari || '').toLowerCase();
            if (!q) return this.roster;
            return this.roster.filter(s =>
                [s.name, s.participant_number, s.nis, s.class_name].filter(Boolean)
                    .join(' ').toLowerCase().includes(q));
        },

        get jumlahAbsen() {
            return Object.values(this.absensi).filter(Boolean).length;
        },

        get jumlahHadir() {
            return Math.max(0, this.roster.length - this.jumlahAbsen);
        },

        toggleAbsen(id, checked) {
            this.absensi[id] = checked;
            if (checked && !this.alasan[id]) this.alasan[id] = 'Sakit';
        },

        resetAbsensi() {
            this.absensi = {};
            this.alasan = {};
            this.catatan = {};
        },

        bukaUpload() {
            Object.assign(this.upload, {
                judul: '', document_type: 'Laporan Pelaksanaan', keterangan: '', file: null,
            });
            if (this.$refs.uploadFile) this.$refs.uploadFile.value = '';
            this.uploadOpen = true;
        },

        bukaBeritaAcara(tanggal = '') {
            Object.assign(this.ba, {
                id: null, tanggal, schedule_id: '', pair: '', start_time: '', end_time: '',
                proctor_name: '', supervisor_nip: '', obstacles: '', solutions: '',
                supervisorsText: '', foto: [], cari: '',
            });
            this.jadwal = [];
            this.pairs = [];
            this.roster = [];
            this.absensi = {};
            this.alasan = {};
            this.catatan = {};
            this.baError = '';
            this.baOpen = true;
            return this.loadJadwal();
        },

        bukaPakta() {
            Object.assign(this.pakta, {
                id: null, nama: '{{ $actor->name }}', nip: '', jabatan: '', instansi: '', no_hp: '',
                email: '{{ $actor->email }}', provinsi: '', kota: '', tempat: '', tanggal_pelaksanaan: '',
            });
            this.paktaOpen = true;
        },

        async bukaDariQuery() {
            if (!PREFILL_BA || !PREFILL_BA.schedule_id) return;

            await this.bukaBeritaAcara(PREFILL_BA.tanggal || '');

            const jadwalId = String(PREFILL_BA.schedule_id);
            if (!this.jadwal.some(j => String(j.schedule_id) === jadwalId)) {
                this.jadwal.unshift({
                    schedule_id: PREFILL_BA.schedule_id, title: 'Jadwal terpilih',
                    subject: null, start_time: '', end_time: '',
                });
            }
            this.ba.schedule_id = jadwalId;
            await this.pilihJadwal();

            const pairKey = `${PREFILL_BA.room_id}-${PREFILL_BA.session_id}`;
            if (!this.pairs.some(p => `${p.room_id}-${p.session_id}` === pairKey)) {
                this.pairs.unshift({
                    room_id: PREFILL_BA.room_id, room_name: `Ruang ${PREFILL_BA.room_id}`,
                    session_id: PREFILL_BA.session_id, session_name: `Sesi ${PREFILL_BA.session_id}`,
                    existing_report_id: null, can_edit: true,
                });
            }
            this.ba.pair = pairKey;
            await this.pilihPair();
        },

        async loadJadwal() {
            this.ba.tanggal = this.ba.tanggal || new Date().toISOString().slice(0, 10);
            await this.pilihTanggal();
        },

        async pilihTanggal() {
            this.jadwal = [];
            this.pairs = [];
            this.roster = [];
            this.ba.schedule_id = '';
            this.ba.pair = '';
            this.baError = '';
            if (!this.ba.tanggal) return;

            this.baLoading = true;
            const d = await this.getJson(`${laporanUrl("jadwal")}?tanggal=${this.ba.tanggal}`);
            this.baLoading = false;
            if (d?.success) {
                this.jadwal = d.data ?? [];
            } else {
                this.baError = d?.message || 'Gagal memuat jadwal untuk tanggal ini.';
            }
        },

        async pilihJadwal() {
            this.pairs = [];
            this.roster = [];
            this.ba.pair = '';
            this.baError = '';
            if (!this.ba.schedule_id) return;

            this.baLoading = true;
            const url = `${laporanUrl("ruangSesi", this.ba.schedule_id)}?tanggal=${this.ba.tanggal}`;
            const d = await this.getJson(url);
            this.baLoading = false;
            if (d?.success) {
                this.pairs = d.data ?? [];
            } else {
                this.baError = d?.message || 'Gagal memuat pasangan ruang dan sesi.';
            }
        },

        async pilihPair() {
            this.roster = [];
            this.absensi = {};
            this.alasan = {};
            this.catatan = {};
            this.baError = '';
            if (!this.ba.pair) return;

            const [room_id, session_id] = this.ba.pair.split('-');
            this.baLoading = true;
            const d = await this.getJson(
                `${laporanUrl("roster")}?schedule_id=${this.ba.schedule_id}&room_id=${room_id}&session_id=${session_id}`
            );
            this.baLoading = false;
            if (d?.success) {
                this.roster = d.data ?? [];
            } else {
                this.baError = d?.message || 'Gagal memuat daftar peserta.';
                return;
            }

            const jadwalTerpilih = this.jadwal.find(j => String(j.schedule_id) === String(this.ba.schedule_id));
            this.ba.start_time = this.ba.start_time || (jadwalTerpilih?.start_time ?? '');
            this.ba.end_time = this.ba.end_time || (jadwalTerpilih?.end_time ?? '');
        },

        async editBeritaAcara(id) {
            const d = await this.getJson(laporanUrl('show', id));
            if (!d?.success) return;
            const r = d.data;
            const c = r.content ?? {};

            this.baOpen = true;
            this.ba.id = r.id;
            this.ba.tanggal = r.exam_date || '';
            this.ba.proctor_name = c.proctor_name ?? r.proctor_name ?? '';
            this.ba.obstacles = c.obstacles ?? '';
            this.ba.solutions = c.solutions ?? '';
            this.ba.start_time = c.start_time ?? '';
            this.ba.end_time = c.end_time ?? '';
            this.ba.supervisorsText = (c.supervisors ?? []).map(s => `${s.name}${s.nip ? ' — ' + s.nip : ''}`).join('; ');

            await this.pilihTanggal();
            if (!this.jadwal.some(j => String(j.schedule_id) === String(r.schedule_id))) {
                this.jadwal.unshift({
                    schedule_id: r.schedule_id, title: r.schedule_title,
                    subject: null, start_time: '', end_time: '',
                });
            }
            this.ba.schedule_id = String(r.schedule_id);

            await this.pilihJadwal();
            const pairKey = `${r.room_id}-${r.session_id}`;
            if (!this.pairs.some(p => `${p.room_id}-${p.session_id}` === pairKey)) {
                this.pairs.unshift({
                    room_id: r.room_id, room_name: r.room_name,
                    session_id: r.session_id, session_name: r.session_name,
                    existing_report_id: r.id, can_edit: true,
                });
            }
            this.ba.pair = pairKey;

            await this.pilihPair();

            (c.absences ?? []).forEach(a => {
                this.absensi[a.student_id] = true;
                this.alasan[a.student_id] = a.reason || 'Sakit';
                this.catatan[a.student_id] = a.note || '';
            });
        },

        async editPakta(id) {
            const d = await this.getJson(laporanUrl('show', id));
            if (!d?.success) return;
            const c = d.data.content ?? {};
            this.paktaOpen = true;
            this.pakta.id = d.data.id;
            Object.keys(this.pakta).forEach(k => {
                if (k !== 'id' && c[k] !== undefined) this.pakta[k] = c[k] ?? '';
            });
        },

        baPayload() {
            const [room_id, session_id] = this.ba.pair.split('-');
            const absences = this.roster
                .filter(s => this.absensi[s.student_id])
                .map(s => ({
                    student_id: s.student_id,
                    reason: this.alasan[s.student_id] || 'Tanpa Berita',
                    note: this.alasan[s.student_id] === 'Lainnya' ? (this.catatan[s.student_id] || null) : null,
                }));
            const supervisors = (this.ba.supervisorsText || '')
                .split(';').map(x => x.trim()).filter(Boolean)
                .map(x => {
                    const [name, nip] = x.split('—').map(p => p.trim());
                    return { name: name || x, nip: nip || null };
                });

            return {
                schedule_id: Number(this.ba.schedule_id),
                room_id: Number(room_id),
                session_id: Number(session_id),
                exam_date: this.ba.tanggal,
                start_time: this.ba.start_time || '00:00',
                end_time: this.ba.end_time || '00:00',
                proctor_name: this.ba.proctor_name || null,
                supervisor_nip: this.ba.supervisor_nip || null,
                absences,
                supervisors,
                obstacles: this.ba.obstacles || null,
                solutions: this.ba.solutions || null,
            };
        },

        async submitBeritaAcara() {
            this.loading = true;
            try {
                const body = new FormData();
                const payload = this.baPayload();
                Object.entries(payload).forEach(([k, v]) => {
                    if (Array.isArray(v)) {
                        this.appendNested(body, k, v);
                    } else {
                        body.append(k, v ?? '');
                    }
                });
                this.ba.foto.forEach((f, i) => body.append(`foto_${i + 1}`, f));
                if (this.ba.id) body.append('_method', 'PUT');

                const url = this.ba.id ? laporanUrl('beritaAcaraUpdate', this.ba.id) : laporanUrl('beritaAcara');
                const r = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body,
                });
                const d = await r.json();
                this.selesai(d, 'Berita Acara tersimpan.', () => { this.baOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        appendNested(form, key, rows) {
            rows.forEach((row, i) => Object.entries(row).forEach(([field, value]) => {
                if (value !== null && value !== undefined) {
                    form.append(`${key}[${i}][${field}]`, value);
                }
            }));
        },

        async submitPakta() {
            this.loading = true;
            try {
                const url = this.pakta.id ? laporanUrl('paktaUpdate', this.pakta.id) : laporanUrl('pakta');
                const r = await fetch(url, {
                    method: this.pakta.id ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify(this.pakta),
                });
                const d = await r.json();
                this.selesai(d, 'Pakta Integritas tersimpan.', () => { this.paktaOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async submitUpload() {
            if (!this.upload.file) {
                cbtToast('error', 'Berkas PDF belum dipilih.');
                return;
            }
            if (!/\.pdf$/i.test(this.upload.file.name)) {
                cbtToast('error', 'Berkas harus berformat PDF.');
                return;
            }
            if (this.upload.file.size > 5 * 1024 * 1024) {
                cbtToast('error', 'Ukuran berkas maksimal 5 MB.');
                return;
            }
            this.loading = true;
            try {
                const body = new FormData();
                body.append('judul', this.upload.judul);
                body.append('document_type', this.upload.document_type);
                body.append('keterangan', this.upload.keterangan ?? '');
                body.append('file_laporan', this.upload.file);

                const r = await fetch(laporanUrl('unggah'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body,
                });
                const d = await r.json();
                this.selesai(d, 'Laporan terunggah.', () => { this.uploadOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        openReject(id, title) {
            this.reject = { id, title, alasan: '' };
            this.rejectOpen = true;
        },

        async openDetail(id) {
            const d = await this.getJson(laporanUrl('show', id));
            if (r_ok(d)) {
                this.detail = d.data;
                this.detailOpen = true;
            } else {
                cbtToast('error', d?.message || 'Gagal memuat detail laporan.');
            }
        },

        async submitReject() {
            this.loading = true;
            try {
                const r = await fetch(laporanUrl('reject', this.reject.id), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify({ alasan: this.reject.alasan }),
                });
                const d = await r.json();
                this.selesai(d, 'Laporan dikembalikan.', () => { this.rejectOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async approve(id) {
            if (!await window.cbtConfirm('Setujui laporan ini? Isian tidak dapat diubah lagi setelah disetujui.', { okText: 'Setujui' })) return;
            await this.postAksi(laporanUrl('approve', id), 'Laporan disetujui.');
        },

        async hapus(id, title) {
            if (!await window.cbtConfirm(`Hapus "${title}" beserta berkasnya dari arsip?`, { okText: 'Ya, hapus' })) return;
            await this.postAksi(laporanUrl('delete', id), 'Laporan dihapus.', 'DELETE');
        },

        async postAksi(url, ok, method = 'POST') {
            this.loading = true;
            try {
                const r = await fetch(url, {
                    method,
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                });
                const d = await r.json();
                this.selesai(d, ok);
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async getJson(url) {
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                return await r.json();
            } catch (e) {
                return null;
            }
        },

        selesai(d, ok, tutup = null) {
            if (r_ok(d)) {
                cbtToast('success', d.message || ok);
                if (tutup) tutup();
                setTimeout(() => location.reload(), 700);
                return;
            }
            const err = d?.errors ? Object.values(d.errors)[0][0] : (d?.message || 'Gagal memproses laporan.');
            cbtToast('error', err);
        },
    };
}

function r_ok(d) {
    return d && d.success === true;
}
</script>
@endpush
