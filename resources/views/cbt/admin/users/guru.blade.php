@extends('layouts.cbt_admin')
@section('title', 'User Guru')
@section('page-title', 'Manajemen User Guru')
@section('page-icon', 'bi-person-video3')
@section('page-subtitle', 'Kelola akun akses portal guru, status aktivasi, dan reset sesi login')

{{-- Remah lebih pendek dari page-title: roti panjang "Manajemen User Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">User Guru</li>
@endsection

@section('content')

@php
    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $btnPrimary = 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary';
    $btnGhost = 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $btnSuccess = 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500';
    $btnDangerOutline = 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2';
@endphp

{{-- ── Stat mini cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <x-admin::card class="flex items-center gap-3" padding="p-3">
        <div class="flex shrink-0 items-center justify-center rounded-lg"
             style="width:40px;height:40px;background:#ede9fe;color:#7c3aed;font-size:1.1rem;">
            <i class="bi bi-person-workspace" aria-hidden="true"></i>
        </div>
        <div>
            <p class="text-[0.68rem] font-bold uppercase tracking-wide text-slate-500">Total Guru</p>
            <p class="text-xl font-black text-slate-800 dark:text-slate-100">{{ $totalTeachers }}</p>
        </div>
    </x-admin::card>
    <x-admin::card class="flex items-center gap-3" padding="p-3">
        <div class="flex shrink-0 items-center justify-center rounded-lg"
             style="width:40px;height:40px;background:#dcfce7;color:#15803d;font-size:1.1rem;">
            <i class="bi bi-shield-check" aria-hidden="true"></i>
        </div>
        <div>
            <p class="text-[0.68rem] font-bold uppercase tracking-wide text-slate-500">Akun Aktif</p>
            <p class="text-xl font-black text-emerald-700 dark:text-emerald-400">{{ $totalActive }}</p>
        </div>
    </x-admin::card>
    <x-admin::card class="flex items-center gap-3" padding="p-3">
        <div class="flex shrink-0 items-center justify-center rounded-lg"
             style="width:40px;height:40px;background:#fef9c3;color:#a16207;font-size:1.1rem;">
            <i class="bi bi-person-exclamation" aria-hidden="true"></i>
        </div>
        <div>
            <p class="text-[0.68rem] font-bold uppercase tracking-wide text-slate-500">Belum Ada Akun</p>
            <p class="text-xl font-black text-amber-700 dark:text-amber-400">{{ $totalNoAccount }}</p>
        </div>
    </x-admin::card>
</div>

{{-- ── Mass actions + filter ───────────────────────────────────────────────── --}}
<div class="mb-3 flex flex-col justify-between gap-2 md:flex-row md:items-center">
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline"
              data-confirm="Aktifkan seluruh akun guru?">
            @csrf <input type="hidden" name="action" value="activate_all">
            <button type="submit" class="{{ $btnSuccess }}">
                <i class="bi bi-check-all" aria-hidden="true"></i> Aktifkan Semua
            </button>
        </form>
        <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline"
              data-confirm="Nonaktifkan seluruh akun guru?">
            @csrf <input type="hidden" name="action" value="deactivate_all">
            <button type="submit" class="{{ $btnDangerOutline }}">
                <i class="bi bi-slash-circle" aria-hidden="true"></i> Nonaktifkan Semua
            </button>
        </form>
    </div>
    <form method="GET" action="{{ route('cbt.admin.users.guru.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="status" class="{{ $inp }} w-auto">
            <option value="">Semua Status</option>
            <option value="active"     {{ $status === 'active'     ? 'selected' : '' }}>Hanya Aktif</option>
            <option value="inactive"   {{ $status === 'inactive'   ? 'selected' : '' }}>Hanya Nonaktif</option>
            <option value="no_account" {{ $status === 'no_account' ? 'selected' : '' }}>Belum Ada Akun</option>
        </select>
        <div class="flex w-[230px] items-stretch overflow-hidden rounded-lg border border-line bg-surface shadow-xs focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
            <span class="flex items-center px-2.5 text-slate-400"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / NIP / username…"
                   class="w-full border-0 bg-transparent px-1 py-2 text-xs text-default focus:outline-none">
        </div>
        <button type="submit" class="{{ $btnPrimary }}">Filter</button>
        @if ($search || $status)
            <a href="{{ route('cbt.admin.users.guru.index') }}" class="{{ $btnGhost }}">Reset</a>
        @endif
    </form>
</div>

{{-- ── Table card ───────────────────────────────────────────────────────────── --}}
<div x-data="{
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '' },
    openPassword(id, name, username) {
        this.currentUser = { id, name, username };
        this.modalPasswordOpen = true;
    }
}">
<x-admin::card padding="p-0" class="mb-5">
    <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-person-video3 mr-1" aria-hidden="true"></i> Daftar Akun Guru</h4>
        <span class="text-xs text-slate-500">{{ $teachers->total() }} guru</span>
    </div>
    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="w-[50px] px-4 py-2.5 text-center font-semibold">#</th>
                        <th class="w-[22%] px-4 py-2.5 text-left font-semibold">Nama Guru</th>
                        <th class="w-[14%] px-4 py-2.5 text-left font-semibold">NIP</th>
                        <th class="w-[16%] px-4 py-2.5 text-left font-semibold">Username</th>
                        <th class="w-[13%] px-4 py-2.5 text-center font-semibold">Status Akun</th>
                        <th class="w-[13%] px-4 py-2.5 text-center font-semibold">Sesi Aktif</th>
                        <th class="w-[22%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($teachers as $i => $t)
                        <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 text-center font-mono text-slate-500">{{ $teachers->firstItem() + $i }}</td>
                            <td class="px-4 py-2.5 font-bold text-slate-800">{{ $t->name }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-600">{{ $t->nip ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-600">
                                @if ($t->user)
                                    <span class="font-bold text-primary-600">{{ $t->user->username }}</span>
                                @else
                                    <em class="text-slate-400">Belum dibuat</em>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if (! $t->user)
                                    <x-admin::badge variant="secondary">Tanpa Akun</x-admin::badge>
                                @elseif ($t->user->is_active)
                                    <x-admin::badge variant="success" icon="bi-check-circle-fill">Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger" icon="bi-x-circle-fill">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($t->user && $t->user->current_session_id)
                                    <x-admin::badge variant="warning"><i class="bi bi-circle-fill" style="font-size:.4rem;" aria-hidden="true"></i> Online</x-admin::badge>
                                @else
                                    <span class="text-xs text-slate-400">Idle</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                    @if (! $t->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.activate', $t->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="{{ $btnPrimary }}" title="Buat Akun">
                                                <i class="bi bi-plus-circle" aria-hidden="true"></i> Buat Akun
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.toggle_status', $t->user->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="{{ $iconBtn }} {{ $t->user->is_active ? 'border-red-300 text-red-600 hover:bg-red-50 focus-visible:ring-red-400' : 'border-emerald-300 text-emerald-600 hover:bg-emerald-50 focus-visible:ring-emerald-400' }}"
                                                    title="{{ $t->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $t->user->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        @if ($t->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.guru.reset_login', $t->user->id) }}"
                                                  class="inline"
                                                  data-confirm="Reset sesi login {{ $t->name }}?">
                                                @csrf
                                                <button type="submit" class="{{ $iconBtn }} border-amber-300 text-amber-600 hover:bg-amber-50 focus-visible:ring-amber-400" title="Reset Login">
                                                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $t->user->id }}, '{{ addslashes($t->name) }}', '{{ $t->user->username }}')"
                                                class="{{ $iconBtn }} border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400" title="Reset Password">
                                            <i class="bi bi-key-fill" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <div class="py-10 text-center text-slate-500">
                                <i class="bi bi-person-video3 mb-2 block text-3xl text-slate-300" aria-hidden="true"></i>
                                <p>Tidak ada data guru ditemukan.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($teachers->hasPages())
        <div class="border-t border-line px-4 py-3">{{ $teachers->withQueryString()->links() }}</div>
    @endif
</x-admin::card>

{{-- Modal Reset Password (Alpine) --}}
<div x-show="modalPasswordOpen" x-cloak
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm">
    <div @click.away="modalPasswordOpen = false"
         class="w-full max-w-[400px] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-key-fill text-amber-500" aria-hidden="true"></i> Reset Kata Sandi Guru</h4>
            <button type="button" @click="modalPasswordOpen = false" aria-label="Tutup"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="'{{ url('cbt/admin/users/guru') }}/' + currentUser.id + '/reset-password'" method="POST">
            @csrf
            <div class="p-5">
                <p class="mb-3 text-[0.82rem] text-slate-600">
                    Reset sandi untuk <strong x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono"></span>):
                </p>
                <div>
                    <label for="password" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">Kata Sandi Baru</label>
                    <input id="password" type="text" name="password" value="123456" required class="{{ $inp }} font-mono">
                    <div class="mt-1 text-[0.7rem] text-slate-500">Default: <code>123456</code></div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3">
                <button type="button" @click="modalPasswordOpen = false" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-amber-950 transition hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400">
                    <i class="bi bi-save" aria-hidden="true"></i> Simpan Password
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
