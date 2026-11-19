@extends('layouts.cbt_admin')

@section('title', 'Pusat Cetak Dokumen Ujian Resmi')
@section('page-title', 'Pusat Cetak Dokumen Ujian Resmi')
@section('page-icon', 'bi-printer-fill')
@section('page-subtitle', 'Pilih dokumen untuk membuka layar cetak interaktif — kelengkapan administrasi pelaksanaan CBT')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Pusat Cetak</li>
@endsection

@section('styles')
<style>
    /* ── Kartu dokumen cetak (komponen .cbt-doccard) ─────────────────────────
       Warna aksen tiap kartu diatur lewat custom property --tone / --soft yang
       ditulis inline dari data dokumen, sehingga tidak perlu kelas warna
       terpisah untuk setiap dokumen. */
    .cbt-doccard {
        position: relative;
        display: flex;
        align-items: center;
        gap: .9rem;
        padding: 1rem 1.1rem;
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
        color: #0f172a;
        text-decoration: none;
        overflow: hidden;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    /* Bilah aksen kiri: muncul saat hover/fokus */
    .cbt-doccard::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 3px;
        background: var(--tone, var(--cbt-blue-light));
        opacity: 0;
        transition: opacity .2s ease;
    }
    .cbt-doccard:hover,
    .cbt-doccard:focus-visible {
        transform: translateY(-3px);
        box-shadow: 0 12px 26px -10px rgba(15, 23, 42, .28);
        border-color: #cbd5e1; /* fallback peramban tanpa color-mix() */
        border-color: color-mix(in srgb, var(--tone, var(--cbt-blue-light)) 35%, #e2e8f0);
        color: #0f172a;
        text-decoration: none;
    }
    .cbt-doccard:hover::before,
    .cbt-doccard:focus-visible::before { opacity: 1; }

    /* Cincin fokus keyboard yang jelas (aksesibilitas) */
    .cbt-doccard:focus-visible {
        outline: 2px solid var(--tone, var(--cbt-blue-light));
        outline-offset: 2px;
    }
    .cbt-doccard:active { transform: translateY(-1px); }

    .cbt-doccard-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 3rem;
        height: 3rem;
        flex: 0 0 auto;
        border-radius: .85rem;
        background: var(--soft, #eff6ff);
        color: var(--tone, var(--cbt-blue-light));
        font-size: 1.35rem;
        transition: transform .2s ease;
    }
    .cbt-doccard:hover .cbt-doccard-icon,
    .cbt-doccard:focus-visible .cbt-doccard-icon { transform: scale(1.06); }

    .cbt-doccard-body {
        display: flex;
        flex-direction: column;
        gap: .15rem;
        min-width: 0;
        flex: 1 1 auto;
    }
    .cbt-doccard-title {
        font-family: var(--font-heading);
        font-weight: 700;
        font-size: .875rem;
        line-height: 1.25;
        color: #0f172a;
    }
    .cbt-doccard-sub {
        font-size: .72rem;
        line-height: 1.3;
        color: #64748b;
    }
    .cbt-doccard-arrow {
        flex: 0 0 auto;
        font-size: 1.3rem;
        color: #cbd5e1;
        transition: transform .2s ease, color .2s ease;
    }
    .cbt-doccard:hover .cbt-doccard-arrow,
    .cbt-doccard:focus-visible .cbt-doccard-arrow {
        transform: translateX(3px);
        color: var(--tone, var(--cbt-blue-light));
    }

    @media (prefers-reduced-motion: reduce) {
        .cbt-doccard,
        .cbt-doccard::before,
        .cbt-doccard-icon,
        .cbt-doccard-arrow { transition: none; }
        .cbt-doccard:hover,
        .cbt-doccard:focus-visible,
        .cbt-doccard:active { transform: none; }
    }
</style>
@endsection

@section('page-actions')
    <a href="{{ route('cbt.admin.setting.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-gear me-1"></i>Pengaturan Aplikasi
    </a>
    <button type="button" onclick="window.history.back();" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </button>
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
            'soft' => '#eff6ff',
            'route' => route('cbt.admin.cetak.kartu_peserta'),
        ],
        [
            'key' => 'kartu_meja',
            'judul' => 'Kartu Meja Peserta',
            'sub' => 'Label Meja Peserta & Kursi',
            'ikon' => 'bi-person-workspace',
            'tone' => '#7c3aed',
            'soft' => '#f5f3ff',
            'route' => route('cbt.admin.cetak.kartu_meja'),
        ],
        [
            'key' => 'daftar_hadir',
            'judul' => 'Daftar Hadir Peserta',
            'sub' => 'Presensi Harian Ruangan',
            'ikon' => 'bi-clipboard-check',
            'tone' => '#059669',
            'soft' => '#ecfdf5',
            'route' => route('cbt.admin.cetak.absen_peserta'),
        ],
        [
            'key' => 'peserta_ujian',
            'judul' => 'Daftar Peserta Ujian',
            'sub' => 'Nominasi Siswa per Ruang / Kelas',
            'ikon' => 'bi-people-fill',
            'tone' => '#0891b2',
            'soft' => '#ecfeff',
            'route' => route('cbt.admin.cetak.peserta_ujian'),
        ],
        [
            'key' => 'berita_acara',
            'judul' => 'Berita Acara Pelaksanaan',
            'sub' => 'Laporan Resmi Sesi Ujian',
            'ikon' => 'bi-file-earmark-check-fill',
            'tone' => '#e11d48',
            'soft' => '#fff1f2',
            'route' => route('cbt.admin.cetak.berita_acara'),
        ],
        [
            'key' => 'pakta_integritas',
            'judul' => 'Pakta Integritas',
            'sub' => 'Komitmen Pengawas & Panitia',
            'ikon' => 'bi-shield-check',
            'tone' => '#4f46e5',
            'soft' => '#eef2ff',
            'route' => route('cbt.admin.cetak.pakta_integritas'),
        ],
        [
            'key' => 'kartu_pengawas',
            'judul' => 'Kartu Pengawas Ruang',
            'sub' => 'ID Card & Tanda Pengenal',
            'ikon' => 'bi-person-badge-fill',
            'tone' => '#d97706',
            'soft' => '#fffbeb',
            'route' => route('cbt.admin.cetak.kartu_pengawas'),
        ],
        [
            'key' => 'pengawas',
            'judul' => 'Jadwal Pengawas Ruang',
            'sub' => 'Tugas & Pembagian Ruang',
            'ikon' => 'bi-calendar-check',
            'tone' => '#0d9488',
            'soft' => '#f0fdfa',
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
<div class="fade-in-up space-y-4">

    {{-- Grid 4x2 (Layar besar: 4 kolom x 2 baris; Tablet: 2 kolom; Mobile: 1 kolom) --}}
    <div class="grid grid-cols-12 gap-4">
        @foreach ($dokumen as $d)
            <div class="col-span-12 sm:col-span-6 lg:col-span-3">
                <a href="{{ $d['route'] }}"
                   class="cbt-card flex items-center cbt-doccard h-full"
                   style="--tone: {{ $d['tone'] }}; --soft: {{ $d['soft'] }};"
                   aria-label="Buka {{ $d['judul'] }} — {{ $d['sub'] }}">
                    <span class="cbt-doccard-icon">
                        <i class="bi {{ $d['ikon'] }}" aria-hidden="true"></i>
                    </span>
                    <span class="cbt-doccard-body">
                        <span class="cbt-doccard-title">{{ $d['judul'] }}</span>
                        <span class="cbt-doccard-sub">{{ $d['sub'] }}</span>
                    </span>
                    <i class="bi bi-arrow-right-short cbt-doccard-arrow" aria-hidden="true"></i>
                </a>
            </div>
        @endforeach
    </div>

</div>

{{-- Metadata route references for document services & test suite parity --}}
<div style="display: none;" id="cbt-doc-meta" data-rute="{!! $encode($ruteCetak) !!}"></div>
@endsection
