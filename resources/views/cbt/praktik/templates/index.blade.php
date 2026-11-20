@extends('layouts.cbt_admin')

@section('title', 'Template Rubrik Penilaian')
@section('page-title', 'Template Rubrik Praktik')
@section('page-icon', 'bi-list-check')
@section('page-subtitle', 'Kelola template kriteria dan skala skor rubrik penilaian praktik')

@section('styles')
<style>
    /* .btn-action, .btn-action-group dan varian warnanya tidak lagi ditimpa di sini:
       halaman ini memberi palet pastel sementara layar daftar lain memakai palet solid
       backend.css, jadi ikon pensil/hapus yang sama berubah warna dari satu menu ke menu lain. */
    .badge-action-status {
        display: inline-block; padding: 0.25rem 0.6rem; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 700; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;
    }
    .badge-action-status.inactive { background: #f1f5f9; color: #64748b; border-color: #cbd5e1; }
</style>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="cbt-card">
            <div class="cbt-card-header flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                <h4 class="card-title mb-0">
                    <i class="bi bi-grid-3x3-gap me-2"></i>Daftar Template Penilaian
                </h4>
                <div class="flex items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text bg-white border-e-0"><i class="bi bi-search text-slate-400"></i></span>
                        <input type="text" class="form-control border-s-0" id="searchTemplate" placeholder="Cari template…">
                    </div>
                    <a href="{{ route('cbt.praktik.templates.create') }}" class="btn btn-primary btn-sm inline-flex items-center gap-1 shadow-sm">
                        <i class="bi bi-plus-circle"></i> Buat Template
                    </a>
                </div>
            </div>
            <div class="cbt-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tableTemplates">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-center" width="60">No</th>
                                <th>Nama Template</th>
                                <th class="text-center">Jenis Praktik</th>
                                <th class="text-center">Dibuat Oleh</th>
                                <th class="text-center">Akses</th>
                                <th class="text-center" width="120">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($templates as $i => $t)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>
                                    <div class="font-bold text-slate-800">{{ $t->nama_template }}</div>
                                    <small class="text-muted">{{ $t->deskripsi ?: 'Tidak ada deskripsi' }}</small>
                                    <div class="mt-1">
                                        @if ($t->item_count > 0)
                                            <span class="badge bg-info text-white"><i class="bi bi-list-check me-1"></i>{{ $t->item_count }} Kriteria</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada kriteria</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ strtoupper($t->jenis_praktik) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <small class="block font-bold">{{ $t->nama_guru ?: 'System/Admin' }}</small>
                                    <small class="text-muted">{{ date('d M Y', strtotime($t->created_at)) }}</small>
                                </td>
                                <td class="text-center">
                                    <span class="badge-action-status {{ $t->is_public ? '' : 'inactive' }}">
                                        {{ $t->is_public ? 'Publik' : 'Privat' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-action-group justify-center">
                                        <button type="button" class="btn btn-action btn-action-magic" onclick="viewDetail({{ $t->id }})" title="Lihat Detail Template">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        @if ($isAdmin || $t->created_by == $user?->id)
                                        <a href="{{ route('cbt.praktik.templates.edit', $t->id) }}" class="btn btn-action btn-action-edit" title="Edit Template">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <button type="button" class="btn btn-action btn-action-delete" onclick="deleteTemplate({{ $t->id }}, '{{ addslashes($t->nama_template) }}')" title="Hapus Template">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox text-[2.5rem] block mb-3 opacity-50"></i>
                                    Belum ada template rubrik yang tersedia.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail Template --}}
<div class="modal" id="modalDetailTemplate" role="dialog" aria-modal="true" aria-labelledby="modalDetailTemplateTitle" x-show="$store.modals.open === '#modalDetailTemplate'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalDetailTemplate' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
            <div class="modal-header border-b-0 pb-0">
                <h5 class="modal-title font-bold" id="modalDetailTemplateTitle"><i class="bi bi-info-circle text-info me-2" aria-hidden="true"></i>Detail Template Rubrik</h5>
                <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3 pb-4" id="modalDetailContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="text-muted mt-2">Memuat data...</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#searchTemplate').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $("#tableTemplates tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    function viewDetail(id) {
        $('#modalDetailContent').html(`
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="text-muted mt-2">Memuat data...</p>
            </div>
        `);
        Alpine.store('modals').open = '#modalDetailTemplate';

        $.get(`{{ url('/cbt/praktik/templates') }}/${id}?view=modal`, function(html) {
            $('#modalDetailContent').html(html);
        }).fail(function() {
            $('#modalDetailContent').html('<div class="alert alert-danger">Gagal memuat data detail template.</div>');
        });
    }

    function deleteTemplate(id, name) {
        Swal.fire({
            title: 'Hapus Template?',
            html: `Template <strong>"${name}"</strong> beserta seluruh kriterianya akan dihapus secara permanen.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/cbt/praktik/templates') }}/${id}`,
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function(res) {
                        if (res.status) {
                            Swal.fire('Terhapus!', res.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal!', res.message || 'Gagal menghapus template', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error!', 'Terjadi kesalahan sistem', 'error');
                    }
                });
            }
        });
    }
</script>
@endpush
