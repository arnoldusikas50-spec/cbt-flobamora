@extends('layouts.cbt_admin')
@section('title', 'User Administrator')
@section('page-title', 'Manajemen User Administrator')
@section('page-icon', 'bi-person-badge')
@section('page-subtitle', 'Kelola akun administrator portal CBT')

@section('content')

@php
    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400';
    $btnPrimary = 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary';
    $btnGhost = 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $iconBtn = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2';
@endphp

<div x-data="{
    modalOpen: false,
    editing: false,
    current: { id: null, name: '', username: '', email: '', password: '' },
    openCreate() {
        this.editing = false;
        this.current = { id: null, name: '', username: '', email: '', password: '' };
        this.modalOpen = true;
    },
    openEdit(id, name, username, email) {
        this.editing = true;
        this.current = { id, name, username, email, password: '' };
        this.modalOpen = true;
    }
}">

{{-- ── Tombol Tambah ── --}}
<div class="mb-3 flex justify-end">
    <button type="button" @click="openCreate()" class="{{ $btnPrimary }}">
        <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Tambah Admin
    </button>
</div>

{{-- ── Daftar Administrator ── --}}
<x-admin::card title="Daftar Administrator" icon="bi bi-person-badge" padding="p-0" class="mb-5">
    <div class="overflow-x-auto">
        <table class="w-full border-collapse cbt-admin-table">
            <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[25%] px-4 py-2.5 text-left font-semibold">Nama Lengkap</th>
                    <th class="w-[18%] px-4 py-2.5 text-left font-semibold">Username</th>
                    <th class="w-[22%] px-4 py-2.5 text-left font-semibold">Email</th>
                    <th class="w-[15%] px-4 py-2.5 text-center font-semibold">Status</th>
                    <th class="w-[20%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($admins as $admin)
                    <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-2.5 font-bold text-slate-800">{{ $admin->name }}</td>
                        <td class="px-4 py-2.5 font-mono text-slate-600">{{ $admin->username }}</td>
                        <td class="px-4 py-2.5 text-slate-600">{{ $admin->email ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-center">
                            @if ($admin->is_active)
                                <x-admin::badge variant="success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Aktif</x-admin::badge>
                            @else
                                <x-admin::badge variant="secondary">Nonaktif</x-admin::badge>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <div class="inline-flex items-center justify-center gap-1">
                                <button type="button"
                                        @click="openEdit({{ $admin->id }}, '{{ addslashes($admin->name) }}', '{{ addslashes($admin->username) }}', '{{ addslashes($admin->email ?? '') }}')"
                                        class="{{ $iconBtn }} border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400"
                                        title="Edit">
                                    <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                </button>
                                <form method="POST" action="{{ route('cbt.admin.users.admin.destroy', $admin->id) }}"
                                      class="inline" data-confirm="Hapus administrator ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="{{ $iconBtn }} border-red-300 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400"
                                            title="Hapus">
                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="py-10 text-center text-slate-500">
                                <i class="bi bi-person-badge mb-2 block text-3xl text-slate-300" aria-hidden="true"></i>
                                <p class="font-semibold text-slate-700">Belum Ada Administrator</p>
                                <p class="text-sm text-slate-500">Klik tombol 'Tambah Admin' di atas untuk membuat akun administrator baru.</p>
                                <div class="mt-3">
                                    <button type="button" @click="openCreate()" class="{{ $btnPrimary }}">
                                        <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Tambah Admin
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($admins->hasPages())
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/60 bg-slate-50/50 px-4 py-3">
            <div class="text-xs font-semibold text-slate-400">
                Halaman <strong>{{ $admins->currentPage() }}</strong> dari <strong>{{ $admins->lastPage() }}</strong>
                &nbsp;&bull;&nbsp; <strong>{{ $admins->total() }}</strong> total entri
            </div>
            <div>
                {{ $admins->links() }}
            </div>
        </div>
    @endif
</x-admin::card>

{{-- ── Modal (Alpine) ── --}}
<div x-show="modalOpen" x-cloak
     class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
     @keydown.escape.window="modalOpen = false">
    <div @click.away="modalOpen = false"
         class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-5 py-3">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <i class="bi bi-person-plus-fill text-primary-600" aria-hidden="true"></i>
                <span x-text="editing ? 'Edit Administrator' : 'Tambah Administrator'"></span>
            </h4>
            <button type="button" @click="modalOpen = false" aria-label="Tutup"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form :action="editing
                  ? '{{ url('cbt/admin/users/admin') }}/' + current.id
                  : '{{ route('cbt.admin.users.admin.store') }}'"
              method="POST">
            @csrf
            <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">
            <div class="p-5">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="edit_admin_name" class="{{ $lbl }}">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input id="edit_admin_name" type="text" name="name" x-model="current.name" required
                               placeholder="Nama lengkap administrator" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="edit_admin_username" class="{{ $lbl }}">Username <span class="text-red-600">*</span></label>
                        <input id="edit_admin_username" type="text" name="username" x-model="current.username" required
                               placeholder="username" class="{{ $inp }} font-mono">
                    </div>
                    <div>
                        <label for="edit_admin_email" class="{{ $lbl }}">Email</label>
                        <input id="edit_admin_email" type="email" name="email" x-model="current.email"
                               placeholder="email@contoh.com" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="edit_admin_password" class="{{ $lbl }}">Password</label>
                        <input id="edit_admin_password" type="password" name="password" x-model="current.password"
                               placeholder="Kosongkan jika tidak ingin mengubah" class="{{ $inp }}">
                        <p class="mt-1 text-[0.7rem] text-slate-500">Kosongkan jika tidak ingin mengubah password.</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3">
                <button type="button" @click="modalOpen = false" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">
                    <i class="bi bi-save" aria-hidden="true"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
