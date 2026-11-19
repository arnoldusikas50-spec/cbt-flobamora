@extends('layouts.cbt_admin')
@section('title', 'Mata Pelajaran')
@section('page-title', 'Manajemen Mata Pelajaran')
@section('page-icon', 'bi-book')
@section('page-subtitle', 'Kelola daftar mata pelajaran dan kode mapel')

@section('content')

<div x-data="{ modalOpen: false }">

<div class="flex justify-end mb-3">
    <button type="button" class="btn btn-primary btn-sm inline-flex items-center gap-1"
            @click="modalOpen = true" id="btnTambahMapel">
        <i class="bi bi-journal-plus"></i> Tambah Mapel
    </button>
</div>

<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-book"></i> Daftar Mata Pelajaran</h4>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:18%">Kode Mapel</th>
                        <th>Nama Mata Pelajaran</th>
                        <th style="width:15%">Singkatan</th>
                        <th class="text-center" style="width:14%">Bank Soal</th>
                        <th class="text-center pe-4" style="width:16%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subjects as $s)
                        <tr>
                            <td class="ps-4 font-mono font-bold" style="color:var(--cbt-blue);">{{ $s->code }}</td>
                            <td class="font-bold text-slate-800">{{ $s->name }}</td>
                            <td class="text-slate-600">{{ $s->short_name ?? '—' }}</td>
                            <td class="text-center">
                                <span class="cbt-badge cbt-badge-info">{{ $s->examSchedules?->count() ?? 0 }} butir</span>
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button" class="btn btn-primary btn-sm btn-edit-mapel"
                                            data-id="{{ $s->id }}"
                                            data-code="{{ $s->code }}"
                                            data-name="{{ addslashes($s->name) }}"
                                            data-short_name="{{ $s->short_name }}"
                                            @click="modalOpen = true"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.master.mapel.destroy', $s->id) }}"
                                          class="inline" data-confirm="Hapus mata pelajaran ini?">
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
                            <div class="empty-state"><i class="bi bi-book"></i><p>Belum ada data mata pelajaran.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($subjects->hasPages())
        <div class="cbt-card-footer">{{ $subjects->links() }}</div>
    @endif
</div>

{{-- Modal --}}
<div class="modal-backdrop" x-show="modalOpen" x-cloak x-transition.opacity @click="modalOpen = false"></div>
<div class="modal" id="modalMapel" tabindex="-1" role="dialog" aria-modal="true"
     aria-labelledby="modalMapelTitle"
     x-show="modalOpen" x-cloak x-transition.opacity :class="modalOpen ? 'show' : ''"
     @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalMapelTitle">Tambah Mata Pelajaran</h5>
                <button type="button" class="btn-close" @click="modalOpen = false" aria-label="Tutup"></button>
            </div>
            <form id="formEditMapel" method="POST" action="{{ route('cbt.admin.master.mapel.store') }}">
                @csrf
                <input type="hidden" name="_method" id="mapel_method" value="POST">
                <input type="hidden" id="edit_mapel_id" name="id">
                <div class="modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="edit_mapel_code" class="form-label">Kode Mata Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="edit_mapel_code" class="form-control font-mono" required>
                        </div>
                        <div>
                            <label for="edit_mapel_name" class="form-label">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_mapel_name" class="form-control" required>
                        </div>
                        <div>
                            <label for="edit_mapel_short_name" class="form-label">Singkatan <span class="text-slate-400">(opsional)</span></label>
                            <input type="text" name="short_name" id="edit_mapel_short_name" class="form-control font-mono">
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
document.querySelectorAll('.btn-edit-mapel').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_mapel_id').value         = id;
        document.getElementById('edit_mapel_code').value       = this.dataset.code;
        document.getElementById('edit_mapel_name').value       = this.dataset.name;
        document.getElementById('edit_mapel_short_name').value = this.dataset.short_name;
        const form = document.getElementById('formEditMapel');
        form.action = "{{ route('cbt.admin.master.mapel.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('mapel_method').value = 'PUT';
        document.getElementById('modalMapelTitle').textContent = 'Edit Mata Pelajaran';
    });
});
document.getElementById('btnTambahMapel').addEventListener('click', function () {
    document.getElementById('formEditMapel').reset();
    document.getElementById('formEditMapel').action = "{{ route('cbt.admin.master.mapel.store') }}";
    document.getElementById('mapel_method').value = 'POST';
    document.getElementById('edit_mapel_id').value = '';
    document.getElementById('modalMapelTitle').textContent = 'Tambah Mata Pelajaran';
});
</script>
@endpush
