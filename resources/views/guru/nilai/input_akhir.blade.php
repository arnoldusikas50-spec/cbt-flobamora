@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Rekap Nilai Akhir Rapor' }}@endsection
@section('page-title'){{ $judul ?? 'Rekap Nilai Akhir Rapor' }}@endsection
@section('page-icon', 'bi-calculator-fill')

@section('page-meta')
    <span class="badge bg-primary bg-opacity-10 text-primary border me-1">{{ $namaMapel }}</span>
    <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1">{{ $namaKelas }}</span>
    <span class="badge bg-light text-dark border">KKM {{ $kkm }}</span>
@endsection

@section('page-actions')
    <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
        class="btn btn-outline-primary btn-sm shadow-sm">
        <i class="bi bi-printer me-1"></i> Cetak Rekap
    </a>
    <a href="{{ route('cbt.guru.nilai.rekap_csv', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
        class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="bi bi-filetype-csv me-1"></i> Unduh CSV
    </a>
    <button type="button" class="btn btn-success btn-sm font-bold shadow-sm" id="btnSaveAll">
        <i class="bi bi-cloud-upload me-1"></i> Simpan Nilai Akhir
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('styles')
<style>
    .nilai-input { width: 70px; text-align: center; font-weight: 600; }
    .bobot-input { width: 70px; text-align: center; }
</style>
@endsection

