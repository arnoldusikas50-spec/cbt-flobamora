@extends('layouts.cbt_admin')
@section('title', 'Integritas Data Guru')
@section('page-title', 'Integritas Data Guru')
@section('page-icon', 'bi-shield-exclamation')
@section('page-subtitle', 'Verifikasi beban kerja, data terkait, dan opsi penghapusan permanen')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Integritas Data</li>
@endsection

@section('page-actions')
    <x-admin::button variant="secondary" size="sm" icon="bi bi-arrow-left" href="{{ route('cbt.admin.master.guru.index') }}">
        Kembali ke Daftar Guru
    </x-admin::button>
@endsection

@section('content')
<x-admin::card title="Konfirmasi Keterkaitan Data Guru" icon="bi bi-shield-lock-fill" class="mb-5 overflow-hidden" padding="p-0">
    <x-slot:actions>
        <span class="text-xs text-ink-muted">Rincian penggunaan entitas guru pada modul sistem</span>
    </x-slot:actions>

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
                        <th scope="row" class="w-1/4 bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">Nama Lengkap Pendidik</th>
                        <td class="px-4 py-3 align-middle font-bold text-ink-strong">{{ $guru->name }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">NIP / NUPTK</th>
                        <td class="px-4 py-3 align-middle font-mono">{{ $guru->nip ?: '—' }} / {{ $guru->nuptk ?: '—' }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">Email &amp; Telepon</th>
                        <td class="px-4 py-3 align-middle">{{ $guru->email ?: '—' }} ({{ $guru->phone ?: '—' }})</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">Jabatan Fungsional</th>
                        <td class="px-4 py-3 align-middle">
                            <div class="flex flex-wrap gap-1.5">
                                <x-admin::badge variant="primary">
                                    {{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? ($guru->level ?: 'Guru Mata Pelajaran') }}
                                </x-admin::badge>
                                @if ($guru->classroom)
                                    <x-admin::badge variant="info">Wali {{ $guru->classroom->name }}</x-admin::badge>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">Mata Pelajaran Diampu</th>
                        <td class="px-4 py-3 align-middle">
                            @php($mapelsList = $guru->mapelsLengkap($namaKelas ?? []))
                            @if (count($mapelsList) > 0)
                                @foreach ($mapelsList as $m)
                                    <div class="mb-1 flex flex-wrap gap-1">
                                        <x-admin::badge variant="primary" icon="bi-book-fill">{{ $m['nama_mapel'] ?? 'Mapel' }}</x-admin::badge>
                                        @foreach (($m['nama_kelas'] ?? []) as $labelKelas)
                                            <x-admin::badge variant="secondary">{{ $labelKelas }}</x-admin::badge>
                                        @endforeach
                                    </div>
                                @endforeach
                            @else
                                <span class="text-xs text-ink-muted">—</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">Jumlah Bank Soal Terkait</th>
                        <td class="px-4 py-3 align-middle">
                            <x-admin::badge :variant="$bankCount > 0 ? 'warning' : 'success'">{{ $bankCount }} Bank Soal</x-admin::badge>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-surface-muted px-4 py-3 text-left align-middle font-semibold text-ink-muted">Jumlah Baris Buku Nilai Guru</th>
                        <td class="px-4 py-3 align-middle">
                            <x-admin::badge :variant="$nilaiCount > 0 ? 'warning' : 'success'">{{ $nilaiCount }} Baris Nilai</x-admin::badge>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
            <x-admin::button variant="secondary" icon="bi bi-arrow-left" href="{{ route('cbt.admin.master.guru.index') }}">
                Batal &amp; Kembali
            </x-admin::button>
            <form id="formForceDelete" action="{{ route('cbt.admin.master.guru.force_delete', $guru->id) }}" method="POST" x-data="forceDeleteGuru()">
                @csrf
                <input type="hidden" name="id_guru" value="{{ $guru->id }}">
                <x-admin::button type="button" variant="danger" id="btnConfirmForceDelete" icon="bi bi-trash-fill"
                    @click="konfirmasi()" :disabled="$nilaiCount > 0">
                    Hapus Permanen Sekarang
                </x-admin::button>
                @if ($nilaiCount > 0)
                    <p class="mb-0 mt-2 text-xs text-red-600 dark:text-red-400">Tidak tersedia: guru ini masih memiliki {{ $nilaiCount }} baris buku nilai guru.</p>
                @endif
            </form>
        </div>
    </div>
</x-admin::card>
@endsection

@push('scripts')
<script>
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
