@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Input Nilai Formatif' }}@endsection
@section('page-title'){{ $judul ?? 'Input Nilai Formatif' }}@endsection
@section('page-icon', 'bi-pencil-square')

@if($namaMapel && $namaKelas)
@section('page-meta')
    <span class="badge bg-primary bg-opacity-10 text-primary border me-1">{{ $namaMapel }}</span>
    <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1">{{ $namaKelas }}</span>
    <small class="text-muted">
        <i class="bi bi-calendar3 me-1"></i>{{ $periode['tahun'] > 0 ? 'periode aktif' : 'periode belum dipilih (disimpan sebagai 0)' }}
    </small>
@endsection
@endif

@section('page-actions')
    <button type="button" class="btn btn-success btn-sm font-bold shadow-sm" id="btnSaveAll">
        <i class="bi bi-cloud-upload me-1"></i> Simpan Semua
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('styles')
<style>
    .nilai-input {
        width: 70px;
        text-align: center;
        font-weight: 600;
    }
</style>
@endsection

@section('content')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <div class="flex items-center gap-3">
                    <div class="text-primary text-[1.75rem]">
                        <i class="bi bi-lightbulb-fill"></i>
                    </div>
                    <div>
                        <h6 class="font-bold mb-1 text-dark">Petunjuk Penilaian Formatif (Proses)</h6>
                        <small class="text-muted">
                            Isikan nilai capaian setiap Tujuan Pembelajaran dengan rentang 0–100. Kosongkan kolom untuk
                            menghapus nilai yang tersimpan. Rerata dihitung ulang oleh server saat disimpan — angka yang
                            tampil di sini hanya panduan, bukan yang ditulis ke buku nilai.
                        </small>
                    </div>
                </div>
            </div>
        </div>

        @if($listTp->isEmpty())
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Belum ada Tujuan Pembelajaran pada mapel ini. Isi dulu di
                <a href="{{ route('cbt.guru.tujuan.index') }}">Tujuan Pembelajaran</a> supaya kolom nilai tersedia.
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-b py-3 flex justify-between items-center">
                <h6 class="card-title font-bold text-dark mb-0">
                    <i class="bi bi-table me-2 text-primary"></i>Daftar Siswa Kelas {{ $namaKelas }}
                </h6>
                <span class="badge bg-info text-white">{{ $siswa->count() }} Siswa</span>
            </div>
            <div class="card-body p-0">
                @if($siswa->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-people text-[2.5rem] block mb-2 text-slate-300"></i>
                        Belum ada siswa terdaftar pada kelas ini.
                    </div>
                @elseif($listTp->isEmpty())
                    <div class="text-center py-5 text-muted">Tidak ada kolom nilai yang bisa diisi.</div>
                @else
                    <form id="formNilaiProses">
                        @csrf
                        <input type="hidden" name="mapel" value="{{ $subject_id }}">
                        <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No.</th>
                                        <th style="width: 120px;">NIS</th>
                                        <th style="min-width: 180px;">Nama Siswa</th>
                                        @foreach($listTp as $tp)
                                            <th class="text-center" style="min-width: 90px;" title="{{ $tp->deskripsi }}">
                                                <span class="badge bg-primary text-white font-mono">{{ $tp->kode }}</span>
                                            </th>
                                        @endforeach
                                        <th class="text-center" style="width: 100px;">Rerata</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($siswa as $idx => $s)
                                        @php
                                            $punya = collect($listTp)->map(fn ($tp) => $terisi->get($s->id.'_'.$tp->id))
                                                ->filter(fn ($row) => $row !== null);
                                            $tampil = $punya->isEmpty() ? null : round((float) $punya->avg('nilai'), 2);
                                        @endphp
                                        <tr>
                                            <td class="text-center text-muted font-bold">{{ $idx + 1 }}</td>
                                            <td class="font-mono text-slate-600">{{ $s->nis ?? '-' }}</td>
                                            <td class="font-semibold text-slate-800">{{ $s->name }}</td>
                                            @foreach($listTp as $tp)
                                                @php $row = $terisi->get($s->id.'_'.$tp->id); @endphp
                                                <td class="text-center">
                                                    <input type="number" step="0.01" min="0" max="100"
                                                        class="form-control form-control-sm nilai-input mx-auto"
                                                        name="nilai[{{ $s->id }}][{{ $tp->id }}]"
                                                        value="{{ $row === null ? '' : number_format((float) $row->nilai, 2, '.', '') }}"
                                                        onchange="hitungRerata(this)">
                                                </td>
                                            @endforeach
                                            <td class="text-center font-bold text-success rerata-cell">
                                                {{ $tampil === null ? '-' : $tampil }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </form>
                @endif
            </div>
        </div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
$(function () {
    $('#btnSaveAll').on('click', function () {
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: '{{ route('cbt.guru.nilai.save_proses') }}',
            type: 'POST',
            data: $('#formNilaiProses').serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || res.pesan || 'Nilai formatif tersimpan.',
                    timer: 1600,
                    showConfirmButton: false
                });
            },
            error: function (xhr) {
                Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan sistem saat menyimpan nilai.', 'error');
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="bi bi-cloud-upload me-1"></i> Simpan Semua');
            }
        });
    });
});

function hitungRerata(inputEl) {
    const row = $(inputEl).closest('tr');
    let total = 0;
    let count = 0;

    row.find('.nilai-input').each(function () {
        const val = parseFloat($(this).val());
        if (!isNaN(val)) {
            total += val;
            count++;
        }
    });

    row.find('.rerata-cell').text(count > 0 ? (total / count).toFixed(2) : '-');
}
</script>
@endpush
