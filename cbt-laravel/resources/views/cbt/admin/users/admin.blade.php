@extends('layouts.cbt_admin')
@section('title', 'User Administrator')
@section('page-title', 'Manajemen User Administrator')
@section('page-icon', 'bi-person-badge')
@section('page-subtitle', 'Kelola akun administrator portal CBT')

@section('content')

<div x-data="{ modalOpen: false }">

<div class="flex justify-end mb-3">
    <button type="button" class="btn btn-primary btn-sm inline-flex items-center gap-1"
            @click="modalOpen = true" id="btnTambahAdmin">
        <i class="bi bi-person-plus-fill"></i> Tambah Admin
    </button>
</div>

<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-person-badge"></i> Daftar Administrator</h4>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:25%">Nama Lengkap</th>
                        <th style="width:18%">Username</th>
                        <th style="width:22%">Email</th>
                        <th class="text-center" style="width:15%">Status</th>
                        <th class="text-center pe-4" style="width:20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($admins as $admin)
                        <tr>
                            <td class="ps-4 font-bold text-slate-800">{{ $admin->name }}</td>
                            <td class="font-mono text-slate-600">{{ $admin->username }}</td>
                            <td class="text-slate-600">{{ $admin->email ?? '—' }}</td>
                            <td class="text-center">
                                @if ($admin->is_active)
                                    <span class="cbt-badge cbt-badge-success"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                                @else
                                    <span class="cbt-badge cbt-badge-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button" class="btn btn-primary btn-sm btn-edit-admin"
                                            data-id="{{ $admin->id }}"
                                            data-name="{{ addslashes($admin->name) }}"
                                            data-username="{{ $admin->username }}"
                                            data-email="{{ $admin->email }}"
                                            @click="modalOpen = true"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.users.admin.destroy', $admin->id) }}"
                                          class="inline" data-confirm="Hapus administrator ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">
                            <div class="empty-state"><i class="bi bi-person-badge"></i><p>Belum ada data administrator.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($admins->hasPages())
        <div class="cbt-card-footer">{{ $admins->links() }}</div>
    @endif
</div>

{{-- Modal --}}
<div class="modal-backdrop" x-show="modalOpen" x-cloak x-transition.opacity @click="modalOpen = false"></div>
<div class="modal" id="modalAdmin" tabindex="-1" role="dialog" aria-modal="true"
     aria-labelledby="modalAdminTitle"
     x-show="modalOpen" x-cloak x-transition.opacity :class="modalOpen ? 'show' : ''"
     @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAdminTitle">Tambah Administrator</h5>
                <button type="button" class="btn-close" @click="modalOpen = false" aria-label="Tutup"></button>
            </div>
            <form id="formEditAdmin" method="POST" action="{{ route('cbt.admin.users.admin.store') }}">
                @csrf
                <input type="hidden" name="_method" id="admin_method" value="POST">
                <input type="hidden" id="edit_admin_id" name="id">
                <div class="modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="edit_admin_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_admin_name" class="form-control" required>
                        </div>
                        <div>
                            <label for="edit_admin_username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="edit_admin_username" class="form-control font-mono" required>
                        </div>
                        <div>
                            <label for="edit_admin_email" class="form-label">Email</label>
                            <input type="email" name="email" id="edit_admin_email" class="form-control">
                        </div>
                        <div>
                            <label for="edit_admin_password" class="form-label">Password</label>
                            <input type="password" name="password" id="edit_admin_password" class="form-control">
                            <div class="form-text">Kosongkan jika tidak ingin mengubah password.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="modalOpen = false">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary inline-flex items-center gap-1">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-edit-admin').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_admin_id').value       = id;
        document.getElementById('edit_admin_name').value     = this.dataset.name;
        document.getElementById('edit_admin_username').value = this.dataset.username;
        document.getElementById('edit_admin_email').value    = this.dataset.email;
        document.getElementById('edit_admin_password').value = '';
        const form = document.getElementById('formEditAdmin');
        form.action = "{{ route('cbt.admin.users.admin.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('admin_method').value = 'PUT';
        document.getElementById('modalAdminTitle').textContent = 'Edit Administrator';
    });
});
document.getElementById('btnTambahAdmin').addEventListener('click', function () {
    document.getElementById('formEditAdmin').reset();
    document.getElementById('formEditAdmin').action = "{{ route('cbt.admin.users.admin.store') }}";
    document.getElementById('admin_method').value = 'POST';
    document.getElementById('edit_admin_id').value = '';
    document.getElementById('modalAdminTitle').textContent = 'Tambah Administrator';
});
</script>
@endpush
