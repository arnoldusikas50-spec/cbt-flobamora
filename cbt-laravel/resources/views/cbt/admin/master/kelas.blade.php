@extends('layouts.cbt_admin')
@section('title', 'Kelas & Rombel')
@section('page-title', 'Manajemen Kelas & Rombel')
@section('page-icon', 'bi-building')
@section('page-subtitle', 'Kelola rombongan belajar dan tingkat kelas')

@section('content')

<div x-data="{ modalOpen: false }">

<div class="flex justify-end mb-3">
    <button type="button" class="btn btn-primary btn-sm inline-flex items-center gap-1"
            @click="modalOpen = true" id="btnTambahKelas">
        <i class="bi bi-diagram-3-fill"></i> Tambah Kelas
    </button>
</div>

<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-building"></i> Daftar Kelas & Rombel</h4>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:32%">Nama Kelas / Rombel</th>
                        <th class="text-center" style="width:14%">Tingkat</th>
                        <th style="width:22%">Jurusan</th>
                        <th class="text-center" style="width:16%">Jumlah Siswa</th>
                        <th class="text-center pe-4" style="width:16%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classrooms as $c)
                        <tr>
                            <td class="ps-4 font-bold text-slate-800">{{ $c->name }}</td>
                            <td class="text-center">
                                <span class="cbt-badge cbt-badge-primary">Kelas {{ $c->level }}</span>
                            </td>
                            <td class="text-slate-600">{{ $c->majorRelation?->name ?? $c->major ?? '—' }}</td>
                            <td class="text-center">
                                <span class="cbt-badge cbt-badge-secondary">{{ $c->students_count }} Siswa</span>
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button" class="btn btn-primary btn-sm btn-edit-kelas"
                                            data-id="{{ $c->id }}"
                                            data-name="{{ addslashes($c->name) }}"
                                            data-level="{{ $c->level }}"
                                            data-major_id="{{ $c->major_id }}"
                                            @click="modalOpen = true"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.master.kelas.destroy', $c->id) }}"
                                          class="inline" data-confirm="Hapus rombel ini?">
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
                            <div class="empty-state"><i class="bi bi-building"></i><p>Belum ada kelas / rombel terdaftar.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($classrooms->hasPages())
        <div class="cbt-card-footer">{{ $classrooms->links() }}</div>
    @endif
</div>

{{-- Modal --}}
<div class="modal-backdrop" x-show="modalOpen" x-cloak x-transition.opacity @click="modalOpen = false"></div>
<div class="modal" id="modalKelas" tabindex="-1" role="dialog" aria-modal="true"
     aria-labelledby="modalKelasTitle"
     x-show="modalOpen" x-cloak x-transition.opacity :class="modalOpen ? 'show' : ''"
     @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalKelasTitle">Tambah Kelas Baru</h5>
                <button type="button" class="btn-close" @click="modalOpen = false" aria-label="Tutup"></button>
            </div>
            <form id="formEditKelas" method="POST" action="{{ route('cbt.admin.master.kelas.store') }}">
                @csrf
                <input type="hidden" name="_method" id="kelas_method" value="POST">
                <input type="hidden" id="edit_kelas_id" name="id">
                <div class="modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="edit_kelas_level" class="form-label">Tingkat Kelas <span class="text-danger">*</span></label>
                            <select name="level" id="edit_kelas_level" class="form-select" required>
                                <option value="10">Kelas 10</option>
                                <option value="11">Kelas 11</option>
                                <option value="12">Kelas 12</option>
                            </select>
                        </div>
                        <div>
                            <label for="edit_kelas_major_id" class="form-label">Jurusan</label>
                            <select name="major_id" id="edit_kelas_major_id" class="form-select">
                                <option value="">— Pilih Jurusan —</option>
                                @foreach ($majors as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label for="edit_kelas_name" class="form-label">Nama Rombel / Kelas <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_kelas_name" class="form-control"
                                   placeholder="Contoh: X MIPA 1, XI RPL 2" required>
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
document.querySelectorAll('.btn-edit-kelas').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_kelas_id').value       = id;
        document.getElementById('edit_kelas_name').value     = this.dataset.name;
        document.getElementById('edit_kelas_level').value    = this.dataset.level;
        document.getElementById('edit_kelas_major_id').value = this.dataset.major_id || '';
        const form = document.getElementById('formEditKelas');
        form.action = "{{ route('cbt.admin.master.kelas.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('kelas_method').value = 'PUT';
        document.getElementById('modalKelasTitle').textContent = 'Edit Kelas / Rombel';
    });
});
document.getElementById('btnTambahKelas').addEventListener('click', function () {
    document.getElementById('formEditKelas').reset();
    document.getElementById('formEditKelas').action = "{{ route('cbt.admin.master.kelas.store') }}";
    document.getElementById('kelas_method').value = 'POST';
    document.getElementById('edit_kelas_id').value = '';
    document.getElementById('modalKelasTitle').textContent = 'Tambah Kelas Baru';
});
</script>
@endpush
