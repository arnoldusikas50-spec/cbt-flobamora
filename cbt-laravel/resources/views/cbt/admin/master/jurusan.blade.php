@extends('layouts.cbt_admin')
@section('title', 'Data Jurusan')
@section('page-title', 'Manajemen Data Jurusan')
@section('page-icon', 'bi-diagram-3')
@section('page-subtitle', 'Kelola program keahlian / jurusan sekolah')

@section('content')

<div x-data="{ modalOpen: false }">

<div class="flex justify-end mb-3">
    <button type="button" class="btn btn-primary btn-sm inline-flex items-center gap-1"
            @click="modalOpen = true" id="btnTambahJurusan">
        <i class="bi bi-plus-circle-fill"></i> Tambah Jurusan
    </button>
</div>

<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-diagram-3"></i> Daftar Program Keahlian / Jurusan</h4>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:18%">Kode Jurusan</th>
                        <th>Nama Program Keahlian</th>
                        <th style="width:15%">Singkatan</th>
                        <th class="text-center" style="width:14%">Jumlah Rombel</th>
                        <th class="text-center pe-4" style="width:16%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($majors as $m)
                        <tr>
                            <td class="ps-4 font-mono font-bold" style="color:var(--cbt-blue);">{{ $m->code }}</td>
                            <td class="font-bold text-slate-800">{{ $m->name }}</td>
                            <td class="text-slate-600">{{ $m->short_name ?? '—' }}</td>
                            <td class="text-center">
                                <span class="cbt-badge cbt-badge-secondary">{{ $m->classrooms_count ?? 0 }} rombel</span>
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button" class="btn btn-primary btn-sm btn-edit-jurusan"
                                            data-id="{{ $m->id }}"
                                            data-code="{{ $m->code }}"
                                            data-name="{{ addslashes($m->name) }}"
                                            data-short_name="{{ $m->short_name }}"
                                            @click="modalOpen = true"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.master.jurusan.destroy', $m->id) }}"
                                          class="inline" data-confirm="Hapus jurusan ini?">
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
                            <div class="empty-state"><i class="bi bi-diagram-3"></i><p>Belum ada data jurusan.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($majors->hasPages())
        <div class="cbt-card-footer">{{ $majors->links() }}</div>
    @endif
</div>

{{-- Modal --}}
<div class="modal-backdrop" x-show="modalOpen" x-cloak x-transition.opacity @click="modalOpen = false"></div>
<div class="modal" id="modalJurusan" tabindex="-1" role="dialog" aria-modal="true"
     aria-labelledby="modalJurusanTitle"
     x-show="modalOpen" x-cloak x-transition.opacity :class="modalOpen ? 'show' : ''"
     @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalJurusanTitle">Tambah Jurusan Baru</h5>
                <button type="button" class="btn-close" @click="modalOpen = false" aria-label="Tutup"></button>
            </div>
            <form id="formEditJurusan" method="POST" action="{{ route('cbt.admin.master.jurusan.store') }}">
                @csrf
                <input type="hidden" name="_method" id="jurusan_method" value="POST">
                <input type="hidden" id="edit_jurusan_id" name="id">
                <div class="modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="md:col-span-1">
                            <label for="edit_jurusan_code" class="form-label">Kode Jurusan <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="edit_jurusan_code" class="form-control font-mono" required>
                        </div>
                        <div class="md:col-span-1">
                            <label for="edit_jurusan_name" class="form-label">Nama Program Keahlian <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_jurusan_name" class="form-control" required>
                        </div>
                        <div class="md:col-span-1">
                            <label for="edit_jurusan_short_name" class="form-label">Singkatan <span class="text-slate-400">(opsional)</span></label>
                            <input type="text" name="short_name" id="edit_jurusan_short_name" class="form-control font-mono">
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
document.querySelectorAll('.btn-edit-jurusan').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_jurusan_id').value         = id;
        document.getElementById('edit_jurusan_code').value       = this.dataset.code;
        document.getElementById('edit_jurusan_name').value       = this.dataset.name;
        document.getElementById('edit_jurusan_short_name').value = this.dataset.short_name;
        const form = document.getElementById('formEditJurusan');
        form.action = "{{ route('cbt.admin.master.jurusan.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('jurusan_method').value = 'PUT';
        document.getElementById('modalJurusanTitle').textContent = 'Edit Jurusan';
    });
});
document.getElementById('btnTambahJurusan').addEventListener('click', function () {
    document.getElementById('formEditJurusan').reset();
    document.getElementById('formEditJurusan').action = "{{ route('cbt.admin.master.jurusan.store') }}";
    document.getElementById('jurusan_method').value = 'POST';
    document.getElementById('edit_jurusan_id').value = '';
    document.getElementById('modalJurusanTitle').textContent = 'Tambah Jurusan Baru';
});
</script>
@endpush
