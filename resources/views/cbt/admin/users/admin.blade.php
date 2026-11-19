@extends('layouts.cbt_admin')
@section('title', 'User Administrator')
@section('page-title', 'Manajemen User Administrator')
@section('page-icon', 'bi-person-badge')
@section('page-subtitle', 'Kelola akun administrator portal CBT')

@section('content')
<div x-data="{ modalOpen: false }">

{{-- ── Tombol Tambah ── --}}
<div class="flex justify-end mb-3">
    <x-admin::button variant="primary" size="sm" icon="bi bi-person-plus-fill" @click="modalOpen = true">Tambah Admin</x-admin::button>
</div>

{{-- ── Daftar Administrator ── --}}
<x-admin::card title="Daftar Administrator" icon="bi bi-person-badge" class="mb-4 border-primary" shadow>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse mb-0 cbt-admin-table">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[0.7rem]">
                    <th class="ps-4" style="width:25%">Nama Lengkap</th>
                    <th style="width:18%">Username</th>
                    <th style="width:22%">Email</th>
                    <th class="text-center" style="width:15%">Status</th>
                    <th class="text-center pe-4" style="width:20%">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($admins as $admin)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="ps-4 font-bold text-slate-800">{{ $admin->name }}</td>
                        <td class="font-mono text-slate-600">{{ $admin->username }}</td>
                        <td class="text-slate-600">{{ $admin->email ?? '—' }}</td>
                        <td class="text-center">
                            @if ($admin->is_active)
                                <x-admin::badge variant="success" size="xs" icon="bi bi-check-circle-fill">Aktif</x-admin::badge>
                            @else
                                <x-admin::badge variant="secondary" size="xs">Nonaktif</x-admin::badge>
                            @endif
                        </td>
                        <td class="text-center pe-4">
                            <div class="btn-action-group">
                                <button type="button"
                                        @click="editAdmin({{ $admin->id }}, '{{ addslashes($admin->name) }}', '{{ $admin->username }}', '{{ $admin->email }}')"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                                        title="Edit">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <form method="POST" action="{{ route('cbt.admin.users.admin.destroy', $admin->id) }}"
                                      class="inline" data-confirm="Hapus administrator ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                            title="Hapus">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin::empty-state icon="bi bi-person-badge" title="Belum Ada Administrator" text="Klik tombol 'Tambah Admin' di atas untuk membuat akun administrator baru." size="sm">
                                <x-slot:action>
                                    <x-admin::button variant="primary" size="sm" icon="bi bi-person-plus-fill" @click="modalOpen = true">Tambah Admin</x-admin::button>
                                </x-slot:action>
                            </x-admin::empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($admins->hasPages())
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200/60 bg-slate-50/50">
            <div class="text-xs text-slate-400 font-semibold">
                Halaman <strong>{{ $admins->currentPage() }}</strong> dari <strong>{{ $admins->lastPage() }}</strong>
                &nbsp;&bull;&nbsp; <strong>{{ $admins->total() }}</strong> total entri
            </div>
            <div>
                {{ $admins->links() }}
            </div>
        </div>
    @endif
</x-admin::card>

{{-- ── Modal ── --}}
<x-admin::modal id="modalAdmin" title="Tambah Administrator" header-icon="bi bi-person-plus-fill">
    <x-slot:body>
        <form id="formEditAdmin" method="POST" action="{{ route('cbt.admin.users.admin.store') }}">
            @csrf
            <input type="hidden" name="_method" id="admin_method" value="POST">
            <input type="hidden" id="edit_admin_id" name="id">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <x-admin::form-input name="name" id="edit_admin_name" label="Nama Lengkap" required placeholder="Nama lengkap administrator" />
                </div>
                <div>
                    <x-admin::form-input name="username" id="edit_admin_username" type="font-mono" label="Username" required placeholder="username" />
                </div>
                <div>
                    <x-admin::form-input name="email" id="edit_admin_email" type="email" label="Email" placeholder="email@contoh.com" />
                </div>
                <div>
                    <x-admin::form-input name="password" id="edit_admin_password" type="password" label="Password" placeholder="Kosongkan jika tidak ingin mengubah" />
                    <p class="form-text-help">Kosongkan jika tidak ingin mengubah password.</p>
                </div>
            </div>
        </form>
    </x-slot:body>
    <x-slot:footer>
        <x-admin::button variant="outline" size="sm" @click="modalOpen = false">Batal</x-admin::button>
        <x-admin::button variant="primary" size="sm" icon="bi bi-save" form="formEditAdmin" type="submit">Simpan</x-admin::button>
    </x-slot:footer>
</x-admin::modal>

</div>{{-- /x-data --}}

@push('scripts')
<script>
    function editAdmin(id, name, username, email) {
        document.getElementById('edit_admin_id').value       = id;
        document.getElementById('edit_admin_name').value     = name;
        document.getElementById('edit_admin_username').value = username;
        document.getElementById('edit_admin_email').value    = email;
        document.getElementById('edit_admin_password').value = '';
        const form = document.getElementById('formEditAdmin');
        form.action = "{{ route('cbt.admin.users.admin.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('admin_method').value = 'PUT';
        document.querySelector('#modalAdmin .modal-title').textContent = 'Edit Administrator';
    }
    document.querySelector('[x-data]').__x || document.addEventListener('alpine:init', () => {
        Alpine.data('adminUsers', () => ({
            modalOpen: false,
            editAdmin,
            tambahAdmin() {
                document.getElementById('formEditAdmin').reset();
                document.getElementById('formEditAdmin').action = "{{ route('cbt.admin.users.admin.store') }}";
                document.getElementById('admin_method').value = 'POST';
                document.getElementById('edit_admin_id').value = '';
                document.querySelector('#modalAdmin .modal-title').textContent = 'Tambah Administrator';
                this.modalOpen = true;
            }
        }));
    });
</script>
@endpush
@endsection
