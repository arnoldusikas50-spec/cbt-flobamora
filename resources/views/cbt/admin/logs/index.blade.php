@extends('layouts.cbt_admin')

@section('title', 'Log Aktivitas & Audit Trail')
@section('page-title', 'Log Aktivitas & Audit Trail')
@section('page-icon', 'bi-clock-history')
@section('page-subtitle', 'Rekam jejak otentikasi, aktivitas ujian siswa, pelanggaran integritas, dan aksi proktor')

@section('page-actions')
    @if(auth()->user()?->hasRole(['admin', 'panitia']))
        <div class="inline-flex items-center gap-2">
            {{-- ── Bulk Delete ── --}}
            <button type="button" @click="$store.logManager.hapusTerpilih()" x-show="$store.logManager.selectedIds.length > 0" x-cloak
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold shadow-sm hover:bg-red-700 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                    style="border-radius: 8px;">
                <i class="bi bi-trash-fill"></i>
                Hapus (<span x-text="$store.logManager.selectedIds.length"></span>) Terpilih
            </button>

            <button type="button" @click="$store.logManager.modalClearOpen = true"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-600 text-xs font-semibold hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                    style="border-radius: 8px;"
                    title="Kosongkan log berdasarkan rentang hari">
                <i class="bi bi-trash3"></i>
                <span>Kosongkan Log</span>
            </button>
        </div>
    @endif
@endsection

@section('styles')
<style>
    .avatar-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.82rem;
        color: white;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        border: 2px solid white;
        flex-shrink: 0;
    }
    .form-check-input-clean {
        width: 16px;
        height: 16px;
        margin: 0 !important;
        cursor: pointer;
        accent-color: var(--cbt-blue-light, #2563eb);
        border: 1.5px solid #cbd5e1;
        border-radius: 4px;
        display: inline-block;
        vertical-align: middle;
    }
    .form-check-input-clean:focus {
        outline: 2px solid rgba(37, 99, 235, 0.3);
        outline-offset: 1px;
    }
    .btn-icon-subtle {
        width: 29px;
        height: 29px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        transition: all 0.15s ease;
        background: #ffffff;
        cursor: pointer;
    }
    .btn-icon-subtle:hover {
        transform: translateY(-1px);
    }
</style>
@endsection

@section('content')
<div>

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Filter Toolbar ── --}}
<x-admin::card class="mb-4 border-0 shadow-sm" style="border-radius: 12px;">
    <div class="p-3">
        <form method="GET" action="{{ route('cbt.admin.logs.index') }}"
              class="flex flex-wrap items-center justify-between gap-3">

            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[280px]">
                {{-- ── Filter Peran ── --}}
                <div class="relative min-w-[140px]">
                    <select name="user_group" class="w-full h-[34px] text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">Semua Peran</option>
                        <option value="1" {{ ($userGroup ?? '') === '1' ? 'selected':'' }}>Admin / Panitia</option>
                        <option value="2" {{ ($userGroup ?? '') === '2' ? 'selected':'' }}>Guru Pengampu</option>
                        <option value="3" {{ ($userGroup ?? '') === '3' ? 'selected':'' }}>Siswa Peserta</option>
                    </select>
                </div>

                {{-- ── Filter Kategori ── --}}
                <div class="relative min-w-[150px]">
                    <select name="event_type" class="w-full h-[34px] text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                        <option value="">Semua Kategori</option>
                        <option value="auth"      {{ $eventType==='auth'      ? 'selected':'' }}>Login / Logout</option>
                        <option value="exam"      {{ $eventType==='exam'      ? 'selected':'' }}>Aktivitas Ujian</option>
                        <option value="proctor"   {{ $eventType==='proctor'   ? 'selected':'' }}>Aksi Proktor</option>
                        <option value="violation" {{ $eventType==='violation' ? 'selected':'' }}>Pelanggaran</option>
                    </select>
                </div>

                {{-- ── Filter Tanggal ── --}}
                <div class="relative">
                    <input type="date" name="date" value="{{ $date }}"
                           class="w-full h-[34px] text-xs rounded-lg border border-slate-300 bg-white shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" title="Filter Tanggal Kejadian">
                </div>

                {{-- ── Input Pencarian ── --}}
                <div class="relative flex-1 min-w-[190px] max-w-[300px]">
                    <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Cari nama, event, NIS, IP…"
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-slate-300 bg-white shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                </div>

                <x-admin::button variant="primary" size="sm" icon="bi bi-funnel" type="submit" class="h-[34px] px-3.5">Filter</x-admin::button>

                @if ($search || $eventType || $date || ($userGroup ?? false))
                    <x-admin::button variant="outline" size="sm" icon="bi bi-x-circle" href="{{ route('cbt.admin.logs.index') }}" class="h-[34px]" title="Reset filter">Reset</x-admin::button>
                @endif
            </div>

            {{-- ── Ringkasan Jumlah Data ── --}}
            <div class="text-xs text-slate-500 font-medium shrink-0 flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-600">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Total: <strong class="text-slate-800 font-bold">{{ number_format($logs->total()) }}</strong> aktivitas</span>
                </span>
            </div>
        </form>
    </div>
