@extends('layouts.cbt_admin')

@php
    $isEdit = !empty($kartu->id);
    $itemCount = $kartu->items ? $kartu->items->count() : 0;
    $wf = strtolower($kartu->status ?? 'draft');
    $wfProps = [
        'approved' => ['Disetujui', 'border-emerald-300 bg-emerald-50 text-emerald-700', 'check-circle-fill'],
        'submitted' => ['Menunggu Validasi', 'border-sky-300 bg-sky-50 text-sky-700', 'hourglass-split'],
        'revisi' => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700', 'exclamation-circle-fill'],
        'draft' => ['Draft', 'border-slate-300 bg-slate-100 text-slate-600', 'pencil-fill']
    ][$wf] ?? ['Draft', 'border-slate-300 bg-slate-100 text-slate-600', 'pencil-fill'];
    // Level tersimpan ikut jadi pilihan walau tidak ada di daftar rombel (hasil impor lama).
    $opsiLevel = collect($levels ?? ['10', '11', '12'])
        ->map(fn ($l) => (string) $l)
        ->push((string) ($kartu->level ?? ''))
        ->filter()
        ->unique()
        ->values();

    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-[0.8rem] font-bold uppercase tracking-wide text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-full text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-slate-300 bg-white px-3 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnPrimary = $btnBase . ' bg-primary-600 px-4 py-2 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-3 py-1.5 text-xs font-bold';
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
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="{{ $badgePill }} border-primary-500/30 bg-primary-50 text-primary-700">
                    <i class="bi bi-inboxes"></i><span>{{ $itemCount }}</span> Butir Terkait
                </span>
                <span class="{{ $badgePill }} border-sky-300 bg-sky-50 text-sky-700">
                    <i class="bi bi-info-circle"></i>{{ $isEdit ? 'Mode Edit Kartu' : 'Mode Buat Kartu Baru' }}
                </span>
                <span class="{{ $badgePill }} {{ $wfProps[1] }}">
                    <i class="bi bi-{{ $wfProps[2] }}"></i>Status: {{ $wfProps[0] }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('cbt.kartu_soal.index') }}" class="{{ $btnGhost }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar
                </a>
                @if($isEdit)
                    <a href="{{ route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']) }}" class="{{ $btnPrimary }}">
                        <i class="bi bi-list-check"></i> Kelola Butir Soal &amp; Kisi-kisi &rarr;
                    </a>
                @endif
            </div>
        </div>

        <!-- Master Card Form -->
        <x-admin::card class="mb-4 overflow-hidden" padding="p-0">
            <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3">
                <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <i class="bi bi-info-square text-primary-600"></i>Form Data Master Kartu Soal
                </h6>
            </div>

            <div class="p-4">
                <form id="kartuForm">
                    @csrf
                    @if($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="{{ $lbl }}">Mata Pelajaran</label>
                            <div class="relative">
                                <i class="bi bi-book pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                                <select class="{{ $inp }} pl-9" name="subject_id" id="subject_id">
                                    <option value="">Pilih Mapel (Opsional)...</option>
                                    @foreach($mapels ?? [] as $m)
                                        <option value="{{ $m->id }}" {{ ($kartu->subject_id ?? '') == $m->id ? 'selected' : '' }}>
                                            {{ $m->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="{{ $lbl }}">Tingkat / Kelas Target</label>
                            <div class="relative">
                                <i class="bi bi-mortarboard pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                                <select class="{{ $inp }} pl-9" name="level" id="level">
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
                        <label class="{{ $lbl }}">Judul Kartu Soal <span class="text-red-600">*</span></label>
                        <div class="flex flex-wrap items-stretch gap-2">
                            <div class="relative min-w-[240px] flex-1">
                                <i class="bi bi-pencil pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                                <input type="text" class="{{ $inp }} pl-9" name="judul" id="judul" value="{{ $kartu->judul ?? '' }}" maxlength="150" placeholder="Contoh: Kisi-kisi PAS Matematika Kelas 11 Ganjil" required>
                            </div>
                            <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-white px-3 py-2 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" id="btnAutoJudul" title="Buat judul otomatis">
                                <i class="bi bi-magic"></i> Buat Otomatis
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="{{ $lbl }}">Deskripsi / Catatan Tambahan</label>
                        <textarea class="{{ $inp }}" name="deskripsi" id="deskripsi" rows="3" placeholder="Deskripsi singkat tentang kisi-kisi kartu soal ini...">{{ $kartu->deskripsi ?? '' }}</textarea>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-3">
                        <button type="submit" class="{{ $btnPrimary }} px-4" id="btnSave">
                            <span class="hidden h-3 w-3 animate-spin rounded-full border-2 border-white/40 border-t-white" id="saveSpinner"></span>                            <i class="bi bi-check-lg" id="saveIcon"></i>
                            <span id="saveText">{{ $isEdit ? 'Simpan Perubahan Master' : 'Simpan & Lanjutkan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </x-admin::card>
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
        $('#saveSpinner').removeClass('hidden').addClass('inline-block');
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
                $('#saveSpinner').addClass('hidden').removeClass('inline-block');
                $('#saveIcon').removeClass('hidden');
                $('#btnSave').prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
