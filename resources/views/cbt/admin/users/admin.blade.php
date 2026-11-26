@extends('layouts.cbt_admin')
@section('title', 'User Administrator')
@section('page-title', 'Manajemen User Administrator')
@section('page-icon', 'bi-person-badge')
@section('page-subtitle', 'Kelola akun administrator portal CBT')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="bi bi-person-plus-fill"
    @click="window.dispatchEvent(new CustomEvent('admin-open-create'))">
    Tambah Admin
</x-admin::button>
@endsection

@section('content')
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
}" @admin-open-create.window="openCreate()">

    {{-- ── Daftar Administrator ─────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Administrator" icon="bi bi-person-badge" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $admins->total() }} akun</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse cbt-admin-table text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[25%] px-4 py-2.5 text-left font-semibold">Nama Lengkap</th>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Username</th>
                        <th scope="col" class="w-[22%] px-4 py-2.5 text-left font-semibold">Email</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-center font-semibold">Status</th>
                        <th scope="col" class="w-[20%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($admins as $admin)
                        <tr class="align-middle transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-bold text-ink-strong">{{ $admin->name }}</td>
                            <td class="px-4 py-2.5 font-mono text-ink-muted">{{ $admin->username }}</td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $admin->email ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($admin->is_active)
                                    <x-admin::badge variant="success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="secondary">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="btn-action-group justify-center">
                                    <button type="button"
                                            @click="openEdit({{ $admin->id }}, @js($admin->name), @js($admin->username), @js($admin->email ?? ''))"
                                            class="btn-action btn-action-edit"
                                            title="Edit">
                                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.users.admin.destroy', $admin->id) }}"
                                          class="inline-flex" data-confirm="Hapus administrator &quot;{{ addslashes($admin->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-action btn-action-delete" title="Hapus">
                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-person-badge" message="Belum ada akun administrator." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($admins->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted/50 px-4 py-3">
                <div class="text-xs font-semibold text-ink-muted">
                    Halaman <strong class="text-ink-strong">{{ $admins->currentPage() }}</strong> dari <strong class="text-ink-strong">{{ $admins->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong class="text-ink-strong">{{ $admins->total() }}</strong> total entri
                </div>
                <div>{{ $admins->links() }}</div>
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Admin ────────────────────────────────────────── --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="modalAdminTitle"
         @keydown.escape.window="modalOpen = false" @click.self="modalOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="modalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
                <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="modalAdminTitle">
                    <i class="bi bi-person-plus-fill text-primary" aria-hidden="true"></i>
                    <span x-text="editing ? 'Edit Administrator' : 'Tambah Administrator'"></span>
                </h4>
                <button type="button" @click="modalOpen = false" aria-label="Tutup"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="editing
                      ? '{{ url('cbt/admin/users/admin') }}/' + current.id
                      : '{{ route('cbt.admin.users.admin.store') }}'"
                  method="POST">
                @csrf
                <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">
                <div class="grid grid-cols-1 gap-3 p-5 md:grid-cols-2">
                    <div>
                        <label for="edit_admin_name" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Lengkap <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="edit_admin_name" name="name" x-model="current.name" required placeholder="Nama lengkap administrator" />
                    </div>
                    <div>
                        <label for="edit_admin_username" class="mb-1 block text-xs font-semibold text-ink-muted">Username <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="edit_admin_username" name="username" x-model="current.username" required placeholder="username" class="font-mono" />
                    </div>
                    <div>
                        <label for="edit_admin_email" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                        <x-admin::form-input id="edit_admin_email" type="email" name="email" x-model="current.email" placeholder="email@contoh.com" />
                    </div>
                    <div>
                        <label for="edit_admin_password" class="mb-1 block text-xs font-semibold text-ink-muted">Password</label>
                        <x-admin::form-input id="edit_admin_password" type="password" name="password" x-model="current.password" placeholder="Kosongkan jika tidak diubah" />
                        <p class="mt-1 text-[0.7rem] text-ink-muted">Kosongkan jika tidak ingin mengubah password.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="bi bi-save">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