</x-admin::card>

{{-- ── Log Table ── --}}
<x-admin::card class="mb-4 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
    <div class="bg-slate-50/80 border-b border-slate-200/80 py-3 px-4 flex justify-between items-center">
        <h4 class="card-title text-sm mb-0 flex items-center font-bold text-slate-800">
            <i class="bi bi-journal-text me-2 text-primary"></i> Daftar Rekaman Audit Trail
        </h4>
        <span class="text-slate-500 text-xs font-medium">
            Menampilkan <strong class="text-slate-700">{{ number_format($logs->count()) }}</strong> dari <strong class="text-slate-700">{{ number_format($logs->total()) }}</strong> data
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse mb-0 cbt-admin-table text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[0.7rem]">
                    @if(auth()->user()?->hasRole(['admin', 'panitia']))
                        <th class="ps-4 text-center" style="width:44px">
                            <div class="flex items-center justify-center">
                                <input type="checkbox" @change="$store.logManager.toggleSelectAll($event)" class="form-check-input-clean" title="Pilih Semua">
                            </div>
                        </th>
                    @endif
                    <th style="min-width: 230px;" class="{{ !auth()->user()?->hasRole(['admin', 'panitia']) ? 'ps-4' : '' }}">Pengguna &amp; Peran</th>
                    <th>Aktivitas &amp; Keterangan</th>
                    <th class="text-center" style="width:13%">IP Address</th>
                    <th class="text-center" style="width:18%">Waktu Kejadian</th>
                    <th class="text-center pe-4" style="width:85px">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    @php
                        $isStudent = !empty($log->student_id);
                        $role = $isStudent ? 'siswa' : ($log->payload['role'] ?? 'admin');

                        $roleBadge = match($role) {
                            'siswa' => ['info', 'SISWA'],
                            'guru'  => ['success', 'GURU'],
                            default => ['warning', 'ADMIN'],
                        };

                        $eventConfig = match($log->event_type) {
                            'LOGIN_SUCCESS' => ['success', 'bi-box-arrow-in-right', 'Login Berhasil'],
                            'LOGIN_FAILED'  => ['danger',  'bi-shield-x',          'Login Gagal'],
                            'LOGOUT'        => ['secondary','bi-box-arrow-right',   'Logout'],
                            'EXAM_STARTED'  => ['primary', 'bi-play-circle',        'Mulai Ujian'],
                            'ANSWER_SAVED'  => ['info',    'bi-check2-circle',      'Jawaban Disimpan'],
                            'EXAM_COMPLETED', 'EXAM_FINISHED' => ['success', 'bi-trophy', 'Selesai Ujian'],
                            'SESSION_RESET' => ['warning', 'bi-arrow-counterclockwise', 'Reset Sesi'],
                            'EXTRA_TIME_ADDED' => ['info', 'bi-clock-history', 'Tambah Waktu'],
                            'STUDENT_UNBLOCKED' => ['success', 'bi-unlock', 'Buka Blokir'],
                            'FORCE_COMPLETED' => ['danger', 'bi-stop-circle', 'Paksa Selesai'],
                            'VIOLATION_LOGGED' => ['danger', 'bi-exclamation-triangle', 'Pelanggaran'],
                            default => ['secondary', 'bi-dot', ucfirst(str_replace('_', ' ', strtolower($log->event_type)))]
                        };

                        $userName = $log->student?->name ?? ($log->payload['username'] ?? ($log->payload['name'] ?? 'Administrator'));
                        $initial = strtoupper(substr($userName, 0, 1));
                    @endphp
                    <tr id="row-log-{{ $log->id }}" class="hover:bg-slate-50/70 transition-colors">
                        {{-- Checkbox ── --}}
                        @if(auth()->user()?->hasRole(['admin', 'panitia']))
                            <td class="ps-4 text-center">
                                <div class="flex items-center justify-center">
                                    <input type="checkbox" value="{{ $log->id }}"
                                           @change="$store.logManager.toggleItem({{ $log->id }}, $event)"
                                           :checked="$store.logManager.selectedIds.includes({{ $log->id }})"
                                           class="form-check-input-clean item-checkbox">
                                </div>
                            </td>
                        @endif

                        {{-- Profil & Pengguna ── --}}
                        <td class="{{ !auth()->user()?->hasRole(['admin', 'panitia']) ? 'ps-4' : '' }}">
                            <div class="flex items-center gap-3">
                                <div class="avatar-circle" style="background:var(--tone, var(--ynex-primary))">
                                    <span>{{ $initial }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-slate-800 text-[0.82rem] leading-tight">{{ $userName }}</span>
                                        <x-admin::badge variant="{{ $roleBadge[0] }}" size="xs">{{ $roleBadge[1] }}</x-admin::badge>
                                    </div>
                                    <div class="text-[0.7rem] text-slate-500 mt-0.5">
                                        @if ($log->student)
                                            NIS: <span class="font-mono text-slate-700 font-semibold">{{ $log->student->nis }}</span> · <span class="text-slate-600">{{ $log->student->classroom?->name ?? '—' }}</span>
                                        @elseif (!empty($log->payload['user_id']))
                                            ID User: #{{ $log->payload['user_id'] }}
                                        @else
                                            Sistem Otentikasi
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Aktivitas & Keterangan ── --}}
                            <td>
                                <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                    <x-admin::badge :variant="$eventConfig[0]" size="xs" icon="bi {{ $eventConfig[1] }}">
                                        {{ $eventConfig[2] }}
                                    </x-admin::badge>
                                    <span class="text-[0.62rem] font-mono text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                        {{ $log->payload['number'] ?? '' }}
                                    </span>
                                </div>
                                <p class="text-[0.75rem] text-slate-600 mb-1">{{ $log->payload['description'] ?? $log->payload['reason'] ?? '' }}</p>
                                <div class="text-[0.68rem] text-slate-400 font-mono">
                                    {{ data_get($log->payload, 'detail') ?? data_get($log->payload, 'keterangan') ?? '-' }}
                                </div>
                            </td>

                            {{-- IP Address ── --}}
                            <td class="text-center">
                                <span class="font-mono text-slate-500">{{ $log->ip_address ?? '—' }}</span>
                            </td>

                            {{-- Waktu ── --}}
                            <td class="text-center">
                                <span class="font-mono text-slate-700">{{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '—' }}</span>
                            </td>

                            {{-- Aksi ── --}}
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                                            title="Lihat Detail">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin::empty-state icon="bi bi-journal-x" title="Tidak Ada Log Aktivitas" text="Tidak ada catatan aktivitas untuk filter yang dipilih." size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ── Pagination ── --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200/60 bg-slate-50/50">
            <div class="text-xs text-slate-400 font-semibold">
                @if ($logs->total() === 0)
                    Tidak ada entri
                @else
                    Halaman <strong>{{ $logs->currentPage() }}</strong> dari <strong>{{ $logs->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong>{{ $logs->total() }}</strong> total entri
                @endif
            </div>
            <div>
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── Hapus Terpilih Modal ── --}}
<div x-show="$store.logManager.modalClearOpen" x-cloak style="{{ $overlayStyle }}" @keydown.escape.window="$store.logManager.modalClearOpen=false">
    <x-admin::modal id="modalClearLogs" title="Kosongkan Log Aktivitas" header-icon="bi bi-trash3" open="$store.logManager.modalClearOpen">
        <x-slot:body>
            <div class="mb-3 p-3 rounded-lg border border-red-200 bg-red-50">
                <i class="bi bi-exclamation-triangle-fill text-red-600 shrink-0 mt-0.5"></i>
                <span class="ml-1 text-sm text-red-700">
                    Aksi ini akan <strong class="font-semibold">menghapus semua log aktivitas</strong> sesuai filter yang dipilih.
                    Tindakan ini <strong class="font-semibold">tidak dapat dikembalikan</strong>.
                </span>
            </div>
            <label class="form-label text-xs font-bold text-slate-600 mb-1 block">Masukkan kata sandi konfirmasi</label>
            <input type="password" id="clear_password" name="clear_password" required
                   placeholder="Kata sandi administrator"
                   class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="outline" size="sm" @click="$store.logManager.modalClearOpen = false">Batal</x-admin::button>
            <x-admin::button variant="danger" size="sm" icon="bi bi-trash3-fill" @click="$store.logManager.hapusSemuaLog()">Konfirmasi & Hapus</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>
