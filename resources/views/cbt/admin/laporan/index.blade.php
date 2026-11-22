@extends('layouts.cbt_admin')

@section('title', 'Arsip Laporan Pelaksanaan Ujian')
@section('page-title', 'Arsip Laporan')
@section('page-icon', 'bi-file-earmark-pdf-fill')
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
        \App\Models\ExamOfficialReport::STATUS_CHECKING => 'border-amber-300 bg-amber-50 text-amber-700',
        \App\Models\ExamOfficialReport::STATUS_APPROVED => 'border-emerald-300 bg-emerald-50 text-emerald-700',
        \App\Models\ExamOfficialReport::STATUS_CORRECTION => 'border-red-300 bg-red-50 text-red-700',
    ];
    $badgeDefault = 'border-slate-300 bg-slate-100 text-slate-600';

    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $inpSm = 'w-full rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $lbl = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-3 py-1.5 text-white shadow-xs hover:opacity-90 focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-slate-400';
    $btnSoft = $btnBase.' border border-primary/40 bg-surface px-3 py-1.5 text-primary hover:bg-primary/5 focus-visible:ring-primary';
    $btnDanger = $btnBase.' bg-red-600 px-3 py-1.5 text-white shadow-xs hover:bg-red-700 focus-visible:ring-red-500';
    $iconBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[0.7rem] font-semibold';
    $modalOverlay = 'fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-slate-50/90 dark:bg-slate-850/90 px-5 py-3';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition';
    $modalBody = 'p-5';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-slate-50/70 dark:bg-slate-850/70 px-4 py-3';
@endphp

<div x-data="laporanArsip()">

<div class="mb-3 flex flex-wrap items-center justify-between gap-2">
    <div class="text-xs text-slate-500">
        <i class="bi bi-info-circle mr-1"></i>
        Periode aktif: <strong class="text-slate-800">{{ $periode }}</strong>.
        @unless($actor->hasRole(['admin', 'panitia']))
            Anda melihat laporan milik sendiri.
        @else
            Anda melihat seluruh laporan yang diarsipkan.
        @endunless
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('cbt.laporan.harian') }}" class="{{ $btnSoft }}">
            <i class="bi bi-calendar-day"></i> Laporan Harian
        </a>
        <button type="button" @click="paktaOpen=true" class="{{ $btnGhost }}">
            <i class="bi bi-file-person"></i> Pakta Integritas
        </button>
        <button type="button" @click="baOpen=true; loadJadwal()" class="{{ $btnPrimary }}">
            <i class="bi bi-clipboard2-pulse"></i> Berita Acara
        </button>
        <button type="button" @click="uploadOpen=true" class="{{ $btnGhost }}">
            <i class="bi bi-upload"></i> Unggah Laporan
        </button>
    </div>
</div>

