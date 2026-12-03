@extends('layouts.cbt_admin')

@section('title', 'Pusat Cetak Dokumen Ujian Resmi')
@section('page-title', 'Pusat Cetak Dokumen Ujian Resmi')
@section('page-icon', 'ri-printer-fill')
@section('page-subtitle', 'Pilih dokumen untuk membuka layar cetak interaktif — kelengkapan administrasi pelaksanaan CBT')

@section('page-actions')
    <x-admin::button variant="outline" size="sm" icon="ri ri-settings-3-line" href="{{ route('cbt.admin.setting.index') }}">Pengaturan Aplikasi</x-admin::button>
    <x-admin::button variant="outline" size="sm" icon="ri ri-arrow-left-line" onclick="window.history.back();">Kembali</x-admin::button>
@endsection

@php
    $dokumen = [
        [
            'key' => 'kartu_peserta',
            'judul' => 'Kartu Peserta Ujian',
            'sub' => 'Login & QR Code Siswa',
            'ikon' => 'ri-id-card-line',
            'route' => route('cbt.admin.cetak.kartu_peserta'),
        ],
        [
            'key' => 'kartu_meja',
            'judul' => 'Kartu Meja Peserta',
            'sub' => 'Label Meja Peserta & Kursi',
            'ikon' => 'ri-user-line',
            'route' => route('cbt.admin.cetak.kartu_meja'),
        ],
        [
            'key' => 'daftar_hadir',
            'judul' => 'Daftar Hadir Peserta',
            'sub' => 'Presensi Harian Ruangan',
            'ikon' => 'ri-clipboard-line',
            'route' => route('cbt.admin.cetak.absen_peserta'),
        ],
        [
            'key' => 'peserta_ujian',
            'judul' => 'Daftar Peserta Ujian',
            'sub' => 'Nominasi Siswa per Ruang / Kelas',
            'ikon' => 'ri-group-fill',
            'route' => route('cbt.admin.cetak.peserta_ujian'),
        ],
        [
            'key' => 'berita_acara',
            'judul' => 'Berita Acara Pelaksanaan',
            'sub' => 'Laporan Resmi Sesi Ujian',
            'ikon' => 'ri-file-check-fill',
            'route' => route('cbt.admin.cetak.berita_acara'),
        ],
        [
            'key' => 'pakta_integritas',
            'judul' => 'Pakta Integritas',
            'sub' => 'Komitmen Pengawas & Panitia',
            'ikon' => 'ri-shield-check-line',
            'route' => route('cbt.admin.cetak.pakta_integritas'),
        ],
        [
            'key' => 'kartu_pengawas',
            'judul' => 'Kartu Pengawas Ruang',
            'sub' => 'ID Card & Tanda Pengenal',
            'ikon' => 'ri-id-card-fill',
            'route' => route('cbt.admin.cetak.kartu_pengawas'),
        ],
        [
            'key' => 'pengawas',
            'judul' => 'Jadwal Pengawas Ruang',
            'sub' => 'Tugas & Pembagian Ruang',
            'ikon' => 'ri-calendar-check-line',
            'route' => route('cbt.admin.cetak.pengawas'),
        ],
    ];

    $ruteCetak = [
        'kartu_peserta' => route('cbt.documents.kartu_peserta'),
        'daftar_hadir' => route('cbt.documents.daftar_hadir', ['scheduleId' => '__JADWAL__']),
        'berita_acara' => route('cbt.documents.berita_acara', ['scheduleId' => '__JADWAL__']),
        'kartu_meja' => route('cbt.documents.kartu_meja', ['scheduleId' => '__JADWAL__']),
        'pakta_integritas' => route('cbt.documents.pakta_integritas', ['scheduleId' => '__JADWAL__']),
        'kartu_pengawas' => route('cbt.documents.kartu_pengawas', ['scheduleId' => '__JADWAL__']),
        'peserta_ujian' => route('cbt.documents.peserta_ujian', ['scheduleId' => '__JADWAL__']),
        'pengawas' => route('cbt.admin.cetak.pengawas'),
        'referensi' => route('cbt.laporan.referensi.ruang_sesi', ['scheduleId' => '__JADWAL__']),
        'kelas' => route('cbt.documents.referensi.kelas', ['scheduleId' => '__JADWAL__']),
        'siswa' => route('cbt.documents.referensi.siswa'),
    ];

    $encode = fn (array $nilai) => json_encode(
        $nilai,
        JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
    );
@endphp

@section('content')
<div class="mb-5">
    {{-- Grid 4x2 (Layar besar: 4 kolom x 2 baris; Tablet: 2 kolom; Mobile: 1 kolom) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($dokumen as $d)
            <a href="{{ $d['route'] }}"
               class="group flex h-full items-center gap-3.5 rounded-2xl border border-line bg-surface p-4 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:shadow-md hover:border-primary-500/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
               aria-label="Buka {{ $d['judul'] }} — {{ $d['sub'] }}">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-surface-muted text-xl text-ink-muted transition-all duration-200 group-hover:scale-105 group-hover:bg-primary-500/10 group-hover:text-primary-600 dark:group-hover:text-primary-400"
                      aria-hidden="true">
                    <i class="ri {{ $d['ikon'] }}" aria-hidden="true"></i>
                </span>

                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="text-sm font-bold text-ink-strong transition-colors group-hover:text-primary-600">{{ $d['judul'] }}</span>
                    <span class="text-xs text-slate-400 leading-tight mt-0.5">{{ $d['sub'] }}</span>
                </span>

                <i class="ri ri-arrow-right-line shrink-0 text-base text-slate-300 transition-all duration-200 group-hover:translate-x-1 group-hover:text-primary-600 dark:text-slate-600" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>
</div>

{{-- Metadata route references for document services & test suite parity --}}
<div style="display: none;" id="cbt-doc-meta" data-rute="{!! $encode($ruteCetak) !!}"></div>
@endsection
