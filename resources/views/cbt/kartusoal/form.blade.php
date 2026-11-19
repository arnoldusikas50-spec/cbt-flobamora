@extends('layouts.cbt_admin')

@php
    $isEdit = !empty($kartu->id);
    $itemCount = $kartu->items ? $kartu->items->count() : 0;
    $wf = strtolower($kartu->status ?? 'draft');
    $wfProps = [
        'approved' => ['Disetujui', 'success', 'check-circle-fill'],
        'submitted' => ['Menunggu Validasi', 'info', 'hourglass-split'],
        'revisi' => ['Perlu Revisi', 'warning', 'exclamation-circle-fill'],
        'draft' => ['Draft', 'secondary', 'pencil-fill']
    ][$wf] ?? ['Draft', 'secondary', 'pencil-fill'];
    // Level tersimpan ikut jadi pilihan walau tidak ada di daftar rombel (hasil impor lama).
    $opsiLevel = collect($levels ?? ['10', '11', '12'])
        ->map(fn ($l) => (string) $l)
        ->push((string) ($kartu->level ?? ''))
        ->filter()
        ->unique()
        ->values();
@endphp

@section('title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Kartu Soal
@endsection
@section('page-title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Kartu Soal
@endsection
@section('page-icon', 'bi-journal-check')
@section('page-subtitle', 'Kelola data master kartu soal & kisi-kisi ujian')

@section('breadcrumbs')
    <li class="breadcrumb-item">
        <a href="{{ route('cbt.kartu_soal.index') }}" class="no-underline">Kartu Soal</a>
    </li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Edit' : 'Baru' }}</li>
@endsection

@section('content')
        <!-- Status Badges & Top Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge bg-primary bg-opacity-10 text-primary border px-3 py-2 rounded-full font-bold" style="font-size: 0.8rem;">
                    <i class="bi bi-inboxes me-1"></i><span>{{ $itemCount }}</span> Butir Terkait
                </span>
                <span class="badge bg-info bg-opacity-10 text-info border px-3 py-2 rounded-full font-bold" style="font-size: 0.8rem;">
                    <i class="bi bi-info-circle me-1"></i>{{ $isEdit ? 'Mode Edit Kartu' : 'Mode Buat Kartu Baru' }}
                </span>
                <span class="badge bg-{{ $wfProps[1] }} bg-opacity-10 text-{{ $wfProps[1] }} border px-3 py-2 rounded-full font-bold" style="font-size: 0.8rem;">
                    <i class="bi bi-{{ $wfProps[2] }} me-1"></i>Status: {{ $wfProps[0] }}
                </span>
            </div>

            <div class="flex gap-2 items-center">
                <a href="{{ route('cbt.kartu_soal.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                </a>
                @if($isEdit)
                    <a href="{{ route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']) }}" class="btn btn-primary btn-sm shadow-sm font-bold">
                        <i class="bi bi-list-check me-1"></i> Kelola Butir Soal &amp; Kisi-kisi &rarr;
                    </a>
                @endif
            </div>
        </div>

        <!-- Master Card Form -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-light border-b py-3">
                <h6 class="card-title font-bold mb-0 text-dark">
                    <i class="bi bi-info-square me-2 text-primary"></i>Form Data Master Kartu Soal
                </h6>
            </div>

            <div class="card-body p-4">
                <form id="kartuForm">
                    @csrf
                    @if($isEdit)
                        @method('PUT')
                    @endif

                    <div class="grid grid-cols-12 gap-4 mb-3">
                        <div class="md:col-span-6">
                            <label class="form-label text-[0.875em] font-bold text-muted uppercase mb-1">Mata Pelajaran</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-book text-primary"></i></span>
                                <select class="form-select" name="subject_id" id="subject_id">
                                    <option value="">Pilih Mapel (Opsional)...</option>
                                    @foreach($mapels ?? [] as $m)
                                        <option value="{{ $m->id }}" {{ ($kartu->subject_id ?? '') == $m->id ? 'selected' : '' }}>
                                            {{ $m->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="md:col-span-6">
                            <label class="form-label text-[0.875em] font-bold text-muted uppercase mb-1">Tingkat / Kelas Target</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-mortarboard text-primary"></i></span>
                                <select class="form-select" name="level" id="level">
                                    <option value="">Pilih Tingkat...</option>
                                    @foreach($opsiLevel as $l)
                                        <option value="{{ $l }}" {{ (string) ($kartu->level ?? '') === (string) $l ? 'selected' : '' }}>
                                            Kelas {{ $l }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-[0.875em] font-bold text-muted uppercase mb-1">Judul Kartu Soal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-pencil text-primary"></i></span>
                            <input type="text" class="form-control" name="judul" id="judul" value="{{ $kartu->judul ?? '' }}" maxlength="150" placeholder="Contoh: Kisi-kisi PAS Matematika Kelas 11 Ganjil" required>
                            <button type="button" class="btn btn-outline-primary" id="btnAutoJudul" title="Buat judul otomatis">
                                <i class="bi bi-magic me-1"></i> Buat Otomatis
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-[0.875em] font-bold text-muted uppercase mb-1">Deskripsi / Catatan Tambahan</label>
                        <textarea class="form-control" name="deskripsi" id="deskripsi" rows="3" placeholder="Deskripsi singkat tentang kisi-kisi kartu soal ini...">{{ $kartu->deskripsi ?? '' }}</textarea>
                    </div>

                    <div class="border-t pt-3 text-end flex justify-end gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary px-4 font-bold shadow-sm" id="btnSave">
                            <span class="spinner-border spinner-border-sm hidden" id="saveSpinner"></span>
                            <i class="bi bi-check-lg me-1" id="saveIcon"></i>
                            <span id="saveText">{{ $isEdit ? 'Simpan Perubahan Master' : 'Simpan & Lanjutkan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
$(function () {
    $('#btnAutoJudul').on('click', function () {
        var mapelText = $('#subject_id option:selected').text().trim();
        var kelas = $('#level').val();
        if (mapelText && mapelText !== 'Pilih Mapel (Opsional)...') {
            var autoTitle = 'Kisi-kisi Kartu Soal ' + mapelText + (kelas ? ' Kelas ' + kelas : '');
            $('#judul').val(autoTitle);
        } else {
            $('#judul').val('Kisi-kisi Kartu Soal ' + (kelas ? 'Kelas ' + kelas : 'Umum'));
        }
    });

    $('#kartuForm').on('submit', function (e) {
        e.preventDefault();
        $('#saveSpinner').removeClass('hidden');
        $('#saveIcon').addClass('hidden');
        $('#btnSave').prop('disabled', true);

        var isEdit = {{ $isEdit ? 'true' : 'false' }};
        var url = isEdit
            ? '{{ $isEdit ? route('cbt.kartu_soal.update', $kartu->id) : '' }}'
            : '{{ route('cbt.kartu_soal.store') }}';
        var halamanDetail = '{{ route('cbt.kartu_soal.show', ['id' => '__ID__', 'view' => 'html']) }}';

        $.ajax({
            url: url,
            type: isEdit ? 'PUT' : 'POST',
            data: $(this).serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function () {
                        if (!isEdit && res.data && res.data.id) {
                            window.location.href = halamanDetail.replace('__ID__', res.data.id);
                        } else {
                            window.location.href = '{{ route('cbt.kartu_soal.index') }}';
                        }
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                }
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan sistem.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', text: msg });
            },
            complete: function () {
                $('#saveSpinner').addClass('hidden');
                $('#saveIcon').removeClass('hidden');
                $('#btnSave').prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
