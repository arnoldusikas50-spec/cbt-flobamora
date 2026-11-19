@extends('layouts.cbt_admin')

@section('title', 'Deteksi Duplikasi Soal')
@section('page-title', 'Deteksi Duplikasi Soal')
@section('page-icon', 'bi-copy')
@section('page-subtitle', 'Audit & Temukan Butir Soal Identik Lintas Bank Menggunakan Fingerprint Hash')

@section('page-actions')
    <a href="{{ route('cbt.quality.summary', ['view' => 'html']) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Dashboard
    </a>
    <button class="btn btn-sm btn-outline-warning" id="btn-rehash-missing">
        <span class="spinner-border spinner-border-sm hidden me-1" id="spin-rehash"></span>
        <i class="bi bi-hash me-1"></i>Rehash Semua Soal
    </button>
@endsection

@section('content')
        <!-- Rehash per bank -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent border-0">
                <h6 class="mb-0 font-bold"><i class="bi bi-building me-2 text-primary"></i>Rehash per Bank Soal</h6>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-12 gap-2 items-end">
                    <div class="md:col-span-5">
                        <label class="form-label text-[0.875em] font-semibold">Pilih Bank Soal</label>
                        <select id="select-bank-rehash" class="form-select form-select-sm">
                            <option value="">— Pilih bank soal —</option>
                            @foreach($banks as $b)
                            <option value="{{ $b->id }}">
                                [{{ $b->code }}] {{ $b->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-sm btn-primary" id="btn-rehash-bank">
                            <span class="spinner-border spinner-border-sm hidden me-1" id="spin-rehash-bank"></span>
                            <i class="bi bi-arrow-repeat me-1"></i>Rehash Bank Ini
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Laporan duplikasi -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 flex justify-between items-center">
                <h6 class="mb-0 font-bold"><i class="bi bi-copy me-2 text-danger"></i>Soal Duplikat Lintas Bank</h6>
                <button class="btn btn-sm btn-outline-primary" id="btn-load-laporan">
                    <span class="spinner-border spinner-border-sm hidden me-1" id="spin-laporan"></span>
                    <i class="bi bi-search me-1"></i>Muat Laporan
                </button>
            </div>
            <div class="card-body p-0">
                <div id="hasil-laporan">
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-search text-[1.75rem] block mb-2 text-slate-300"></i>
                        Klik <strong>Muat Laporan</strong> untuk mencari duplikasi butir soal antar bank.
                    </div>
                </div>
            </div>
        </div>

        <!-- Penjelasan -->
        <div class="card border-0 bg-light mt-3">
            <div class="card-body py-3 text-[0.875em] text-muted">
                <strong>Cara Kerja Deteksi Duplikasi:</strong>
                Sistem menggunakan algoritma <em>bag-of-words fingerprint</em> (MD5) — teks soal dinormalisasi
                (strip tag HTML, lowercase, hapus stopword, urutkan kata) lalu dibuat nilai hash.
                Soal dengan hash identik dikelompokkan sebagai potensi duplikasi.
                <br><strong>Keterbatasan:</strong> Parafrase dengan kosakata berbeda tidak terdeteksi otomatis.
            </div>
        </div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
$(function () {
    function esc(s) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(s || ''));
        return d.innerHTML;
    }

    // --- Rehash semua ---
    $('#btn-rehash-missing').on('click', function () {
        Swal.fire({
            icon: 'question',
            title: 'Rehash Soal?',
            text: 'Sistem akan menghitung fingerprint hash untuk butir soal.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Jalankan',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $('#spin-rehash').removeClass('hidden');
            $('#btn-rehash-missing').prop('disabled', true);

            $.ajax({
                url: '{{ route('cbt.quality.rehash_missing') }}',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function (res) {
                    Swal.fire({ icon: res.success ? 'success' : 'warning', text: res.message });
                },
                error: function () {
                    Swal.fire({ icon: 'error', text: 'Terjadi kesalahan jaringan.' });
                },
                complete: function () {
                    $('#spin-rehash').addClass('hidden');
                    $('#btn-rehash-missing').prop('disabled', false);
                }
            });
        });
    });

    // --- Rehash per bank ---
    $('#btn-rehash-bank').on('click', function () {
        var bankId = $('#select-bank-rehash').val();
        if (!bankId) {
            Swal.fire({ icon: 'warning', text: 'Pilih bank soal terlebih dahulu.' });
            return;
        }

        $('#spin-rehash-bank').removeClass('hidden');
        $('#btn-rehash-bank').prop('disabled', true);

        $.ajax({
            url: '{{ url('cbt/quality/rehash-bank') }}/' + bankId,
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                Swal.fire({ icon: res.success ? 'success' : 'warning', text: res.message });
            },
            error: function () {
                Swal.fire({ icon: 'error', text: 'Terjadi kesalahan sistem.' });
            },
            complete: function () {
                $('#spin-rehash-bank').addClass('hidden');
                $('#btn-rehash-bank').prop('disabled', false);
            }
        });
    });

    // --- Muat laporan duplikasi ---
    $('#btn-load-laporan').on('click', function () {
        $('#spin-laporan').removeClass('hidden');
        $('#btn-load-laporan').prop('disabled', true);

        $.ajax({
            url: '{{ route('cbt.quality.duplikasi') }}',
            type: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            success: function (res) {
                if (!res.success) {
                    $('#hasil-laporan').html('<div class="p-3 text-danger">Gagal: ' + (res.message || 'Error') + '</div>');
                    return;
                }
                var groups = res.data.groups ?? [];
                if (groups.length === 0) {
                    $('#hasil-laporan').html(
                        '<div class="text-center py-4 text-success">' +
                        '<i class="bi bi-check-circle text-[1.75rem] block mb-2"></i>' +
                        '<strong>Tidak ditemukan duplikasi butir soal lintas bank!</strong></div>'
                    );
                    return;
                }

                var html = '<div class="alert alert-warning m-3">'
                    + '<i class="bi bi-exclamation-triangle me-2"></i>'
                    + '<strong>' + groups.length + ' kelompok butir duplikat</strong> (' + res.data.duplicate_questions + ' soal) ditemukan. '
                    + 'Tinjau bank soal terkait untuk memastikan integritas bank soal.'
                    + '</div>';

                html += '<div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">'
                    + '<thead class="table-light"><tr>'
                    + '<th style="width:40px">#</th><th>Bank Terkait</th><th class="text-center" style="width:100px">Jml Soal</th><th>Cuplikan Butir Soal</th>'
                    + '</tr></thead><tbody>';

                groups.forEach(function (group, idx) {
                    var bankNames = [];
                    group.forEach(function (item) {
                        var bText = '[' + (item.bank_code || '-') + '] No. ' + (item.number || '-');
                        if (!bankNames.includes(bText)) bankNames.push(bText);
                    });

                    var preview = group[0]?.content_preview || '-';

                    html += '<tr>'
                        + '<td class="text-muted text-[0.875em]">' + (idx + 1) + '</td>'
                        + '<td class="text-[0.875em] font-semibold text-primary">' + esc(bankNames.join(', ')) + '</td>'
                        + '<td class="text-center"><span class="badge bg-danger">' + group.length + ' butir</span></td>'
                        + '<td class="text-[0.875em] text-muted" style="max-width:320px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'
                        +   esc(preview) + '</td>'
                        + '</tr>';
                });
                html += '</tbody></table></div>';
                $('#hasil-laporan').html(html);
            },
            error: function () {
                $('#hasil-laporan').html('<div class="p-3 text-danger">Terjadi kesalahan jaringan saat memuat laporan.</div>');
            },
            complete: function () {
                $('#spin-laporan').addClass('hidden');
                $('#btn-load-laporan').prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
