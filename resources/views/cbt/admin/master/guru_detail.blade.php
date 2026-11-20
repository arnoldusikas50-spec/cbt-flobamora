@extends('layouts.cbt_admin')
@section('title', 'Integritas Data Guru')
@section('page-title', 'Integritas Data Guru')
@section('page-icon', 'bi-shield-exclamation')
@section('page-subtitle', 'Verifikasi beban kerja, data terkait, dan opsi penghapusan permanen')

{{-- Remah lebih pendek dari page-title: roti panjang "Integritas Data Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Integritas Data</li>
@endsection

@section('content')
    @php
        $pill = 'inline-flex items-center gap-1 rounded-full border text-xs';
        $pillPrimary = $pill.' border-primary-300 bg-primary-50 px-2.5 py-1 font-semibold text-primary-700';
        $pillSky = $pill.' border-sky-300 bg-sky-50 px-2.5 py-1 font-semibold text-sky-700';
        $pillNeutral = $pill.' border-slate-200 bg-slate-100 px-2.5 py-1 font-normal text-slate-600';
        $pillAmber = $pill.' border-amber-300 bg-amber-50 px-3 py-1.5 font-semibold text-amber-700';
        $pillEmerald = $pill.' border-emerald-300 bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-700';
        $btnBase = 'inline-flex items-center justify-center gap-2 rounded-lg border text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
        $btnSecondary = $btnBase.' border-slate-300 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50 focus-visible:ring-slate-500 disabled:hover:bg-white';
        $btnDanger = $btnBase.' border-red-600 bg-red-600 px-4 py-2 text-white shadow-sm hover:bg-red-700 focus-visible:ring-red-500 disabled:hover:bg-red-600';
    @endphp

        <div class="cbt-card mb-4 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center gap-2">
                    <div class="shrink-0 rounded-lg bg-red-50 p-2 text-red-700">
                        <i class="bi bi-shield-lock-fill text-xl"></i>
                    </div>
                    <div>
                        <h6 class="m-0 font-bold text-slate-900">Konfirmasi Keterkaitan Data Guru</h6>
                        <span class="text-sm text-slate-500">Rincian penggunaan entitas guru pada modul sistem</span>
                    </div>
                </div>
                <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnSecondary }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Guru
                </a>
            </div>

            <div class="p-4 sm:p-6">
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm" role="alert">
                    <div class="flex items-start gap-3">
                        <i class="bi bi-exclamation-triangle-fill mt-1 shrink-0 text-3xl text-red-700"></i>
                        <div class="min-w-0">
                            <h5 class="mb-2 text-lg font-bold text-red-700!">Tindakan Destruktif &amp; Keterkaitan Sistem</h5>
                            <p class="mb-3 text-sm">
                                Anda sedang memeriksa entitas guru <b>{{ $guru->name }}</b> (NIP: {{ $guru->nip ?: '-' }}).
                                Jika data ini dihapus permanen, relasi pada beberapa modul terkait akan terdampak.
                            </p>
                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="border-red-200 md:border-r md:pr-4">
                                    <h6 class="mb-2 text-sm font-bold uppercase tracking-wider text-red-700!">Dampak Modul Terkait:</h6>
                                    <ul class="mb-0 list-disc pl-4 text-sm">
                                        <li>Total Bank Soal terkait: <b>{{ $bankCount }}</b> paket bank soal.</li>
                                        <li>Total Buku Nilai Guru terkait: <b>{{ $nilaiCount }}</b> baris nilai siswa.</li>
                                        <li>Bank soal yang terkait akan dilepaskan (guru pengampu diubah menjadi umum).</li>
                                        <li>Selama masih ada baris buku nilai, penghapusan ditolak server: buku nilai ikut terbuang bila guru dihapus permanen.</li>
                                        <li>Akun pengguna portal (username: {{ $guru->user?->username ?? '—' }}) akan dinonaktifkan.</li>
                                    </ul>
                                </div>
                                <div>
                                    <h6 class="mb-2 text-sm font-bold uppercase tracking-wider text-red-700!">Rekomendasi Alternatif:</h6>
                                    <ul class="mb-0 list-disc pl-4 text-sm">
                                        <li>Gunakan menu <b>Edit Profil</b> jika hanya ingin mengoreksi nama atau gelar guru.</li>
                                        <li>Ubah status menjadi <b>Nonaktif</b> jika guru sudah pindah tugas tanpa menghapus riwayat ujian.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-4 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full border-collapse text-sm text-slate-700">
                        <tbody class="divide-y divide-slate-200">
                            <tr>
                                <th scope="row" class="w-1/4 bg-slate-50 px-4 py-3 text-left align-middle font-semibold">Nama Lengkap Pendidik</th>
                                <td class="px-4 py-3 align-middle"><h6 class="m-0 font-bold text-slate-900">{{ $guru->name }}</h6></td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50 px-4 py-3 text-left align-middle font-semibold">NIP / NUPTK</th>
                                <td class="px-4 py-3 align-middle font-mono">{{ $guru->nip ?: '—' }} / {{ $guru->nuptk ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50 px-4 py-3 text-left align-middle font-semibold">Email &amp; Telepon</th>
                                <td class="px-4 py-3 align-middle">{{ $guru->email ?: '—' }} ({{ $guru->phone ?: '—' }})</td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50 px-4 py-3 text-left align-middle font-semibold">Jabatan Fungsional</th>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-wrap gap-1">
                                        <span class="{{ $pillPrimary }}">
                                            {{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? ($guru->level ?: 'Guru Mata Pelajaran') }}
                                        </span>
                                        @if ($guru->classroom)
                                            <span class="{{ $pillSky }}">
                                                Wali {{ $guru->classroom->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50 px-4 py-3 text-left align-middle font-semibold">Mata Pelajaran Diampu</th>
                                <td class="px-4 py-3 align-middle">
                                    @php($mapelsList = $guru->mapelsLengkap($namaKelas ?? []))
                                    @if (count($mapelsList) > 0)
                                        @foreach ($mapelsList as $m)
                                            <div class="mb-1 flex flex-wrap gap-1">
                                                <span class="{{ $pillPrimary }}">
                                                    <i class="bi bi-book-fill"></i>{{ $m['nama_mapel'] ?? 'Mapel' }}
                                                </span>
                                                @foreach (($m['nama_kelas'] ?? []) as $labelKelas)
                                                    <span class="{{ $pillNeutral }}">{{ $labelKelas }}</span>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-sm text-slate-500">—</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50 px-4 py-3 text-left align-middle font-semibold">Jumlah Bank Soal Terkait</th>
                                <td class="px-4 py-3 align-middle">
                                    <span class="{{ $bankCount > 0 ? $pillAmber : $pillEmerald }}">
                                        {{ $bankCount }} Bank Soal
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50 px-4 py-3 text-left align-middle font-semibold">Jumlah Baris Buku Nilai Guru</th>
                                <td class="px-4 py-3 align-middle">
                                    <span class="{{ $nilaiCount > 0 ? $pillAmber : $pillEmerald }}">
                                        {{ $nilaiCount }} Baris Nilai
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                    <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnSecondary }}">
                        <i class="bi bi-arrow-left"></i> Batal &amp; Kembali
                    </a>
                    <form id="formForceDelete" action="{{ route('cbt.admin.master.guru.force_delete', $guru->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="id_guru" value="{{ $guru->id }}">
                        <button type="button" class="{{ $btnDanger }}" id="btnConfirmForceDelete" @disabled($nilaiCount > 0)>
                            <i class="bi bi-trash-fill"></i> Hapus Permanen Sekarang
                        </button>
                        @if ($nilaiCount > 0)
                            <p class="mb-0 mt-2 text-sm text-red-700">Tidak tersedia: guru ini masih memiliki {{ $nilaiCount }} baris buku nilai guru.</p>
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
