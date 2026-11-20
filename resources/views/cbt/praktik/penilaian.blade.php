@extends('layouts.cbt_admin')

@php
    $hasils = $paginator ?? collect();
    $totalPeserta = $hasils->total();
    $sudahKumpul = $hasils->filter(fn ($h) => ($h->status_pengerjaan ?? '') === \App\Models\PraktikHasil::STATUS_SELESAI)->count();
    // 'dinilai' bukan nilai kolomnya (belum_dinilai/sudah_dinilai), jadi metrik ini selalu 0.
    $sudahNilai = $hasils->filter(fn ($h) => ($h->status_penilaian ?? '') === \App\Models\PraktikHasil::PENILAIAN_SUDAH)->count();
    $avgNilai = $sudahNilai > 0
        ? round($hasils->where('status_penilaian', \App\Models\PraktikHasil::PENILAIAN_SUDAH)->avg('nilai_akhir'), 1)
        : '-';
    // Unduhan dan cetakan memakai penyaring yang sedang aktif di layar ini.
    $tautanLaporan = ['id' => $praktik->id] + request()->only(['status_pengerjaan', 'status_penilaian']);
@endphp

@section('title')Penilaian Ujian Praktik - {{ $praktik->judul }}@endsection
@section('page-title', 'Penilaian Ujian Praktik')
@section('page-icon', 'bi-check2-square')
@section('page-subtitle')
    {{ $praktik->judul }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.praktik.index') }}">Ujian Praktik</a></li>
    <li class="breadcrumb-item active">Penilaian</li>
@endsection

@section('content')

        <!-- Info Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <div class="flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <h5 class="font-bold mb-1 text-dark">{{ $praktik->judul }}</h5>
                        <div class="flex gap-2 flex-wrap items-center">
                            <span class="badge bg-primary">{{ $praktik->mapel->name ?? 'Semua Mapel' }}</span>
                            <span class="badge bg-secondary">{{ ucwords(str_replace('_', ' ', $praktik->jenis_praktik ?? 'praktik')) }}</span>
                            <span class="badge bg-light text-dark border">{{ $praktik->tahunAjaran->tahun ?? '-' }}</span>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('cbt.praktik.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                        </a>
                        <a href="{{ route('cbt.praktik.audit.index', ['id' => $praktik->id, 'view' => 'html']) }}" class="btn btn-outline-warning btn-sm">
                            <i class="bi bi-clock-history me-1"></i> Audit Nilai
                        </a>
                        <a href="{{ route('cbt.praktik.hasil.cetak', $tautanLaporan) }}"
                            target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-printer me-1"></i> Cetak Laporan
                        </a>
                        <a href="{{ route('cbt.praktik.hasil.export', $tautanLaporan) }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Unduh CSV
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metric Statistics Cards (CI4 Parity) -->
        <div class="grid grid-cols-12 gap-4 mb-4">
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-primary">{{ $totalPeserta }}</div>
                        <div class="text-muted text-[0.875em]">Total Peserta</div>
                    </div>
                </div>
            </div>
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-info">{{ $sudahKumpul }}</div>
                        <div class="text-muted text-[0.875em]">Sudah Mengumpulkan</div>
                    </div>
                </div>
            </div>
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-success">{{ $sudahNilai }}</div>
                        <div class="text-muted text-[0.875em]">Sudah Dinilai</div>
                    </div>
                </div>
            </div>
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-warning">{{ $avgNilai }}</div>
                        <div class="text-muted text-[0.875em]">Rata-rata Nilai</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Hasil Siswa -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-b py-3 flex flex-wrap justify-between items-center gap-2">
                <h6 class="card-title font-bold text-dark mb-0 flex items-center gap-2">
                    <i class="bi bi-people text-primary"></i>
                    <span>Daftar Pengumpulan &amp; Penilaian Siswa</span>
                </h6>
                <div class="flex gap-2">
                    <span class="badge bg-secondary">{{ $hasils->count() }} Ditampilkan</span>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px" class="text-center">No.</th>
                                <th style="width: 140px">NIS</th>
                                <th>Nama Siswa</th>
                                <th class="text-center" style="width: 140px">Status Kerja</th>
                                <th class="text-center" style="width: 110px">Nilai Akhir</th>
                                <th class="text-center" style="width: 140px">Status Nilai</th>
                                <th class="text-center" style="width: 120px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($hasils as $index => $h)
                            <tr>
                                <td class="text-center font-bold text-muted">{{ $hasils->firstItem() + $index }}</td>
                                <td class="font-mono text-slate-600">{{ $h->siswa->nis ?? '-' }}</td>
                                <td class="font-semibold text-slate-800">{{ $h->siswa->name ?? '-' }}</td>
                                <td class="text-center">
                                    @if(($h->status_pengerjaan ?? '') === \App\Models\PraktikHasil::STATUS_SELESAI)
                                        <span class="badge bg-success">Selesai</span>
                                    @elseif(in_array($h->status_pengerjaan ?? '', [
                                        \App\Models\PraktikHasil::STATUS_SEDANG_MENGERJAKAN,
                                        \App\Models\PraktikHasil::STATUS_TERLAMBAT,
                                    ], true))
                                        <span class="badge bg-warning text-dark">{{ ucwords(str_replace('_', ' ', (string) $h->status_pengerjaan)) }}</span>
                                    @else
                                        <span class="badge bg-secondary">Belum</span>
                                    @endif
                                </td>
                                <td class="text-center font-bold text-base text-primary">
                                    {{ $h->nilai_akhir !== null ? number_format($h->nilai_akhir, 1) : '—' }}
                                </td>
                                <td class="text-center">
                                    @if(($h->status_penilaian ?? '') === \App\Models\PraktikHasil::PENILAIAN_SUDAH)
                                        <span class="badge bg-success">Sudah Dinilai</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Menunggu Nilai</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="inline-flex gap-1">
                                        <a href="{{ route('cbt.praktik.hasil.show', ['hasilId' => $h->id, 'view' => 'html']) }}" class="btn btn-sm btn-outline-info rounded-full px-2 py-1" title="Lihat Hasil Lengkap">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-full px-2 py-1 btn-riwayat-nilai"
                                            data-hasil-id="{{ $h->id }}"
                                            data-siswa="{{ $h->siswa->name ?? 'Siswa' }}"
                                            title="Riwayat perubahan nilai">
                                            <i class="bi bi-clock-history"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-primary rounded-full px-3 py-1"
                                            onclick="bukaModalNilai({{ $h->id }}, '{{ addslashes($h->siswa->name ?? 'Siswa') }}', '{{ $h->nilai_akhir ?? 85 }}')"
                                            title="Input Nilai">
                                            <i class="bi bi-pencil-square me-1"></i> Nilai
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox text-[2.5rem] block mb-2 text-slate-300"></i>
                                    Belum ada hasil pengerjaan siswa untuk ujian praktik ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($hasils->hasPages())
                <div class="card-footer bg-white border-t py-2">
                    <div class="float-end">
                        {{ $hasils->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>

<!-- Modal Input Nilai Siswa -->
<div class="modal" id="modalInputNilai" role="dialog" aria-modal="true" aria-labelledby="modalInputNilaiTitle" x-show="$store.modals.open === '#modalInputNilai'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalInputNilai' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-base font-bold" id="modalInputNilaiTitle">
                    <i class="bi bi-award me-1" aria-hidden="true"></i> Input Nilai Praktik Siswa
                </h5>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()"></button>
            </div>
            <form id="formInputNilai">
                @csrf
                <input type="hidden" id="modal_hasil_id" value="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-xs text-muted uppercase font-bold">Nama Siswa</label>
                        <div class="font-bold text-base text-slate-800" id="modal_siswa_name">—</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">Nilai Akhir (0 - 100) <span class="text-danger">*</span></label>
                        <input type="number" step="0.1" min="0" max="100" id="modal_nilai_input" name="nilai_manual" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">Catatan Evaluasi / Umpan Balik</label>
                        <textarea name="feedback_guru" id="modal_catatan" rows="3" class="form-control form-control-sm" placeholder="Catatan untuk siswa terkait pelaksanaan praktik..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" id="btnSubmitNilai" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Nilai
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Riwayat Perubahan Nilai -->
<div class="modal" id="modalRiwayatNilai" role="dialog" aria-modal="true" aria-labelledby="modalRiwayatNilaiTitle" x-show="$store.modals.open === '#modalRiwayatNilai'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalRiwayatNilai' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title text-base font-bold" id="modalRiwayatNilaiTitle">
                    <i class="bi bi-clock-history me-1" aria-hidden="true"></i> Riwayat Perubahan Nilai
                </h5>
                <button type="button" class="btn-close" @click="$store.modals.hide()"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 flex flex-wrap gap-3 items-center">
                    <div>
                        <label class="form-label text-xs text-muted uppercase font-bold">Siswa</label>
                        <div class="font-bold text-base text-slate-800" id="riwayat_siswa">—</div>
                    </div>
                    <div>
                        <label class="form-label text-xs text-muted uppercase font-bold">Nilai sekarang</label>
                        <div class="font-bold text-base text-primary" id="riwayat_nilai_akhir">—</div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0" id="tabelRiwayatNilai">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Penilai</th>
                                <th>Aksi</th>
                                <th class="text-center">Lama</th>
                                <th class="text-center">Baru</th>
                                <th class="text-center">Selisih</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="7" class="text-center text-muted py-4">Memuat riwayat...</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted text-xs mt-3 mb-0">
                    Hanya selisih di atas {{ \App\Services\PraktikAuditService::AMBANG_ANOMALI }} poin yang ditandai; ambang ini sama dengan yang dipakai halaman Audit Nilai.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" @click="$store.modals.hide()">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
$(function () {

    $('#formInputNilai').on('submit', function (e) {
        e.preventDefault();
        const hasilId = $('#modal_hasil_id').val();
        const btn = $('#btnSubmitNilai');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: '{{ url('cbt/praktik/hasil') }}/' + hasilId + '/nilai',
            type: 'POST',
            data: $(this).serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                Alpine.store('modals').hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || 'Nilai siswa berhasil disimpan.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(function () {
                    location.reload();
                });
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i> Simpan Nilai');
                const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menyimpan nilai.';
                Swal.fire('Gagal', msg, 'error');
            }
        });
    });

    // Riwayat perubahan nilai per siswa. Isi sel ditulis lewat .text(), bukan rangkaian
    // HTML, supaya nilai/alasan yang tersimpan di tabel audit tidak pernah jadi markup.
    $(document).on('click', '.btn-riwayat-nilai', function () {
        const btn = $(this);
        const hasilId = btn.data('hasil-id');
        const tbody = $('#tabelRiwayatNilai tbody');

        $('#riwayat_siswa').text(btn.data('siswa') || '—');
        $('#riwayat_nilai_akhir').text('—');
        tbody.html($('<tr>').append($('<td>').attr('colspan', 7).addClass('text-center text-muted py-4').text('Memuat riwayat...')));
        Alpine.store('modals').open = '#modalRiwayatNilai';

        $.ajax({
            url: '{{ url('cbt/praktik/hasil') }}/' + hasilId + '/audit',
            type: 'GET',
            headers: { 'Accept': 'application/json' },
            success: function (res) {
                const data = res.data || {};
                const riwayat = data.riwayat || [];

                $('#riwayat_nilai_akhir').text(data.nilai_akhir === null || data.nilai_akhir === undefined
                    ? 'belum dinilai'
                    : Number(data.nilai_akhir).toFixed(1));

                tbody.empty();

                if (riwayat.length === 0) {
                    tbody.append($('<tr>').append($('<td>').attr('colspan', 7)
                        .addClass('text-center text-muted py-4')
                        .text('Belum ada perubahan nilai yang tercatat untuk siswa ini.')));
                    return;
                }

                riwayat.forEach(function (r) {
                    const angka = Number(r.selisih || 0);
                    const selisih = (r.selisih === null || r.selisih === undefined)
                        ? ''
                        : (angka > 0 ? '+' : '') + angka.toFixed(1);

                    const tdSelisih = $('<td>').addClass('text-center').text(selisih);
                    if (selisih !== '') {
                        tdSelisih.addClass(Math.abs(angka) > {{ \App\Services\PraktikAuditService::AMBANG_ANOMALI }}
                            ? 'fw-bold text-danger'
                            : (angka >= 0 ? 'text-success' : 'text-danger'));
                    }

                    tbody.append($('<tr>')
                        .append($('<td>').text(r.waktu || '-'))
                        .append($('<td>').text(r.penilai || 'Sistem'))
                        .append($('<td>').text(r.aksi || '-'))
                        .append($('<td>').addClass('text-center').text(r.nilai_lama === null ? '—' : Number(r.nilai_lama).toFixed(1)))
                        .append($('<td>').addClass('text-center').text(r.nilai_baru === null ? '—' : Number(r.nilai_baru).toFixed(1)))
                        .append(tdSelisih)
                        .append($('<td>').text(r.alasan || '-')));
                });
            },
            error: function (xhr) {
                const msg = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Gagal memuat riwayat perubahan nilai.';
                tbody.empty().append($('<tr>').append($('<td>').attr('colspan', 7)
                    .addClass('text-center text-danger py-4').text(msg)));
            }
        });
    });
});

function bukaModalNilai(hasilId, siswaName, currentVal) {
    $('#modal_hasil_id').val(hasilId);
    $('#modal_siswa_name').text(siswaName);
    $('#modal_nilai_input').val(currentVal);
    Alpine.store('modals').open = '#modalInputNilai';
}
</script>
@endpush
