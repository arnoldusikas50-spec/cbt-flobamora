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
        $pillPrimary = $pill.' border-primary/30 bg-primary/10 px-2.5 py-1 font-semibold text-primary';
        $pillSky = $pill.' border-sky-300 bg-sky-50 dark:bg-sky-950/30 px-2.5 py-1 font-semibold text-sky-700 dark:text-sky-300';
        $pillNeutral = $pill.' border-line bg-slate-100 dark:bg-slate-800 px-2.5 py-1 font-normal text-slate-600 dark:text-slate-300';
        $pillAmber = $pill.' border-amber-300 bg-amber-50 dark:bg-amber-950/30 px-3 py-1.5 font-semibold text-amber-700 dark:text-amber-300';
        $pillEmerald = $pill.' border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 px-3 py-1.5 font-semibold text-emerald-700 dark:text-emerald-300';
        $btnBase = 'inline-flex items-center justify-center gap-2 rounded-lg border text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-1 disabled:cursor-not-allowed disabled:opacity-50';
        $btnSecondary = $btnBase.' border-line bg-surface px-3 py-2 text-ink-strong hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-primary disabled:hover:bg-surface';
        $btnDanger = $btnBase.' border-red-600 bg-red-600 px-4 py-2 text-white shadow-xs hover:bg-red-700 focus-visible:ring-red-500 disabled:hover:bg-red-600';
    @endphp

        <x-admin::card class="mb-5 overflow-hidden" padding="p-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-slate-50/60 dark:bg-slate-850/60 p-4">
                <div class="flex items-center gap-2">
                    <div class="shrink-0 rounded-lg bg-red-50 dark:bg-red-950/30 p-2 text-red-600 dark:text-red-400">
                        <i class="bi bi-shield-lock-fill text-xl"></i>
                    </div>
                    <div>
                        <h6 class="m-0 font-bold text-ink-strong text-sm">Konfirmasi Keterkaitan Data Guru</h6>
                        <span class="text-xs text-slate-500">Rincian penggunaan entitas guru pada modul sistem</span>
                    </div>
                </div>
                <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnSecondary }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Guru
                </a>
            </div>

            <div class="p-4 sm:p-6">
                <div class="mb-4 rounded-xl border border-red-200 dark:border-red-900/40 bg-red-50 dark:bg-red-950/30 p-4 text-red-700 dark:text-red-300 shadow-xs" role="alert">
                    <div class="flex items-start gap-3">
                        <i class="bi bi-exclamation-triangle-fill mt-1 shrink-0 text-3xl text-red-600 dark:text-red-400"></i>
                        <div class="min-w-0">
                            <h5 class="mb-2 text-base font-bold text-red-700! dark:text-red-300!">Tindakan Destruktif &amp; Keterkaitan Sistem</h5>
                            <p class="mb-3 text-xs leading-relaxed">
                                Anda sedang memeriksa entitas guru <b>{{ $guru->name }}</b> (NIP: {{ $guru->nip ?: '-' }}).
                                Jika data ini dihapus permanen, relasi pada beberapa modul terkait akan terdampak.
                            </p>
                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="border-red-200 dark:border-red-900/40 md:border-r md:pr-4">
                                    <h6 class="mb-2 text-xs font-bold uppercase tracking-wider text-red-700! dark:text-red-300!">Dampak Modul Terkait:</h6>
                                    <ul class="mb-0 list-disc pl-4 text-xs space-y-1">
                                        <li>Total Bank Soal terkait: <b>{{ $bankCount }}</b> paket bank soal.</li>
                                        <li>Total Buku Nilai Guru terkait: <b>{{ $nilaiCount }}</b> baris nilai siswa.</li>
                                        <li>Bank soal yang terkait akan dilepaskan (guru pengampu diubah menjadi umum).</li>
                                        <li>Selama masih ada baris buku nilai, penghapusan ditolak server: buku nilai ikut terbuang bila guru dihapus permanen.</li>
                                        <li>Akun pengguna portal (username: {{ $guru->user?->username ?? '—' }}) akan dinonaktifkan.</li>
                                    </ul>
                                </div>
                                <div>
                                    <h6 class="mb-2 text-xs font-bold uppercase tracking-wider text-red-700! dark:text-red-300!">Rekomendasi Alternatif:</h6>
                                    <ul class="mb-0 list-disc pl-4 text-xs space-y-1">
                                        <li>Gunakan menu <b>Edit Profil</b> jika hanya ingin mengoreksi nama atau gelar guru.</li>
                                        <li>Ubah status menjadi <b>Nonaktif</b> jika guru sudah pindah tugas tanpa menghapus riwayat ujian.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-4 overflow-x-auto rounded-xl border border-line">
                    <table class="w-full border-collapse text-xs text-ink-strong">
                        <tbody class="divide-y divide-line">
                            <tr>
                                <th scope="row" class="w-1/4 bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">Nama Lengkap Pendidik</th>
                                <td class="px-4 py-3 align-middle"><h6 class="m-0 font-bold text-ink-strong text-xs">{{ $guru->name }}</h6></td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">NIP / NUPTK</th>
                                <td class="px-4 py-3 align-middle font-mono">{{ $guru->nip ?: '—' }} / {{ $guru->nuptk ?: '—' }}</td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">Email &amp; Telepon</th>
                                <td class="px-4 py-3 align-middle">{{ $guru->email ?: '—' }} ({{ $guru->phone ?: '—' }})</td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">Jabatan Fungsional</th>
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
                                <th scope="row" class="bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">Mata Pelajaran Diampu</th>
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
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">Jumlah Bank Soal Terkait</th>
                                <td class="px-4 py-3 align-middle">
                                    <span class="{{ $bankCount > 0 ? $pillAmber : $pillEmerald }}">
                                        {{ $bankCount }} Bank Soal
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row" class="bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3 text-left align-middle font-semibold text-slate-500">Jumlah Baris Buku Nilai Guru</th>
                                <td class="px-4 py-3 align-middle">
                                    <span class="{{ $nilaiCount > 0 ? $pillAmber : $pillEmerald }}">
                                        {{ $nilaiCount }} Baris Nilai
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                    <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnSecondary }}">
                        <i class="bi bi-arrow-left"></i> Batal &amp; Kembali
                    </a>
                    <form id="formForceDelete" action="{{ route('cbt.admin.master.guru.force_delete', $guru->id) }}" method="POST" x-data="forceDeleteGuru()">
                        @csrf
                        <input type="hidden" name="id_guru" value="{{ $guru->id }}">
                        <button type="button" class="{{ $btnDanger }}" id="btnConfirmForceDelete" @click="konfirmasi()" @disabled($nilaiCount > 0)>
                            <i class="bi bi-trash-fill"></i> Hapus Permanen Sekarang
                        </button>
                        @if ($nilaiCount > 0)
                            <p class="mb-0 mt-2 text-sm text-red-700">Tidak tersedia: guru ini masih memiliki {{ $nilaiCount }} baris buku nilai guru.</p>
                        @endif
                    </form>
                </div>
            </div>
        </x-admin::card>

@endsection

@push('scripts')
<script>
    // Konfirmasi hapus permanen: cbtConfirm (SweetAlert2) lalu kirim form apa adanya.
    // Form-nya sendiri jadi akar komponen, jadi $root adalah <form> yang dikirim.
    function forceDeleteGuru() {
        return {
            async konfirmasi() {
                const lanjut = await cbtConfirm('Tindakan ini tidak dapat dibatalkan. Seluruh relasi bank soal akan dilepaskan.', {
                    title: 'Hapus Permanen Data Guru?',
                    icon: 'warning',
                    okText: 'Ya, Hapus Permanen!',
                });

                if (lanjut) {
                    this.$root.submit();
                }
            },
        };
    }
</script>
@endpush
