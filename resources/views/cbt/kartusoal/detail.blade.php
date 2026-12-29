@extends('layouts.cbt_admin')

@php
    $itemCount = $kartu->items ? $kartu->items->count() : 0;
    $wf = strtolower($kartu->status ?? 'draft');
    $bisaKelola = \App\Services\KartusoalWorkflowService::dapatMengelola(auth()->user(), $kartu);
    $isEditable = \App\Services\KartusoalWorkflowService::dapatUbah(auth()->user(), $kartu);
    $bolehSetujui = \App\Services\KartusoalWorkflowService::dapatApprove(auth()->user(), $kartu);
    $bolehRevisi = \App\Services\KartusoalWorkflowService::dapatRevisi(auth()->user(), $kartu);
    $bolehTolak = \App\Services\KartusoalWorkflowService::dapatTolak(auth()->user(), $kartu);
    $bolehBatalkan = \App\Services\KartusoalWorkflowService::dapatBatalkanPersetujuan(auth()->user(), $kartu);
    $wfProps = [
        'approved' => ['Disetujui', 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300', 'checkbox-circle-fill'],
        'submitted' => ['Menunggu Review', 'border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300', 'timer-flash-line'],
        'revision' => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300', 'error-warning-fill'],
        'revisi' => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300', 'error-warning-fill'],
        'rejected' => ['Ditolak', 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300', 'close-circle-fill'],
        'draft' => ['Draft', 'border-line bg-surface-muted text-ink-muted', 'edit-fill']
    ][$wf] ?? ['Draft', 'border-line bg-surface-muted text-ink-muted', 'edit-fill'];

    $difficultyLabels = [
        1 => ['Mudah', 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'],
        2 => ['Sedang', 'border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300'],
        3 => ['Sukar', 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'],
    ];

    $typeLabels = [
        'pg' => 'Pilihan Ganda (PG)',
        'pgk' => 'PG Kompleks (PGK)',
        'pgkk' => 'PGK Benar/Salah (PGKK)',
        'jodohkan' => 'Menjodohkan',
        'isian' => 'Isian Singkat',
        'esai' => 'Esai / Uraian',
    ];

    // Token desain konsisten dengan index.blade.php & admin/bank_soal.blade.php
    $inpSm = 'h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $textareaCls = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnBaseHidden = 'hidden items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-line-strong bg-surface px-3 py-1.5 text-ink-strong hover:bg-surface-muted focus-visible:ring-slate-400';
    $btnPrimary = $btnBase . ' bg-primary-600 px-3.5 py-1.5 text-white shadow-xs hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnSuccess = $btnBase . ' bg-emerald-600 px-3.5 py-1.5 text-white shadow-xs hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $btnDanger = $btnBase . ' bg-rose-600 px-3 py-1.5 text-white shadow-xs hover:bg-rose-700 focus-visible:ring-rose-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[0.68rem] font-semibold';

    // Tombol ikon aksi — seragam dengan kolom Aksi di index.blade.php (size-8,
    // border tint color-mix, hover terisi warna solid).
    $actBtn = 'inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border text-[0.82rem] transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40';
    $actPurple = $actBtn . ' border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]';
    $actBlue = $actBtn . ' border-[color-mix(in_srgb,#0b5fef_22%,transparent)] bg-[color-mix(in_srgb,#0b5fef_12%,transparent)] text-[#0a53d3] hover:border-[#0a53d3] hover:bg-[#0a53d3]';
    $actRed = $actBtn . ' border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]';
    $actTeal = $actBtn . ' border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]';

    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3';
    $modalBody = 'p-5';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-ink-strong';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';

    $linkedBankCount = $kartu->items ? $kartu->items->whereNotNull('soal_id')->count() : 0;
    $rincianTpRows = $rincianTp ?? collect();
    $tpCoveredCount = $rincianTpRows->where('jumlah', '>', 0)->count();
    $tpTotalCount = $rincianTpRows->count();
    $pctTp = (float) ($validasi['pct_tp_cover'] ?? 0);
    $hotsPct = (float) ($validasi['hots_pct'] ?? 0);
    $hotsCount = (int) ($validasi['hots_count'] ?? 0);
    $warnings = $validasi['warnings'] ?? [];
@endphp

@section('title', 'Kisi-kisi Kartu Soal')
@section('page-title', 'Kisi-kisi & Indikator Soal')
@section('page-icon', 'ri-list-check')
@section('page-subtitle')
    <i class="ri ri-book-line mr-1"></i>{{ $kartu->subject?->name ?? 'Lintas mapel' }} &bull;
    {{ $kartu->level ? 'Kelas '.$kartu->level : 'Tingkat belum diatur' }} &bull;
    {{ trim(($kartu->academicYear?->year ?? '-').' '.($kartu->academicSemester?->semester ?? '')) }}
@endsection

@section('styles')
<style>
.ks-menu-summary::-webkit-details-marker { display: none; }
.ks-menu-summary::marker { content: ''; }
.ks-scroll-wrap {
    max-height: 60vh;
    overflow: auto;
    -webkit-overflow-scrolling: touch;
}
#itemsTable thead th,
#tpTable thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    font-size: 0.68rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
</style>
@endsection

@section('content')
<div class="fade-in-up space-y-4" x-data="{ activeTab: 'kisi', showWarnings: false }">

    {{-- ── 1. Kartu Header & Toolbar (Konsisten dengan index & bank_soal) ── --}}
    <x-admin::card class="relative z-20" padding="p-0">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-t-2xl border-b border-line bg-surface-muted/40 px-4 py-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <a href="{{ route('cbt.kartu_soal.index') }}"
                   class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                   title="Kembali ke daftar kartu soal" aria-label="Kembali">
                    <i class="ri ri-arrow-left-line"></i>
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h6 class="truncate text-sm font-bold text-ink-strong leading-tight">{{ $kartu->judul }}</h6>
                        <span class="{{ $badgePill }} {{ $wfProps[1] }}">
                            <i class="ri ri-{{ $wfProps[2] }}"></i>{{ $wfProps[0] }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="ms-auto flex flex-wrap items-center gap-2">
                @if($isEditable)
                    <button type="button" class="{{ $btnPrimary }}" onclick="openModalTambahIndikator()">
                        <i class="ri ri-add-line" aria-hidden="true"></i>Tambah Indikator
                    </button>
                    <button type="button" class="{{ $btnGhost }} border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-400 dark:hover:bg-emerald-950/30" onclick="submitReview()">
                        <i class="ri ri-send-plane-line" aria-hidden="true"></i>Ajukan Review
                    </button>
                @endif

                @if($bolehSetujui)
                    <button type="button" class="{{ $btnSuccess }}" onclick="approveKartu()">
                        <i class="ri ri-check-line" aria-hidden="true"></i>Setujui
                    </button>
                @endif
                @if($bolehRevisi)
                    <button type="button" class="{{ $btnGhost }} border-amber-300 text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-400 dark:hover:bg-amber-950/30" onclick="revisiKartu()">
                        <i class="ri ri-arrow-go-back-line" aria-hidden="true"></i>Revisi
                    </button>
                @endif
                @if($bolehTolak)
                    <button type="button" class="{{ $btnDanger }}" onclick="tolakKartu()">
                        <i class="ri ri-close-circle-line" aria-hidden="true"></i>Tolak
                    </button>
                @endif

                @if($bolehBatalkan)
                    <button type="button" class="{{ $btnGhost }} border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-950/30" onclick="cancelApprovalKartu()" title="Kembalikan status kartu soal ke Draft agar dapat diubah kembali">
                        <i class="ri ri-close-circle-line" aria-hidden="true"></i>{{ $wf === 'approved' ? 'Batal Setujui' : 'Batalkan Pengajuan' }}
                    </button>
                @endif

                @if($bisaKelola && $wf === 'approved')
                    <button type="button" class="{{ $btnPrimary }}" onclick="openModalGenBank({{ $kartu->id }})">
                        <i class="ri ri-archive-line" aria-hidden="true"></i>Buat Bank Soal
                    </button>
                @endif

                {{-- Dropdown Cetak --}}
                <details class="ks-menu relative">
                    <summary class="ks-menu-summary {{ $btnGhost }} cursor-pointer list-none" title="Cetak atau unduh kisi-kisi">
                        <i class="ri ri-printer-line text-sky-600 dark:text-sky-400"></i><span class="hidden sm:inline">Cetak</span><i class="ri ri-arrow-down-s-line text-ink-muted"></i>
                    </summary>
                    <div class="absolute right-0 top-[calc(100%+6px)] z-[1030] w-64 rounded-xl border border-line bg-surface p-1.5 shadow-xl">
                        <a href="{{ route('cbt.kartu_soal.print_pdf', $kartu->id) }}" target="_blank"
                           onclick="this.closest('details').open = false"
                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink-strong no-underline transition hover:bg-surface-muted">
                            <i class="ri ri-printer-line text-sky-600 dark:text-sky-400"></i>
                            <div>
                                <div class="font-semibold">Cetak Browser</div>
                                <div class="text-[0.68rem] text-ink-muted">Seluruh kisi-kisi kartu ini</div>
                            </div>
                        </a>
                        <a href="{{ route('cbt.kartu_soal.download_pdf', $kartu->id) }}"
                           onclick="this.closest('details').open = false"
                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink-strong no-underline transition hover:bg-surface-muted">
                            <i class="ri ri-file-pdf-2-line text-rose-600 dark:text-rose-400"></i>
                            <div class="font-semibold">Unduh PDF</div>
                        </a>
                        <a href="{{ route('cbt.kartu_soal.download_word', $kartu->id) }}"
                           onclick="this.closest('details').open = false"
                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink-strong no-underline transition hover:bg-surface-muted">
                            <i class="ri ri-file-word-2-line text-primary-600 dark:text-primary-400"></i>
                            <div class="font-semibold">Unduh Word (.docx)</div>
                        </a>
                        @if(!empty($paketBanks))
                            <div class="my-1 border-t border-line"></div>
                            <div class="px-3 py-1 text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Paket Bank Soal</div>
                            @foreach($paketBanks as $pb)
                                <a href="{{ route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $pb['id']]) }}"
                                   target="_blank" onclick="this.closest('details').open = false"
                                   class="flex items-center justify-between rounded-lg px-3 py-1.5 text-xs text-ink-strong no-underline transition hover:bg-surface-muted">
                                    <span><strong>Paket {{ $pb['letter'] }}</strong> &bull; {{ $pb['code'] }}</span>
                                    <span class="text-[0.68rem] text-ink-muted">{{ $pb['question_count'] }}</span>
                                </a>
                            @endforeach
                        @else
                            <div class="my-1 border-t border-line"></div>
                            <div class="px-3 py-1 text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Paket Bank Soal</div>
                            <div class="px-3 py-1.5 text-xs text-ink-muted">Belum ada paket soal</div>
                        @endif
                    </div>
                </details>

                {{-- Dropdown Lainnya --}}
                @if($bisaKelola)
                <details class="ks-menu relative">
                    <summary class="ks-menu-summary {{ $btnGhost }} cursor-pointer list-none px-2.5" title="Aksi lainnya" aria-label="Aksi lainnya">
                        <i class="ri ri-more-2-fill"></i>
                    </summary>
                    <div class="absolute right-0 top-[calc(100%+6px)] z-[1030] w-48 rounded-xl border border-line bg-surface p-1.5 shadow-xl">
                        <a href="{{ route('cbt.kartu_soal.edit', $kartu->id) }}"
                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink-strong no-underline transition hover:bg-surface-muted">
                            <i class="ri ri-edit-line text-amber-600 dark:text-amber-400"></i>Edit Info Kartu
                        </a>
                        <button type="button" onclick="this.closest('details').open = false; openModalDuplikat();"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs text-ink-strong transition hover:bg-surface-muted">
                            <i class="ri ri-file-copy-2-line text-primary-600 dark:text-primary-400"></i>Duplikat Kartu
                        </button>
                        @if($isEditable)
                        <button type="button" onclick="this.closest('details').open = false; autoReorderItems();"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs text-ink-strong transition hover:bg-surface-muted">
                            <i class="ri ri-sort-asc text-sky-600 dark:text-sky-400"></i>Urut Otomatis (per Bentuk)
                        </button>
                        @endif
                    </div>
                </details>
                @endif
            </div>
        </div>

        {{-- Ringkasan 4 Metrik (satu strip di dalam kartu header, hemat ruang) --}}
        <div class="grid grid-cols-2 divide-x divide-y divide-line bg-surface lg:grid-cols-4 lg:divide-y-0 {{ (in_array($wf, ['revision', 'revisi', 'rejected'], true) && !empty($kartu->approval_note)) || !empty($warnings) ? '' : 'rounded-b-2xl' }}">
            <div class="px-4 py-3">
                <div class="text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Indikator Soal</div>
                <div class="mt-1 flex items-center gap-2.5">
                    <span class="shrink-0 text-xl font-bold leading-none text-ink-strong">{{ $itemCount }}</span>
                    @if(!empty($validasi['per_jenis']))
                        <div class="flex flex-wrap gap-1">
                            @foreach($validasi['per_jenis'] as $j)
                                <span class="rounded bg-surface-muted px-1.5 py-0.5 text-[0.62rem] font-semibold uppercase text-ink-muted">
                                    {{ $j['jenis_soal'] }} {{ $j['jumlah'] }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-4 py-3" title="Cakupan TP {{ $pctTp }}%">
                <div class="flex items-center justify-between text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">
                    <span>Cakupan TP</span>
                    <span class="{{ $pctTp >= 70 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $validasi['tp_tercover'] ?? 0 }}/{{ $validasi['tp_total'] ?? 0 }}</span>
                </div>
                <div class="mt-1.5 flex items-center gap-2.5">
                    <span class="text-xl font-bold leading-none {{ $pctTp >= 70 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $pctTp }}%</span>
                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                        <div class="h-full rounded-full {{ $pctTp >= 70 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ min(100, $pctTp) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3">
                <div class="flex items-center justify-between text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">
                    <span>Proporsi HOTS</span>
                    <span>C4–C6</span>
                </div>
                <div class="mt-1.5 flex items-baseline justify-between gap-2">
                    <span class="text-xl font-bold leading-none {{ $hotsPct >= 30 ? 'text-emerald-600 dark:text-emerald-400' : 'text-ink-strong' }}">{{ $hotsPct }}%</span>
                    <span class="text-[0.68rem] text-ink-muted">{{ $hotsCount }} butir (min 30%)</span>
                </div>
            </div>

            <div class="px-4 py-3">
                <div class="text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Bank Soal</div>
                <div class="mt-1.5 flex items-center justify-between gap-2">
                    @if(!empty($paketBanks))
                        <div class="min-w-0">
                            <a href="{{ route('cbt.question_banks.detail', $paketBanks[0]['id']) }}"
                               class="inline-flex items-center gap-1 truncate text-xs font-bold text-primary-600 no-underline hover:underline dark:text-primary-400">
                                {{ $paketBanks[0]['code'] }} <i class="ri ri-external-link-line"></i>
                            </a>
                            <div class="text-[0.68rem] text-ink-muted">{{ $linkedBankCount }}/{{ $itemCount }} terisi @if(count($paketBanks) > 1)· +{{ count($paketBanks) - 1 }} paket @endif</div>
                        </div>
                    @else
                        <span class="text-xs font-semibold text-ink-muted">Belum dibuat</span>
                        <span class="text-[0.68rem] text-ink-muted/80">Isi soal di Bank</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Catatan revisi / penolakan pada kartu yang dikembalikan kepada penyusun --}}
        @if(in_array($wf, ['revision', 'revisi'], true) && !empty($kartu->approval_note))
            <div class="flex items-start gap-2 border-t border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-300 {{ empty($warnings) ? 'rounded-b-2xl' : '' }}">
                <i class="ri ri-chat-quote-line mt-0.5 shrink-0"></i>
                <span><strong>Catatan revisi:</strong> {{ $kartu->approval_note }}</span>
            </div>
        @elseif($wf === 'rejected' && !empty($kartu->approval_note))
            <div class="flex items-start gap-2 border-t border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300 {{ empty($warnings) ? 'rounded-b-2xl' : '' }}">
                <i class="ri ri-close-circle-line mt-0.5 shrink-0"></i>
                <span><strong>Catatan penolakan:</strong> {{ $kartu->approval_note }}</span>
            </div>
        @endif

        {{-- Peringatan validasi (ringkas & dapat dibuka) --}}
        @if(!empty($warnings))
            <div class="rounded-b-2xl border-t border-amber-200 bg-amber-50/70 px-4 py-2 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-300">
                <button type="button" @click="showWarnings = !showWarnings"
                        class="flex w-full items-center justify-between gap-2 text-left font-semibold">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri ri-error-warning-line"></i>{{ count($warnings) }} catatan mutu kisi-kisi
                    </span>
                    <span class="inline-flex items-center gap-1 text-[0.7rem] opacity-85">
                        <span x-text="showWarnings ? 'Tutup' : 'Lihat'">Lihat</span>
                        <i class="ri" :class="showWarnings ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"></i>
                    </span>
                </button>
                <ul x-show="showWarnings" x-cloak class="mt-2 list-inside list-disc space-y-1 border-t border-amber-200/70 pt-2 dark:border-amber-900/50">
                    @foreach($warnings as $peringatan)
                        <li>{{ $peringatan['pesan'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-admin::card>

    {{-- ── 2. Kartu Utama: Tab Indikator Kisi-kisi & Peta TP ── --}}
    <x-admin::card class="overflow-hidden" padding="p-0">
        {{-- Header Tab --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/40 px-4">
            <div class="flex items-center gap-1" role="tablist">
                <button type="button" role="tab" @click="activeTab = 'kisi'"
                        :class="activeTab === 'kisi' ? 'border-primary-600 text-primary-600 dark:text-primary-400 bg-surface' : 'border-transparent text-ink-muted hover:text-ink-strong'"
                        class="-mb-px inline-flex items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-bold transition">
                    <i class="ri ri-file-list-3-line"></i>
                    Indikator Kisi-kisi
                    <span class="rounded-md bg-surface-muted px-1.5 py-0.5 text-[0.65rem] font-bold text-ink-muted">{{ $itemCount }}</span>
                </button>
                @if($kartu->subject_id && $rincianTpRows->isNotEmpty())
                <button type="button" role="tab" @click="activeTab = 'tp'"
                        :class="activeTab === 'tp' ? 'border-primary-600 text-primary-600 dark:text-primary-400 bg-surface' : 'border-transparent text-ink-muted hover:text-ink-strong'"
                        class="-mb-px inline-flex items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-bold transition">
                    <i class="ri ri-focus-3-line"></i>
                    Peta Tujuan Pembelajaran
                    <span class="rounded-md px-1.5 py-0.5 text-[0.65rem] font-bold {{ $tpCoveredCount === $tpTotalCount && $tpTotalCount > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' }}">
                        {{ $tpCoveredCount }}/{{ $tpTotalCount }}
                    </span>
                </button>
                @endif
            </div>

            <div class="flex items-center gap-2 py-2">
                <button id="btnBulkDelete" type="button" class="{{ $btnBaseHidden }} bg-rose-600 px-3 py-1.5 text-white hover:bg-rose-700" onclick="bulkDeleteItems()">
                    <i class="ri ri-delete-bin-line"></i>Hapus (<span id="countChecked">0</span>)
                </button>
                @if($isEditable && $kartu->subject_id && $rincianTpRows->isNotEmpty())
                    <button type="button" x-show="activeTab === 'tp'" x-cloak class="{{ $btnPrimary }}" onclick="openModalSusunTp(true)">
                        <i class="ri ri-sparkling-line"></i>Generate Indikator (AI)
                    </button>
                    <button type="button" x-show="activeTab === 'tp'" x-cloak class="{{ $btnGhost }}" onclick="openModalCakupan()">
                        <i class="ri ri-spell-check"></i>Cek Cakupan
                    </button>
                @endif
            </div>
        </div>

        {{-- TAB 1: Indikator Kisi-kisi --}}
        <div x-show="activeTab === 'kisi'">
            {{-- Filter Bar kompak --}}
            <div class="border-b border-line bg-surface px-4 py-2.5">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="relative sm:col-span-2 lg:col-span-5">
                        <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-ink-muted"></i>
                        <input type="text" id="filterSearch" class="{{ $inpSm }} pl-8 pr-3" placeholder="Cari indikator, materi, atau kode TP..." onkeyup="filterRows()">
                    </div>
                    <div class="lg:col-span-3">
                        <select id="filterJenis" class="{{ $inpSm }}" onchange="filterRows()" aria-label="Bentuk soal">
                            <option value="">Semua Bentuk</option>
                            @foreach($typeLabels as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <select id="filterLevel" class="{{ $inpSm }}" onchange="filterRows()" aria-label="Level kognitif">
                            <option value="">Semua Level</option>
                            @foreach(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'] as $lv)
                                <option value="{{ $lv }}">{{ $lv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-1.5 lg:col-span-2">
                        <select id="filterStatusBank" class="{{ $inpSm }} flex-1" onchange="filterRows()" aria-label="Status bank soal">
                            <option value="">Semua Status</option>
                            <option value="belum">Menunggu</option>
                            <option value="sudah">Terisi</option>
                        </select>
                        <button type="button" id="btnResetFilter" onclick="resetFilter()" title="Reset Filter" aria-label="Reset Filter"
                                class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-rose-300 bg-surface text-rose-600 transition hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-950/30">
                            <i class="ri ri-close-circle-line"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="ks-scroll-wrap">
                <table class="w-full border-collapse text-xs" id="itemsTable">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-ink-muted">
                            <th scope="col" class="w-10 bg-surface-muted px-3 py-2.5 text-center">
                                <input type="checkbox" id="checkAll" class="h-4 w-4 rounded border-line-strong accent-primary-600" onclick="toggleCheckAll(this)">
                            </th>
                            <th scope="col" class="w-14 bg-surface-muted px-2 py-2.5 text-center font-bold">No</th>
                            <th scope="col" class="bg-surface-muted px-3 py-2.5 text-left font-bold">Indikator Soal &amp; Materi</th>
                            <th scope="col" class="w-40 bg-surface-muted px-2 py-2.5 text-center font-bold">Bentuk &amp; Level</th>
                            <th scope="col" class="w-28 bg-surface-muted px-2 py-2.5 text-center font-bold">Bank</th>
                            <th scope="col" class="w-36 bg-surface-muted px-2 py-2.5 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="draggable-tbody divide-y divide-line" id="tbodyItems">
                        @forelse($kartu->items as $item)
                        @php
                            $pos = $loop->index;
                            $qType = strtolower($item->resolved_question_type);
                            $bloom = strtoupper($item->level_kognitif ?: ($item->soal?->bloom_level ?? 'C3'));
                            $sulit = (int) ($item->tingkat_kesulitan ?: ($item->soal?->difficulty ?? 2));
                            $sulitMeta = $difficultyLabels[$sulit] ?? $difficultyLabels[2];
                            $tpItem = $item->tujuanPembelajaran ?: $item->soal?->tujuanPembelajaran;
                            $tpButirId = (int) ($item->tujuan_pembelajaran_id ?? 0);
                            $tpSoalId = (int) ($item->soal?->tujuan_pembelajaran_id ?? 0);
                            $tpBedaDariSoal = $item->soal_id && $tpButirId > 0 && $tpSoalId > 0 && $tpButirId !== $tpSoalId;
                            $sudahDiBank = (bool) $item->soal_id;
                            $indikatorText = trim((string) ($item->indikator_soal ?: $item->soal?->competency_target ?: ''));
                            $materiText = trim((string) ($item->materi ?? ''));
                        @endphp
                        <tr class="draggable-row item-row group transition hover:bg-surface-muted/60 {{ $isEditable ? 'cursor-move' : '' }}"
                            draggable="{{ $isEditable ? 'true' : 'false' }}"
                            data-id="{{ $item->id }}"
                            data-number="{{ $item->nomor ?? ($pos + 1) }}"
                            data-type="{{ $qType }}"
                            data-level="{{ $bloom }}"
                            data-bank-status="{{ $sudahDiBank ? 'sudah' : 'belum' }}">
                            <td class="px-3 py-2.5 text-center align-top">
                                <input type="checkbox" class="check-item mt-0.5 h-4 w-4 rounded border-line-strong accent-primary-600" value="{{ $item->id }}" onchange="updateCheckedCount()">
                            </td>
                            <td class="px-2 py-2.5 text-center align-top">
                                <span class="inline-flex items-center justify-center gap-0.5 rounded-md border border-line bg-surface-muted px-1.5 py-0.5 font-mono text-[0.7rem] font-bold text-ink-strong">
                                    @if($isEditable)<i class="ri ri-draggable text-ink-muted/50 group-hover:text-ink-muted"></i>@endif{{ $item->nomor ?? ($pos + 1) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 align-top">
                                <button type="button"
                                        onclick="{{ $isEditable ? 'editIndikator('.$pos.')' : 'previewIndikator('.$pos.')' }}"
                                        class="w-full text-left focus:outline-none">
                                    @if($indikatorText !== '')
                                        <div class="text-xs font-semibold leading-relaxed text-ink-strong transition group-hover:text-primary-600 dark:group-hover:text-primary-400">
                                            {{ $indikatorText }}
                                        </div>
                                    @else
                                        <div class="italic text-amber-600 dark:text-amber-400">Indikator soal belum diisi — klik untuk melengkapi.</div>
                                    @endif
                                </button>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[0.68rem] text-ink-muted">
                                    @if($materiText !== '')
                                        <span class="inline-flex items-center gap-1">
                                            <i class="ri ri-bookmark-line"></i>{{ Str::limit($materiText, 45) }}
                                        </span>
                                    @endif
                                    @if($tpItem)
                                        <span class="inline-flex items-center gap-1 font-mono font-semibold text-primary-600 dark:text-primary-400" title="{{ e((string) $tpItem->deskripsi) }}">
                                            <i class="ri ri-signpost-line"></i>{{ $tpItem->kode }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400">
                                            <i class="ri ri-error-warning-line"></i>Tanpa TP
                                        </span>
                                    @endif
                                    @if($tpBedaDariSoal)
                                        <span class="inline-flex items-center gap-1 font-semibold text-amber-600 dark:text-amber-400"
                                              title="Tujuan butir ini beda dari tujuan soal bank yang ditaut">
                                            <i class="ri ri-alert-line"></i>TP beda dari tujuan soal bank
                                        </span>
                                    @endif
                                    @if($item->estimated_minutes)
                                        <span class="inline-flex items-center gap-0.5">
                                            <i class="ri ri-time-line"></i>{{ $item->estimated_minutes }} mnt
                                        </span>
                                    @endif
                                    @if($item->catatan)
                                        <span class="inline-flex items-center gap-0.5" title="{{ e($item->catatan) }}">
                                            <i class="ri ri-sticky-note-line text-amber-500"></i>Catatan
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-2 py-2.5 text-center align-top">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                    <span class="rounded-md border border-line bg-surface-muted px-1.5 py-0.5 text-[0.65rem] font-bold uppercase text-ink-strong">{{ $qType }}</span>
                                    <span class="rounded-md border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[0.65rem] font-bold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">{{ $bloom }}</span>
                                </div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[0.62rem] font-semibold {{ $sulitMeta[1] }}">
                                        {{ $sulitMeta[0] }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-2 py-2.5 text-center align-top">
                                @if($sudahDiBank)
                                    <a href="{{ $item->bank_id ? route('cbt.question_banks.detail', $item->bank_id) : '#' }}"
                                       class="{{ $badgePill }} border-emerald-300 bg-emerald-50 text-emerald-700 no-underline hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        <i class="ri ri-checkbox-circle-fill"></i>Terisi
                                    </a>
                                @else
                                    <span class="{{ $badgePill }} border-line bg-surface-muted text-ink-muted">
                                        <i class="ri ri-time-line"></i>Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-center align-top">
                                <div class="inline-flex flex-nowrap items-center justify-center gap-1.5">
                                    @if($isEditable)
                                        <button type="button" class="{{ $actPurple }}" onclick="editIndikator({{ $pos }})" title="Edit Indikator" aria-label="Edit indikator">
                                            <i class="ri ri-edit-line" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="{{ $actTeal }}" onclick="cloneItem({{ $item->id }})" title="Duplikasi Indikator" aria-label="Duplikasi indikator">
                                            <i class="ri ri-file-copy-line" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="{{ $actRed }}" onclick="hapusItem({{ $item->id }})" title="Hapus Indikator" aria-label="Hapus indikator">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    @else
                                        <button type="button" class="{{ $actBlue }}" onclick="previewIndikator({{ $pos }})" title="Pratinjau Indikator" aria-label="Pratinjau indikator">
                                            <i class="ri ri-eye-line" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr id="rowEmpty">
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-surface-muted text-ink-muted">
                                    <i class="ri ri-file-list-3-line text-2xl"></i>
                                </div>
                                <div class="text-sm font-bold text-ink-strong">Belum ada indikator kisi-kisi</div>
                                <p class="mx-auto mt-1 max-w-md text-xs text-ink-muted">
                                    Tambahkan indikator soal secara manual, atau susun otomatis dari Tujuan Pembelajaran (TP). Butir soal diisi nanti di Bank Soal.
                                </p>
                                @if($isEditable)
                                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                                    <button type="button" class="{{ $btnPrimary }}" onclick="openModalTambahIndikator()">
                                        <i class="ri ri-add-line"></i>Tambah Indikator Pertama
                                    </button>
                                    @if($kartu->subject_id && $rincianTpRows->isNotEmpty())
                                    <button type="button" class="{{ $btnGhost }}" @click="activeTab = 'tp'">
                                        <i class="ri ri-magic-line text-primary-600 dark:text-primary-400"></i>Susun dari TP (AI)
                                    </button>
                                    @endif
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($itemCount > 0 && $isEditable)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-surface-muted/40 px-4 py-2 text-[0.7rem] text-ink-muted">
                    <span><i class="ri ri-draggable mr-1"></i>Tarik baris untuk mengubah urutan nomor</span>
                    <span>Klik teks indikator untuk mengedit cepat</span>
                </div>
            @endif
        </div>

        {{-- TAB 2: Peta Tujuan Pembelajaran --}}
        @if($kartu->subject_id && $rincianTpRows->isNotEmpty())
        <div x-show="activeTab === 'tp'" x-cloak>
            <div class="border-b border-line bg-surface px-4 py-2.5 text-xs text-ink-muted">
                Centang TP yang ingin disusun indikatornya, lalu klik <strong class="text-ink-strong">Susun Otomatis (AI)</strong>.
            </div>
            <div class="ks-scroll-wrap">
                <table class="w-full border-collapse text-xs" id="tpTable">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-ink-muted">
                            <th scope="col" class="w-10 bg-surface-muted px-3 py-2.5 text-center">
                                <input type="checkbox" id="tpCheckAll" class="h-4 w-4 rounded border-line-strong accent-primary-600" title="Pilih semua TP" @disabled(! $isEditable)>
                            </th>
                            <th scope="col" class="w-28 bg-surface-muted px-3 py-2.5 text-left font-bold">Kode TP</th>
                            <th scope="col" class="bg-surface-muted px-3 py-2.5 text-left font-bold">Tujuan Pembelajaran</th>
                            <th scope="col" class="w-40 bg-surface-muted px-3 py-2.5 text-left font-bold">Materi Pokok</th>
                            <th scope="col" class="w-16 bg-surface-muted px-2 py-2.5 text-center font-bold">Level</th>
                            <th scope="col" class="w-24 bg-surface-muted px-3 py-2.5 text-center font-bold">Indikator</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($rincianTpRows as $r)
                            @php
                                $tpRow = $r['tp'];
                                $jumlahTp = (int) $r['jumlah'];
                            @endphp
                            <tr class="transition hover:bg-surface-muted/60">
                                <td class="px-3 py-2.5 text-center align-top">
                                    <input type="checkbox" class="tp-check h-4 w-4 rounded border-line-strong accent-primary-600" value="{{ $tpRow->id }}" {{ $jumlahTp === 0 ? 'checked' : '' }} @disabled(! $isEditable)>
                                </td>
                                <td class="px-3 py-2.5 align-top font-mono font-bold text-primary-600 dark:text-primary-400">{{ $tpRow->kode ?: '—' }}</td>
                                <td class="px-3 py-2.5 align-top leading-relaxed text-ink-strong">{{ $tpRow->deskripsi }}</td>
                                <td class="px-3 py-2.5 align-top text-ink-muted">{{ Str::limit((string) ($tpRow->materi_pokok ?? ''), 38) ?: '—' }}</td>
                                <td class="px-2 py-2.5 text-center align-top">
                                    @if($tpRow->level_kognitif)
                                        <span class="rounded-md border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[0.65rem] font-bold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">{{ $tpRow->level_kognitif }}</span>
                                    @else
                                        <span class="text-ink-muted/50">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center align-top">
                                    @if($jumlahTp > 0)
                                        <span class="{{ $badgePill }} border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            <i class="ri ri-checkbox-circle-fill"></i>{{ $jumlahTp }}
                                        </span>
                                    @else
                                        <span class="{{ $badgePill }} border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                            Kosong
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </x-admin::card>
</div>

{{-- ── Modal Terpadu: Tambah / Edit Indikator (Tab: Generate AI | Input Manual) ── --}}
<div id="modalIndikator" role="dialog" aria-modal="true" aria-labelledby="modalIndikatorTitle" x-show="$store.modals.open === '#modalIndikator'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm">
    <div class="{{ $modalPanel }} flex max-h-[90vh] max-w-2xl flex-col">
        <div class="{{ $modalHead }} shrink-0">
            <h5 class="{{ $modalTitle }}" id="modalIndikatorTitle">
                <i class="ri ri-add-circle-line text-primary-600 dark:text-primary-400"></i>Tambah Indikator Kisi-kisi
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line text-lg"></i></button>
        </div>

        {{-- Tab Switcher (disembunyikan saat mode Edit) --}}
        @if($kartu->subject_id && $rincianTpRows->isNotEmpty())
        <div id="modalIndikatorTabs" class="flex shrink-0 items-center gap-1 border-b border-line bg-surface-muted/40 px-5" role="tablist">
            <button type="button" role="tab" id="tabBtnManual" onclick="switchModalIndikatorTab('manual')"
                    class="-mb-px inline-flex items-center gap-1.5 border-b-2 border-primary-600 bg-surface px-3.5 py-2.5 text-xs font-bold text-primary-600 transition dark:text-primary-400">
                <i class="ri ri-edit-line"></i>Input Manual
            </button>
            <button type="button" role="tab" id="tabBtnAi" onclick="switchModalIndikatorTab('ai')"
                    class="-mb-px inline-flex items-center gap-1.5 border-b-2 border-transparent px-3.5 py-2.5 text-xs font-bold text-ink-muted transition hover:text-ink-strong">
                <i class="ri ri-sparkling-line"></i>Generate AI
            </button>
        </div>
        @endif

        {{-- PANEL TAB 1: Generate AI (Pilih TP → Jumlah Soal → Jenis Soal) --}}
        @if($kartu->subject_id && $rincianTpRows->isNotEmpty())
        <form id="formSusunTp" onsubmit="submitSusunTp(event)" class="hidden min-h-0 flex-1 flex-col">
            <div class="min-h-0 flex-1 space-y-3.5 overflow-y-auto p-4 text-xs sm:p-5">
                {{-- Langkah 1: Pilih TP --}}
                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-ink-strong">
                            <span class="mr-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-primary-600 text-[0.62rem] font-bold text-white">1</span>
                            Pilih Tujuan Pembelajaran (TP) <span class="text-rose-600">*</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 text-[0.7rem] font-medium text-ink-muted">
                            <input type="checkbox" id="modalTpCheckAll" class="h-3.5 w-3.5 rounded border-line-strong accent-primary-600">
                            Pilih semua
                        </label>
                    </div>
                    <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-line bg-surface p-2">
                        @foreach($rincianTpRows as $r)
                            @php
                                $tpRow = $r['tp'];
                                $jumlahTp = (int) $r['jumlah'];
                            @endphp
                            <label class="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 transition hover:bg-surface-muted">
                                <input type="checkbox" class="modal-tp-check mt-0.5 h-4 w-4 shrink-0 rounded border-line-strong accent-primary-600" value="{{ $tpRow->id }}" {{ $jumlahTp === 0 ? 'checked' : '' }}>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono font-bold text-primary-600 dark:text-primary-400">{{ $tpRow->kode ?: 'TP #'.$tpRow->id }}</span>
                                        @if($jumlahTp > 0)
                                            <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[0.62rem] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">{{ $jumlahTp }} sudah ada</span>
                                        @else
                                            <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[0.62rem] font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">Belum ada</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 line-clamp-2 text-[0.72rem] text-ink-muted">{{ $tpRow->deskripsi }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Langkah 2 & 3: Jumlah Soal & Jenis Soal --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ $lbl }} text-ink-strong" for="susunTpJumlah">
                            <span class="mr-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-primary-600 text-[0.62rem] font-bold text-white">2</span>
                            Jumlah Soal per TP <span class="text-rose-600">*</span>
                        </label>
                        <input type="number" name="jumlah_per_tp" id="susunTpJumlah" class="{{ $inpSm }}" value="2" min="1" max="10" required>
                    </div>
                    <div>
                        <label class="{{ $lbl }} text-ink-strong" for="susunTpJenis">
                            <span class="mr-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-primary-600 text-[0.62rem] font-bold text-white">3</span>
                            Jenis Soal <span class="text-rose-600">*</span>
                        </label>
                        <select name="question_type" id="susunTpJenis" class="{{ $inpSm }}" required>
                            @foreach($typeLabels as $code => $label)
                                <option value="{{ $code }}" {{ $code === 'pg' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                            <option value="campuran">Campuran (Otomatis AI)</option>
                        </select>
                    </div>
                </div>

                {{-- Ringkasan Output AI --}}
                <div class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2.5 text-sky-800 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-300">
                    <i class="ri ri-sparkling-line mt-0.5 shrink-0"></i>
                    <div>
                        <div class="font-semibold">
                            <span id="susunTpRingkasan" class="text-primary-700 dark:text-primary-300">0 TP</span>
                            <span id="susunTpTotal">— atur jumlah soal per TP.</span>
                        </div>
                        <div class="mt-0.5 text-[0.7rem] opacity-85">
                            AI otomatis melengkapi <strong>indikator soal</strong>, <strong>level kognitif (C1–C6)</strong>, <strong>tingkat kesulitan (Mudah/Sedang/Sukar)</strong>, materi pokok, dan catatan stimulus.
                        </div>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }} shrink-0">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" id="btnSubmitSusunTp">
                    <i class="ri ri-sparkling-line"></i>Generate Indikator
                </button>
            </div>
        </form>
        @endif

        {{-- PANEL TAB 2: Input Manual / Edit --}}
        <form id="formIndikator" class="flex min-h-0 flex-1 flex-col">
            @csrf
            <input type="hidden" id="ind_item_id" value="">
            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-4 text-xs sm:p-5">
                @if($kartu->subject_id)
                <div>
                    <label class="{{ $lbl }}" for="ind_tujuan_id">Tujuan Pembelajaran (TP)</label>
                    <select name="tujuan_pembelajaran_id" id="ind_tujuan_id" class="{{ $inpSm }}">
                        <option value="">-- Pilih TP (opsional, otomatis isi materi &amp; level) --</option>
                        @foreach($daftarTujuan ?? [] as $tp)
                            <option value="{{ $tp->id }}"
                                    data-materi="{{ e((string) ($tp->materi_pokok ?? '')) }}"
                                    data-level="{{ e((string) ($tp->level_kognitif ?? '')) }}">
                                {{ $tp->kode }} — {{ Str::limit((string) $tp->deskripsi, 75) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @else
                <div class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-amber-800 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-300">
                    <i class="ri ri-error-warning-line mr-1"></i>
                    Kartu soal ini belum memiliki mapel. <a href="{{ route('cbt.kartu_soal.edit', $kartu->id) }}" class="font-semibold underline">Atur mapel</a> agar TP dapat dipilih.
                </div>
                @endif

                <div>
                    <label class="{{ $lbl }}" for="ind_materi">Materi Pokok</label>
                    <input type="text" name="materi" id="ind_materi" class="{{ $inpSm }}" maxlength="255" placeholder="Contoh: Sistem Persamaan Linear Dua Variabel">
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <label class="block text-xs font-semibold text-ink-muted" for="ind_indikator_soal">Indikator Soal <span class="text-rose-600">*</span></label>
                        @if($kartu->subject_id)
                        <button type="button" id="btnAiIndikator"
                                class="inline-flex items-center gap-1 rounded-md border border-primary-300 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700 transition hover:bg-primary-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300 dark:hover:bg-primary-900/50"
                                title="Buat rumusan indikator soal otomatis dari TP yang dipilih">
                            <i class="ri ri-sparkling-line" id="btnAiIndikatorIcon"></i>
                            <span id="btnAiIndikatorText">Buat dengan AI</span>
                        </button>
                        @endif
                    </div>
                    <textarea name="indikator_soal" id="ind_indikator_soal" rows="3" class="{{ $textareaCls }}" required placeholder='Contoh: "Disajikan soal cerita kontekstual, peserta didik dapat menentukan penyelesaian SPLDV."'></textarea>
                    <p class="mt-1 text-[0.68rem] text-ink-muted">Butir soal, opsi, dan kunci jawaban diisi nanti di halaman Bank Soal.</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <div class="w-20 shrink-0">
                        <label class="{{ $lbl }}" for="ind_nomor">No.</label>
                        <input type="number" name="nomor" id="ind_nomor" class="{{ $inpSm }}" value="{{ $itemCount + 1 }}" min="1" required>
                    </div>
                    <div class="min-w-[160px] flex-1">
                        <label class="{{ $lbl }}" for="ind_question_type">Bentuk Soal</label>
                        <select name="question_type" id="ind_question_type" class="{{ $inpSm }}" required>
                            @foreach($typeLabels as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-24 shrink-0">
                        <label class="{{ $lbl }}" for="ind_estimated_minutes">Menit</label>
                        <input type="number" name="estimated_minutes" id="ind_estimated_minutes" class="{{ $inpSm }}" value="5" min="1" max="120">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $lbl }}" for="ind_level_kognitif">Level Kognitif</label>
                        <select name="level_kognitif" id="ind_level_kognitif" class="{{ $inpSm }}" required>
                            @foreach(['C1','C2','C3','C4','C5','C6'] as $lv)
                                <option value="{{ $lv }}" {{ $lv === 'C3' ? 'selected' : '' }}>{{ $lv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="ind_tingkat_kesulitan">Tingkat Kesulitan</label>
                        <select name="tingkat_kesulitan" id="ind_tingkat_kesulitan" class="{{ $inpSm }}">
                            <option value="1">Mudah</option>
                            <option value="2" selected>Sedang</option>
                            <option value="3">Sukar</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="{{ $lbl }}" for="ind_catatan">Catatan Stimulus <span class="font-normal opacity-75">(opsional)</span></label>
                    <input type="text" name="catatan" id="ind_catatan" class="{{ $inpSm }}" placeholder="Arahan singkat bagi penyusun soal di Bank Soal">
                </div>
            </div>
            <div class="{{ $modalFoot }} shrink-0 justify-between">
                <label id="wrapSaveAndAdd" class="inline-flex cursor-pointer items-center gap-1.5 text-xs text-ink-muted">
                    <input type="checkbox" id="chkSaveAndAdd" class="h-3.5 w-3.5 rounded border-line-strong accent-primary-600">
                    Tambah lagi setelah simpan
                </label>
                <div class="flex items-center gap-2">
                    <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" id="btnSubmitIndikator" class="{{ $btnPrimary }}">
                        <i class="ri ri-save-line"></i>Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Preview Indikator ── --}}
<div id="modalPreviewSoal" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalPreviewSoal'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" aria-labelledby="previewTitle" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-xl">
        <div class="{{ $modalHead }}">
            <h6 class="{{ $modalTitle }}" id="previewTitle">
                <i class="ri ri-eye-line text-primary-600 dark:text-primary-400"></i>Pratinjau Indikator
            </h6>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line text-lg"></i></button>
        </div>
        <div class="max-h-[75vh] overflow-y-auto p-5 text-xs" id="previewBody"></div>
        <div class="{{ $modalFoot }} justify-between">
            <span id="previewFooterBadge" class="text-xs text-ink-muted"></span>
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Tutup</button>
        </div>
    </div>
</div>

{{-- ── Modal Duplikasi Kartu Soal ke Periode Lain ── --}}
@if($bisaKelola)
<div id="modalDuplikat" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalDuplikat'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" aria-labelledby="modalDuplikatLabel" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-md">
        <div class="{{ $modalHead }}">
            <h6 class="{{ $modalTitle }}" id="modalDuplikatLabel">
                <i class="ri ri-file-copy-2-line text-primary-600 dark:text-primary-400"></i>Duplikat Kisi-kisi
            </h6>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line text-lg"></i></button>
        </div>
        <form id="formDuplikat" onsubmit="submitDuplikat(event)">
            <div class="{{ $modalBody }} space-y-3 text-xs">
                <p class="text-ink-muted">Seluruh indikator disalin sebagai draft baru untuk periode tujuan tanpa membawa tautan bank soal lama.</p>
                <div>
                    <label class="{{ $lbl }}">Tahun Ajaran Tujuan</label>
                    <select name="academic_year_id" id="dupTahun" class="{{ $inpSm }}" onchange="filterSemesterDuplikat()" required>
                        @forelse($tahunAjaran as $th)
                            <option value="{{ $th->id }}">{{ $th->name }}</option>
                        @empty
                            <option value="">Belum ada tahun ajaran</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="{{ $lbl }}">Semester Tujuan</label>
                    <select name="academic_semester_id" id="dupSemester" class="{{ $inpSm }}" required>
                        @foreach($semester as $smt)
                            <option value="{{ $smt->id }}" data-year="{{ $smt->academic_year_id }}">
                                {{ $smt->academicYear?->name ?? 'Tahun #'.$smt->academic_year_id }} — {{ ucfirst($smt->semester) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $lbl }}">Judul Salinan</label>
                    <input type="text" name="judul" class="{{ $inpSm }}" maxlength="150" value="{{ $kartu->judul }}">
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btnSubmitDuplikat" class="{{ $btnPrimary }}">
                    <i class="ri ri-file-copy-2-line"></i>Duplikat
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ── Modal Buat Bank Soal dari Kisi-kisi ── --}}
<div id="modalIndexGenBank" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalIndexGenBank'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" aria-labelledby="modalIdxGenTitle" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-md">
        <div class="{{ $modalHead }}">
            <h5 class="{{ $modalTitle }}" id="modalIdxGenTitle">
                <i class="ri ri-archive-line text-emerald-600 dark:text-emerald-400"></i>Buat Bank Soal
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line text-lg"></i></button>
        </div>
        <form id="formIndexGenBank" onsubmit="submitIndexGenBank(event)">
            <input type="hidden" name="kartu_id" id="idx_kartu_id" value="{{ $kartu->id }}">
            @php
                $terpakai = array_column($paketBanks ?? [], 'letter');
                $hurufBaru = 'A';
                foreach (range('A', 'Z') as $h) {
                    if (! in_array($h, $terpakai, true)) {
                        $hurufBaru = $h;
                        break;
                    }
                }
            @endphp
            <div class="{{ $modalBody }} space-y-3 text-xs">
                <p class="text-ink-muted">
                    Membuat paket Bank Soal baru terhubung ke <strong class="text-ink-strong">{{ $itemCount }} indikator</strong> kisi-kisi ini. Naskah butir soal diisi di halaman <strong class="text-ink-strong">Bank Soal</strong>.
                </p>
                <div>
                    <label class="{{ $lbl }}">Kode Bank Soal <span class="text-rose-600">*</span></label>
                    <input type="text" name="bank_kode" id="idx_bank_kode" class="{{ $inpSm }}" value="PAKET-{{ $kartu->id }}-{{ date('Y') }}-{{ $hurufBaru }}" required>
                </div>
                <div>
                    <label class="{{ $lbl }}">Nama Paket</label>
                    <input type="text" name="bank_nama" id="idx_bank_nama" class="{{ $inpSm }}" value="Paket Soal {{ $hurufBaru }} - {{ $kartu->judul }}">
                </div>
                <div>
                    <label class="{{ $lbl }}">Sub-Tes</label>
                    <select name="subtes_code" id="idx_subtes_code" class="{{ $inpSm }}">
                        @foreach (\App\Models\QuestionBank::subtesOptionGroups() as $groupLabel => $groupItems)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($groupItems as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" id="btnSubmitIdxGenBank">
                    <i class="ri ri-archive-line"></i>Buat Bank Soal
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Cek Cakupan TP (AI) ── --}}
<div id="modalCakupan" role="dialog" aria-modal="true" aria-labelledby="modalCakupanTitle" x-show="$store.modals.open === '#modalCakupan'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-xl">
        <div class="{{ $modalHead }}">
            <h5 class="{{ $modalTitle }}" id="modalCakupanTitle">
                <i class="ri ri-spell-check text-primary-600 dark:text-primary-400"></i>Analisis Cakupan TP
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line text-lg"></i></button>
        </div>
        <div class="{{ $modalBody }} max-h-[70vh] overflow-y-auto text-xs" id="cakupanBody">
            <div class="py-6 text-center text-ink-muted">
                <i class="ri ri-loader-4-line mb-1 block animate-spin text-2xl"></i>Menganalisis cakupan TP...
            </div>
        </div>
        <div class="{{ $modalFoot }}">
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
    @php
        $itemsRaw = $kartu->items->map(function ($it) {
            $tp = $it->tujuanPembelajaran ?: $it->soal?->tujuanPembelajaran;

            return [
                'id' => $it->id,
                'nomor' => $it->nomor,
                'question_type' => strtolower($it->resolved_question_type),
                'tujuan_pembelajaran_id' => $it->tujuan_pembelajaran_id ?: $it->soal?->tujuan_pembelajaran_id,
                'tp_kode' => $tp?->kode ?? '',
                'tp_deskripsi' => $tp?->deskripsi ?? '',
                'materi' => $it->materi ?? '',
                'indikator_soal' => $it->indikator_soal ?: ($it->soal?->competency_target ?? ''),
                'level_kognitif' => strtoupper($it->level_kognitif ?: ($it->soal?->bloom_level ?? 'C3')),
                'tingkat_kesulitan' => (int) ($it->tingkat_kesulitan ?: ($it->soal?->difficulty ?? 2)),
                'estimated_minutes' => $it->estimated_minutes,
                'catatan' => $it->catatan ?? '',
                'bank_id' => $it->bank_id,
                'bank_code' => $it->bank?->code ?? '',
                'soal_id' => $it->soal_id,
            ];
        })->values();
    @endphp
    const itemsRawData = @json($itemsRaw);
    let nextDefaultNomor = {{ $itemCount + 1 }};
    let perluReloadSaatTutup = false;
    const updateUrlTemplate = "{{ route('cbt.kartu_soal.items.update', ['id' => $kartu->id, 'itemId' => 'ITEM_ID']) }}";
    const storeUrl = "{{ route('cbt.kartu_soal.items.store', $kartu->id) }}";
    const bankDetailUrlTemplate = "{{ route('cbt.question_banks.detail', ['id' => 'BANK_ID']) }}";

    const kesulitanLabelMap = { 1: 'Mudah', 2: 'Sedang', 3: 'Sukar' };
    const escHtml = function (s) {
        return String(s ?? '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };

    function previewIndikator(idx) {
        const item = itemsRawData[idx];
        if (!item) return;

        document.getElementById('previewTitle').innerHTML = `<i class="ri ri-eye-line text-primary-600 dark:text-primary-400"></i>Indikator No. ${escHtml(item.nomor)}`;
        document.getElementById('previewFooterBadge').innerHTML = `<strong class="uppercase text-ink-strong">${escHtml(item.question_type)}</strong> · ${escHtml(item.level_kognitif)} · ${escHtml(kesulitanLabelMap[item.tingkat_kesulitan] || 'Sedang')}`;

        let html = '<div class="space-y-3">';
        if (item.tp_kode || item.tp_deskripsi) {
            html += `<div class="rounded-lg border border-sky-300 bg-sky-50 p-3 text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                <div class="mb-0.5 text-[0.65rem] font-bold uppercase tracking-wide opacity-80">Tujuan Pembelajaran</div>
                <div><span class="font-mono font-bold">${escHtml(item.tp_kode)}</span> ${item.tp_kode && item.tp_deskripsi ? '—' : ''} ${escHtml(item.tp_deskripsi)}</div>
            </div>`;
        }
        html += `<div>
            <div class="mb-1 text-[0.65rem] font-bold uppercase tracking-wide text-ink-muted">Materi Pokok</div>
            <div class="font-semibold text-ink-strong">${escHtml(item.materi || '—')}</div>
        </div>`;
        html += `<div class="rounded-lg border border-line bg-surface-muted p-3">
            <div class="mb-1 text-[0.65rem] font-bold uppercase tracking-wide text-ink-muted">Indikator Soal</div>
            <div class="text-sm font-medium leading-relaxed text-ink-strong">${escHtml(item.indikator_soal || 'Belum diisi.')}</div>
        </div>`;
        if (item.catatan) {
            html += `<div>
                <div class="mb-1 text-[0.65rem] font-bold uppercase tracking-wide text-ink-muted">Catatan Stimulus</div>
                <div class="text-ink-muted">${escHtml(item.catatan)}</div>
            </div>`;
        }
        html += `<div class="flex items-center justify-between border-t border-line pt-2.5 text-ink-muted">
            <span>Estimasi: <strong class="text-ink-strong">${item.estimated_minutes ? escHtml(item.estimated_minutes) + ' menit' : '—'}</strong></span>
            <span>${item.soal_id
                ? `<a href="${item.bank_id ? bankDetailUrlTemplate.replace('BANK_ID', item.bank_id) : '#'}" class="font-semibold text-emerald-700 underline dark:text-emerald-400">Sudah di Bank (${escHtml(item.bank_code || 'Terisi')})</a>`
                : 'Belum diisi di Bank Soal'
            }</span>
        </div></div>`;

        document.getElementById('previewBody').innerHTML = html;
        Alpine.store('modals').open = '#modalPreviewSoal';
    }

    function switchModalIndikatorTab(tab) {
        const formAi = document.getElementById('formSusunTp');
        const formManual = document.getElementById('formIndikator');
        const btnAi = document.getElementById('tabBtnAi');
        const btnManual = document.getElementById('tabBtnManual');

        const activeCls = ['border-primary-600', 'bg-surface', 'text-primary-600', 'dark:text-primary-400'];
        const idleCls = ['border-transparent', 'text-ink-muted', 'hover:text-ink-strong'];

        const useAi = tab === 'ai' && !!formAi;
        if (formAi) {
            formAi.classList.toggle('hidden', !useAi);
            formAi.classList.toggle('flex', useAi);
        }
        if (formManual) {
            formManual.classList.toggle('hidden', useAi);
            formManual.classList.toggle('flex', !useAi);
        }

        if (btnAi) {
            btnAi.classList.toggle(activeCls[0], useAi);
            btnAi.classList.toggle(activeCls[1], useAi);
            btnAi.classList.toggle(activeCls[2], useAi);
            btnAi.classList.toggle(activeCls[3], useAi);
            btnAi.classList.toggle(idleCls[0], !useAi);
            btnAi.classList.toggle(idleCls[1], !useAi);
            btnAi.classList.toggle(idleCls[2], !useAi);
        }
        if (btnManual) {
            btnManual.classList.toggle(activeCls[0], !useAi);
            btnManual.classList.toggle(activeCls[1], !useAi);
            btnManual.classList.toggle(activeCls[2], !useAi);
            btnManual.classList.toggle(activeCls[3], !useAi);
            btnManual.classList.toggle(idleCls[0], useAi);
            btnManual.classList.toggle(idleCls[1], useAi);
            btnManual.classList.toggle(idleCls[2], useAi);
        }

        if (!useAi) {
            setTimeout(() => document.getElementById('ind_indikator_soal')?.focus(), 100);
        }
    }

    function openModalTambahIndikator() {
        document.getElementById('modalIndikatorTitle').innerHTML = '<i class="ri ri-add-circle-line text-primary-600 dark:text-primary-400"></i>Tambah Indikator Kisi-kisi';
        document.getElementById('modalIndikatorTabs')?.classList.remove('hidden');
        document.getElementById('btnSubmitIndikator').innerHTML = '<i class="ri ri-save-line"></i>Simpan';
        document.getElementById('wrapSaveAndAdd').classList.remove('invisible');
        document.getElementById('ind_item_id').value = '';
        document.getElementById('ind_nomor').value = nextDefaultNomor;
        document.getElementById('ind_question_type').value = 'pg';
        document.getElementById('ind_level_kognitif').value = 'C3';
        document.getElementById('ind_tingkat_kesulitan').value = '2';
        document.getElementById('ind_estimated_minutes').value = '5';
        const tpSelect = document.getElementById('ind_tujuan_id');
        if (tpSelect) tpSelect.value = '';
        document.getElementById('ind_materi').value = '';
        document.getElementById('ind_indikator_soal').value = '';
        document.getElementById('ind_catatan').value = '';
        switchModalIndikatorTab('manual');
        Alpine.store('modals').open = '#modalIndikator';
    }

    function editIndikator(idx) {
        const item = itemsRawData[idx];
        if (!item) return;

        document.getElementById('modalIndikatorTitle').innerHTML = `<i class="ri ri-edit-line text-amber-600 dark:text-amber-400"></i>Edit Indikator No. ${escHtml(item.nomor)}`;
        document.getElementById('modalIndikatorTabs')?.classList.add('hidden');
        document.getElementById('btnSubmitIndikator').innerHTML = '<i class="ri ri-save-line"></i>Simpan Perubahan';
        document.getElementById('wrapSaveAndAdd').classList.add('invisible');
        document.getElementById('ind_item_id').value = item.id;
        document.getElementById('ind_nomor').value = item.nomor;
        document.getElementById('ind_question_type').value = item.question_type || 'pg';
        document.getElementById('ind_level_kognitif').value = item.level_kognitif || 'C3';
        document.getElementById('ind_tingkat_kesulitan').value = String(item.tingkat_kesulitan || 2);
        document.getElementById('ind_estimated_minutes').value = item.estimated_minutes || '';
        const tpSelect = document.getElementById('ind_tujuan_id');
        if (tpSelect) tpSelect.value = item.tujuan_pembelajaran_id ? String(item.tujuan_pembelajaran_id) : '';
        document.getElementById('ind_materi').value = item.materi || '';
        document.getElementById('ind_indikator_soal').value = item.indikator_soal || '';
        document.getElementById('ind_catatan').value = item.catatan || '';
        switchModalIndikatorTab('manual');
        Alpine.store('modals').open = '#modalIndikator';
    }

    function filterRows() {
        const search = document.getElementById('filterSearch').value.toLowerCase();
        const jenis = document.getElementById('filterJenis').value.toLowerCase();
        const level = document.getElementById('filterLevel').value.toUpperCase();
        const bankStatus = document.getElementById('filterStatusBank').value.toLowerCase();
        const hasAnyFilter = Boolean(search || jenis || level || bankStatus);
        const btnReset = document.getElementById('btnResetFilter');
        if (btnReset) {
            btnReset.classList.toggle('hidden', !hasAnyFilter);
            btnReset.classList.toggle('inline-flex', hasAnyFilter);
        }

        document.querySelectorAll('#tbodyItems tr.item-row').forEach(row => {
            const text = row.innerText.toLowerCase();
            const rowType = (row.getAttribute('data-type') || '').toLowerCase();
            const rowLevel = (row.getAttribute('data-level') || '').toUpperCase();
            const rowBankStatus = (row.getAttribute('data-bank-status') || '').toLowerCase();

            const matchSearch = !search || text.includes(search);
            const matchJenis = !jenis || rowType === jenis;
            const matchLevel = !level || rowLevel === level;
            const matchBankStatus = !bankStatus || rowBankStatus === bankStatus;

            row.style.display = (matchSearch && matchJenis && matchLevel && matchBankStatus) ? '' : 'none';
        });
    }

    function resetFilter() {
        document.getElementById('filterSearch').value = '';
        document.getElementById('filterJenis').value = '';
        document.getElementById('filterLevel').value = '';
        document.getElementById('filterStatusBank').value = '';
        filterRows();
    }

    function toggleCheckAll(el) {
        document.querySelectorAll('.check-item').forEach(cb => {
            if (cb.closest('tr').style.display !== 'none') cb.checked = el.checked;
        });
        updateCheckedCount();
    }

    function updateCheckedCount() {
        const count = document.querySelectorAll('.check-item:checked').length;
        document.getElementById('countChecked').innerText = count;
        const btn = document.getElementById('btnBulkDelete');
        if (count > 0) {
            btn.classList.remove('hidden');
            btn.classList.add('inline-flex');
        } else {
            btn.classList.add('hidden');
            btn.classList.remove('inline-flex');
        }
    }

    function bulkDeleteItems() {
        const checked = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => parseInt(cb.value));
        if (checked.length === 0) return;

        Swal.fire({
            title: `Hapus ${checked.length} Indikator?`,
            text: 'Indikator terpilih akan dihapus dari kisi-kisi ini.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;
            fetch(`{{ route('cbt.kartu_soal.items.bulk_delete', $kartu->id) }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ids: checked })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) location.reload();
                else Swal.fire('Gagal', data.message || 'Gagal menghapus indikator.', 'error');
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        });
    }

    function openModalDuplikat() {
        filterSemesterDuplikat();
        Alpine.store('modals').open = '#modalDuplikat';
    }

    function filterSemesterDuplikat() {
        const tahun = document.getElementById('dupTahun')?.value;
        const semester = document.getElementById('dupSemester');
        if (!semester) return;
        Array.from(semester.options).forEach(opt => { opt.hidden = opt.dataset.year !== tahun; });
        const terpilih = semester.options[semester.selectedIndex];
        if (!terpilih || terpilih.hidden) {
            const pertama = Array.from(semester.options).find(opt => !opt.hidden);
            if (pertama) semester.value = pertama.value;
        }
    }

    function submitDuplikat(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitDuplikat');
        const asli = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyalin...';

        fetch(`{{ route('cbt.kartu_soal.duplicate', $kartu->id) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: new FormData(document.getElementById('formDuplikat'))
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                btn.disabled = false;
                btn.innerHTML = asli;
                Swal.fire('Gagal', data.message || 'Gagal menduplikasi kisi-kisi.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = asli;
            Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error');
        });
    }

    function cloneItem(itemId) {
        const url = "{{ route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => 'ITEM_ID']) }}".replace('ITEM_ID', itemId);
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ as_template: 1 })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else Swal.fire('Gagal', data.message || 'Gagal menduplikasi indikator.', 'error');
        })
        .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
    }

    function autoReorderItems() {
        Swal.fire({
            title: 'Urutkan per Bentuk Soal?',
            text: 'Indikator dikelompokkan per bentuk lalu dinomori ulang 1..N.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Urutkan',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;
            fetch(`{{ route('cbt.kartu_soal.items.auto_reorder', $kartu->id) }}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) location.reload();
                else Swal.fire('Gagal', data.message || 'Gagal mengurutkan.', 'error');
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        });
    }

    function openModalGenBank(id) {
        document.getElementById('idx_kartu_id').value = id;
        Alpine.store('modals').open = '#modalIndexGenBank';
    }

    function submitIndexGenBank(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitIdxGenBank');
        const asli = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Membuat...';

        fetch(`{{ route('cbt.kartu_soal.generate_bank', $kartu->id) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: new FormData(document.getElementById('formIndexGenBank'))
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = asli;
            if (data.success) {
                Swal.fire({ icon: 'success', title: 'Bank Soal Siap!', text: data.message, timer: 1800, showConfirmButton: false })
                    .then(() => { window.location.href = data.redirect || window.location.href; });
            } else {
                Swal.fire('Gagal', data.message || 'Gagal membuat bank soal.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = asli;
            Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.Alpine) {
            Alpine.effect(() => {
                const open = Alpine.store('modals')?.open;
                if (open === null && perluReloadSaatTutup) {
                    perluReloadSaatTutup = false;
                    location.reload();
                }
            });
        }

        document.querySelectorAll('details.ks-menu').forEach(function (menu) {
            document.addEventListener('click', function (e) {
                if (menu.open && !menu.contains(e.target)) menu.open = false;
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && menu.open) menu.open = false;
            });
        });

        let draggedRow = null;
        const tbody = document.querySelector('.draggable-tbody');
        if (tbody && {{ $isEditable ? 'true' : 'false' }}) {
            tbody.addEventListener('dragstart', function (e) {
                const tr = e.target.closest('tr.draggable-row');
                if (!tr) return;
                draggedRow = tr;
                e.dataTransfer.effectAllowed = 'move';
                tr.classList.add('opacity-40');
            });
            tbody.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                const targetRow = e.target.closest('tr.draggable-row');
                if (targetRow && targetRow !== draggedRow && targetRow.parentNode === tbody) {
                    const rect = targetRow.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    tbody.insertBefore(draggedRow, next && targetRow.nextSibling || targetRow);
                }
            });
            tbody.addEventListener('dragend', function () {
                if (draggedRow) {
                    draggedRow.classList.remove('opacity-40');
                    draggedRow = null;
                }
            });
            tbody.addEventListener('drop', function (e) {
                e.preventDefault();
                const rows = Array.from(tbody.querySelectorAll('tr.draggable-row'));
                const itemsPayload = rows.map((row, idx) => {
                    const newNo = idx + 1;
                    const badge = row.querySelector('td:nth-child(2) span');
                    if (badge) badge.innerHTML = `<i class="ri ri-draggable text-ink-muted/50 group-hover:text-ink-muted"></i>${newNo}`;
                    return { id: parseInt(row.getAttribute('data-id')), nomor: newNo };
                });

                fetch(`{{ route('cbt.kartu_soal.items.reorder', $kartu->id) }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ items: itemsPayload })
                }).catch(() => Swal.fire('Gagal', 'Gagal memperbarui urutan.', 'error'));
            });
        }

        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const apiJson = function (url, method, data) {
            const body = data instanceof FormData ? data : new URLSearchParams(data || {});
            if (!(body instanceof FormData) && !body.has('_token')) body.set('_token', CSRF);
            return fetch(url, {
                method: method,
                body: method === 'GET' ? undefined : body,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF,
                },
                credentials: 'same-origin',
            }).then(res => res.json().catch(() => ({})).then(json => ({ ok: res.ok, status: res.status, json })));
        };

        const byId = id => document.getElementById(id);

        const tpSelect = byId('ind_tujuan_id');
        if (tpSelect) {
            tpSelect.addEventListener('change', function () {
                const opt = this.selectedOptions[0];
                if (!opt || !opt.value) return;
                const materiInput = byId('ind_materi');
                if (materiInput && !materiInput.value.trim() && opt.dataset.materi) {
                    materiInput.value = opt.dataset.materi;
                }
                if (opt.dataset.level) {
                    const lv = opt.dataset.level.toUpperCase();
                    if (['C1','C2','C3','C4','C5','C6'].includes(lv)) {
                        byId('ind_level_kognitif').value = lv;
                    }
                }
            });
        }

        // Generate 1 indikator soal via AI berdasarkan TP yang dipilih di modal
        const btnAiIndikator = byId('btnAiIndikator');
        if (btnAiIndikator) {
            btnAiIndikator.addEventListener('click', function () {
                const tpId = tpSelect ? tpSelect.value : '';
                if (!tpId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pilih TP Terlebih Dahulu',
                        text: 'Silakan pilih Tujuan Pembelajaran (TP) pada dropdown di atas agar AI dapat merumuskan indikator yang sesuai.',
                    });
                    tpSelect?.focus();
                    return;
                }

                const iconEl = byId('btnAiIndikatorIcon');
                const textEl = byId('btnAiIndikatorText');
                btnAiIndikator.disabled = true;
                if (iconEl) iconEl.className = 'ri ri-loader-4-line animate-spin';
                if (textEl) textEl.textContent = 'Merumuskan...';

                apiJson('{{ route('cbt.kartu_soal.generate_indikator_from_tp', $kartu->id) }}', 'POST', {
                    tp_id: tpId,
                    question_type: byId('ind_question_type')?.value || 'pg',
                    level_kognitif: byId('ind_level_kognitif')?.value || 'C3',
                    tingkat_kesulitan: byId('ind_tingkat_kesulitan')?.value || '2',
                    materi: byId('ind_materi')?.value || '',
                }).then(res => {
                    if (res.ok && res.json.success && res.json.data) {
                        const d = res.json.data;
                        byId('ind_indikator_soal').value = d.indikator_soal || '';
                        if (d.materi) byId('ind_materi').value = d.materi;
                        if (d.level_kognitif && ['C1','C2','C3','C4','C5','C6'].includes(d.level_kognitif.toUpperCase())) {
                            byId('ind_level_kognitif').value = d.level_kognitif.toUpperCase();
                        }
                        if (d.question_type) byId('ind_question_type').value = d.question_type;
                        if (d.tingkat_kesulitan) byId('ind_tingkat_kesulitan').value = String(d.tingkat_kesulitan);
                        if (d.estimated_minutes) byId('ind_estimated_minutes').value = d.estimated_minutes;
                        if (d.catatan) byId('ind_catatan').value = d.catatan;
                        byId('ind_indikator_soal').focus();
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: res.json.message || 'Indikator berhasil dibuat AI.',
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Generate AI',
                            text: res.json?.message || 'AI tidak dapat merumuskan indikator saat ini.',
                        });
                    }
                }).catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal menghubungi server untuk generate AI.',
                    });
                }).finally(() => {
                    btnAiIndikator.disabled = false;
                    if (iconEl) iconEl.className = 'ri ri-sparkling-line';
                    if (textEl) textEl.textContent = 'Buat dengan AI';
                });
            });
        }

        byId('formIndikator').addEventListener('submit', function (e) {
            e.preventDefault();
            if ((byId('ind_indikator_soal').value || '').trim() === '') {
                Swal.fire({ icon: 'warning', title: 'Indikator Kosong', text: 'Indikator soal wajib diisi.' });
                return;
            }

            const itemId = (byId('ind_item_id').value || '').trim();
            const isEdit = itemId !== '';
            const saveAndAdd = !isEdit && byId('chkSaveAndAdd')?.checked;
            const targetUrl = isEdit ? updateUrlTemplate.replace('ITEM_ID', itemId) : storeUrl;
            const formData = new FormData(this);
            if (isEdit) formData.append('_method', 'PUT');

            const btn = byId('btnSubmitIndikator');
            const asli = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyimpan...';

            apiJson(targetUrl, 'POST', formData).then(res => {
                btn.disabled = false;
                btn.innerHTML = asli;
                if (res.ok && res.json.success) {
                    if (saveAndAdd) {
                        nextDefaultNomor++;
                        perluReloadSaatTutup = true;
                        byId('ind_nomor').value = nextDefaultNomor;
                        byId('ind_indikator_soal').value = '';
                        byId('ind_catatan').value = '';
                        byId('ind_indikator_soal').focus();
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Tersimpan! Lanjut isi indikator berikutnya.', timer: 1600, showConfirmButton: false });
                    } else {
                        location.reload();
                    }
                } else {
                    const msg = res.json.message || (res.json.errors ? Object.values(res.json.errors).flat().join('\n') : 'Gagal menyimpan indikator.');
                    Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
                }
            }).catch(() => {
                btn.disabled = false;
                btn.innerHTML = asli;
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan sistem.' });
            });
        });

        function tpTerpilihModal() {
            return Array.from(document.querySelectorAll('.modal-tp-check:checked')).map(cb => parseInt(cb.value, 10));
        }
        function tpTerpilihTabel() {
            return Array.from(document.querySelectorAll('.tp-check:checked:not(:disabled)')).map(cb => parseInt(cb.value, 10));
        }
        function sinkronSusunTp() {
            const ringkasan = byId('susunTpRingkasan');
            const totalEl = byId('susunTpTotal');
            if (!ringkasan || !totalEl) return;
            const n = tpTerpilihModal().length;
            const perTp = parseInt((byId('susunTpJumlah') || {}).value, 10) || 0;
            const jenisLabel = byId('susunTpJenis')?.selectedOptions[0]?.textContent || 'PG';
            ringkasan.textContent = n + ' TP terpilih';
            totalEl.textContent = n > 0 && perTp > 0
                ? '→ ' + Math.min(60, n * perTp) + ' indikator (' + jenisLabel + ') akan dibuat.'
                : '→ pilih minimal 1 TP dan atur jumlah soal.';
            const checkAll = byId('modalTpCheckAll');
            const totalCheckbox = document.querySelectorAll('.modal-tp-check').length;
            if (checkAll && totalCheckbox > 0) {
                checkAll.checked = n === totalCheckbox;
            }
        }

        const tpCheckAll = byId('tpCheckAll');
        if (tpCheckAll) {
            tpCheckAll.addEventListener('change', function () {
                document.querySelectorAll('.tp-check:not(:disabled)').forEach(cb => { cb.checked = tpCheckAll.checked; });
            });
        }

        const modalTpCheckAll = byId('modalTpCheckAll');
        if (modalTpCheckAll) {
            modalTpCheckAll.addEventListener('change', function () {
                document.querySelectorAll('.modal-tp-check').forEach(cb => { cb.checked = modalTpCheckAll.checked; });
                sinkronSusunTp();
            });
        }
        document.querySelectorAll('.modal-tp-check').forEach(cb => cb.addEventListener('change', sinkronSusunTp));
        byId('susunTpJumlah')?.addEventListener('input', sinkronSusunTp);
        byId('susunTpJenis')?.addEventListener('change', sinkronSusunTp);
        sinkronSusunTp();

        window.openModalSusunTp = function (syncFromTable = false) {
            if (syncFromTable) {
                const tabelIds = tpTerpilihTabel();
                if (tabelIds.length > 0) {
                    document.querySelectorAll('.modal-tp-check').forEach(cb => {
                        cb.checked = tabelIds.includes(parseInt(cb.value, 10));
                    });
                }
            }
            document.getElementById('modalIndikatorTitle').innerHTML = '<i class="ri ri-add-circle-line text-primary-600 dark:text-primary-400"></i>Tambah Indikator Kisi-kisi';
            document.getElementById('modalIndikatorTabs')?.classList.remove('hidden');
            sinkronSusunTp();
            switchModalIndikatorTab('ai');
            Alpine.store('modals').open = '#modalIndikator';
        };

        window.submitSusunTp = function (e) {
            e.preventDefault();
            const ids = tpTerpilihModal();
            if (ids.length === 0) {
                Swal.fire({ icon: 'warning', title: 'Belum ada TP dipilih', text: 'Centang minimal satu TP terlebih dahulu.' });
                return;
            }
            const perTp = Math.max(1, Math.min(10, parseInt(byId('susunTpJumlah').value, 10) || 2));
            const jenisSoal = byId('susunTpJenis')?.value || 'pg';
            const btn = byId('btnSubmitSusunTp');
            const asli = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Merumuskan AI...';

            const body = new URLSearchParams();
            body.append('_token', CSRF);
            ids.forEach(id => body.append('tp_ids[]', id));
            body.append('jumlah_per_tp', perTp);
            body.append('question_type', jenisSoal);

            apiJson('{{ route('cbt.kartu_soal.generate_items_from_tp', $kartu->id) }}', 'POST', body)
                .then(res => {
                    if (res.ok && res.json.success) {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.json.message, timer: 1600, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        btn.disabled = false;
                        btn.innerHTML = asli;
                        Swal.fire({ icon: 'error', title: 'Gagal', text: res.json.message || 'Gagal menyusun indikator.' });
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.innerHTML = asli;
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan sistem.' });
                });
        };

        window.openModalCakupan = function () {
            Alpine.store('modals').open = '#modalCakupan';
            const body = byId('cakupanBody');
            body.innerHTML = '<div class="py-6 text-center text-ink-muted"><i class="ri ri-loader-4-line mb-1 block animate-spin text-2xl"></i>Menganalisis cakupan TP...</div>';
            apiJson('{{ route('cbt.kartu_soal.validate_coverage', $kartu->id) }}', 'POST').then(res => {
                const d = res.json?.data;
                if (!res.ok || !res.json?.success || !d) {
                    body.innerHTML = '<div class="py-6 text-center text-rose-600 dark:text-rose-400">' + escHtml(res.json?.message || 'Gagal memuat data cakupan.') + '</div>';
                    return;
                }
                const pct = parseFloat(d.coverage_pct || 0);
                const barCls = pct >= 70 ? 'bg-emerald-500' : (pct >= 40 ? 'bg-amber-500' : 'bg-rose-500');
                const chip = (tp, cls) => `<span class="mr-1 mb-1 inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[0.65rem] font-semibold ${cls}"><span class="font-mono">${escHtml(tp.kode || ('#'+tp.id))}</span><span class="max-w-[220px] truncate">${escHtml(String(tp.tujuan || '').substring(0, 60))}</span></span>`;
                let html = `<div class="mb-3"><div class="mb-1 flex justify-between font-bold text-ink-strong"><span>Cakupan TP</span><span>${escHtml(d.coverage_pct)}%</span></div><div class="h-2 w-full overflow-hidden rounded-full bg-surface-muted"><div class="h-full rounded-full ${barCls}" style="width:${Math.min(100, pct)}%"></div></div><div class="mt-1 text-[0.7rem] text-ink-muted">${escHtml(d.covered_count)} tercakup · ${escHtml(d.missing_count)} belum · total ${escHtml(d.total_tp)} TP</div></div>`;
                html += `<div class="mb-2"><div class="mb-1 font-bold text-emerald-700 dark:text-emerald-400">Tercakup (${escHtml(d.covered_count)})</div>${(d.covered || []).map(tp => chip(tp, 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300')).join('') || '<span class="text-ink-muted">Belum ada.</span>'}</div>`;
                html += `<div class="mb-2"><div class="mb-1 font-bold text-amber-700 dark:text-amber-400">Belum tercakup (${escHtml(d.missing_count)})</div>${(d.missing || []).map(tp => chip(tp, 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300')).join('') || '<span class="text-ink-muted">Semua TP sudah tercakup.</span>'}</div>`;
                if (Array.isArray(d.saran_ai) && d.saran_ai.length) {
                    html += `<div class="rounded-lg border border-sky-300 bg-sky-50 p-3 dark:border-sky-800 dark:bg-sky-950/40"><div class="mb-1 font-bold text-sky-800 dark:text-sky-300">Saran Indikator (AI)</div><ul class="list-inside list-disc space-y-1 text-sky-800 dark:text-sky-300">${d.saran_ai.map(s => `<li><span class="font-mono font-bold">${escHtml(s.tp_kode || '')}</span> — ${escHtml(s.saran_indikator || '')}</li>`).join('')}</ul></div>`;
                }
                body.innerHTML = html;
            }).catch(() => { body.innerHTML = '<div class="py-6 text-center text-rose-600 dark:text-rose-400">Terjadi kesalahan sistem.</div>'; });
        };
    });

    function hapusItem(itemId) {
        Swal.fire({
            title: 'Hapus Indikator?',
            text: 'Indikator ini akan dihapus dari kisi-kisi.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;
            fetch('{{ url('cbt/kartu-soal/' . $kartu->id . '/items') }}/' + encodeURIComponent(itemId), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                credentials: 'same-origin',
            })
            .then(r => r.json().catch(() => ({})).then(json => ({ ok: r.ok, json })))
            .then(res => {
                if (res.ok && res.json.success) location.reload();
                else Swal.fire({ icon: 'error', text: res.json.message || 'Gagal menghapus indikator.' });
            })
            .catch(() => Swal.fire({ icon: 'error', text: 'Terjadi kesalahan sistem.' }));
        });
    }

    function postKartu(url, okTitle, okIcon) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            credentials: 'same-origin',
        })
        .then(r => r.json().catch(() => ({})).then(json => ({ ok: r.ok, json })))
        .then(res => {
            if (res.ok && res.json.success) {
                Swal.fire(okTitle, res.json.message, okIcon).then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.json.message || 'Terjadi kesalahan.', 'error');
            }
        })
        .catch(() => Swal.fire('Gagal', 'Terjadi kesalahan sistem.', 'error'));
    }

    function submitReview() {
        Swal.fire({
            title: 'Ajukan Review?',
            text: 'Kisi-kisi akan diajukan ke Admin/Panitia untuk divalidasi.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Ajukan',
            cancelButtonText: 'Batal'
        }).then(r => { if (r.isConfirmed) postKartu('{{ route('cbt.kartu_soal.submit', $kartu->id) }}', 'Diajukan', 'success'); });
    }

    function approveKartu() {
        Swal.fire({
            title: 'Setujui Kisi-kisi?',
            text: 'Kisi-kisi siap digunakan untuk membuat Bank Soal.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#059669',
            confirmButtonText: 'Ya, Setujui',
            cancelButtonText: 'Batal'
        }).then(r => { if (r.isConfirmed) postKartu('{{ route('cbt.kartu_soal.approve', $kartu->id) }}', 'Disetujui', 'success'); });
    }

    function revisiKartu() {
        Swal.fire({
            title: 'Minta Revisi Kisi-kisi',
            input: 'textarea',
            inputLabel: 'Catatan Revisi untuk Guru',
            inputPlaceholder: 'Tuliskan indikator yang perlu diperbaiki...',
            inputAttributes: { required: 'required' },
            showCancelButton: true,
            confirmButtonColor: '#d97706',
            confirmButtonText: 'Kirim Revisi',
            cancelButtonText: 'Batal',
            preConfirm: val => { if (!val) Swal.showValidationMessage('Catatan revisi wajib diisi!'); return val; }
        }).then(result => {
            if (!result.isConfirmed) return;
            fetch('{{ route('cbt.kartu_soal.return_revision', $kartu->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new URLSearchParams({ catatan: result.value }),
                credentials: 'same-origin',
            })
            .then(r => r.json().catch(() => ({})).then(json => ({ ok: r.ok, json })))
            .then(res => {
                if (res.ok && res.json.success) Swal.fire('Dikembalikan', res.json.message, 'warning').then(() => location.reload());
                else Swal.fire('Gagal', res.json.message || 'Gagal mengirim revisi.', 'error');
            })
            .catch(() => Swal.fire('Gagal', 'Terjadi kesalahan sistem.', 'error'));
        });
    }

    function tolakKartu() {
        Swal.fire({
            title: 'Tolak Kisi-kisi?',
            input: 'textarea',
            inputLabel: 'Catatan Penolakan untuk Penyusun',
            inputPlaceholder: 'Tuliskan alasan kartu soal ditolak...',
            inputAttributes: { required: 'required' },
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Tolak Kartu',
            cancelButtonText: 'Batal',
            preConfirm: val => { if (!val) Swal.showValidationMessage('Catatan penolakan wajib diisi!'); return val; }
        }).then(result => {
            if (!result.isConfirmed) return;
            fetch('{{ route('cbt.kartu_soal.reject', $kartu->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new URLSearchParams({ catatan: result.value }),
                credentials: 'same-origin',
            })
            .then(r => r.json().catch(() => ({})).then(json => ({ ok: r.ok, json })))
            .then(res => {
                if (res.ok && res.json.success) Swal.fire('Ditolak', res.json.message, 'warning').then(() => location.reload());
                else Swal.fire('Gagal', res.json.message || 'Gagal menolak kartu.', 'error');
            })
            .catch(() => Swal.fire('Gagal', 'Terjadi kesalahan sistem.', 'error'));
        });
    }

    function cancelApprovalKartu() {
        Swal.fire({
            title: 'Batalkan Persetujuan?',
            text: 'Status kartu soal akan dikembalikan ke Draft sehingga indikator dapat diubah kembali.',
            input: 'textarea',
            inputLabel: 'Alasan / Catatan (opsional)',
            inputPlaceholder: 'Tuliskan alasan pembatalan persetujuan...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Ya, Batalkan Persetujuan',
            cancelButtonText: 'Batal',
        }).then(result => {
            if (!result.isConfirmed) return;
            fetch('{{ route('cbt.kartu_soal.cancel_approval', $kartu->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new URLSearchParams({ catatan: result.value || '' }),
                credentials: 'same-origin',
            })
            .then(r => r.json().catch(() => ({})).then(json => ({ ok: r.ok, json })))
            .then(res => {
                if (res.ok && res.json.success) {
                    Swal.fire('Dibatalkan', res.json.message || 'Persetujuan kartu soal berhasil dibatalkan.', 'success')
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.json.message || 'Gagal membatalkan persetujuan.', 'error');
                }
            })
            .catch(() => Swal.fire('Gagal', 'Terjadi kesalahan sistem.', 'error'));
        });
    }
</script>
@endpush
