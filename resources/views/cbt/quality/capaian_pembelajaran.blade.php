@extends('layouts.cbt_admin')

@section('title', 'Capaian Pembelajaran (Master CP)')
@section('page-title', 'Capaian Pembelajaran')
@section('page-icon', 'bi-book-half')
@section('page-subtitle', 'Master CP Kurikulum Merdeka & Standar Capaian')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.quality.summary', ['view' => 'html']) }}">Kualitas</a></li>
    <li class="breadcrumb-item active">Master CP</li>
@endsection

@section('styles')
<style>
    .cp-code {
        font-family: monospace;
        font-weight: 700;
        font-size: 0.85rem;
    }
</style>
@endsection

@section('content')
        <!-- Statistik ringkas -->
        <div class="grid grid-cols-12 gap-4 mb-4">
            <div class="col-span-6 md:col-span-3">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-primary">{{ $stats['fase_d'] ?? 0 }}</div>
                        <div class="text-muted text-[0.875em]">Fase D (SMP)</div>
                    </div>
                </div>
            </div>
            <div class="col-span-6 md:col-span-3">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-success">{{ $stats['fase_e'] ?? 0 }}</div>
                        <div class="text-muted text-[0.875em]">Fase E (SMA X)</div>
                    </div>
                </div>
            </div>
            <div class="col-span-6 md:col-span-3">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-info">{{ $stats['fase_f'] ?? 0 }}</div>
                        <div class="text-muted text-[0.875em]">Fase F (SMA XI-XII)</div>
                    </div>
                </div>
            </div>
            <div class="col-span-6 md:col-span-3">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-secondary">{{ $stats['total'] ?? $capaians->total() }}</div>
                        <div class="text-muted text-[0.875em]">Total CP</div>
                        <div class="flex justify-center gap-1 mt-2">
                            <button class="btn btn-sm btn-outline-warning" id="btn-seed" title="Isi data sampel CP">
                                <i class="bi bi-database-add me-1"></i>Seed
                            </button>
                            <button class="btn btn-sm btn-primary" id="btn-tambah-cp">
                                <i class="bi bi-plus-lg me-1"></i>Tambah
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Tabel -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 flex flex-wrap gap-2 items-center justify-between">
                <h6 class="mb-0 font-bold"><i class="bi bi-book-half me-2 text-primary"></i>Daftar Capaian Pembelajaran</h6>
                <div class="flex gap-2 flex-wrap">
                    <!-- Filter form -->
                    <form method="GET" action="{{ route('cbt.quality.capaian.index') }}" class="flex gap-2 flex-wrap items-center" id="filter-form">
                        <input type="hidden" name="view" value="html">
                        <input type="text" name="q" value="{{ request('q', request('search')) }}" placeholder="Cari kode/deskripsi…"
                               class="form-control form-control-sm" style="width:200px">
                        <select name="fase" class="form-select form-select-sm" style="width:140px">
                            <option value="">Semua Fase</option>
                            <option value="D" {{ in_array(request('fase', request('tingkat')), ['D']) ? 'selected' : '' }}>Fase D (SMP)</option>
                            <option value="10" {{ in_array(request('fase', request('tingkat')), ['10', 'E']) ? 'selected' : '' }}>Fase E (SMA X)</option>
                            <option value="11" {{ request('fase', request('tingkat')) == '11' ? 'selected' : '' }}>Fase F (Kelas 11)</option>
                            <option value="12" {{ request('fase', request('tingkat')) == '12' ? 'selected' : '' }}>Fase F (Kelas 12)</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
                        <a href="{{ route('cbt.quality.capaian.index', ['view' => 'html']) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </form>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:130px">Kode CP</th>
                                <th>Mata Pelajaran</th>
                                <th class="text-center" style="width:100px">Fase / Tingkat</th>
                                <th>Deskripsi</th>
                                <th class="text-center" style="width:100px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($capaians as $cp)
                            @php
                                $faseText = '-';
                                $badgeClass = 'bg-secondary';
                                if ($cp->tingkat === 'D') {
                                    $faseText = 'Fase D';
                                    $badgeClass = 'bg-info text-dark';
                                } elseif (in_array($cp->tingkat, ['10', 'E'])) {
                                    $faseText = 'Fase E';
                                    $badgeClass = 'bg-primary';
                                } elseif (in_array($cp->tingkat, ['11', '12', 'F'])) {
                                    $faseText = 'Fase F';
                                    $badgeClass = 'bg-success';
                                } elseif ($cp->tingkat) {
                                    $faseText = 'Kls ' . $cp->tingkat;
                                    $badgeClass = 'bg-secondary';
                                }
                            @endphp
                            <tr>
                                <td><code class="text-primary cp-code">{{ $cp->kode }}</code></td>
                                <td class="font-semibold text-slate-800">{{ $cp->subject->name ?? 'Semua / Umum' }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $badgeClass }}">{{ $faseText }}</span>
                                </td>
                                <td class="text-muted text-[0.875em]" style="max-width:320px; white-space:normal">
                                    {{ Str::limit($cp->deskripsi, 140) }}
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-cp"
                                        data-id="{{ $cp->id }}"
                                        data-kode="{{ $cp->kode }}"
                                        data-mapel="{{ $cp->mapel_id }}"
                                        data-tingkat="{{ $cp->tingkat }}"
                                        data-deskripsi="{{ $cp->deskripsi }}"
                                        title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-cp"
                                        data-id="{{ $cp->id }}"
                                        data-kode="{{ $cp->kode }}"
                                        title="Hapus">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-journal-x text-[2rem] block mb-2 text-slate-300"></i>
                                    Belum ada data Capaian Pembelajaran. Klik <strong>Tambah</strong> atau <strong>Seed Sampel</strong>.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($capaians->hasPages())
            <div class="card-footer bg-transparent border-0 py-2">
                <div class="float-end">
                    {{ $capaians->links() }}
                </div>
            </div>
            @endif
        </div>