@if($pakta)
    <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800">
        <i class="bi bi-shield-check text-sky-600"></i>
        <span>
            Pakta Integritas Anda pada periode ini sudah tercatat
            (<a href="{{ route('cbt.laporan.cetak', $pakta->id) }}" class="font-bold underline">#{{ $pakta->id }}</a>)
            dengan status
            <span class="{{ $badgePill }} {{ $statusClass[$pakta->status] ?? $badgeDefault }}">{{ $statusLabel[$pakta->status] ?? '-' }}</span>
        </span>
    </div>
@endif

{{-- ── Filter ───────────────────────────────────────────────────────────────── --}}
<x-admin::card class="mb-5 overflow-hidden" padding="p-0">
<form method="GET" action="{{ route('cbt.laporan.index') }}">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100">
            <i class="bi bi-funnel text-primary"></i>Filter Arsip Laporan
        </h6>
    </div>
    <div class="bg-slate-50/70 dark:bg-slate-850/70 p-4">
        <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-[220px] flex-1">
                <label class="{{ $lbl }}" for="filter_q">Cari judul</label>
                <input type="search" id="filter_q" name="q" class="{{ $inp }}"
                       value="{{ request('q') }}" placeholder="judul laporan">
            </div>
            <div class="w-[190px]">
                <label class="{{ $lbl }}" for="filter_type">Jenis laporan</label>
                <select id="filter_type" name="document_type" class="{{ $inp }}">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(request('document_type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-[160px]">
                <label class="{{ $lbl }}" for="filter_status">Status</label>
                <select id="filter_status" name="status" class="{{ $inp }}">
                    <option value="">Semua status</option>
                    @foreach ($statusLabel as $value => $label)
                        <option value="{{ $value }}" @selected((string) request('status') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-[170px]">
                <label class="{{ $lbl }}" for="filter_date">Tanggal ujian</label>
                <input type="date" id="filter_date" name="tanggal" class="{{ $inp }}" value="{{ request('tanggal') }}">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-funnel"></i> Terapkan</button>
                <a href="{{ route('cbt.laporan.index') }}" class="text-xs font-semibold text-slate-500 underline hover:text-slate-800 dark:hover:text-slate-200">Bersihkan</a>
            </div>
        </div>
    </div>
</form>
</x-admin::card>

{{-- ── Tabel arsip ──────────────────────────────────────────────────────────── --}}
<x-admin::card class="overflow-hidden mb-5" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100">
            <i class="bi bi-archive text-primary"></i>Daftar Laporan
            <span class="inline-flex items-center rounded-full border border-line bg-surface px-2 py-0.5 text-[0.7rem] font-bold text-slate-600 dark:text-slate-400">{{ $reports->count() }}</span>
        </h6>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[28%] px-4 py-2.5 text-left font-semibold">Judul</th>
                    <th class="w-[13%] px-3 py-2.5 text-left font-semibold">Jenis</th>
                    <th class="w-[18%] px-3 py-2.5 text-left font-semibold">Jadwal / Ruang / Sesi</th>
                    <th class="w-[10%] px-3 py-2.5 text-left font-semibold">Tanggal</th>
                    <th class="w-[12%] px-3 py-2.5 text-left font-semibold">Diunggah oleh</th>
                    <th class="w-[9%] px-3 py-2.5 text-left font-semibold">Status</th>
                    <th class="w-[10%] px-4 py-2.5 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($reports as $r)
                    <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-800">{{ $r->title }}</div>
                            @if($r->description)
                                <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($r->description, 90) }}</div>
                            @endif
                            @if($r->status === \App\Models\ExamOfficialReport::STATUS_CORRECTION && $r->correction_reason)
                                <div class="mt-1 text-xs text-red-600">
                                    <i class="bi bi-exclamation-triangle"></i> {{ \Illuminate\Support\Str::limit($r->correction_reason, 120) }}
                                </div>
                            @endif
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                @if($r->attachment_path)
                                    <a class="{{ $badgePill }} border-slate-300 bg-slate-100 text-slate-600 no-underline hover:bg-slate-200" href="{{ asset($r->attachment_path) }}" target="_blank" rel="noopener">
                                        <i class="bi bi-paperclip"></i> berkas
                                    </a>
                                @endif
                                @if(count($r->photos()) > 0)
                                    <span class="{{ $badgePill }} {{ $badgeDefault }}">{{ count($r->photos()) }} foto</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            <span class="{{ $badgePill }} {{ $badgeDefault }}">{{ $r->document_type }}</span>
                        </td>
                        <td class="px-3 py-3 text-xs">
                            {{ $r->schedule?->title ?? '—' }}
                            @if($r->examRoom || $r->examSession)
                                <div class="text-slate-500">{{ $r->examRoom?->name ?? '-' }} / {{ $r->examSession?->name ?? '-' }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-xs">{{ $r->exam_date?->format('d/m/Y') ?? $r->created_at?->format('d/m/Y') }}</td>
                        <td class="px-3 py-3 text-xs">{{ $r->uploader?->name ?? '—' }}</td>
                        <td class="px-3 py-3">
                            <span class="{{ $badgePill }} {{ $statusClass[$r->status] ?? $badgeDefault }}">
                                {{ $statusLabel[$r->status] ?? 'Penelaahan' }}
                            </span>
                            @if($r->approver)
                                <div class="mt-1 text-[0.7rem] text-slate-500">{{ $r->approver->name }} · {{ $r->approved_at?->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1" role="group" aria-label="Aksi laporan">
                                @if($r->content)
                                    <a class="{{ $iconBtn }} border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400" target="_blank" rel="noopener"
                                       href="{{ route('cbt.laporan.cetak', $r->id) }}" title="Cetak laporan">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                @endif
                                <a class="{{ $iconBtn }} border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400" target="_blank" rel="noopener"
                                   href="{{ route('cbt.laporan.show', $r->id) }}" title="Detail laporan">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if($r->document_type === \App\Models\ExamOfficialReport::TYPE_BERITA_ACARA && $r->isEditableBy($actor))
                                    <button type="button" class="{{ $iconBtn }} border-primary-500/40 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" title="Ubah berita acara"
                                            @click="editBeritaAcara({{ $r->id }})">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                @endif
                                @if($r->document_type === \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS && $r->isEditableBy($actor))
                                    <button type="button" class="{{ $iconBtn }} border-primary-500/40 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" title="Ubah pakta integritas"
                                            @click="editPakta({{ $r->id }})">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                @endif
                                @if($canApprove && $r->status !== \App\Models\ExamOfficialReport::STATUS_APPROVED)
                                    <button type="button" class="{{ $iconBtn }} border-emerald-300 text-emerald-700 hover:bg-emerald-600 hover:text-white focus-visible:ring-emerald-400" title="Setujui laporan"
                                            @click="approve({{ $r->id }})">
                                        <i class="bi bi-check2-circle"></i>
                                    </button>
                                    <button type="button" class="{{ $iconBtn }} border-red-300 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400" title="Kembalikan untuk perbaikan"
                                            @click="openReject({{ $r->id }}, '{{ $r->title }}')">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                @endif
                                @if($r->isDeletableBy($actor))
                                    <button type="button" class="{{ $iconBtn }} border-red-300 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400" title="Hapus laporan"
                                            @click="hapus({{ $r->id }}, '{{ $r->title }}')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="py-10 text-center text-slate-500">
                                <i class="bi bi-inbox mb-2 block text-3xl text-slate-300"></i>
                                <p class="font-semibold text-slate-700">Belum ada laporan tersimpan</p>
                                <p class="text-sm">Tidak ada laporan yang cocok dengan filter ini.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

{{-- ── Modal Unggah Laporan ─────────────────────────────────────────────────── --}}
<div x-show="uploadOpen" x-cloak class="{{ $modalOverlay }}">
    <div @click.away="uploadOpen=false" class="{{ $modalPanel }} max-w-[520px]">
        <div class="{{ $modalHead }}">
            <h4 class="{{ $modalTitle }}">
                <i class="bi bi-upload text-primary-600"></i> Unggah Laporan
            </h4>
            <button type="button" @click="uploadOpen=false" class="{{ $modalClose }}" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form @submit.prevent="submitUpload()">
            <div class="{{ $modalBody }}">
                <div class="mb-3">
                    <label class="{{ $lbl }}" for="upload_judul">Judul <span class="text-red-600">*</span></label>
                    <input type="text" id="upload_judul" class="{{ $inp }}" x-model="upload.judul" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="{{ $lbl }}" for="upload_type">Jenis laporan</label>
                    <select id="upload_type" class="{{ $inp }}" x-model="upload.document_type">
                        @foreach (collect($types)->reject(fn ($t) => in_array($t, [\App\Models\ExamOfficialReport::TYPE_BERITA_ACARA, \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS], true)) as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="{{ $lbl }}" for="upload_ket">Keterangan</label>
                    <textarea id="upload_ket" class="{{ $inp }}" rows="3" x-model="upload.keterangan"></textarea>
                </div>
                <div>
                    <label class="{{ $lbl }}" for="upload_file">Berkas PDF <span class="text-red-600">*</span></label>
                    <input type="file" id="upload_file" class="{{ $inp }}" accept="application/pdf"
                           @change="upload.file = $event.target.files[0]" required>
                    <p class="mt-1 text-[0.7rem] text-slate-500">Maksimal 5 MB, format PDF.</p>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="uploadOpen=false">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" :disabled="loading">
                    <span x-show="loading" class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Berita Acara ───────────────────────────────────────────────────── --}}
<div x-show="baOpen" x-cloak class="{{ $modalOverlay }}">
    <div @click.away="baOpen=false" class="{{ $modalPanel }} max-h-[92vh] max-w-[860px] overflow-y-auto">
        <div class="{{ $modalHead }}">
            <h4 class="{{ $modalTitle }}">
                <i class="bi bi-clipboard2-pulse text-primary-600"></i>
                <span x-text="ba.id ? 'Ubah Berita Acara #' + ba.id : 'Berita Acara Pelaksanaan Ujian'"></span>
            </h4>
            <button type="button" @click="baOpen=false" class="{{ $modalClose }}" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form @submit.prevent="submitBeritaAcara()">
            <div class="{{ $modalBody }}">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="ba_tanggal">Tanggal ujian <span class="text-red-600">*</span></label>
                        <input type="date" id="ba_tanggal" class="{{ $inp }}" x-model="ba.tanggal"
                               @change="pilihTanggal()" required>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="ba_jadwal">Mata pelajaran / jadwal <span class="text-red-600">*</span></label>
                        <select id="ba_jadwal" class="{{ $inp }}" x-model="ba.schedule_id" @change="pilihJadwal()" required>
                            <option value="">— Pilih jadwal —</option>
                            <template x-for="j in jadwal" :key="j.schedule_id">
                                <option :value="j.schedule_id" x-text="`${j.subject || j.title} (${j.start_time}–${j.end_time})`"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-[0.7rem] text-slate-500" x-show="jadwal.length === 0 && ba.tanggal">
                            Tidak ada jadwal aktif pada tanggal ini.
                        </p>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="ba_pair">Ruang &amp; sesi <span class="text-red-600">*</span></label>
                        <select id="ba_pair" class="{{ $inp }}" x-model="ba.pair" @change="pilihPair()" required>
                            <option value="">— Pilih ruang &amp; sesi —</option>
                            <template x-for="p in pairs" :key="`${p.room_id}-${p.session_id}`">
                                <option :value="`${p.room_id}-${p.session_id}`"
                                        x-text="p.room_name + ' / ' + p.session_name + (p.existing_report_id ? ' (sudah ada)' : '')"></option>
                            </template>
                        </select>
                    </div>

                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $lbl }}" for="ba_mulai">Jam mulai</label>
                        <input type="time" id="ba_mulai" class="{{ $inp }}" x-model="ba.start_time">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $lbl }}" for="ba_selesai">Jam selesai</label>
                        <input type="time" id="ba_selesai" class="{{ $inp }}" x-model="ba.end_time">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $lbl }}" for="ba_pengawas">Nama pengawas ruang</label>
                        <input type="text" id="ba_pengawas" class="{{ $inp }}" x-model="ba.proctor_name"
                               placeholder="otomatis dari penugasan">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="{{ $lbl }}" for="ba_nip">NIP koordinator</label>
                        <input type="text" id="ba_nip" class="{{ $inp }}" x-model="ba.supervisor_nip">
                    </div>

                    <div class="col-span-12">
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <label class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-600" for="ba_cari">
                                Peserta hadir pada sesi ini
                                <span class="{{ $badgePill }} {{ $badgeDefault }}" x-text="`${roster.length} terdaftar`"></span>
                            </label>
                            <input type="search" id="ba_cari" class="{{ $inpSm }} w-[200px]" 
                                   x-model="ba.cari" placeholder="cari nama / nomor peserta">
                        </div>
                        <div class="max-h-[260px] overflow-y-auto rounded-lg border border-slate-200">
                            <table class="w-full border-collapse text-sm">
                                <thead class="sticky top-0 z-[1] bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="w-[20%] px-3 py-2 text-left font-bold">No. Peserta</th>
                                        <th class="px-3 py-2 text-left font-bold">Nama</th>
                                        <th class="w-[16%] px-3 py-2 text-left font-bold">Kelas</th>
                                        <th class="w-[10%] px-3 py-2 text-center font-bold">Status</th>
                                        <th class="w-[20%] px-3 py-2 text-left font-bold">Alasan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="s in rosterFiltered" :key="s.student_id">
                                        <tr class="align-middle">
                                            <td class="px-3 py-1.5 text-xs" x-text="s.participant_number || s.nis || '-'"></td>
                                            <td class="px-3 py-1.5 text-xs" x-text="s.name"></td>
                                            <td class="px-3 py-1.5 text-xs" x-text="s.class_name || '-'"></td>
                                            <td class="px-3 py-1.5 text-center">
                                                <input class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" type="checkbox" role="switch"
                                                       :checked="absensi[s.student_id]"
                                                       @change="toggleAbsen(s.student_id, $event.target.checked)"
                                                       aria-label="Tandai tidak hadir">
                                            </td>
                                            <td class="px-3 py-1.5">
                                                <select class="{{ $inpSm }}" x-show="absensi[s.student_id]"
                                                        x-model="alasan[s.student_id]" aria-label="Alasan tidak hadir">
                                                    @foreach ($reasons as $reason)
                                                        <option value="{{ $reason }}">{{ $reason }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" x-show="alasan[s.student_id] === 'Lainnya'"
                                                       class="{{ $inpSm }} mt-1" x-model="catatan[s.student_id]"
                                                       placeholder="rinci alasan" aria-label="Rincian alasan">
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="roster.length === 0">
                                        <td colspan="5" class="px-3 py-4 text-center text-xs text-slate-500">
                                            Pilih tanggal, jadwal, lalu ruang &amp; sesi untuk memuat daftar peserta.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Hadir <strong x-text="jumlahHadir"></strong> · Tidak hadir <strong x-text="jumlahAbsen"></strong>
                            dari <strong x-text="roster.length">0</strong> peserta. Angka ini dihitung ulang di server.
                        </p>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="ba_kendala">Kendala pelaksanaan</label>
                        <textarea id="ba_kendala" class="{{ $inp }}" rows="2" x-model="ba.obstacles"
                                  placeholder="mis. listrik padam, jaringan lambat"></textarea>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="ba_solusi">Solusi / tindak lanjut</label>
                        <textarea id="ba_solusi" class="{{ $inp }}" rows="2" x-model="ba.solutions"></textarea>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="ba_pengawas_list">Pengawas bertugas (opsional)</label>
                        <input type="text" id="ba_pengawas_list" class="{{ $inp }}" x-model="ba.supervisorsText"
                               placeholder="Nama — NIP; Nama — NIP">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="ba_foto">Dokumentasi foto (maks 3, masing-masing 5 MB)</label>
                        <input type="file" id="ba_foto" class="{{ $inp }}" accept="image/*" multiple
                               @change="ba.foto = Array.from($event.target.files).slice(0, 3)">
                        <p class="mt-1 text-[0.7rem] text-slate-500" x-show="ba.foto.length">
                            <span x-text="ba.foto.map(f => f.name).join(', ')"></span>
                        </p>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="baOpen=false">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" :disabled="loading || !ba.pair">
                    <span x-show="loading" class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Simpan Berita Acara
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Pakta Integritas ───────────────────────────────────────────────── --}}
<div x-show="paktaOpen" x-cloak class="{{ $modalOverlay }}">
    <div @click.away="paktaOpen=false" class="{{ $modalPanel }} max-h-[92vh] max-w-[640px] overflow-y-auto">
        <div class="{{ $modalHead }}">
            <h4 class="{{ $modalTitle }}">
                <i class="bi bi-file-person text-primary-600"></i>
                <span x-text="pakta.id ? 'Ubah Pakta Integritas #' + pakta.id : 'Pakta Integritas'"></span>
            </h4>
            <button type="button" @click="paktaOpen=false" class="{{ $modalClose }}" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form @submit.prevent="submitPakta()">
            <div class="{{ $modalBody }}">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-8">
                        <label class="{{ $lbl }}" for="pakta_nama">Nama lengkap <span class="text-red-600">*</span></label>
                        <input type="text" id="pakta_nama" class="{{ $inp }}" x-model="pakta.nama" required>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}" for="pakta_nip">NIP</label>
                        <input type="text" id="pakta_nip" class="{{ $inp }}" x-model="pakta.nip">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_jabatan">Jabatan</label>
                        <input type="text" id="pakta_jabatan" class="{{ $inp }}" x-model="pakta.jabatan">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_instansi">Instansi</label>
                        <input type="text" id="pakta_instansi" class="{{ $inp }}" x-model="pakta.instansi">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_hp">No. HP</label>
                        <input type="text" id="pakta_hp" class="{{ $inp }}" x-model="pakta.no_hp">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_email">Email</label>
                        <input type="email" id="pakta_email" class="{{ $inp }}" x-model="pakta.email">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_provinsi">Provinsi</label>
                        <input type="text" id="pakta_provinsi" class="{{ $inp }}" x-model="pakta.provinsi">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_kota">Kota/Kabupaten</label>
                        <input type="text" id="pakta_kota" class="{{ $inp }}" x-model="pakta.kota">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_tempat">Tempat</label>
                        <input type="text" id="pakta_tempat" class="{{ $inp }}" x-model="pakta.tempat">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}" for="pakta_tanggal">Tanggal pelaksanaan <span class="text-red-600">*</span></label>
                        <input type="date" id="pakta_tanggal" class="{{ $inp }}" x-model="pakta.tanggal_pelaksanaan" required>
                    </div>
                    <div class="col-span-12 text-xs text-slate-500">
                        Satu paket Pakta Integritas per periode ({{ $periode }}). Isi bertanda * wajib diisi.
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="paktaOpen=false">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" :disabled="loading">
                    <span x-show="loading" class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Simpan Pakta
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Kembalikan Laporan ─────────────────────────────────────────────── --}}
<div x-show="rejectOpen" x-cloak class="{{ $modalOverlay }}">
    <div @click.away="rejectOpen=false" class="{{ $modalPanel }} max-w-[480px]">
        <div class="{{ $modalHead }}">
            <h4 class="{{ $modalTitle }}">
                <i class="bi bi-x-circle text-red-600"></i> Kembalikan Laporan
            </h4>
            <button type="button" @click="rejectOpen=false" class="{{ $modalClose }}" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form @submit.prevent="submitReject()">
            <div class="{{ $modalBody }}">
                <p class="mb-2 text-xs text-slate-500">
                    Laporan <strong class="text-slate-700" x-text="reject.title"></strong> dikembalikan ke pengunggah untuk diperbaiki.
                </p>
                <label class="{{ $lbl }}" for="reject_alasan">Alasan perbaikan <span class="text-red-600">*</span></label>
                <textarea id="reject_alasan" class="{{ $inp }}" rows="3" x-model="reject.alasan" required maxlength="1000"></textarea>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="rejectOpen=false">Batal</button>
                <button type="submit" class="{{ $btnDanger }}" :disabled="loading">Kembalikan</button>
            </div>
        </form>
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
const laporanUrl = (key, id = null) =>
    LAPORAN_EP[key].replace('__S__', id).replace('__ID__', id);

