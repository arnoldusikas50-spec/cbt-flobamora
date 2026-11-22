@extends('layouts.cbt_admin')
@section('title', 'User Panitia & Pengawas')
@section('page-title', 'Manajemen User Panitia & Pengawas')
@section('page-icon', 'bi-shield-lock-fill')
@section('page-subtitle', 'Kelola akun panitia, proktor, dan hak monitoring sesi ujian')

@section('content')

<div x-data="{
    modalCreateOpen: false,
    modalEditOpen: false,
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '', email: '', role: 'panitia' },
    openEdit(u) { this.currentUser = { id: u.id, name: u.name, username: u.username, email: u.email || '', role: u.role }; this.modalEditOpen = true; },
    openPassword(u) { this.currentUser = { id: u.id, name: u.name, username: u.username }; this.modalPasswordOpen = true; }
}">

@php
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400';
    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $btnPrimary = 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary';
    $btnGhost = 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2';
    $overlay = 'fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm';
    $panel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
@endphp

{{-- ── Stat mini cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    @foreach ([
        ['icon'=>'bi-shield-shaded', 'bg'=>'#dbeafe','color'=>'#1d4ed8','label'=>'Total Panitia',   'val'=>$totalPanitia],
        ['icon'=>'bi-person-video2', 'bg'=>'#ede9fe','color'=>'#7c3aed','label'=>'Total Pengawas',  'val'=>$totalPengawas],
        ['icon'=>'bi-shield-check',  'bg'=>'#dcfce7','color'=>'#15803d','label'=>'Akun Aktif',      'val'=>$totalActive],
    ] as $stat)
    <x-admin::card class="flex items-center gap-3" padding="p-3">
        <div class="flex shrink-0 items-center justify-center rounded-lg"
             style="width:40px;height:40px;background:{{ $stat['bg'] }};color:{{ $stat['color'] }};font-size:1.1rem;">
            <i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i>
        </div>
        <div>
            <p class="text-[0.68rem] font-bold uppercase tracking-wide text-slate-500">{{ $stat['label'] }}</p>
            <p class="text-xl font-black" style="color:{{ $stat['color'] }};">{{ $stat['val'] }}</p>
        </div>
    </x-admin::card>
    @endforeach
</div>

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="mb-3 flex flex-col justify-between gap-2 md:flex-row md:items-center">
    <button @click="modalCreateOpen = true" class="{{ $btnPrimary }} shrink-0">
        <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Tambah Panitia / Pengawas
    </button>
    <form method="GET" action="{{ route('cbt.admin.users.panitia.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="role" class="{{ $inp }} w-auto">
            <option value="">Semua Peran</option>
            <option value="panitia"  {{ $roleFilter === 'panitia'  ? 'selected' : '' }}>Panitia</option>
            <option value="pengawas" {{ $roleFilter === 'pengawas' ? 'selected' : '' }}>Pengawas</option>
        </select>
        <div class="flex w-[230px] items-stretch overflow-hidden rounded-lg border border-line bg-surface shadow-xs focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
            <span class="flex items-center px-2.5 text-slate-400"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / username…"
                   class="w-full border-0 bg-transparent px-1 py-1.5 text-xs text-default focus:outline-none">
        </div>
        <button type="submit" class="{{ $btnPrimary }}">Filter</button>
        @if ($search || $roleFilter)
            <a href="{{ route('cbt.admin.users.panitia.index') }}" class="{{ $btnGhost }}">Reset</a>
        @endif
    </form>
</div>

{{-- ── Table card ───────────────────────────────────────────────────────────── --}}
<x-admin::card padding="p-0" class="mb-5">
    <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-shield-lock-fill mr-1" aria-hidden="true"></i> Daftar Panitia &amp; Pengawas</h4>
        <span class="text-xs text-slate-500">{{ $users->total() }} akun</span>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="w-[46px] px-4 py-2.5 text-center font-semibold">#</th>
                        <th class="w-[20%] px-4 py-2.5 text-left font-semibold">Nama Lengkap</th>
                        <th class="w-[14%] px-4 py-2.5 text-left font-semibold">Username</th>
                        <th class="w-[18%] px-4 py-2.5 text-left font-semibold">Email</th>
                        <th class="w-[12%] px-4 py-2.5 text-center font-semibold">Peran</th>
                        <th class="w-[11%] px-4 py-2.5 text-center font-semibold">Status</th>
                        <th class="w-[10%] px-4 py-2.5 text-center font-semibold">Sesi</th>
                        <th class="w-[15%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $i => $u)
                        <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 text-center font-mono text-slate-500">{{ $users->firstItem() + $i }}</td>
                            <td class="px-4 py-2.5 font-bold text-slate-800">{{ $u->name }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-600">{{ $u->username }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $u->email ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($u->role === 'panitia')
                                    <x-admin::badge variant="primary"><i class="bi bi-shield-shaded" aria-hidden="true"></i> Panitia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="primary"><i class="bi bi-display" aria-hidden="true"></i> Pengawas</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($u->is_active)
                                    <x-admin::badge variant="success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="bi bi-x-circle-fill" aria-hidden="true"></i> Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($u->current_session_id)
                                    <x-admin::badge variant="warning"><i class="bi bi-circle-fill" style="font-size:.4rem;" aria-hidden="true"></i> Online</x-admin::badge>
                                @else
                                    <span class="text-xs text-slate-400">Idle</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                    <button type="button" @click="openEdit({{ $u->toJson() }})"
                                            class="{{ $iconBtn }} border-primary/30 text-primary hover:bg-primary/10 focus-visible:ring-primary" title="Edit">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" @click="openPassword({{ $u->toJson() }})"
                                            class="{{ $iconBtn }} border-amber-300 dark:border-amber-900/40 text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/30 focus-visible:ring-amber-400" title="Reset Password">
                                        <i class="bi bi-key-fill" aria-hidden="true"></i>
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.toggle_status', $u->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="{{ $iconBtn }} {{ $u->is_active ? 'border-red-300 text-red-600 hover:bg-red-50 focus-visible:ring-red-400' : 'border-emerald-300 text-emerald-600 hover:bg-emerald-50 focus-visible:ring-emerald-400' }}"
                                                    title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $u->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        @if ($u->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.panitia.reset_login', $u->id) }}"
                                                  class="inline"
                                                  data-confirm="Reset sesi login {{ $u->name }}?">
                                                @csrf
                                                <button type="submit" class="{{ $iconBtn }} border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400" title="Reset Sesi">
                                                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.destroy', $u->id) }}"
                                              class="inline" data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="{{ $iconBtn }} border-red-300 text-red-600 hover:bg-red-50 focus-visible:ring-red-400" title="Hapus">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <div class="py-10 text-center text-slate-500">
                                <i class="bi bi-shield-lock mb-2 block text-3xl text-slate-300" aria-hidden="true"></i>
                                <p>Tidak ada data panitia ditemukan.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($users->hasPages())
        <div class="border-t border-line px-4 py-3">{{ $users->withQueryString()->links() }}</div>
    @endif
</x-admin::card>

{{-- ── Modals (Alpine) ─────────────────────────────────────────────────────── --}}

{{-- Tambah --}}
<div x-show="modalCreateOpen" x-cloak class="{{ $overlay }}">
    <div @click.away="modalCreateOpen = false" class="{{ $panel }} max-w-md">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-person-plus-fill text-primary-600" aria-hidden="true"></i> Tambah Panitia / Pengawas</h4>
            <button type="button" @click="modalCreateOpen = false" aria-label="Tutup"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('cbt.admin.users.panitia.store') }}">
            @csrf
            <div class="p-5">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12">
                        <label for="name" class="{{ $lbl }}">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input id="name" type="text" name="name" required class="{{ $inp }}" placeholder="Contoh: Pengawas Ruang 01">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="role" class="{{ $lbl }}">Peran <span class="text-red-600">*</span></label>
                        <select id="role" name="role" required class="{{ $inp }}">
                            <option value="pengawas">Pengawas</option>
                            <option value="panitia">Panitia</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="username" class="{{ $lbl }}">Username <span class="text-red-600">*</span></label>
                        <input id="username" type="text" name="username" required class="{{ $inp }} font-mono">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email" class="{{ $lbl }}">Email</label>
                        <input id="email" type="email" name="email" class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="password" class="{{ $lbl }}">Kata Sandi <span class="text-red-600">*</span></label>
                        <input id="password" type="password" name="password" required minlength="6" class="{{ $inp }}">
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3">
                <button type="button" @click="modalCreateOpen = false" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-save" aria-hidden="true"></i> Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit --}}
<div x-show="modalEditOpen" x-cloak class="{{ $overlay }}">
    <div @click.away="modalEditOpen = false" class="{{ $panel }} max-w-md">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-pencil-square text-primary-600" aria-hidden="true"></i> Edit Panitia / Pengawas</h4>
            <button type="button" @click="modalEditOpen = false" aria-label="Tutup"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id" method="POST">
            @csrf @method('PUT')
            <div class="p-5">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12">
                        <label for="name-2" class="{{ $lbl }}">Nama Lengkap</label>
                        <input id="name-2" type="text" name="name" x-model="currentUser.name" required class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="role-2" class="{{ $lbl }}">Peran</label>
                        <select id="role-2" name="role" x-model="currentUser.role" class="{{ $inp }}">
                            <option value="pengawas">Pengawas</option>
                            <option value="panitia">Panitia</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="username-2" class="{{ $lbl }}">Username</label>
                        <input id="username-2" type="text" name="username" x-model="currentUser.username" required class="{{ $inp }} font-mono">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email-2" class="{{ $lbl }}">Email</label>
                        <input id="email-2" type="email" name="email" x-model="currentUser.email" class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="password-2" class="{{ $lbl }}">Kata Sandi Baru</label>
                        <input id="password-2" type="password" name="password" placeholder="Kosongkan jika tidak diubah" class="{{ $inp }}">
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3">
                <button type="button" @click="modalEditOpen = false" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-save" aria-hidden="true"></i> Perbarui</button>
            </div>
        </form>
    </div>
</div>

{{-- Reset Password --}}
<div x-show="modalPasswordOpen" x-cloak class="{{ $overlay }}">
    <div @click.away="modalPasswordOpen = false" class="{{ $panel }} max-w-[400px]">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-key-fill text-amber-500" aria-hidden="true"></i> Reset Kata Sandi</h4>
            <button type="button" @click="modalPasswordOpen = false" aria-label="Tutup"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id + '/change-password'" method="POST">
            @csrf
            <div class="p-5">
                <p class="mb-3 text-[0.82rem] text-slate-600">
                    Reset sandi untuk <strong x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono"></span>):
                </p>
                <div>
                    <label for="password-3" class="{{ $lbl }}">Kata Sandi Baru <span class="text-red-600">*</span></label>
                    <input id="password-3" type="password" name="password" required minlength="6" class="{{ $inp }}">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3">
                <button type="button" @click="modalPasswordOpen = false" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-amber-950 transition hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
