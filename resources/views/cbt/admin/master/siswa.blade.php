@extends('layouts.cbt_admin')
@section('title', 'Manajemen Siswa | Direktori Data Siswa')
@section('page-title', 'Manajemen Data Siswa')
@section('page-icon', 'ri-group-fill')
@section('page-subtitle', 'Kelola basis data peserta didik, status akademik, dan sinkronisasi Dapodik')

@section('page-actions')
<div class="inline-flex items-center gap-2">
    <x-admin::button variant="secondary" size="sm" icon="ri ri-download-cloud-2-fill" href="{{ route('cbt.admin.dapodik.index') }}">Sinkron Dapodik</x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="ri ri-user-add-fill" @click="$store.modals.show('#createSiswaModal')">Tambah Siswa</x-admin::button>
</div>
@endsection

@php
    // Kelas centang dipakai dua kali — baris hasil render Blade dan baris hasil AJAX —
    // supaya keduanya tidak pernah berbeda rupa.
    $centang = 'h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary-600 focus:ring-primary-500';
    $sel = 'px-4 py-2.5 align-middle';
@endphp

@section('content')
<div class="fade-in-up" x-data="siswaManager()">

    {{-- ── Stat Mini Cards ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <x-admin::stat-card
            label="Total Siswa"
            :value="$totalAll"
            icon="ri-group-fill"
            tone="var(--ynex-primary, #0b5fef)"
            soft="color-mix(in srgb, var(--ynex-primary, #0b5fef) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Siswa Aktif"
            :value="$totalAktif"
            icon="ri-user-follow-fill"
            tone="var(--ynex-success, #26bf94)"
            soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Sinkron Dapodik"
            :value="$totalDapo"
            icon="ri-cloud-fill"
            tone="var(--ynex-info, #49b6f5)"
            soft="color-mix(in srgb, var(--ynex-info, #49b6f5) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Total Rombel"
            :value="$classrooms->count()"
            icon="ri-building-line"
            tone="var(--ynex-warning, #f5b849)"
            soft="color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)"
        />
    </div>

    {{-- ── Filter Toolbar ───────────────────────────────────────────────────── --}}
    <x-admin::card class="mb-4" padding="p-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- Left: bulk action + filters --}}
            <div class="flex flex-wrap items-center gap-2">
                {{-- Bulk Action Dropdown --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button"
                            class="h-[34px] inline-flex items-center gap-1.5 px-3 text-xs font-semibold rounded-lg border border-rose-300 dark:border-rose-800/70 text-rose-700 dark:text-rose-400 bg-surface hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="selectedIds.length === 0"
                            @click="open = !open" @click.outside="open = false">
                        <i class="ri ri-checkbox-line"></i>
                        <span x-text="selectedIds.length > 0 ? `Aksi (${selectedIds.length})` : 'Aksi Massal'"></span>
                        <i class="ri ri-arrow-down-s-line ml-1 text-[0.65rem]"></i>
                    </button>
                    <div class="absolute top-full mt-1 left-0 min-w-[200px] bg-surface border border-line-strong rounded-xl shadow-pop z-[100] p-1.5"
                         x-show="open" x-cloak x-transition.opacity>
                        <a href="#" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-ink-strong hover:bg-surface-muted transition cursor-pointer" @click.prevent="bulkAction('pindah'); open=false">
                            <i class="ri ri-logout-box-r-line text-amber-500"></i> Set sebagai PINDAH
                        </a>
                        <a href="#" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-ink-strong hover:bg-surface-muted transition cursor-pointer" @click.prevent="bulkAction('keluar'); open=false">
                            <i class="ri ri-user-unfollow-line text-rose-500"></i> Set sebagai KELUAR
                        </a>
                        <div class="border-t border-line my-1"></div>
                        <a href="#" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer" @click.prevent="bulkAction('hapus'); open=false">
                            <i class="ri ri-delete-bin-fill"></i> Hapus Data Terpilih
                        </a>
                    </div>
                </div>

                {{-- Status Filter --}}
                <select id="users-filter" aria-label="Filter status siswa"
                        class="h-[34px] w-auto min-w-[140px] text-xs rounded-lg border border-line-strong bg-surface text-ink-strong px-2.5 outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer"
                        @change="onStatusChange($event.target.value)">
                    <option value="0" {{ $filter == '0' ? 'selected' : '' }}>Semua Status</option>
                    <option value="1" {{ $filter == '1' ? 'selected' : '' }}>Siswa Aktif</option>
                    <option value="2" {{ $filter == '2' ? 'selected' : '' }}>Lulus / Pindah / Keluar</option>
                    <option value="3" {{ $filter == '3' ? 'selected' : '' }}>Per Kelas</option>
                </select>

                {{-- Kelas Filter (conditional) --}}
                <div id="kelas-filter-container" class="{{ $filter == '3' ? '' : 'hidden' }}">
                    <select id="kelas-filter" aria-label="Filter kelas"
                            class="h-[34px] w-auto min-w-[130px] text-xs rounded-lg border border-line-strong bg-surface text-ink-strong px-2.5 outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer"
                            @change="muatFilter()">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach ($classrooms as $c)
                            <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Dapodik Filter --}}
                <select id="dapodik-filter" aria-label="Filter data Dapodik"
                        class="h-[34px] w-auto min-w-[140px] text-xs rounded-lg border border-line-strong bg-surface text-ink-strong px-2.5 outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer"
                        @change="muatFilter()">
                    <option value="all">Semua Data</option>
                    <option value="synced" {{ $dapodik == 'synced' ? 'selected' : '' }}>Terhubung Dapodik</option>
                    <option value="local" {{ $dapodik == 'local' ? 'selected' : '' }}>Hanya Data Lokal</option>
                </select>
            </div>

            {{-- Right: Import + Search + Refresh --}}
            <div class="flex items-center gap-2 flex-wrap">
                <x-admin::button variant="info" size="sm" icon="ri ri-upload-cloud-2-line" class="h-[34px]" href="{{ route('cbt.admin.master.siswa.create') }}">Import</x-admin::button>
                <x-admin::button variant="secondary" size="sm" icon="ri ri-file-download-line" class="h-[34px]" href="{{ route('cbt.admin.master.siswa.template') }}" title="Unduh Format Template CSV">Template</x-admin::button>
                <div class="relative w-full sm:w-60">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                    <input id="input-search" type="search" aria-label="Cari siswa"
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-line-strong bg-surface text-ink-strong placeholder:text-ink-muted focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition"
                           value="{{ $search }}"
                           placeholder="Cari nama / NIS / No. Peserta..."
                           @input.debounce.400ms="onSearch($event.target.value)">
                </div>
                <button type="button" class="h-[34px] w-9 shrink-0 inline-flex items-center justify-center text-xs font-semibold rounded-lg border border-line-strong bg-surface text-ink-muted hover:text-primary-600 dark:hover:text-primary-400 hover:bg-surface-muted transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40" @click="loadSiswa()" title="Muat ulang data" aria-label="Muat ulang data">
                    <i class="ri ri-refresh-line" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </x-admin::card>

    {{-- ── Table Card ────────────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="mb-5 overflow-hidden">
        <div class="border-b border-line bg-surface px-4 py-3 flex items-center justify-between flex-wrap gap-2">
            <div class="text-sm font-bold text-ink-strong flex items-center gap-2">
                <i class="ri ri-group-fill text-primary-500 text-sm"></i>
                Direktori Data Siswa
            </div>
            <div class="text-xs text-ink-muted" id="total-entri">
                @if ($students->total() === 0)
                    Tidak ada entri
                @else
                    Menampilkan <strong class="text-ink-strong">{{ $students->firstItem() }}–{{ $students->lastItem() }}</strong>
                    dari <strong class="text-ink-strong">{{ $students->total() }}</strong> entri
                @endif
            </div>
        </div>

        <div class="relative">
            <form id="formBulkSiswa">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm" id="table-siswa">
                        <thead>
                            <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold text-ink-muted uppercase tracking-wider">
                                <th scope="col" class="w-11 pl-4 pr-3 py-2.5">
                                    <input type="checkbox" class="{{ $centang }}"
                                           aria-label="Pilih semua siswa"
                                           @change="toggleSelectAll($event)">
                                </th>
                                <th scope="col" class="w-14 px-4 py-2.5 text-left">No.</th>
                                <th scope="col" class="px-4 py-2.5 text-left">Profil Peserta Didik</th>
                                <th scope="col" class="px-4 py-2.5 text-left">Identitas &amp; Nomor</th>
                                <th scope="col" class="w-[120px] px-4 py-2.5 text-center">Aksi</th>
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
                                <tr class="transition hover:bg-surface-muted">
                                    <td class="pl-4 pr-3 py-2.5 align-middle">
                                        <input name="checked[]"
                                               class="{{ $centang }} item-checkbox"
                                               value="{{ $s->id }}" type="checkbox"
                                               aria-label="Pilih {{ $s->name }}">
                                    </td>
                                    <td class="{{ $sel }}">
                                        <span class="font-mono text-ink-muted text-xs">#{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                    </td>
                                    <td class="{{ $sel }}">
                                        <div class="flex items-center gap-3">
                                            @if ($foto)
                                                <img class="avatar-img bg-surface-muted h-10 w-10 shrink-0 rounded-full border border-line object-cover"
                                                     src="{{ $foto }}" alt="{{ $s->name }}">
                                                <span class="avatar-initials hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-bold text-white">{{ $initials }}</span>
                                            @else
                                                <span class="avatar-initials flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-bold text-white">{{ $initials }}</span>
                                            @endif
                                            <div>
                                                <div class="font-semibold text-ink-strong text-sm mb-1">{{ $s->name }}</div>
                                                <div class="flex flex-wrap gap-1">
                                                    @if ($s->classroom)
                                                        <x-admin::badge variant="info">{{ $s->classroom->name }}</x-admin::badge>
                                                    @endif
                                                    <x-admin::badge :variant="$stInfo['cls']">{{ $stInfo['label'] }}</x-admin::badge>
                                                    @if ($s->gender)
                                                        <x-admin::badge variant="secondary" :icon="($s->gender === 'L' ? 'ri-men-line' : 'ri-women-line')">
                                                            {{ $s->gender === 'L' ? 'L' : 'P' }}
                                                        </x-admin::badge>
                                                    @endif
                                                    @if ($s->dapodik_id)
                                                        <x-admin::badge variant="success" icon="ri ri-cloud-fill" title="ID Dapodik: {{ $s->dapodik_id }}">Dapodik</x-admin::badge>
                                                    @else
                                                        <x-admin::badge variant="secondary" icon="ri ri-cloud-off-line" class="opacity-75">Lokal</x-admin::badge>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="{{ $sel }}">
                                        <div class="font-mono text-xs text-ink-strong mb-0.5">
                                            <span class="text-ink-muted mr-1">NIS</span><strong>{{ $s->nis ?: '—' }}</strong>
                                            <span class="text-line-strong mx-1">|</span>
                                            <span class="text-ink-muted mr-1">NISN</span><strong>{{ $s->nisn ?: '—' }}</strong>
                                        </div>
                                        <div class="text-xs text-ink-muted">
                                            No. Peserta:
                                            <code class="font-mono font-semibold text-primary">{{ $s->participant_number ?: '—' }}</code>
                                        </div>
                                    </td>
                                    <td class="{{ $sel }} text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <button type="button"
                                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0b5fef]/40 border-[color-mix(in_srgb,#0b5fef_22%,transparent)] bg-[color-mix(in_srgb,#0b5fef_12%,transparent)] text-[#0b5fef] hover:border-[#0b5fef] hover:bg-[#0b5fef]"
                                                    data-aksi="detail" data-siswa-id="{{ $s->id }}"
                                                    title="Detail Profil" aria-label="Detail profil {{ $s->name }}">
                                                <i class="ri ri-eye-line" aria-hidden="true"></i>
                                            </button>
                                            <a class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6d28d9]/40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                               href="{{ route('cbt.admin.master.siswa.edit', $s->id) }}"
                                               title="Edit Profil Siswa" aria-label="Edit profil {{ $s->name }}">
                                                <i class="ri ri-edit-line" aria-hidden="true"></i>
                                            </a>
                                            <button type="button"
                                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#dc2626]/40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                                    data-aksi="hapus" data-siswa-id="{{ $s->id }}"
                                                    data-siswa-nama="{{ $s->name }}"
                                                    title="Hapus" aria-label="Hapus {{ $s->name }}">
                                                <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center">
                                        <x-admin::empty-state icon="ri-user-unfollow-line"
                                                              title="Database Siswa Kosong"
                                                              text="Tidak ada record siswa yang sesuai dengan kriteria filter."
                                                              size="sm" />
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
                    <div class="text-xs text-ink-muted mt-2">Memuat data...</div>
                </div>
            </div>
        </div>

        {{-- Pagination Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-line bg-surface-muted">
            <div class="text-xs text-ink-muted font-semibold" id="pagination-info">
                @if ($students->total() === 0)
                    Tidak ada entri
                @else
                    Halaman <strong class="text-ink-strong">{{ $students->currentPage() }}</strong> dari <strong class="text-ink-strong">{{ $students->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong class="text-ink-strong">{{ $students->total() }}</strong> total entri
                @endif
            </div>
            <div id="pagination-wrapper">
                {{ $students->links() }}
            </div>
        </div>
    </x-admin::card>

</div>{{-- end x-data="siswaManager()" --}}


{{-- ════════════════════════════════════════════════════════════════════════════
     Modal: Tambah Peserta Didik Baru
     ════════════════════════════════════════════════════════════════════════════ --}}
<x-admin::modal id="createSiswaModal" title="Tambah Peserta Didik Baru" subtitle="Isi data dasar siswa untuk mendaftarkan ke sistem" header-icon="ri ri-user-add-fill">
    <x-slot:footer>
        <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
        <x-admin::button variant="primary" size="sm" form="createSiswaForm">Simpan Siswa</x-admin::button>
    </x-slot:footer>
    <form id="createSiswaForm" action="{{ route('cbt.admin.master.siswa.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            <x-admin::form-input name="nama_siswa" label="Nama Lengkap" required placeholder="Contoh: Achmad Rifai" icon="ri ri-user-line" />
            <x-admin::form-input name="nis" label="NIS" required placeholder="NIS Siswa" icon="ri ri-hashtag" />
            <x-admin::form-input name="nisn" label="NISN" placeholder="NISN Siswa" icon="ri ri-hashtag" />
            <x-admin::form-input name="username" label="Username Login" placeholder="Kosongkan = sama dengan NIS" icon="ri ri-user-line" />
            <x-admin::form-input name="password" label="Password Login" type="password" placeholder="Default: password123" icon="ri ri-key-line" />
            <x-admin::form-input name="classroom_id" type="select" label="Kelas / Rombel" :options="[0 => '-- Pilih Kelas --'] + $classrooms->pluck('name', 'id')->toArray()" />
            <x-admin::form-input name="jenis_kelamin" type="select" label="Jenis Kelamin" :options="['L' => 'Laki-laki (L)', 'P' => 'Perempuan (P)']" />
            <x-admin::form-input name="agama" type="select" label="Agama" :options="['Islam' => 'Islam', 'Kristen' => 'Kristen', 'Katolik' => 'Katolik', 'Hindu' => 'Hindu', 'Buddha' => 'Buddha', 'Khonghucu' => 'Khonghucu', 'Lainnya' => 'Lainnya']" />
        </div>
    </form>
</x-admin::modal>

{{-- ════════════════════════════════════════════════════════════════════════════
     Modal: Detail Profil & Dapodik Siswa
     ════════════════════════════════════════════════════════════════════════════ --}}
<x-admin::modal id="modalDetailSiswa" title="Detail Profil & Data Dapodik" subtitle="Informasi lengkap peserta didik" header-icon="ri ri-id-card-fill">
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
// Rupa pager: tiga set utilitas utuh, bukan kelas dasar bertumpuk.
const PAGER_BASE = 'inline-flex h-7 min-w-7 items-center justify-center rounded-md border px-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40';
const PAGER_NORMAL = PAGER_BASE + ' border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong';
const PAGER_AKTIF = PAGER_BASE + ' is-active border-primary-600 bg-primary-600 text-white hover:bg-primary-600 hover:text-white';
const PAGER_MATI = PAGER_NORMAL + ' is-disabled pointer-events-none opacity-50';

// Semua URL aksi dari nama rute, bukan string yang dirangkai sendiri: kalau rute
// berganti prefix, yang berubah cuma satu tempat dan penjaga bisa membacanya.
const URL_LIST     = @json(route('cbt.admin.master.siswa.list'));
const URL_BULK     = @json(route('cbt.admin.master.siswa.bulk_action'));
const URL_SHOW     = @json(route('cbt.admin.master.siswa.show',     ['siswa' => '__ID__']));
const URL_EDIT     = @json(route('cbt.admin.master.siswa.edit',     ['siswa' => '__ID__']));
const URL_DELETE   = @json(route('cbt.admin.master.siswa.destroy',  ['siswa' => '__ID__']));
const TOKEN_CSRF   = @json(csrf_token());
const FOTO_CADANGAN = @json(asset('assets/img/siswa_sm.png'));
const KELAS_CENTANG = 'h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary-600 focus:ring-primary-500';
const SEL = 'px-4 py-2.5 align-middle';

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

// Lencana Tailwind — sengaja sama persis dengan komponen badge admin (admin::badge) supaya
// baris hasil AJAX tidak berbeda rupa dengan baris hasil render Blade.
const BADGE_VARIAN = {
    primary:   'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400',
    secondary: 'bg-ink/10 text-ink-muted ring-line-strong',
    success:   'bg-success-500/15 text-emerald-700 ring-success-500/25 dark:text-success-500',
    danger:    'bg-danger-500/15 text-rose-700 ring-danger-500/25 dark:text-danger-500',
    warning:   'bg-warning-500/20 text-amber-800 ring-warning-500/30 dark:text-warning-500',
    info:      'bg-info-500/15 text-sky-700 ring-info-500/25 dark:text-info-500',
};

function badge(variant, isi) {
    return `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full font-semibold leading-tight ring-1 ring-inset px-2 py-0.5 text-[0.7rem] ${BADGE_VARIAN[variant] || BADGE_VARIAN.secondary}">${isi}</span>`;
}

// Sama dengan baris kosong versi Blade supaya baris pesan hasil AJAX serupa:
// keduanya memakai satu komponen rumah `.empty-state`.
function barisPesan(ikon, judul, isi) {
    return `<tr><td colspan="5" class="px-4 py-10 text-center">
                <div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center text-ink-muted [&_i]:mb-2 [&_i]:text-[2.5rem] [&_i]:opacity-40">
                    <div class="flex flex-col items-center justify-center gap-1 text-center py-12">
                        <i class="ri ${esc(ikon)} text-5xl text-ink-muted/70 mb-1" aria-hidden="true"></i>
                        <div class="text-sm font-semibold text-ink">${esc(judul)}</div>
                        <p class="max-w-md text-sm text-ink-muted">${esc(isi)}</p>
                    </div>
                </div>
            </td></tr>`;
}

// ── Pager ────────────────────────────────────────────────────────────────────
// Blade (footer) dan salinan ini harus menghasilkan markup yang sama persis:
// utilitas pager rumah (PAGER_*) + kontrak data-halaman.
let siswaKomponen = null;

function tautanHalaman(nomor) {
    const filter = (window.siswaKomponen && typeof window.siswaKomponen.filterDitampilkan === 'function')
        ? window.siswaKomponen.filterDitampilkan()
        : { filter: '', kelas: '', dapodik: 'all' };
    const searchVal = (document.getElementById('input-search')?.value || '').trim();

    const param = new URLSearchParams(window.location.search || '');
    param.set('page', String(Number(nomor) || 1));
    if (searchVal && searchVal !== 'null') param.set('search', searchVal); else param.delete('search');
    if (filter.filter && filter.filter !== '0') param.set('filter', filter.filter); else param.delete('filter');
    if (filter.kelas) param.set('kelas', filter.kelas); else param.delete('kelas');
    if (filter.dapodik && filter.dapodik !== 'all') param.set('dapodik', filter.dapodik); else param.delete('dapodik');

    return window.location.pathname + '?' + param.toString();
}

function tombolHalaman(nomor, label, kelas, aria) {
    const n = Number(nomor) || 1;
    const keadaan = kelas || '';
    const rupa = keadaan.includes('is-active') ? PAGER_AKTIF : (keadaan.includes('is-disabled') ? PAGER_MATI : PAGER_NORMAL);

    return `<li><a class="${rupa}" href="${tautanHalaman(n)}" data-halaman="${n}" aria-label="${esc(aria || 'Halaman ' + n)}">${label}</a></li>`;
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

    let item = tombolHalaman(Math.max(1, halaman - 1), '<i class="ri ri-arrow-left-s-line"></i>',
        halaman <= 1 ? 'is-disabled' : '', 'Halaman sebelumnya');

    for (let i = 1; i <= terakhir; i++) {
        if (terakhir > 7 && i > 2 && i < terakhir - 1 && Math.abs(i - halaman) > 1) {
            if (i === 3 || i === terakhir - 2) {
                item += `<li><span class="${PAGER_MATI}">&hellip;</span></li>`;
            }
            continue;
        }
        item += tombolHalaman(i, String(i), i === halaman ? 'is-active' : '');
    }

    item += tombolHalaman(Math.min(terakhir, halaman + 1), '<i class="ri ri-arrow-right-s-line"></i>',
        halaman >= terakhir ? 'is-disabled' : '', 'Halaman berikutnya');

    wadah.innerHTML = `<ul class="flex flex-wrap items-center gap-1">${item}</ul>`;
}

function siswaManager() {
    return {
        selectedIds: [],
        searchQuery: @json($search ?? ''),
        page: {{ (int) $students->currentPage() }},
        limit: {{ (int) $students->perPage() }},
        halamanTerakhir: {{ max(1, $students->lastPage()) }},

        init() {
            window.siswaKomponen = this;
            siswaKomponen = this;
            this.pasangDelegasi();
            this.perbaikiAvatarRusak();
        },

        // Foto yang gagal dimuat sebelum skrip ini terpasang tidak memicu event error lagi,
        // jadi periksa sekali saat init lalu serahkan ke listener error yang sama.
        perbaikiAvatarRusak() {
            document.querySelectorAll('#table-body img.avatar-img').forEach((img) => {
                if (img.complete && img.naturalWidth === 0) {
                    img.dispatchEvent(new Event('error'));
                }
            });
        },

        pasangDelegasi() {
            document.getElementById('pagination-wrapper')?.addEventListener('click', (e) => {
                const tautan = e.target.closest('[data-halaman]');
                if (!tautan) return;
                e.preventDefault();
                if (tautan.classList.contains('is-disabled') || tautan.classList.contains('is-active')) return;
                this.gantiHalaman(tautan.dataset.halaman);
            });
        },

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

        async loadSiswa() {
            const loading = document.getElementById('loading');
            if (loading) loading.classList.remove('hidden');

            const searchVal = (document.getElementById('input-search')?.value || this.searchQuery || '').trim();
            const filterObj = this.filterDitampilkan();

            const param = new URLSearchParams();
            param.set('page', String(this.page));
            param.set('limit', String(this.limit));
            if (searchVal && searchVal !== 'null' && searchVal !== 'undefined') {
                param.set('search', searchVal);
            }
            if (filterObj.filter && filterObj.filter !== '0') {
                param.set('filter', filterObj.filter);
            }
            if (filterObj.kelas) {
                param.set('kelas', filterObj.kelas);
            }
            if (filterObj.dapodik && filterObj.dapodik !== 'all') {
                param.set('dapodik', filterObj.dapodik);
            }

            // Selaraskan URL browser tanpa reload penuh agar filter & nomor halaman tersimpan
            const newUrl = `${window.location.pathname}?${param.toString()}`;
            window.history.replaceState({ page: this.page }, '', newUrl);

            try {
                const res = await fetch(URL_LIST + '?' + param.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const data = await res.json();

                this.halamanTerakhir = Math.max(1, Number(data.pages) || 1);
                this.renderTable(data);
                renderPaginasi(data);
            } catch (e) {
                // Tanpa pesan, layar hanya berhenti berputar dan admin tidak tahu
                // filternya gagal atau memang kosong.
                const tbody = document.getElementById('table-body');
                if (tbody) tbody.innerHTML = barisPesan('ri-wifi-off-line', 'Daftar siswa tidak bisa dimuat', 'Koneksi ke server terputus — coba muat ulang.');
                renderPaginasi({}, 'Jumlah entri tidak diketahui — muat ulang.');
            } finally {
                if (loading) loading.classList.add('hidden');
            }
        },

        renderTable(data) {
            const tbody = document.getElementById('table-body');
            const info  = document.getElementById('total-entri');

            if (!data.lists || data.lists.length === 0) {
                tbody.innerHTML = barisPesan('ri-user-unfollow-line', 'Database Siswa Kosong', 'Tidak ada record siswa yang sesuai dengan kriteria filter.');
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
                const klsBadge = s.nama_kelas ? badge('info', esc(s.nama_kelas)) : '';
                const stBadge = badge(st.cls, esc(st.label));
                const genderBadge = s.jenis_kelamin
                    ? badge('secondary', `<i class="ri ri-${s.jenis_kelamin === 'L' ? 'men-line' : 'women-line'}" aria-hidden="true"></i>${esc(s.jenis_kelamin)}`)
                    : '';
                const dapoBadge = s.dapo_id
                    ? badge('success', `<i class="ri ri-cloud-fill" aria-hidden="true"></i>Dapodik`)
                    : `<span class="opacity-75">${badge('secondary', '<i class="ri ri-cloud-off-line" aria-hidden="true"></i>Lokal')}</span>`;

                const nama = esc(s.nama);
                const initials = s.nama ? String(s.nama).charAt(0).toUpperCase() : '?';
                const avatarHtml = s.foto && !String(s.foto).includes('siswa_sm.png')
                    ? `<img class="avatar-img bg-surface-muted h-10 w-10 shrink-0 rounded-full border border-line object-cover" src="${esc(s.foto)}" alt="${nama}">
                       <span class="avatar-initials hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-bold text-white">${esc(initials)}</span>`
                    : `<span class="avatar-initials flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-bold text-white">${esc(initials)}</span>`;

                const numPad = String(mulai + idx + 1).padStart(2, '0');

                html += `
                <tr class="transition hover:bg-surface-muted">
                    <td class="pl-4 pr-3 py-2.5 align-middle">
                        <input name="checked[]" class="${KELAS_CENTANG} item-checkbox"
                               value="${esc(s.id_siswa)}" type="checkbox"
                               aria-label="Pilih ${nama}">
                    </td>
                    <td class="${SEL}"><span class="font-mono text-ink-muted text-xs">#${esc(numPad)}</span></td>
                    <td class="${SEL}">
                        <div class="flex items-center gap-3">
                            ${avatarHtml}
                            <div>
                                <div class="font-semibold text-ink-strong text-sm mb-1">${nama}</div>
                                <div class="flex flex-wrap gap-1">${klsBadge}${stBadge}${genderBadge}${dapoBadge}</div>
                            </div>
                        </div>
                    </td>
                    <td class="${SEL}">
                        <div class="font-mono text-xs text-ink-strong mb-0.5">
                            <span class="text-ink-muted mr-1">NIS</span><strong>${esc(s.nis || '—')}</strong>
                            <span class="text-line-strong mx-1">|</span>
                            <span class="text-ink-muted mr-1">NISN</span><strong>${esc(s.nisn || '—')}</strong>
                        </div>
                        <div class="text-xs text-ink-muted">
                            No. Peserta:
                            <code class="font-mono font-semibold text-primary">${esc(s.participant_number || '—')}</code>
                        </div>
                    </td>
                    <td class="${SEL} text-center">
                        <div class="flex items-center justify-center gap-1">
                            <button type="button"
                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0b5fef]/40 border-[color-mix(in_srgb,#0b5fef_22%,transparent)] bg-[color-mix(in_srgb,#0b5fef_12%,transparent)] text-[#0b5fef] hover:border-[#0b5fef] hover:bg-[#0b5fef]"
                                    data-aksi="detail" data-siswa-id="${esc(s.id_siswa)}"
                                    title="Detail Profil" aria-label="Detail profil ${nama}">
                                <i class="ri ri-eye-line" aria-hidden="true"></i>
                            </button>
                            <a class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6d28d9]/40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                               href="${urlTautan(URL_EDIT, s.id_siswa)}"
                               title="Edit Profil Siswa" aria-label="Edit profil ${nama}">
                                <i class="ri ri-edit-line" aria-hidden="true"></i>
                            </a>
                            <button type="button"
                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#dc2626]/40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                    data-aksi="hapus" data-siswa-id="${esc(s.id_siswa)}"
                                    data-siswa-nama="${nama}"
                                    title="Hapus" aria-label="Hapus ${nama}">
                                <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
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

        async bulkAction(actionId) {
            if (this.selectedIds.length === 0) return;
            const count = this.selectedIds.length;
            const textMap = {
                hapus:  `menghapus ${count} siswa terpilih`,
                pindah: `mengubah status menjadi PINDAH untuk ${count} siswa`,
                keluar: `mengubah status menjadi KELUAR untuk ${count} siswa`,
            };

            const lanjut = await cbtConfirm(`Apakah Anda yakin ingin ${textMap[actionId]}?`, {
                title: 'Konfirmasi Aksi Massal',
                icon: actionId === 'hapus' ? 'warning' : 'question',
                okText: 'Ya, Lanjutkan!',
            });
            if (!lanjut) return;

            const body = new FormData();
            body.set('_token', TOKEN_CSRF);
            body.set('aksi', actionId);
            this.selectedIds.forEach((id) => body.append('checked[]', id));

            try {
                const res = await fetch(URL_BULK, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body,
                });
                const jawab = await res.json().catch(() => ({}));

                // 422 (tidak ada siswa terpilih / aksi ditolak server) bukan sukses —
                // tanpa cabang ini pesannya berubah jadi "Terjadi kesalahan sistem."
                if (!res.ok) {
                    cbtToast('error', (jawab && jawab.message) || (res.status === 422 ? 'Gagal memproses aksi.' : 'Terjadi kesalahan sistem.'));

                    return;
                }

                if (jawab.status) {
                    cbtToast('success', jawab.message || 'Aksi massal berhasil.');
                    location.reload();

                    return;
                }

                cbtToast('error', jawab.message || 'Gagal memproses aksi.');
            } catch (e) {
                cbtToast('error', 'Koneksi ke server terputus.');
            }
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
        if (halaman.classList.contains('is-disabled') || halaman.classList.contains('is-active')) {
            return;
        }
        const inst = window.siswaKomponen || siswaKomponen;
        if (inst) inst.gantiHalaman(halaman.dataset.halaman);

        return;
    }

    const tombol = e.target.closest('[data-aksi]');
    if (!tombol) return;

    const id = tombol.dataset.siswaId;
    const nama = tombol.dataset.siswaNama;

    if (tombol.dataset.aksi === 'detail') tampilDetail(id);
    if (tombol.dataset.aksi === 'hapus') hapusSiswa(id, nama);
});

// Baris AJAX disisipkan setelah Alpine init, jadi atribut @change-nya tidak pernah
// terikat. Satu listener dokumen menutup itu untuk baris Blade maupun baris AJAX.
document.addEventListener('change', function (e) {
    if (e.target.classList && e.target.classList.contains('item-checkbox') && siswaKomponen) {
        siswaKomponen.onCheckboxChange();
    }
});

// Foto gagal → ganti dengan inisial (baris daftar) atau foto cadangan (modal detail).
document.addEventListener('error', function (e) {
    const img = e.target;
    if (img.tagName !== 'IMG') return;

    if (img.classList.contains('avatar-img')) {
        img.style.display = 'none';
        const awal = img.parentElement ? img.parentElement.querySelector('.avatar-initials') : null;
        if (awal) {
            awal.classList.remove('hidden');
            awal.classList.add('flex');
        }
    } else if (!img.dataset.cadangan) {
        img.dataset.cadangan = '1';
        img.src = FOTO_CADANGAN;
    }
}, true);

async function tampilDetail(id) {
    const badan = document.getElementById('detailSiswaBody');
    badan.innerHTML = `
        <div class="text-center py-5">
            <div class="inline-block h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" role="status">
                <span class="sr-only">Memuat...</span>
            </div>
            <div class="text-xs text-ink-muted mt-2">Memuat profil siswa...</div>
        </div>`;
    Alpine.store('modals').show('#modalDetailSiswa');

    try {
        const res = await fetch(urlTautan(URL_SHOW, id), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const jawab = await res.json();

        if (!jawab.status || !jawab.data) {
            badan.innerHTML = `<div role="alert" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-800 dark:text-rose-200 text-xs">Detail siswa tidak tersedia.</div>`;

            return;
        }

        const s = jawab.data;
        const dapoHtml = s.dapo_id
            ? `<div class="flex items-center gap-2.5 p-3 mb-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60">
                   <i class="ri ri-cloud-fill text-emerald-600 dark:text-emerald-400 text-xl" aria-hidden="true"></i>
                   <div>
                       <strong class="text-emerald-800 dark:text-emerald-200 block text-xs">Terhubung Web Service Dapodik</strong>
                       <span class="text-xs text-ink-muted">ID Dapodik: <code class="bg-surface px-1.5 py-0.5 rounded border border-line">${esc(s.dapo_id)}</code></span>
                   </div>
               </div>`
            : `<div class="flex items-center gap-2.5 p-3 mb-4 rounded-xl bg-surface-muted border border-line">
                   <i class="ri ri-cloud-off-line text-ink-muted text-xl" aria-hidden="true"></i>
                   <div>
                       <strong class="text-ink-strong block text-xs">Belum Terhubung Dapodik</strong>
                       <span class="text-xs text-ink-muted">Buka menu Sinkron Dapodik untuk menyelaraskan data siswa ini.</span>
                   </div>
               </div>`;

        const isian = (label, nilai) => `<div><span class="text-ink-muted">${label}:</span> <span class="font-medium text-ink-strong">${esc(nilai || '—')}</span></div>`;

        badan.innerHTML = `
            ${dapoHtml}
            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 text-left">
                <div class="md:col-span-4 text-center border-b md:border-b-0 md:border-r border-line pb-4 md:pb-0 md:pr-4">
                    <img src="${esc(s.foto)}" class="w-24 h-24 object-cover rounded-full shadow-xs border border-line p-1 mx-auto mb-3"
                         alt="${esc(s.nama)}">
                    <h6 class="font-bold text-ink-strong mb-1 text-sm">${esc(s.nama)}</h6>
                    <div class="flex flex-wrap justify-center gap-1">
                        ${badge('info', esc(s.nama_kelas || 'Tanpa Kelas'))}
                        ${badge('secondary', s.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan')}
                    </div>
                </div>
                <div class="md:col-span-8">
                    <h6 class="font-bold text-primary-600 dark:text-primary-400 pb-2 mb-3 border-b border-line text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i class="ri ri-profile-fill" aria-hidden="true"></i> Identitas Peserta Didik
                    </h6>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div><span class="text-ink-muted">NIS:</span> <strong class="text-ink-strong">${esc(s.nis || '—')}</strong></div>
                        <div><span class="text-ink-muted">NISN:</span> <strong class="text-ink-strong">${esc(s.nisn || '—')}</strong></div>
                        <div><span class="text-ink-muted">No. Peserta:</span> <strong class="text-primary-600 dark:text-primary-400">${esc(s.participant_number || '—')}</strong></div>
                        ${isian('Agama', s.agama)}
                        ${isian('Tempat Lahir', s.tempat_lahir)}
                        ${isian('Tgl Lahir', s.tanggal_lahir)}
                        ${isian('No. HP', s.hp)}
                        <div><span class="text-ink-muted">Username:</span> <code class="px-1.5 py-0.5 rounded bg-surface-muted border border-line text-ink-strong">${esc(s.username || '—')}</code></div>
                    </div>
                    <h6 class="font-bold text-primary-600 dark:text-primary-400 pb-2 mt-4 mb-2 border-b border-line text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i class="ri ri-group-line" aria-hidden="true"></i> Data Orang Tua &amp; Alamat
                    </h6>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        ${isian('Nama Ayah', s.nama_ayah)}
                        ${isian('Nama Ibu', s.nama_ibu)}
                        <div class="col-span-2"><span class="text-ink-muted">Alamat:</span> <span class="font-medium text-ink-strong">${esc(s.alamat || '—')}</span></div>
                    </div>
                </div>
            </div>`;
    } catch (e) {
        badan.innerHTML = `<div role="alert" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-800 dark:text-rose-200 text-xs">Gagal memuat detail profil siswa.</div>`;
    }
}

async function hapusSiswa(id, nama) {
    const lanjut = await cbtConfirm(`Apakah Anda yakin ingin menghapus data siswa ${nama}? Tindakan ini tidak dapat dibatalkan.`, {
        title: 'Hapus Data Siswa?',
        icon: 'warning',
        okText: 'Ya, Hapus!',
    });
    if (!lanjut) return;

    const body = new FormData();
    body.set('_token', TOKEN_CSRF);
    body.set('_method', 'delete');

    try {
        const res = await fetch(urlTautan(URL_DELETE, id), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body,
        });
        const jawab = await res.json().catch(() => ({}));

        if (!res.ok) {
            cbtToast('error', (jawab && jawab.message) || 'Gagal menghapus siswa.');

            return;
        }

        cbtToast('success', jawab.message || 'Data siswa berhasil dihapus.');
        location.reload();
    } catch (e) {
        cbtToast('error', 'Koneksi ke server terputus.');
    }
}
</script>
@endpush