function laporanArsip() {
    return {
        loading: false,
        uploadOpen: false,
        baOpen: false,
        paktaOpen: false,
        rejectOpen: false,

        upload: { judul: '', document_type: 'Laporan Pelaksanaan', keterangan: '', file: null },

        jadwal: [],
        pairs: [],
        roster: [],
        absensi: {},
        alasan: {},
        catatan: {},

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

        async loadJadwal() {
            this.ba.tanggal = this.ba.tanggal || new Date().toISOString().slice(0, 10);
            await this.pilihTanggal();
        },

        async pilihTanggal() {
            this.jadwal = [];
            this.pairs = [];
            this.roster = [];
            this.ba.schedule_id = '';
            if (!this.ba.tanggal) return;

            const d = await this.getJson(`${laporanUrl("jadwal")}?tanggal=${this.ba.tanggal}`);
            this.jadwal = d?.data ?? [];
        },

        async pilihJadwal() {
            this.pairs = [];
            this.roster = [];
            this.ba.pair = '';
            if (!this.ba.schedule_id) return;

            const url = `${laporanUrl("ruangSesi", this.ba.schedule_id)}?tanggal=${this.ba.tanggal}`;
            const d = await this.getJson(url);
            this.pairs = d?.data ?? [];
        },

        async pilihPair() {
            this.roster = [];
            this.absensi = {};
            this.alasan = {};
            this.catatan = {};
            if (!this.ba.pair) return;

            const [room_id, session_id] = this.ba.pair.split('-');
            const d = await this.getJson(
                `${laporanUrl("roster")}?schedule_id=${this.ba.schedule_id}&room_id=${room_id}&session_id=${session_id}`
            );
            this.roster = d?.data ?? [];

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
                    existing_report_id: r.id,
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
