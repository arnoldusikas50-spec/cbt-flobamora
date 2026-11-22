@extends('layouts.cbt_admin')

@section('title', 'Pusat Cetak Dokumen Ujian Resmi')
@section('page-title', 'Pusat Cetak Dokumen Ujian Resmi')
@section('page-icon', 'bi-printer-fill')
@section('page-subtitle', 'Pilih dokumen untuk membuka layar cetak interaktif — kelengkapan administrasi pelaksanaan CBT')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Pusat Cetak</li>
@endsection

@section('page-actions')
    <x-admin::button variant="outline" size="sm" icon="bi bi-gear" href="{{ route('cbt.admin.setting.index') }}">Pengaturan Aplikasi</x-admin::button>
    <x-admin::button variant="outline" size="sm" icon="bi bi-arrow-left" onclick="window.history.back();">Kembali</x-admin::button>
@endsection

@php
    // 'tone' = warna aksen (ikon + bilah kiri), 'soft' = latar chip ikon.
    $dokumen = [
        [
            'key' => 'kartu_peserta',
            'judul' => 'Kartu Peserta Ujian',
            'sub' => 'Login & QR Code Siswa',
            'ikon' => 'bi-person-vcard',
            'tone' => '#2563eb',
            'soft' => 'rgba(37, 99, 235, 0.12)',
            'route' => route('cbt.admin.cetak.kartu_peserta'),
        ],
        [
            'key' => 'kartu_meja',
            'judul' => 'Kartu Meja Peserta',
            'sub' => 'Label Meja Peserta & Kursi',
            'ikon' => 'bi-person-workspace',
            'tone' => '#7c3aed',
            'soft' => 'rgba(124, 58, 237, 0.12)',
            'route' => route('cbt.admin.cetak.kartu_meja'),
        ],
        [
            'key' => 'daftar_hadir',
            'judul' => 'Daftar Hadir Peserta',
            'sub' => 'Presensi Harian Ruangan',
            'ikon' => 'bi-clipboard-check',
            'tone' => '#059669',
            'soft' => 'rgba(5, 150, 105, 0.12)',
            'route' => route('cbt.admin.cetak.absen_peserta'),
        ],
        [
            'key' => 'peserta_ujian',
            'judul' => 'Daftar Peserta Ujian',
            'sub' => 'Nominasi Siswa per Ruang / Kelas',
            'ikon' => 'bi-people-fill',
            'tone' => '#0891b2',
            'soft' => 'rgba(8, 145, 178, 0.12)',
            'route' => route('cbt.admin.cetak.peserta_ujian'),
        ],
        [
            'key' => 'berita_acara',
            'judul' => 'Berita Acara Pelaksanaan',
            'sub' => 'Laporan Resmi Sesi Ujian',
            'ikon' => 'bi-file-earmark-check-fill',
            'tone' => '#e11d48',
            'soft' => 'rgba(225, 29, 72, 0.12)',
            'route' => route('cbt.admin.cetak.berita_acara'),
        ],
        [
            'key' => 'pakta_integritas',
            'judul' => 'Pakta Integritas',
            'sub' => 'Komitmen Pengawas & Panitia',
            'ikon' => 'bi-shield-check',
            'tone' => '#4f46e5',
            'soft' => 'rgba(79, 70, 229, 0.12)',
            'route' => route('cbt.admin.cetak.pakta_integritas'),
        ],
        [
            'key' => 'kartu_pengawas',
            'judul' => 'Kartu Pengawas Ruang',
            'sub' => 'ID Card & Tanda Pengenal',
            'ikon' => 'bi-person-badge-fill',
            'tone' => '#d97706',
            'soft' => 'rgba(217, 119, 6, 0.12)',
            'route' => route('cbt.admin.cetak.kartu_pengawas'),
        ],
        [
            'key' => 'pengawas',
            'judul' => 'Jadwal Pengawas Ruang',
            'sub' => 'Tugas & Pembagian Ruang',
            'ikon' => 'bi-calendar-check',
            'tone' => '#0d9488',
            'soft' => 'rgba(13, 148, 136, 0.12)',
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
               class="group relative flex h-full items-center gap-3.5 rounded-2xl border border-line bg-surface p-4 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:shadow-md hover:border-primary/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
               aria-label="Buka {{ $d['judul'] }} — {{ $d['sub'] }}">
                {{-- Bilah aksen kiri --}}
                <span class="absolute inset-y-0 left-0 w-1 rounded-l-2xl opacity-0 transition-opacity duration-200 group-hover:opacity-100" style="background-color: {{ $d['tone'] }};"></span>

                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xl transition-transform duration-200 group-hover:scale-105"
                      style="background-color: {{ $d['soft'] }}; color: {{ $d['tone'] }};">
                    <i class="bi {{ $d['ikon'] }}" aria-hidden="true"></i>
                </span>

                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="text-sm font-bold text-default group-hover:text-primary transition-colors">{{ $d['judul'] }}</span>
                    <span class="text-xs text-slate-400 leading-tight mt-0.5">{{ $d['sub'] }}</span>
                </span>

                <i class="bi bi-arrow-right text-base text-slate-300 dark:text-slate-600 transition-all duration-200 group-hover:translate-x-1 group-hover:text-primary shrink-0" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>
</div>

{{-- Metadata route references for document services & test suite parity --}}
<div style="display: none;" id="cbt-doc-meta" data-rute="{!! $encode($ruteCetak) !!}"></div>
@endsection

{{-- Metadata route references for document services & test suite parity --}}
<div style="display: none;" id="cbt-doc-meta" data-rute="{!! $encode($ruteCetak) !!}"></div>
@endsection