</div>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
<script>
    // Store, bukan komponen x-data: tombol massal dirender di header layout,
    // di luar div konten, dan modal konfirmasi berada di luar pembungkus tabel.
    function daftarkanLogManager() {
        const token = () => document.querySelector('meta[name="csrf-token"]').content;

        Alpine.store('logManager', {
            selectedIds: [],
            modalClearOpen: false,

            toggleItem(id, ev) {
                if (ev.target.checked) {
                    if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
                } else {
                    this.selectedIds = this.selectedIds.filter((i) => i !== id);
                }
            },

            toggleSelectAll(ev) {
                this.selectedIds = ev.target.checked
                    ? Array.from(document.querySelectorAll('.item-checkbox')).map((cb) => Number(cb.value))
                    : [];
            },

            async hapusTerpilih() {
                if (!this.selectedIds.length) return;
                if (!window.confirm('Hapus ' + this.selectedIds.length + ' log terpilih? Tindakan ini tidak dapat dibatalkan.')) return;

                const res = await fetch('{{ route('cbt.admin.logs.hapus_log', 'selected') }}', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token(), 'Accept': 'application/json' },
                    body: JSON.stringify({ ids: this.selectedIds }),
                });

                if (res.ok) window.location.reload();
            },

            async hapusSemuaLog() {
                const pw = document.getElementById('clear_password');
                if (!pw || pw.value.trim() === '') {
                    pw?.focus();
                    return;
                }

                const res = await fetch('{{ route('cbt.admin.logs.clear') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token(), 'Accept': 'application/json' },
                    body: JSON.stringify({ days: 0, password: pw.value }),
                });

                if (res.ok) window.location.reload();
            },
        });
    }

    if (window.Alpine) {
        daftarkanLogManager();
    } else {
        document.addEventListener('alpine:init', daftarkanLogManager);
    }
</script>
@endpush
