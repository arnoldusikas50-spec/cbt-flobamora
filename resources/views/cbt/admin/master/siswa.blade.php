@extends('layouts.cbt_admin')
@section('title', 'Manajemen Siswa | Direktori Data Siswa')
@section('page-title', 'Manajemen Data Siswa')
@section('page-icon', 'bi-people-fill')
@section('page-subtitle', 'Kelola basis data peserta didik, status akademik, dan sinkronisasi Dapodik')

@section('page-actions')
<div class="inline-flex items-center gap-2">
    <x-admin::button variant="secondary" size="sm" icon="bi bi-cloud-arrow-down-fill" href="{{ route('cbt.admin.dapodik.index') }}">Sinkron Dapodik</x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="bi bi-person-plus-fill" @click="$store.modals.show('#createSiswaModal')">Tambah Siswa</x-admin::button>
</div>
@endsection

@section('styles')
<style>
    /* ── Badge, avatar, icon-button, checkbox, empty-state, table ──
       Shared between the Blade template below and the JS renderTable()
       so both server-rendered and AJAX-rendered rows stay in sync.   */
    .siswa-badge {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 8px; border-radius: 9999px;
        font-size: .7rem; font-weight: 600; border: 1px solid;
        white-space: nowrap;
    }
    .siswa-badge-success   { background:#f0fdf4; color:#16a34a; border-color:#bbf7d0; }
    .siswa-badge-primary   { background:#eff6ff; color:#2563eb; border-color:#bfdbfe; }
    .siswa-badge-warning   { background:#fffbeb; color:#d97706; border-color:#fde68a; }
    .siswa-badge-danger    { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
    .siswa-badge-info      { background:#f0f9ff; color:#0284c7; border-color:#bae6fd; }
    .siswa-badge-secondary { background:#f8fafc; color:#64748b; border-color:#e2e8f0; }

    .form-check-input-clean {
        width:16px; height:16px; margin:0; cursor:pointer;
        accent-color:#2563eb; border:1.5px solid #cbd5e1; border-radius:4px;
        display:inline-block; vertical-align:middle;
    }

    .avatar-img { width:38px; height:38px; object-fit:cover; flex-shrink:0; }
    .avatar-initials {
        width:38px; height:38px; border-radius:9999px;
        display:inline-flex; align-items:center; justify-content:center;
        font-weight:700; font-size:.85rem; color:#fff; flex-shrink:0; background:#3b82f6;
    }

    .btn-icon-subtle {
        width:29px; height:29px; border-radius:7px;
        display:inline-flex; align-items:center; justify-content:center;
        font-size:.82rem; transition:all .15s ease;
        background:#fff; cursor:pointer; border:1px solid #e2e8f0; color:#64748b;
    }
    .btn-icon-subtle:hover { transform:translateY(-1px); box-shadow:0 2px 6px rgba(0,0,0,.08); }

    .empty-state { padding:48px 24px; text-align:center; color:#94a3b8; }
    .empty-state-icon { font-size:2.5rem; margin-bottom:12px; display:block; opacity:.4; }
    .empty-state-title { font-weight:700; color:#374151; font-size:.95rem; margin-bottom:4px; }
    .empty-state-text { font-size:.82rem; color:#94a3b8; }

    #table-siswa thead th {
        font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em;
        color:#94a3b8; background:rgba(248,250,252,.6);
        border-bottom:1px solid rgba(226,232,240,.8); padding:10px 12px;
    }
    #table-siswa tbody tr { border-bottom:1px solid rgba(226,232,240,.5); transition:background .1s; }
    #table-siswa tbody tr:hover { background:rgba(248,250,252,.6); }
    #table-siswa tbody tr:last-child { border-bottom:none; }
    #table-siswa tbody td { padding:10px 12px; vertical-align:middle; }
</style>
@endsection

@section('content')
<div x-data="siswaManager()">

    {{-- ── Stat Mini Cards ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <x-admin::stat-card
            label="Total Siswa"
            :value="$totalAll"
            icon="bi-people-fill"
            tone="var(--ynex-primary, #845adf)"
            soft="color-mix(in srgb, var(--ynex-primary, #845adf) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Siswa Aktif"
            :value="$totalAktif"
            icon="bi-person-check-fill"
            tone="var(--ynex-success, #26bf94)"
            soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Sinkron Dapodik"
            :value="$totalDapo"
            icon="bi-cloud-check-fill"
            tone="var(--ynex-info, #49b6f5)"
            soft="color-mix(in srgb, var(--ynex-info, #49b6f5) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Total Rombel"
            :value="$classrooms->count()"
            icon="bi-building"
            tone="var(--ynex-warning, #f5b849)"
            soft="color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)"
        />
    </div>

    {{-- ── Filter Toolbar ───────────────────────────────────────────────────── --}}
    <div class="mb-4 rounded-xl border border-line bg-surface p-3 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- Left: bulk action + filters --}}
            <div class="flex flex-wrap items-center gap-2">
                {{-- Bulk Action Dropdown --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button"
                            class="h-[34px] inline-flex items-center gap-1.5 px-3 text-xs font-semibold rounded-lg border border-red-200 dark:border-red-900/50 text-red-600 dark:text-red-400 bg-surface hover:bg-red-50 dark:hover:bg-red-950/30 transition disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="selectedIds.length === 0"
                            @click="open = !open" @click.outside="open = false">
                        <i class="bi bi-check2-square"></i>
                        <span x-text="selectedIds.length > 0 ? `Aksi (${selectedIds.length})` : 'Aksi Massal'"></span>
                        <i class="bi bi-chevron-down ml-1 text-[0.65rem]"></i>
                    </button>
                    <div class="absolute top-full mt-1 left-0 min-w-[200px] bg-surface border border-line rounded-xl shadow-xl z-[100] p-1.5"
                         x-show="open" x-cloak x-transition.opacity>
                        <a href="#" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-default hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer" @click.prevent="bulkAction('pindah'); open=false">
                            <i class="bi bi-box-arrow-right text-amber-500"></i> Set sebagai PINDAH
                        </a>
                        <a href="#" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-default hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer" @click.prevent="bulkAction('keluar'); open=false">
                            <i class="bi bi-person-x text-red-500"></i> Set sebagai KELUAR
                        </a>
                        <div class="border-t border-line my-1"></div>
                        <a href="#" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 transition cursor-pointer" @click.prevent="bulkAction('hapus'); open=false">
                            <i class="bi bi-trash3-fill"></i> Hapus Data Terpilih
                        </a>
                    </div>
                </div>

                {{-- Status Filter --}}
                <select id="users-filter"
                        class="h-[34px] w-auto min-w-[140px] text-xs rounded-lg border border-line bg-surface text-default px-2.5 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition cursor-pointer"
                        @change="onStatusChange($event.target.value)">
                    <option value="0" {{ $filter == '0' ? 'selected' : '' }}>Semua Status</option>
                    <option value="1" {{ $filter == '1' ? 'selected' : '' }}>Siswa Aktif</option>
                    <option value="2" {{ $filter == '2' ? 'selected' : '' }}>Lulus / Pindah / Keluar</option>
                    <option value="3" {{ $filter == '3' ? 'selected' : '' }}>Per Kelas</option>
                </select>

                {{-- Kelas Filter (conditional) --}}
                <div id="kelas-filter-container" class="{{ $filter == '3' ? '' : 'hidden' }}">
                    <select id="kelas-filter"
                            class="h-[34px] w-auto min-w-[130px] text-xs rounded-lg border border-line bg-surface text-default px-2.5 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition cursor-pointer"
                            @change="muatFilter()">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach ($classrooms as $c)
                            <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Dapodik Filter --}}
                <select id="dapodik-filter"
                        class="h-[34px] w-auto min-w-[140px] text-xs rounded-lg border border-line bg-surface text-default px-2.5 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition cursor-pointer"
                        @change="muatFilter()">
                    <option value="all">Semua Data</option>
                    <option value="synced" {{ $dapodik == 'synced' ? 'selected' : '' }}>Terhubung Dapodik</option>
                    <option value="local" {{ $dapodik == 'local' ? 'selected' : '' }}>Hanya Data Lokal</option>
                </select>
            </div>

            {{-- Right: Import + Search + Refresh --}}
            <div class="flex items-center gap-2 flex-wrap">
                <x-admin::button variant="info" size="sm" icon="bi bi-cloud-arrow-up" href="{{ route('cbt.admin.master.siswa.create') }}">Import</x-admin::button>
                <x-admin::button variant="secondary" size="sm" icon="bi bi-file-earmark-arrow-down" href="{{ route('cbt.admin.master.siswa.template') }}" title="Unduh Format Template CSV">Template</x-admin::button>
                <div class="relative w-60">
                    <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input id="input-search" type="text"
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-line bg-surface text-default focus:border-primary focus:ring-1 focus:ring-primary outline-none transition"
                           value="{{ $search }}"
                           placeholder="Cari nama / NIS / No. Peserta..."
                           @input.debounce.400ms="onSearch($event.target.value)">
                </div>
                <button type="button" class="h-[34px] w-9 inline-flex items-center justify-center text-xs font-semibold rounded-lg border border-line bg-surface text-slate-500 hover:text-primary hover:bg-slate-50 dark:hover:bg-slate-800 transition" @click="loadSiswa()" title="Refresh">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- ── Table Card ────────────────────────────────────────────────────────── --}}
    <div class="mb-4 overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
        <div class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 flex items-center justify-between flex-wrap gap-2">
            <div class="text-sm font-bold text-default flex items-center gap-2">
                <i class="bi bi-people-fill text-primary text-sm"></i>
                Direktori Data Siswa
            </div>
            <div class="text-xs text-slate-400" id="total-entri">
                @if ($students->total() === 0)
                    Tidak ada entri
                @else
                    Menampilkan <strong>{{ $students->firstItem() }}–{{ $students->lastItem() }}</strong>
                    dari <strong>{{ $students->total() }}</strong> entri
                @endif
            </div>
        </div>

        <div class="relative">
            <form id="formBulkSiswa">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse mb-0" id="table-siswa">
                        <thead>
                            <tr class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                <th style="width:44px; padding-left:16px;">
                                    <input type="checkbox" class="form-check-input-clean"
                                           @change="toggleSelectAll($event)">
                                </th>
                                <th style="width:56px;">No.</th>
                                <th>Profil Peserta Didik</th>
                                <th>Identitas &amp; Nomor</th>
                                <th class="text-center" style="width:110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="table-body" class="divide-y divide-line">
                            @forelse ($students as $idx => $s)
                                @php
                                    $num    = $students->firstItem() + $idx;
                                    $foto   = $s->photo ? asset($s->photo) : null;
                                    $initials = strtoupper(substr($s->name, 0, 1));
                                    $statusColors = [
                                        '1' => ['label' => 'Aktif',  'cls' => 'success'],
                                        '2' => ['label' => 'Lulus',  'cls' => 'primary'],
                                        '3' => ['label' => 'Pindah', 'cls' => 'warning'],
                                        '4' => ['label' => 'Keluar', 'cls' => 'danger'],
                                    ];
                                    $stInfo = $statusColors[$s->status] ?? ['label' => 'Aktif', 'cls' => 'success'];
                                @endphp
                                <tr>
                                    <td style="padding-left:16px;">
                                        <input name="checked[]"
                                               class="form-check-input-clean item-checkbox"
                                               value="{{ $s->id }}" type="checkbox"
                                               @change="onCheckboxChange($event)">
                                    </td>
                                    <td>
                                        <span class="font-mono text-slate-400 text-xs">#{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            @if ($foto)
                                                <img class="avatar-img rounded-full border shadow-sm"
                                                     src="{{ $foto }}" alt="{{ $s->name }}">
                                                <span class="avatar-initials" style="display:none;">{{ $initials }}</span>
                                            @else
                                                <span class="avatar-initials">{{ $initials }}</span>
                                            @endif
                                            <div>
                                                <div class="font-semibold text-slate-800 text-sm mb-1">{{ $s->name }}</div>
                                                <div class="flex flex-wrap gap-1">
                                                    @if ($s->classroom)
                                                        <span class="siswa-badge siswa-badge-info">{{ $s->classroom->name }}</span>
                                                    @endif
                                                    <span class="siswa-badge siswa-badge-{{ $stInfo['cls'] }}">{{ $stInfo['label'] }}</span>
                                                    @if ($s->gender)
                                                        <span class="siswa-badge siswa-badge-secondary">
                                                            <i class="bi bi-{{ $s->gender === 'L' ? 'gender-male' : 'gender-female' }}"></i>
                                                            {{ $s->gender === 'L' ? 'L' : 'P' }}
                                                        </span>
                                                    @endif
                                                    @if ($s->dapodik_id)
                                                        <span class="siswa-badge siswa-badge-success" title="ID Dapodik: {{ $s->dapodik_id }}">
                                                            <i class="bi bi-cloud-check-fill"></i> Dapodik
                                                        </span>
                                                    @else
                                                        <span class="siswa-badge siswa-badge-secondary opacity-75">
                                                            <i class="bi bi-cloud-slash"></i> Lokal
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-mono text-xs text-slate-700 mb-0.5">
                                            <span class="text-slate-400 mr-1">NIS</span><strong>{{ $s->nis ?: '—' }}</strong>
                                            <span class="text-slate-300 mx-1">|</span>
                                            <span class="text-slate-400 mr-1">NISN</span><strong>{{ $s->nisn ?: '—' }}</strong>
                                        </div>
                                        <div class="text-xs text-slate-400">
                                            No. Peserta:
                                            <span class="font-mono font-semibold text-blue-600">{{ $s->participant_number ?: '—' }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-400"
                                                    data-aksi="detail" data-siswa-id="{{ $s->id }}"
                                                    title="Detail Profil" aria-label="Detail profil {{ $s->name }}">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>
                                            <a class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400"
                                               href="{{ route('cbt.admin.master.siswa.edit', $s->id) }}"
                                               title="Edit Profil Siswa" aria-label="Edit profil {{ $s->name }}">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            <button type="button"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                                    data-aksi="hapus" data-siswa-id="{{ $s->id }}"
                                                    data-siswa-nama="{{ $s->name }}"
                                                    title="Hapus" aria-label="Hapus {{ $s->name }}">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <i class="bi bi-person-x empty-state-icon"></i>
                                            <div class="empty-state-title">Database Siswa Kosong</div>
                                            <p class="empty-state-text">Tidak ada record siswa yang sesuai dengan kriteria filter.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            {{-- Loading Overlay --}}
            <div id="loading" class="absolute inset-0 bg-surface/80 backdrop-blur-xs flex items-center justify-center hidden z-10" style="min-height:80px;">
                <div class="text-center">
                    <div class="inline-block h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <div class="text-xs text-slate-400 mt-2">Memuat data...</div>
                </div>
            </div>
        </div>

        {{-- Pagination Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-line bg-slate-50/60 dark:bg-slate-850/60">
            <div class="text-xs text-slate-400 font-semibold" id="pagination-info">
                @if ($students->total() === 0)
                    Tidak ada entri
                @else
                    Halaman <strong>{{ $students->currentPage() }}</strong> dari <strong>{{ $students->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong>{{ $students->total() }}</strong> total entri
                @endif
            </div>
            <div id="pagination-wrapper">
                {{ $students->links() }}
            </div>
        </div>
    </div>

</div>{{-- end x-data="siswaManager()" --}}


{{-- ════════════════════════════════════════════════════════════════════════════
     Modal: Tambah Peserta Didik Baru
     ════════════════════════════════════════════════════════════════════════════ --}}
<x-admin::modal id="createSiswaModal" title="Tambah Peserta Didik Baru" subtitle="Isi data dasar siswa untuk mendaftarkan ke sistem" header-icon="bi bi-person-plus-fill">
    <x-slot:footer>
        <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
        <x-admin::button variant="primary" size="sm" form="createSiswaForm">Simpan Siswa</x-admin::button>
    </x-slot:footer>
    <form id="createSiswaForm" action="{{ route('cbt.admin.master.siswa.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        <x-admin::form-input name="nama_siswa" label="Nama Lengkap" required placeholder="Contoh: Achmad Rifai" icon="bi bi-person" />
                        <x-admin::form-input name="nis" label="NIS" required placeholder="NIS Siswa" icon="bi bi-hash" />
                        <x-admin::form-input name="nisn" label="NISN" placeholder="NISN Siswa" icon="bi bi-hash" />
                        <x-admin::form-input name="username" label="Username Login" placeholder="Kosongkan = sama dengan NIS" icon="bi bi-person" />
                        <x-admin::form-input name="password" label="Password Login" type="password" placeholder="Default: password123" icon="bi bi-key" />
                        <x-admin::form-input name="classroom_id" type="select" label="Kelas / Rombel" :options="[0 => '-- Pilih Kelas --'] + $classrooms->pluck('name', 'id')->toArray()" />
                        <x-admin::form-input name="jenis_kelamin" type="select" label="Jenis Kelamin" :options="['L' => 'Laki-laki (L)', 'P' => 'Perempuan (P)']" />
                        <x-admin::form-input name="agama" type="select" label="Agama" :options="['Islam' => 'Islam', 'Kristen' => 'Kristen', 'Katolik' => 'Katolik', 'Hindu' => 'Hindu', 'Buddha' => 'Buddha', 'Khonghucu' => 'Khonghucu', 'Lainnya' => 'Lainnya']" />
                    </div>
                </form>
            </x-admin::modal>

{{-- ════════════════════════════════════════════════════════════════════════════
     Modal: Detail Profil & Dapodik Siswa
     ════════════════════════════════════════════════════════════════════════════ --}}
<x-admin::modal id="modalDetailSiswa" title="Detail Profil & Data Dapodik" subtitle="Informasi lengkap peserta didik" header-icon="bi bi-person-badge-fill">
    <x-slot:body>
        <div id="detailSiswaBody" class="text-center py-4">
            <div class="inline-block h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" role="status">
                <span class="sr-only">Memuat...</span>
            </div>
        </div>
    </x-slot:body>
    <x-slot:footer>
        <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Tutup</x-admin::button>
    </x-slot:footer>
</x-admin::modal>

@endsection

@push('scripts')
<script>
// Semua URL aksi dari nama rute, bukan string yang dirangkai sendiri: kalau rute
// berganti prefix, yang berubah cuma satu tempat dan penjaga bisa membacanya.
const URL_LIST     = @json(route('cbt.admin.master.siswa.list'));
const URL_BULK     = @json(route('cbt.admin.master.siswa.bulk_action'));
const URL_SHOW     = @json(route('cbt.admin.master.siswa.show',     ['siswa' => '__ID__']));
const URL_EDIT     = @json(route('cbt.admin.master.siswa.edit',     ['siswa' => '__ID__']));
const URL_DELETE   = @json(route('cbt.admin.master.siswa.destroy',  ['siswa' => '__ID__']));
const TOKEN_CSRF   = @json(csrf_token());
const FOTO_CADANGAN = @json(asset('assets/img/siswa_sm.png'));

// Baris dibangun dengan innerHTML dan isinya datang dari server (Dapodik / impor Excel),
// jadi nama, alamat, dan ID Dapodik adalah teks yang tidak boleh disisipkan mentah.
function esc(nilai) {
    return String(nilai ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function urlTautan(templat, id) {
    return templat.replace('__ID__', encodeURIComponent(id));
}

function barisPesan(ikon, judul, isi) {
    return `<tr><td colspan="5">
                <div class="empty-state" style="padding: 3rem 1rem;">
                    <i class="bi ${ikon} empty-state-icon" style="font-size: 2.5rem; opacity: 0.4; margin-bottom: 0.5rem;"></i>
                    <div class="empty-state-title" style="font-weight: 700; color: var(--ink-strong, #111c43); font-size: 0.95rem; margin-bottom: 0.25rem;">${esc(judul)}</div>
                    <p class="empty-state-text" style="font-size: 0.82rem; color: var(--ink-muted, #8c9097); margin: 0; max-width: 320px;">${esc(isi)}</p>
                </div>
            </td></tr>`;
}

// ── Pager ────────────────────────────────────────────────────────────────────
// Blade (footer) dan salinan ini harus menghasilkan markup yang sama persis:
// .pagination.pagination-sm + .page-item/.page-link + kontrak data-halaman.
let siswaKomponen = null;

function tautanHalaman(nomor) {
    const param = new URLSearchParams(window.location.search || '');
    param.set('page', String(Number(nomor) || 1));

    return window.location.pathname + '?' + esc(param.toString());
}

function tombolHalaman(nomor, label, kelas, aria) {
    const n = Number(nomor) || 1;

    return `<li class="page-item ${kelas}"><a class="page-link" href="${tautanHalaman(n)}" data-halaman="${n}" aria-label="${esc(aria || 'Halaman ' + n)}">${label}</a></li>`;
}

function renderPaginasi(data, pesan) {
    const info = document.getElementById('pagination-info');
    const wadah = document.getElementById('pagination-wrapper');
    const total = Number(data.total) || 0;
    const halaman = Number(data.page) || 1;
    const terakhir = Math.max(1, Number(data.pages) || 1);

    if (info) {
        info.innerHTML = pesan
            ? esc(pesan)
            : (total === 0
                ? 'Tidak ada entri'
                : `Halaman <strong>${esc(halaman)}</strong> dari <strong>${esc(terakhir)}</strong> &nbsp;&bull;&nbsp; <strong>${esc(total)}</strong> total entri`);
    }
    if (!wadah) return;
    if (pesan || total === 0) {
        wadah.innerHTML = '';

        return;
    }

    let item = tombolHalaman(Math.max(1, halaman - 1), '<i class="bi bi-chevron-left"></i>',
        halaman <= 1 ? 'disabled' : '', 'Halaman sebelumnya');

    for (let i = 1; i <= terakhir; i++) {
        if (terakhir > 7 && i > 2 && i < terakhir - 1 && Math.abs(i - halaman) > 1) {
            if (i === 3 || i === terakhir - 2) {
                item += '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            }
            continue;
        }
        item += tombolHalaman(i, String(i), i === halaman ? 'active' : '');
    }

    item += tombolHalaman(Math.min(terakhir, halaman + 1), '<i class="bi bi-chevron-right"></i>',
        halaman >= terakhir ? 'disabled' : '', 'Halaman berikutnya');

    wadah.innerHTML = `<ul class="pagination pagination-sm mb-0">${item}</ul>`;
}

function siswaManager() {
    return {
        selectedIds: [],
        searchQuery: @json($search),
        page: {{ (int) $students->currentPage() }},
        limit: {{ (int) $students->perPage() }},
        halamanTerakhir: {{ max(1, $students->lastPage()) }},

        // Jembatan dari listener klik dokumen (di luar cakupan Alpine) ke state halaman.
        init() { siswaKomponen = this; },

        toggleSelectAll(e) {
            const checked = e.target.checked;
            document.querySelectorAll('.item-checkbox').forEach(cb => { cb.checked = checked; });
            this.syncSelectedIds();
        },

        onCheckboxChange() { this.syncSelectedIds(); },

        syncSelectedIds() {
            this.selectedIds = Array.from(
                document.querySelectorAll('.item-checkbox:checked')
            ).map(cb => cb.value);
        },

        onStatusChange(val) {
            const container = document.getElementById('kelas-filter-container');
            if (val === '3') {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                this.muatFilter();
            }
        },

        onSearch(val) {
            this.searchQuery = val;
            this.muatFilter();
        },

        // Ganti filter = ganti hasil set, jadi halaman aktif harus kembali ke 1; tanpa ini
        // pager masih menunjuk "halaman 3" dari daftar yang sudah bukan daftar yang sama.
        muatFilter() {
            this.page = 1;
            this.loadSiswa();
        },

        gantiHalaman(nomor) {
            const target = Math.min(Math.max(1, Number(nomor) || 1), Math.max(1, this.halamanTerakhir));
            if (target === this.page) return;

            this.page = target;
            this.loadSiswa();
        },

        filterDitampilkan() {
            return {
                filter:  document.getElementById('users-filter')?.value ?? '',
                kelas:   document.getElementById('kelas-filter')?.value ?? '',
                dapodik: document.getElementById('dapodik-filter')?.value ?? 'all',
            };
        },

        loadSiswa() {
            const loading = document.getElementById('loading');
            loading.classList.remove('hidden');

            $.ajax({
                url: URL_LIST,
                type: 'GET',
                data: Object.assign({ search: this.searchQuery, page: this.page, limit: this.limit }, this.filterDitampilkan()),
                dataType: 'json',
                success: (data) => {
                    this.halamanTerakhir = Math.max(1, Number(data.pages) || 1);
                    this.renderTable(data);
                    renderPaginasi(data);
                    loading.classList.add('hidden');
                },
                error: () => {
                    loading.classList.add('hidden');
                    // Tanpa pesan, layar hanya berhenti berputar dan admin tidak tahu
                    // filternya gagal atau memang kosong.
                    const tbody = document.getElementById('table-body');
                    if (tbody) tbody.innerHTML = barisPesan('bi-wifi-off', 'Daftar siswa tidak bisa dimuat', 'Koneksi ke server terputus — coba muat ulang.');
                    renderPaginasi({}, 'Jumlah entri tidak diketahui — muat ulang.');
                }
            });
        },

        renderTable(data) {
            const tbody = document.getElementById('table-body');
            const info  = document.getElementById('total-entri');

            if (!data.lists || data.lists.length === 0) {
                tbody.innerHTML = barisPesan('bi-person-x', 'Database Siswa Kosong', 'Tidak ada record siswa yang sesuai dengan kriteria filter.');
                if (info) info.innerHTML = 'Tidak ada entri';
                return;
            }

            const statusMap = {
                '1': { label: 'Aktif',  cls: 'success' },
                '2': { label: 'Lulus',  cls: 'primary' },
                '3': { label: 'Pindah', cls: 'warning' },
                '4': { label: 'Keluar', cls: 'danger'  },
            };

            // Nomor baris harus melanjutkan hitungan Blade (firstItem() + $idx), bukan
            // mulai lagi dari #01 setiap halaman — kalau tidak, dua salinan baris
            // menunjuk nomor yang sama untuk siswa yang berbeda.
            const perHalaman = Number(data.perpage) || this.limit;
            const halamanData = Number(data.page) || this.page;
            const mulai = (halamanData - 1) * perHalaman;

            let html = '';
            data.lists.forEach((s, idx) => {
                const st = statusMap[s.status] || { label: 'Aktif', cls: 'success' };
                const klsBadge = s.nama_kelas
                    ? `<span class="siswa-badge siswa-badge-info">${esc(s.nama_kelas)}</span>`
                    : '';
                const stBadge = `<span class="siswa-badge siswa-badge-${st.cls}">${esc(st.label)}</span>`;
                const genderBadge = s.jenis_kelamin
                    ? `<span class="siswa-badge siswa-badge-secondary">
                           <i class="bi bi-${s.jenis_kelamin === 'L' ? 'gender-male' : 'gender-female'}"></i>
                           ${esc(s.jenis_kelamin)}
                       </span>`
                    : '';
                const dapoBadge = s.dapo_id
                    ? `<span class="siswa-badge siswa-badge-success" title="ID Dapodik: ${esc(s.dapo_id)}"><i class="bi bi-cloud-check-fill"></i> Dapodik</span>`
                    : `<span class="siswa-badge siswa-badge-secondary opacity-75"><i class="bi bi-cloud-slash"></i> Lokal</span>`;

                const nama = esc(s.nama);
                const initials = s.nama ? String(s.nama).charAt(0).toUpperCase() : '?';
                const avatarHtml = s.foto && !String(s.foto).includes('siswa_sm.png')
                    ? `<img class="avatar-img rounded-full border shadow-sm" src="${esc(s.foto)}" alt="${nama}">
                       <span class="avatar-initials" style="display:none;">${esc(initials)}</span>`
                    : `<span class="avatar-initials">${esc(initials)}</span>`;

                const numPad = String(mulai + idx + 1).padStart(2, '0');

                html += `
                <tr>
                    <td style="padding-left:16px;">
                        <input name="checked[]" class="form-check-input-clean item-checkbox"
                               value="${esc(s.id_siswa)}" type="checkbox" @change="onCheckboxChange($event)">
                    </td>
                    <td><span class="font-mono text-slate-400 text-xs">#${esc(numPad)}</span></td>
                    <td>
                        <div class="flex items-center gap-3">
                            ${avatarHtml}
                            <div>
                                <div class="font-semibold text-slate-800 text-sm mb-1">${nama}</div>
                                <div class="flex flex-wrap gap-1">${klsBadge}${stBadge}${genderBadge}${dapoBadge}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="font-mono text-xs text-slate-700 mb-0.5">
                            <span class="text-slate-400 mr-1">NIS</span><strong>${esc(s.nis || '—')}</strong>
                            <span class="text-slate-300 mx-1">|</span>
                            <span class="text-slate-400 mr-1">NISN</span><strong>${esc(s.nisn || '—')}</strong>
                        </div>
                        <div class="text-xs text-slate-400">
                            No. Peserta:
                            <span class="font-mono font-semibold text-blue-600">${esc(s.participant_number || '—')}</span>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="inline-flex items-center gap-1">
                            <button type="button"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-400"
                                    data-aksi="detail" data-siswa-id="${esc(s.id_siswa)}"
                                    title="Detail Profil" aria-label="Detail profil ${nama}">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                            <a class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400"
                               href="${urlTautan(URL_EDIT, s.id_siswa)}"
                               title="Edit Profil Siswa" aria-label="Edit profil ${nama}">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <button type="button"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                    data-aksi="hapus" data-siswa-id="${esc(s.id_siswa)}"
                                    data-siswa-nama="${nama}"
                                    title="Hapus" aria-label="Hapus ${nama}">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
            });

            tbody.innerHTML = html;
            if (info) {
                info.innerHTML = `Menampilkan <strong>${esc(mulai + 1)}–${esc(mulai + data.lists.length)}</strong> dari <strong>${esc(data.total)}</strong> entri`;
            }
            this.selectedIds = [];
        },

        bulkAction(actionId) {
            if (this.selectedIds.length === 0) return;
            const count = this.selectedIds.length;
            const textMap = {
                hapus:  `menghapus <strong>${count}</strong> siswa terpilih`,
                pindah: `mengubah status menjadi <strong>PINDAH</strong> untuk ${count} siswa`,
                keluar: `mengubah status menjadi <strong>KELUAR</strong> untuk ${count} siswa`,
            };
            Swal.fire({
                title: 'Konfirmasi Aksi Massal',
                html: `Apakah Anda yakin ingin ${textMap[actionId]}?`,
                icon: actionId === 'hapus' ? 'warning' : 'question',
                showCancelButton: true,
                confirmButtonColor: actionId === 'hapus' ? '#dc3545' : '#1877F2',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Lanjutkan!',
                cancelButtonText: 'Batal'
            }).then(res => {
                if (!res.isConfirmed) return;
                $.ajax({
                    url: URL_BULK,
                    type: 'POST',
                    data: { _token: TOKEN_CSRF, checked: this.selectedIds, aksi: actionId },
                    dataType: 'json',
                    success: (res) => {
                        if (res.status) {
                            Swal.fire('Berhasil!', res.message || 'Aksi massal berhasil.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal!', res.message || 'Gagal memproses aksi.', 'error');
                        }
                    },
                    // 422 (tidak ada siswa terpilih / aksi ditolak server) lewat error, bukan
                    // success — tanpa cabang ini pesannya berubah jadi "Terjadi kesalahan sistem."
                    error: (xhr) => {
                        const pesan = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memproses aksi.';
                        Swal.fire('Gagal!', pesan, 'error');
                    }
                });
            });
        },
    };
}

// Satu listener untuk semua tombol baris maupun tautan pager, baik hasil Blade maupun hasil AJAX.
document.addEventListener('click', function (e) {
    const halaman = e.target.closest('[data-halaman]');
    if (halaman) {
        // href tetap utuh untuk admin tanpa JS; dengan JS kami yang menentukan halaman mana
        // yang diminta, supaya filter di state tidak hilang oleh muat ulang penuh.
        e.preventDefault();
        if (siswaKomponen) siswaKomponen.gantiHalaman(halaman.dataset.halaman);

        return;
    }

    const tombol = e.target.closest('[data-aksi]');
    if (!tombol) return;

    const id = tombol.dataset.siswaId;
    const nama = tombol.dataset.siswaNama;

    if (tombol.dataset.aksi === 'detail') tampilDetail(id);
    if (tombol.dataset.aksi === 'hapus') hapusSiswa(id, nama);
});

// Foto gagal → ganti dengan inisial (baris daftar) atau foto cadangan (modal detail).
document.addEventListener('error', function (e) {
    const img = e.target;
    if (img.tagName !== 'IMG') return;

    if (img.classList.contains('avatar-img')) {
        img.style.display = 'none';
        const cadangan = img.nextElementSibling;
        if (cadangan) cadangan.style.display = 'inline-flex';
    } else if (!img.dataset.cadangan) {
        img.dataset.cadangan = '1';
        img.src = FOTO_CADANGAN;
    }
}, true);

function tampilDetail(id) {
    const badan = document.getElementById('detailSiswaBody');
    badan.innerHTML = `
        <div class="text-center py-5">
            <div class="inline-block h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" role="status">
                <span class="sr-only">Memuat...</span>
            </div>
            <div class="text-xs text-slate-400 mt-2">Memuat profil siswa...</div>
        </div>`;
    Alpine.store('modals').show('#modalDetailSiswa');

    $.get(urlTautan(URL_SHOW, id), function (res) {
        if (!res.status || !res.data) {
            badan.innerHTML = `<div class="p-3 rounded-xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/40 text-red-600 dark:text-red-400 text-xs">Detail siswa tidak tersedia.</div>`;
            return;
        }

        const s = res.data;
        const dapoHtml = s.dapo_id
            ? `<div class="flex items-center gap-2 p-3 mb-4 rounded-xl bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-900/40">
                   <i class="bi bi-cloud-check-fill text-green-600 dark:text-green-400 text-xl"></i>
                   <div>
                       <strong class="text-green-600 dark:text-green-400 block text-xs">Terhubung Web Service Dapodik</strong>
                       <span class="text-xs text-slate-500">ID Dapodik: <code class="bg-surface px-1.5 py-0.5 rounded border border-line">${esc(s.dapo_id)}</code></span>
                   </div>
               </div>`
            : `<div class="flex items-center gap-2 p-3 mb-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-line">
                   <i class="bi bi-cloud-slash text-slate-400 text-xl"></i>
                   <div>
                       <strong class="text-slate-500 block text-xs">Belum Terhubung Dapodik</strong>
                       <span class="text-xs text-slate-400">Buka menu Sinkron Dapodik untuk menyelaraskan data siswa ini.</span>
                   </div>
               </div>`;

        const isian = (label, nilai) => `<div><span class="text-slate-400">${label}:</span> <span class="font-medium text-default">${esc(nilai || '—')}</span></div>`;

        badan.innerHTML = `
            ${dapoHtml}
            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 text-left">
                <div class="md:col-span-4 text-center border-b md:border-b-0 md:border-r border-line pb-4 md:pb-0 md:pr-4">
                    <img src="${esc(s.foto)}" class="w-24 h-24 object-cover rounded-full shadow-xs border border-line p-1 mx-auto mb-3"
                         alt="${esc(s.nama)}">
                    <h6 class="font-bold text-default mb-1 text-sm">${esc(s.nama)}</h6>
                    <span class="siswa-badge siswa-badge-info">${esc(s.nama_kelas || 'Tanpa Kelas')}</span>
                    <div class="mt-2">
                        <span class="siswa-badge siswa-badge-secondary">${s.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'}</span>
                    </div>
                </div>
                <div class="md:col-span-8">
                    <h6 class="font-bold text-primary pb-2 mb-3 border-b border-line text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i class="bi bi-person-lines-fill"></i> Identitas Peserta Didik
                    </h6>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div><span class="text-slate-400">NIS:</span> <strong class="text-default">${esc(s.nis || '—')}</strong></div>
                        <div><span class="text-slate-400">NISN:</span> <strong class="text-default">${esc(s.nisn || '—')}</strong></div>
                        <div><span class="text-slate-400">No. Peserta:</span> <strong class="text-primary">${esc(s.participant_number || '—')}</strong></div>
                        ${isian('Agama', s.agama)}
                        ${isian('Tempat Lahir', s.tempat_lahir)}
                        ${isian('Tgl Lahir', s.tanggal_lahir)}
                        ${isian('No. HP', s.hp)}
                        <div><span class="text-slate-400">Username:</span> <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-default">${esc(s.username || '—')}</code></div>
                    </div>
                    <h6 class="font-bold text-primary pb-2 mt-4 mb-2 border-b border-line text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i class="bi bi-people"></i> Data Orang Tua &amp; Alamat
                    </h6>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        ${isian('Nama Ayah', s.nama_ayah)}
                        ${isian('Nama Ibu', s.nama_ibu)}
                        <div class="col-span-2"><span class="text-slate-400">Alamat:</span> <span class="font-medium text-default">${esc(s.alamat || '—')}</span></div>
                    </div>
                </div>
            </div>`;
    }).fail(() => {
        badan.innerHTML = `<div class="p-3 rounded-xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/40 text-red-600 dark:text-red-400 text-xs">Gagal memuat detail profil siswa.</div>`;
    });
}

function hapusSiswa(id, nama) {
    Swal.fire({
        title: 'Hapus Data Siswa?',
        html: `Apakah Anda yakin ingin menghapus data siswa <strong>${esc(nama)}</strong>?<br><small class="text-muted">Tindakan ini tidak dapat dibatalkan.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then(result => {
        if (!result.isConfirmed) return;
        $.ajax({
            url: urlTautan(URL_DELETE, id),
            type: 'POST',
            data: { _token: TOKEN_CSRF, _method: 'delete' },
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: (res) => {
                Swal.fire('Berhasil!', res.message || 'Data siswa berhasil dihapus.', 'success')
                    .then(() => location.reload());
            },
            error: (xhr) => {
                const pesan = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menghapus siswa.';
                Swal.fire('Gagal!', pesan, 'error');
            }
        });
    });
}
</script>
@endpush