@section('content')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <h6 class="font-bold mb-2 text-dark">
                    <i class="bi bi-sliders me-1 text-primary"></i>Pembobotan Nilai Akhir
                </h6>
                <form id="formBobot">
                    @csrf
                    <input type="hidden" name="mapel" value="{{ $subject_id }}">
                    <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                    <div class="grid grid-cols-12 gap-3 items-end">
                        @foreach(['proses' => 'Formatif (TP)', 'sts' => 'STS', 'sas' => 'SAS', 'praktik' => 'Praktik'] as $key => $label)
                            <div class="md:col-span-3">
                                <label class="form-label text-sm mb-1" for="bobot{{ $key }}">{{ $label }}</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" min="0" max="100" step="5" class="form-control bobot-input"
                                        id="bobot{{ $key }}" name="bobot[{{ $key }}]" value="{{ $bobot[$key] }}">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        @endforeach
                        <div class="md:col-span-3">
                            <small class="text-muted d-block">
                                Total harus 100. Komponen yang belum ada datanya tidak dihitung dan bobotnya
                                otomatis dibagi ulang — siswa tidak dihukum 0 hanya karena kelasnya tidak punya praktik.
                            </small>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-b py-3 flex justify-between items-center">
                <h6 class="card-title font-bold text-dark mb-0">
                    <i class="bi bi-table me-2 text-primary"></i>Kalkulasi Nilai Siswa Kelas {{ $namaKelas }}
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
                    <form id="formNilaiAkhir">
                        @csrf
                        <input type="hidden" name="mapel" value="{{ $subject_id }}">
                        <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                        @foreach(['proses', 'sts', 'sas', 'praktik'] as $key)
                            <input type="hidden" name="bobot[{{ $key }}]" value="{{ $bobot[$key] }}" data-bobot-hidden>
                        @endforeach
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No.</th>
                                        <th style="width: 130px;">NIS</th>
                                        <th>Nama Siswa</th>
                                        <th class="text-center" style="width: 100px;">Formatif (TP)</th>
                                        <th class="text-center" style="width: 90px;">STS</th>
                                        <th class="text-center" style="width: 110px;">SAS (Ujian)</th>
                                        <th class="text-center" style="width: 90px;">Praktik</th>
                                        <th class="text-center" style="width: 110px;">Nilai Akhir (NA)</th>
                                        <th class="text-center" style="width: 120px;">Predikat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($siswa as $idx => $s)
                                        @php $r = $rekap->get($s->id); @endphp
                                        <tr>
                                            <td class="text-center text-muted font-bold">{{ $idx + 1 }}</td>
                                            <td class="font-mono text-slate-600">{{ $s->nis ?? '-' }}</td>
                                            <td class="font-semibold text-slate-800">{{ $s->name }}</td>
                                            <td class="text-center text-slate-600 font-mono">{{ $r['komponen']['proses'] ?? '—' }}</td>
                                            <td class="text-center text-slate-600 font-mono">{{ $r['komponen']['sts'] ?? '—' }}</td>
                                            <td class="text-center">
                                                <input type="number" step="0.01" min="0" max="100"
                                                    class="form-control form-control-sm nilai-input mx-auto val-sas"
                                                    name="nilai_sas[{{ $s->id }}]"
                                                    value="{{ $r['komponen']['sas'] === null ? '' : number_format((float) $r['komponen']['sas'], 2, '.', '') }}"
                                                    onchange="hitungNA(this)">
                                            </td>
                                            <td class="text-center text-slate-600 font-mono">{{ $r['komponen']['praktik'] ?? '—' }}</td>
                                            <td class="text-center font-bold text-success text-base cell-na">
                                                {{ $r['nilai_akhir'] ?? '—' }}
                                            </td>
                                            <td class="text-center">
                                                @if($r['predikat'] === null)
                                                    <span class="badge bg-secondary cell-predikat">Belum lengkap</span>
                                                @else
                                                    <span class="badge bg-{{ $r['predikat']['warna'] }} text-white cell-predikat">
                                                        {{ $r['predikat']['huruf'] }} ({{ $r['predikat']['label'] }})
                                                    </span>
                                                @endif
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
    // Bobot yang dipakai kalkulasi server; kolom read-only di kirim sebagai data tersembunyi
    // tidak ada — formatif, STS, dan praktik selalu dihitung ulang dari buku nilai.
    function bobot() {
        return {
            proses: parseFloat($('#formBobot input[name="bobot[proses]"]').val()) || 0,
            sts: parseFloat($('#formBobot input[name="bobot[sts]"]').val()) || 0,
            sas: parseFloat($('#formBobot input[name="bobot[sas]"]').val()) || 0,
            praktik: parseFloat($('#formBobot input[name="bobot[praktik]"]').val()) || 0
        };
    }

    function angkaSel(teks) {
        const bersih = teks.trim();
        if (bersih === '—' || bersih === '' || bersih === '-') return null;
        const v = parseFloat(bersih.replace(',', '.'));
        return isNaN(v) ? null : v;
    }

    window.hitungNA = function (el) {
        const row = $(el).closest('tr');
        const b = bobot();
        const kolom = row.find('td.font-mono');

        const nilai = {
            proses: angkaSel(kolom.eq(0).text()),
            sts: angkaSel(kolom.eq(1).text()),
            sas: parseFloat(row.find('.val-sas').val()),
            praktik: angkaSel(kolom.eq(2).text())
        };

        let total = 0, pakai = 0;
        Object.keys(nilai).forEach(function (k) {
            const v = nilai[k];
            if (v === null || v === undefined || isNaN(v) || b[k] <= 0) return;
            total += v * b[k];
            pakai += b[k];
        });

        const na = pakai > 0 ? Math.round((total / pakai) * 100) / 100 : null;
        row.find('.cell-na').text(na === null ? '—' : na.toFixed(2));

        let label = 'Belum lengkap', warna = 'secondary';
        if (na !== null) {
            if (na >= 90) { label = 'A (Sangat Baik)'; warna = 'primary'; }
            else if (na >= 80) { label = 'B (Baik)'; warna = 'success'; }
            else if (na >= 70) { label = 'C (Cukup)'; warna = 'warning'; }
            else { label = 'D (Perlu Bimbingan)'; warna = 'danger'; }
        }
        row.find('.cell-predikat').text(label).attr('class', 'badge bg-' + warna + ' text-white cell-predikat');
    };

    $('#btnSaveAll').on('click', function () {
        const btn = $(this);
        const b = bobot();

        if (b.proses + b.sts + b.sas + b.praktik !== 100) {
            Swal.fire('Bobot tidak sah', 'Total bobot harus 100, sekarang ' + (b.proses + b.sts + b.sas + b.praktik) + '.', 'error');
            return;
        }

        // Kartu bobot berada di luar tabel, jadi angkanya disalin ke input tersembunyi
        // dalam form sebelum dikirim — kalau tidak, server menerima nilai awal halaman.
        $('input[data-bobot-hidden]').each(function () {
            const nama = $(this).attr('name').replace(/[^\]]+\]$/, '').replace('bobot[', '');
            $(this).val(b[nama] ?? 0);
        });

        const data = $('#formNilaiAkhir').serialize();

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: '{{ route('cbt.guru.nilai.save_akhir') }}',
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || res.pesan || 'Nilai akhir tersimpan.',
                    timer: 1600,
                    showConfirmButton: false
                });
            },
            error: function (xhr) {
                Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan sistem saat menyimpan nilai akhir.', 'error');
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="bi bi-cloud-upload me-1"></i> Simpan Nilai Akhir');
            }
        });
    });

    $('.val-sas').each(function () { hitungNA(this); });
    $('#formBobot input').on('change', function () {
        $('.val-sas').each(function () { hitungNA(this); });
    });
});
</script>
@endpush
