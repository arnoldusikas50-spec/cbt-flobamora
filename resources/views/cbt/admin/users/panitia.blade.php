@extends('layouts.cbt_admin')
@section('title', 'User Panitia & Pengawas')
@section('page-title', 'Manajemen User Panitia & Pengawas')
@section('page-icon', 'bi-shield-lock-fill')
@section('page-subtitle', 'Kelola akun panitia, proktor, dan hak monitoring sesi ujian')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="bi bi-person-plus-fill"
    @click="window.dispatchEvent(new CustomEvent('panitia-open-create'))">
    Tambah Panitia / Pengawas
</x-admin::button>
@endsection

@section('content')
<div x-data="{
    modalCreateOpen: false,
    modalEditOpen: false,
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '', email: '', role: 'panitia' },
    openEdit(u) { this.currentUser = { id: u.id, name: u.name, username: u.username, email: u.email || '', role: u.role }; this.modalEditOpen = true; },
    openPassword(u) { this.currentUser = { id: u.id, name: u.name, username: u.username }; this.modalPasswordOpen = true; }
}" @panitia-open-create.window="modalCreateOpen = true">

    {{-- ── Stat mini cards ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <x-admin::stat-card
            label="Total Panitia"
            :value="$totalPanitia"
            icon="bi-shield-shaded"
            tone="var(--ynex-info, #49b6f5)"
            soft="color-mix(in srgb, var(--ynex-info, #49b6f5) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Total Pengawas"
            :value="$totalPengawas"
            icon="bi-person-video2"
            tone="var(--ynex-primary, #845adf)"
            soft="color-mix(in srgb, var(--ynex-primary, #845adf) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Akun Aktif"
            :value="$totalActive"
            icon="bi-shield-check"
            tone="var(--ynex-success, #26bf94)"
            soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
        />
    </div>

    {{-- ── Toolbar ──────────────────────────────────────────────────────────── --}}
    <div class="mb-4 flex flex-wrap items-center justify-end gap-2">
        <form method="GET" action="{{ route('cbt.admin.users.panitia.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="role"
                    class="w-auto rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                <option value="">Semua Peran</option>
                <option value="panitia"  {{ $roleFilter === 'panitia'  ? 'selected' : '' }}>Panitia</option>
                <option value="pengawas" {{ $roleFilter === 'pengawas' ? 'selected' : '' }}>Pengawas</option>
            </select>
            <div class="w-[230px]">
                <x-admin::form-input name="search" :value="$search" icon="bi bi-search" placeholder="Cari nama / username…" />
            </div>
            <x-admin::button type="submit" variant="primary" size="sm">Filter</x-admin::button>
            @if ($search || $roleFilter)
                <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.users.panitia.index') }}">Reset</x-admin::button>
            @endif
        </form>
    </div>

    {{-- ── Table card ───────────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Panitia &amp; Pengawas" icon="bi bi-shield-lock-fill" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $users->total() }} akun</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[46px] px-4 py-2.5 text-center font-semibold">#</th>
                        <th scope="col" class="w-[20%] px-4 py-2.5 text-left font-semibold">Nama Lengkap</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-left font-semibold">Username</th>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Email</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-center font-semibold">Peran</th>
                        <th scope="col" class="w-[11%] px-4 py-2.5 text-center font-semibold">Status</th>
                        <th scope="col" class="w-[10%] px-4 py-2.5 text-center font-semibold">Sesi</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $i => $u)
                        <tr class="align-middle transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 text-center font-mono text-ink-muted">{{ $users->firstItem() + $i }}</td>
                            <td class="px-4 py-2.5 font-bold text-ink-strong">{{ $u->name }}</td>
                            <td class="px-4 py-2.5 font-mono text-ink-muted">{{ $u->username }}</td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $u->email ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($u->role === 'panitia')
                                    <x-admin::badge variant="primary"><i class="bi bi-shield-shaded" aria-hidden="true"></i> Panitia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="info"><i class="bi bi-display" aria-hidden="true"></i> Pengawas</x-admin::badge>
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
                                    <x-admin::badge variant="warning"><i class="bi bi-circle-fill text-[0.4rem]" aria-hidden="true"></i> Online</x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="btn-action-group justify-center">
                                    <button type="button" @click="openEdit({{ $u->toJson() }})"
                                            class="btn-action btn-action-edit" title="Edit">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" @click="openPassword({{ $u->toJson() }})"
                                            class="btn-action btn-action-view" title="Reset Password">
                                        <i class="bi bi-key-fill" aria-hidden="true"></i>
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.toggle_status', $u->id) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit"
                                                    class="btn-action {{ $u->is_active ? 'btn-action-delete' : 'btn-action-status' }}"
                                                    title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $u->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        @if ($u->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.panitia.reset_login', $u->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Reset sesi login {{ $u->name }}?">
                                                @csrf
                                                <button type="submit" class="btn-action btn-action-edit" title="Reset Sesi">
                                                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.destroy', $u->id) }}"
                                              class="inline-flex" data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-action btn-action-delete" title="Hapus">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-shield-lock" message="Tidak ada data panitia atau pengawas ditemukan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $users->withQueryString()->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah ────────────────────────────────────────────────────── --}}
    <div x-show="modalCreateOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="modalCreatePanitiaTitle"
         @keydown.escape.window="modalCreateOpen = false" @click.self="modalCreateOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="modalCreateOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
                <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="modalCreatePanitiaTitle">
                    <i class="bi bi-person-plus-fill text-primary" aria-hidden="true"></i> Tambah Panitia / Pengawas
                </h4>
                <button type="button" @click="modalCreateOpen = false" aria-label="Tutup"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('cbt.admin.users.panitia.store') }}">
                @csrf
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12">
                        <label for="name" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Lengkap <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="name" name="name" required placeholder="Contoh: Pengawas Ruang 01" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="role" class="mb-1 block text-xs font-semibold text-ink-muted">Peran <span class="text-red-500">*</span></label>
                        <select id="role" name="role" required
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="pengawas">Pengawas</option>
                            <option value="panitia">Panitia</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="username" class="mb-1 block text-xs font-semibold text-ink-muted">Username <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="username" name="username" required class="font-mono" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                        <x-admin::form-input id="email" type="email" name="email" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="password" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="password" type="password" name="password" required minlength="6" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalCreateOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="bi bi-save">Simpan Akun</x-admin::button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Modal Edit ──────────────────────────────────────────────────────── --}}
    <div x-show="modalEditOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="modalEditPanitiaTitle"
         @keydown.escape.window="modalEditOpen = false" @click.self="modalEditOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="modalEditOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
                <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="modalEditPanitiaTitle">
                    <i class="bi bi-pencil-square text-primary" aria-hidden="true"></i> Edit Panitia / Pengawas
                </h4>
                <button type="button" @click="modalEditOpen = false" aria-label="Tutup"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id" method="POST">
                @csrf @method('PUT')
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12">
                        <label for="name-2" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Lengkap</label>
                        <x-admin::form-input id="name-2" name="name" x-model="currentUser.name" required />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="role-2" class="mb-1 block text-xs font-semibold text-ink-muted">Peran</label>
                        <select id="role-2" name="role" x-model="currentUser.role"
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="pengawas">Pengawas</option>
                            <option value="panitia">Panitia</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="username-2" class="mb-1 block text-xs font-semibold text-ink-muted">Username</label>
                        <x-admin::form-input id="username-2" name="username" x-model="currentUser.username" required class="font-mono" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email-2" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                        <x-admin::form-input id="email-2" type="email" name="email" x-model="currentUser.email" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="password-2" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru</label>
                        <x-admin::form-input id="password-2" type="password" name="password" placeholder="Kosongkan jika tidak diubah" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalEditOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="bi bi-save">Perbarui</x-admin::button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Modal Reset Password ─────────────────────────────────────────────── --}}
    <div x-show="modalPasswordOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="modalResetPanitiaPass"
         @keydown.escape.window="modalPasswordOpen = false" @click.self="modalPasswordOpen = false">
        <div class="w-full max-w-[400px] overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="modalPasswordOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
                <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="modalResetPanitiaPass">
                    <i class="bi bi-key-fill text-amber-500" aria-hidden="true"></i> Reset Kata Sandi
                </h4>
                <button type="button" @click="modalPasswordOpen = false" aria-label="Tutup"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id + '/change-password'" method="POST">
                @csrf
                <div class="p-5">
                    <p class="mb-3 text-[0.82rem] text-ink">
                        Reset sandi untuk <strong class="text-ink-strong" x-text="currentUser.name"></strong>
                        (<span x-text="currentUser.username" class="font-mono"></span>):
                    </p>
                    <div>
                        <label for="password-3" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="password-3" type="password" name="password" required minlength="6" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalPasswordOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="warning" icon="bi bi-save">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
