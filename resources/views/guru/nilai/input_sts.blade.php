@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Input Nilai STS' }}@endsection
@section('page-title'){{ $judul ?? 'Input Nilai STS' }}@endsection
@section('page-icon', 'bi-calendar-check-fill')

@if($namaMapel && $namaKelas)
@section('page-meta')
    <span class="badge bg-primary bg-opacity-10 text-primary border me-1">{{ $namaMapel }}</span>
    <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1">{{ $namaKelas }}</span>
    <span class="badge bg-light text-dark border">KKM {{ $kkm }}</span>
@endsection
@endif

@section('page-actions')
    <button type="button" class="btn btn-warning btn-sm font-bold shadow-sm text-white" id="btnImportCbt">
        <i class="bi bi-lightning-charge-fill me-1"></i> Ambil Nilai Ujian CBT
    </button>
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
        width: 80px;
        text-align: center;
        font-weight: 600;
    }
</style>
@endsection

@section('content')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <div class="grid grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-5">
                        <label class="form-label text-sm font-bold mb-1" for="pilihJadwal">Jadwal ujian sumber nilai</label>
                        <select class="form-select form-select-sm" id="pilihJadwal">
                            @forelse($jadwal as $j)
                                <option value="{{ $j['id'] }}">
                                    {{ $j['judul'] }} — {{ $j['mulai'] ?? 'tanpa tanggal' }} ({{ $j['hasil'] }} hasil)
                                </option>
                            @empty
                                <option value="">Tidak ada jadwal CBT milik Anda pada mapel/kelas ini</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="timpaManual">
                            <label class="form-check-label text-sm" for="timpaManual">
                                Timpa nilai yang sudah saya isi manual
                            </label>
                        </div>
                    </div>
                    <div class="md:col-span-4 text-sm text-muted">
                        Nilai yang ditarik adalah <b>final_score</b> hasil ujian CBT pada jadwal terpilih. Baris hasil
                        tarikan ditandai sumber CBT; nilai ketikan guru tidak ditimpa kecuali kotak di atas dicentang.
                    </div>
                </div>
            </div>
        </div>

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
                @else
                    <form id="formNilaiSts">
                        @csrf
                        <input type="hidden" name="mapel" value="{{ $subject_id }}">
                        <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No.</th>
                                        <th style="width: 140px;">NIS</th>
                                        <th>Nama Siswa</th>
                                        <th class="text-center" style="width: 130px;">Nilai CBT</th>
                                        <th class="text-center" style="width: 150px;">Nilai STS (Final)</th>
                                        <th class="text-center" style="width: 130px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($siswa as $idx => $s)
                                        @php
                                            $row = $terisi->get($s->id);
                                            $darCbt = $cbt->get($s->id);
                                        @endphp
                                        <tr>
                                            <td class="text-center text-muted font-bold">{{ $idx + 1 }}</td>
                                            <td class="font-mono text-slate-600">{{ $s->nis ?? '-' }}</td>
                                            <td class="font-semibold text-slate-800">{{ $s->name }}</td>
                                            <td class="text-center font-mono {{ $darCbt === null ? 'text-muted' : 'text-slate-700' }}">
                                                @if($darCbt === null)
                                                    <span title="Belum ada hasil ujian CBT untuk siswa ini">—</span>
                                                @else
                                                    {{ number_format((float) $darCbt['nilai'], 2, ',', '.') }}
                                                    @if($row?->sumber === 'cbt')
                                                        <i class="bi bi-check2-all text-success ms-1" title="Nilai STS ini hasil tarikan CBT"></i>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm nilai-input mx-auto"
                                                    name="nilai_sts[{{ $s->id }}]"
                                                    value="{{ $row === null ? '' : number_format((float) $row->nilai, 2, '.', '') }}"
                                                    onchange="hitungStatus(this)">
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-secondary status-badge">Belum diisi</span>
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
    const kkm = {{ (int) $kkm }};

    window.hitungStatus = function (inputEl) {
        const row = $(inputEl).closest('tr');
        const val = parseFloat($(inputEl).val());
        const badge = row.find('.status-badge');

        if (isNaN(val)) {
            badge.text('Belum diisi').attr('class', 'badge bg-secondary status-badge');
        } else if (val >= kkm) {
            badge.text('Tuntas').attr('class', 'badge bg-success status-badge');
        } else {
            badge.text('Belum Tuntas').attr('class', 'badge bg-danger status-badge');
        }
    };

    $('.nilai-input').each(function () { hitungStatus(this); });

    function postJson(url, data, then) {
        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) { then(true, res); },
            error: function (xhr) { then(false, xhr.responseJSON || {}); }
        });
    }

    $('#btnSaveAll').on('click', function () {
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        postJson('{{ route('cbt.guru.nilai.save_sts') }}', $('#formNilaiSts').serialize(), function (ok, res) {
            Swal.fire(ok ? 'success' : 'error', ok ? 'Berhasil' : 'Gagal',
                res.message || res.pesan || (ok ? 'Nilai STS tersimpan.' : 'Gagal menyimpan.'));
            btn.prop('disabled', false).html('<i class="bi bi-cloud-upload me-1"></i> Simpan Semua');
        });
    });

    $('#btnImportCbt').on('click', function () {
        const jadwalId = $('#pilihJadwal').val();

        if (!jadwalId) {
            Swal.fire('Tidak ada sumber', 'Belum ada jadwal ujian CBT Anda pada mapel dan kelas ini.', 'info');
            return;
        }

        Swal.fire({
            title: 'Tarik Nilai dari CBT?',
            text: 'Nilai STS siswa kelas ini akan diambil dari hasil ujian pada jadwal terpilih.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Tarik Nilai',
            cancelButtonText: 'Batal'
        }).then(function (res) {
            if (!res.isConfirmed) return;

            postJson('{{ route('cbt.guru.nilai.impor_cbt') }}', {
                mapel: '{{ $subject_id }}',
                kelas: '{{ $classroom_id }}',
                jenis: 'sts',
                jadwal: jadwalId,
                timpa: $('#timpaManual').is(':checked') ? 1 : 0
            }, function (ok, hasil) {
                if (!ok) {
                    Swal.fire('Gagal', hasil.message || 'Nilai CBT tidak dapat diambil.', 'error');
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: hasil.message || hasil.pesan || 'Nilai CBT tersinkron.',
                    timer: 1600,
                    showConfirmButton: false
                }).then(() => window.location.reload());
            });
        });
    });
});
</script>
@endpush