<!-- Modal Tambah/Edit CP -->
<div class="modal" id="modalCp" role="dialog" aria-modal="true" aria-labelledby="modal-cp-title" x-show="$store.modals.open === '#modalCp'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalCp' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-bold">
                    <i class="bi bi-book-half me-2 text-primary"></i>
                    <span id="modal-cp-title">Tambah Capaian Pembelajaran</span>
                </h5>
                <button type="button" class="btn-close" @click="$store.modals.hide()"></button>
            </div>
            <form id="form-cp">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="cp_id" name="id" value="0">
                    <div class="grid grid-cols-12 gap-4">
                        <div class="md:col-span-4">
                            <label class="form-label font-semibold">Kode CP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="cp_kode" name="kode"
                                   placeholder="Contoh: MAT.D.1 / CP-001" maxlength="30" required style="text-transform: uppercase;">
                            <div class="form-text">Unik per mata pelajaran & fase.</div>
                        </div>
                        <div class="md:col-span-5">
                            <label class="form-label font-semibold">Mata Pelajaran</label>
                            <select class="form-select" id="cp_mapel_id" name="mapel_id">
                                <option value="">-- Semua / Umum (Lintas Mapel) --</option>
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="form-label font-semibold">Fase / Tingkat</label>
                            <select class="form-select" id="cp_tingkat" name="tingkat">
                                <option value="">-- Pilih Fase --</option>
                                <option value="D">D (SMP)</option>
                                <option value="10">E (SMA Kelas 10)</option>
                                <option value="11">F (SMA Kelas 11)</option>
                                <option value="12">F (SMA Kelas 12)</option>
                            </select>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label font-semibold">Deskripsi CP <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="cp_deskripsi" name="deskripsi" rows="4"
                                      placeholder="Deskripsi lengkap Capaian Pembelajaran sesuai kurikulum..." required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="btn btn-primary px-4" id="btn-simpan-cp">
                        <span class="spinner-border spinner-border-sm hidden me-1" id="spinner-cp"></span>
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
$(function () {

    // --- Buka modal tambah ---
    $('#btn-tambah-cp').on('click', function () {
        $('#modal-cp-title').text('Tambah Capaian Pembelajaran');
        $('#form-cp')[0].reset();
        $('#cp_id').val(0);
        Alpine.store('modals').open = '#modalCp';
    });

    // --- Buka modal edit ---
    $(document).on('click', '.btn-edit-cp', function () {
        var b = $(this).data();
        $('#modal-cp-title').text('Edit CP: ' + b.kode);
        $('#cp_id').val(b.id);
        $('#cp_kode').val(b.kode);
        $('#cp_mapel_id').val(b.mapel || '');
        $('#cp_tingkat').val(b.tingkat || '');
        $('#cp_deskripsi').val(b.deskripsi);
        Alpine.store('modals').open = '#modalCp';
    });

    // --- Simpan CP (Insert / Update) ---
    $('#form-cp').on('submit', function (e) {
        e.preventDefault();
        $('#spinner-cp').removeClass('hidden');
        $('#btn-simpan-cp').prop('disabled', true);

        $.ajax({
            url: '{{ route('cbt.quality.capaian.store') }}',
            type: 'POST',
            data: $(this).serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Alpine.store('modals').hide();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Gagal menyimpan CP.' });
                }
            },
            error: function (xhr) {
                var errHtml = '';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    $.each(xhr.responseJSON.errors, function (k, v) { errHtml += '<li>' + v + '</li>'; });
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errHtml = xhr.responseJSON.message;
                } else {
                    errHtml = 'Terjadi kesalahan sistem.';
                }
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: '<ul>' + errHtml + '</ul>' });
            },
            complete: function () {
                $('#spinner-cp').addClass('hidden');
                $('#btn-simpan-cp').prop('disabled', false);
            }
        });
    });

    // --- Hapus CP ---
    $(document).on('click', '.btn-delete-cp', function () {
        var id = $(this).data('id'), kode = $(this).data('kode');
        Swal.fire({
            icon: 'warning',
            title: 'Hapus CP?',
            text: 'Kode "' + kode + '" akan dihapus permanen.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '{{ url('cbt/quality/capaian-pembelajaran') }}/' + id,
                type: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', text: res.message, timer: 1500, showConfirmButton: false })
                            .then(function () { location.reload(); });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Tidak dapat dihapus', text: res.message });
                    }
                },
                error: function () {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan jaringan.' });
                }
            });
        });
    });

    // --- Seed data sampel ---
    $('#btn-seed').on('click', function () {
        Swal.fire({
            icon: 'question',
            title: 'Seed Data Sampel CP?',
            text: 'Menambahkan 10 template sampel Capaian Pembelajaran standar.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Seed',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.ajax({
                url: '{{ route('cbt.quality.capaian.seed') }}',
                type: 'POST',
                data: { jumlah: 10 },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function (res) {
                    Swal.fire({ icon: res.success ? 'success' : 'info', text: res.message })
                        .then(function () { if (res.success) location.reload(); });
                },
                error: function () {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal melakukan seed.' });
                }
            });
        });
    });
});
</script>
@endpush
