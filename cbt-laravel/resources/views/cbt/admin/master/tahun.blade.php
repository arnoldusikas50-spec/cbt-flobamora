@extends('layouts.cbt_admin')
@section('title', 'Tahun Pelajaran & Semester')
@section('page-title', 'Tahun Pelajaran & Semester')
@section('page-icon', 'bi-calendar-check')
@section('page-subtitle', 'Kelola tahun ajaran aktif dan periode semester')

@section('content')

<div x-data="{ modalOpen: false }">

<div class="flex justify-end mb-3">
    <button type="button" class="btn btn-primary btn-sm inline-flex items-center gap-1"
            @click="modalOpen = true" id="btnTambahTahun">
        <i class="bi bi-calendar-plus"></i> Tambah Tahun Pelajaran
    </button>
</div>

<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-calendar-check"></i> Daftar Tahun Pelajaran</h4>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:22%">Tahun Pelajaran</th>
                        <th style="width:22%">Nama</th>
                        <th style="width:28%">Semester</th>
                        <th class="text-center" style="width:14%">Status</th>
                        <th class="text-center pe-4" style="width:14%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($academicYears as $y)
                        <tr>
                            <td class="ps-4 font-bold text-slate-800">{{ $y->year }}</td>
                            <td class="text-slate-600">{{ $y->name ?? '—' }}</td>
                            <td>
                                @forelse ($y->semesters as $sem)
                                    <span class="cbt-badge {{ $sem->is_active ? 'cbt-badge-success' : 'cbt-badge-secondary' }} me-1">
                                        @if ($sem->is_active)<i class="bi bi-check-circle-fill"></i>@endif
                                        Sem {{ $sem->smt }}
                                    </span>
                                @empty
                                    <span class="text-slate-400" style="font-size:.78rem;">Belum ada semester</span>
                                @endforelse
                            </td>
                            <td class="text-center">
                                @if ($y->is_active)
                                    <span class="cbt-badge cbt-badge-success"><i class="bi bi-circle-fill" style="font-size:.45rem;"></i> Aktif</span>
                                @else
                                    <span class="cbt-badge cbt-badge-secondary">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button" class="btn btn-primary btn-sm btn-edit-tahun"
                                            data-id="{{ $y->id }}"
                                            data-year="{{ $y->year }}"
                                            data-name="{{ addslashes($y->name) }}"
                                            @click="modalOpen = true"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.master.tahun.destroy', $y->id) }}"
                                          class="inline" data-confirm="Hapus tahun pelajaran ini?">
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
                            <div class="empty-state"><i class="bi bi-calendar-x"></i><p>Belum ada data tahun pelajaran.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal --}}
<div class="modal-backdrop" x-show="modalOpen" x-cloak x-transition.opacity @click="modalOpen = false"></div>
<div class="modal" id="modalTahun" tabindex="-1" role="dialog" aria-modal="true"
     aria-labelledby="modalTahunTitle"
     x-show="modalOpen" x-cloak x-transition.opacity :class="modalOpen ? 'show' : ''"
     @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTahunTitle">Tambah Tahun Pelajaran</h5>
                <button type="button" class="btn-close" @click="modalOpen = false" aria-label="Tutup"></button>
            </div>
            <form id="formEditTahun" method="POST" action="{{ route('cbt.admin.master.tahun.store') }}">
                @csrf
                <input type="hidden" name="_method" id="tahun_method" value="POST">
                <input type="hidden" id="edit_tahun_id" name="id">
                <div class="modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="edit_tahun_year" class="form-label">Tahun Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" name="year" id="edit_tahun_year" class="form-control font-mono"
                                   placeholder="Contoh: 2025/2026" required>
                        </div>
                        <div>
                            <label for="edit_tahun_name" class="form-label">Nama <span class="text-slate-400">(opsional)</span></label>
                            <input type="text" name="name" id="edit_tahun_name" class="form-control"
                                   placeholder="Contoh: Tahun Pelajaran 2025/2026">
                        </div>
                        <div class="md:col-span-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active"
                                       id="edit_tahun_is_active" value="1">
                                <label class="form-check-label" for="edit_tahun_is_active" style="font-size:.82rem;">
                                    Tetapkan sebagai Tahun Pelajaran Aktif
                                </label>
                            </div>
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
document.querySelectorAll('.btn-edit-tahun').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.getElementById('edit_tahun_id').value   = id;
        document.getElementById('edit_tahun_year').value = this.dataset.year;
        document.getElementById('edit_tahun_name').value = this.dataset.name;
        const form = document.getElementById('formEditTahun');
        form.action = "{{ route('cbt.admin.master.tahun.update', 0) }}".replace('/0', '/' + id);
        document.getElementById('tahun_method').value = 'PUT';
        document.getElementById('modalTahunTitle').textContent = 'Edit Tahun Pelajaran';
    });
});
document.getElementById('btnTambahTahun').addEventListener('click', function () {
    document.getElementById('formEditTahun').reset();
    document.getElementById('formEditTahun').action = "{{ route('cbt.admin.master.tahun.store') }}";
    document.getElementById('tahun_method').value = 'POST';
    document.getElementById('edit_tahun_id').value = '';
    document.getElementById('modalTahunTitle').textContent = 'Tambah Tahun Pelajaran';
});
</script>
@endpush
