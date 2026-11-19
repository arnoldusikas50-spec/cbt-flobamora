@extends('layouts.cbt_admin')
@section('title', 'Integritas Data Guru')
@section('page-title', 'Integritas Data Guru')
@section('page-icon', 'bi-shield-exclamation')
@section('page-subtitle', 'Verifikasi beban kerja, data terkait, dan opsi penghapusan permanen')

{{-- Remah lebih pendek dari page-title: roti panjang "Integritas Data Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">Integritas Data</li>
@endsection

@section('content')

        <div class="card pas-card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-danger bg-opacity-10 text-danger p-2 rounded-3">
                        <i class="bi bi-shield-lock-fill fs-5"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">Konfirmasi Keterkaitan Data Guru</h6>
                        <span class="small text-muted">Rincian penggunaan entitas guru pada modul sistem</span>
                    </div>
                </div>
                <a href="{{ route('cbt.admin.master.guru.index') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Guru
                </a>
            </div>

            <div class="card-body p-4">
                <div class="alert alert-danger border-0 rounded-3 p-4 mb-4 shadow-sm">
                    <div class="d-flex align-items-start gap-3">
                        <i class="bi bi-exclamation-triangle-fill fs-2 text-danger mt-1"></i>
                        <div>
                            <h5 class="fw-bold mb-2 text-danger">Tindakan Destruktif &amp; Keterkaitan Sistem</h5>
                            <p class="small mb-3">
                                Anda sedang memeriksa entitas guru <b>{{ $guru->name }}</b> (NIP: {{ $guru->nip ?: '-' }}). 
                                Jika data ini dihapus permanen, relasi pada beberapa modul terkait akan terdampak.
                            </p>
                            <div class="row g-3">
                                <div class="col-md-6 border-end border-danger border-opacity-25">
                                    <h6 class="small fw-bold text-uppercase tracking-wider text-danger mb-2">Dampak Modul Terkait:</h6>
                                    <ul class="small mb-0 ps-3">
                                        <li>Total Bank Soal terkait: <b>{{ $bankCount }}</b> paket bank soal.</li>
                                        <li>Total Buku Nilai Guru terkait: <b>{{ $nilaiCount }}</b> baris nilai siswa.</li>
                                        <li>Bank soal yang terkait akan dilepaskan (guru pengampu diubah menjadi umum).</li>
                                        <li>Selama masih ada baris buku nilai, penghapusan ditolak server: buku nilai ikut terbuang bila guru dihapus permanen.</li>
                                        <li>Akun pengguna portal (username: {{ $guru->user?->username ?? '—' }}) akan dinonaktifkan.</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="small fw-bold text-uppercase tracking-wider text-danger mb-2">Rekomendasi Alternatif:</h6>
                                    <ul class="small mb-0 ps-3">
                                        <li>Gunakan menu <b>Edit Profil</b> jika hanya ingin mengoreksi nama atau gelar guru.</li>
                                        <li>Ubah status menjadi <b>Nonaktif</b> jika guru sudah pindah tugas tanpa menghapus riwayat ujian.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive rounded-3 border mb-4">
                    <table class="table mb-0 align-middle">
                        <tbody>
                            <tr>
                                <th class="bg-light ps-4 py-3" style="width: 25%;">Nama Lengkap Pendidik</th>
                                <td class="ps-3"><h6 class="fw-bold text-dark mb-0">{{ $guru->name }}</h6></td>
                            </tr>
                            <tr>
                                <th class="bg-light ps-4 py-3">NIP / NUPTK</th>
                                <td class="ps-3 font-monospace">{{ $guru->nip ?: '—' }} / {{ $guru->nuptk ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light ps-4 py-3">Email &amp; Telepon</th>
                                <td class="ps-3">{{ $guru->email ?: '—' }} ({{ $guru->phone ?: '—' }})</td>
                            </tr>
                            <tr>
                                <th class="bg-light ps-4 py-3">Jabatan Fungsional</th>
                                <td class="ps-3">
                                    <span class="badge bg-primary bg-opacity-10 text-primary border">
                                        {{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? ($guru->level ?: 'Guru Mata Pelajaran') }}
                                    </span>
                                    @if ($guru->classroom)
                                        <span class="badge bg-info bg-opacity-10 text-info border">
                                            Wali {{ $guru->classroom->name }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light ps-4 py-3">Mata Pelajaran Diampu</th>
                                <td class="ps-3">
                                    @php($mapelsList = $guru->mapelsLengkap($namaKelas ?? []))
                                    @if (count($mapelsList) > 0)
                                        @foreach ($mapelsList as $m)
                                            <div class="mb-1">
                                                <span class="badge bg-primary bg-opacity-10 text-primary border me-1">
                                                    <i class="bi bi-book-fill me-1"></i>{{ $m['nama_mapel'] ?? 'Mapel' }}
                                                </span>
                                                @foreach (($m['nama_kelas'] ?? []) as $labelKelas)
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border fw-normal me-1">{{ $labelKelas }}</span>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light ps-4 py-3">Jumlah Bank Soal Terkait</th>
                                <td class="ps-3">
                                    <span class="badge bg-{{ $bankCount > 0 ? 'warning' : 'success' }} px-3 py-1.5">
                                        {{ $bankCount }} Bank Soal
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light ps-4 py-3">Jumlah Baris Buku Nilai Guru</th>
                                <td class="ps-3">
                                    <span class="badge bg-{{ $nilaiCount > 0 ? 'warning' : 'success' }} px-3 py-1.5">
                                        {{ $nilaiCount }} Baris Nilai
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('cbt.admin.master.guru.index') }}" class="btn btn-outline-secondary px-3">
                        <i class="bi bi-arrow-left me-1"></i> Batal &amp; Kembali
                    </a>
                    <form id="formForceDelete" action="{{ route('cbt.admin.master.guru.force_delete', $guru->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="id_guru" value="{{ $guru->id }}">
                        <button type="button" class="btn btn-danger px-4 fw-bold shadow-sm" id="btnConfirmForceDelete" @disabled($nilaiCount > 0)>
                            <i class="bi bi-trash-fill me-1"></i> Hapus Permanen Sekarang
                        </button>
                        @if ($nilaiCount > 0)
                            <p class="small text-danger mt-2 mb-0">Tidak tersedia: guru ini masih memiliki {{ $nilaiCount }} baris buku nilai guru.</p>
                        @endif
                    </form>
                </div>
            </div>
        </div>

@endsection

@push('scripts')
<script>
    $('#btnConfirmForceDelete').on('click', function () {
        Swal.fire({
            title: 'Hapus Permanen Data Guru?',
            text: 'Tindakan ini tidak dapat dibatalkan. Seluruh relasi bank soal akan dilepaskan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus Permanen!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#formForceDelete').submit();
            }
        });
    });
</script>
@endpush
