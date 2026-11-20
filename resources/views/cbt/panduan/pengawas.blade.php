@extends('layouts.cbt_admin')
@section('title', 'Panduan Pengawas')
@section('page-title', 'Panduan Pengawas')
@section('page-icon', 'bi-journal-richtext')
@section('page-subtitle')Petunjuk teknis & operasional pengawasan ujian — {{ $setting->school_name }}@endsection

@section('content')
@php
    $tautan = [
        ['label' => 'Monitoring Ujian', 'url' => route('cbt.status.index'), 'icon' => 'bi-display'],
        ['label' => 'Jadwal Ujian', 'url' => route('cbt.admin.jadwal'), 'icon' => 'bi-calendar3'],
        ['label' => 'Administrasi & Cetak', 'url' => route('cbt.admin.cetak'), 'icon' => 'bi-file-earmark-text'],
        ['label' => 'Arsip Laporan', 'url' => route('cbt.laporan.index'), 'icon' => 'bi-file-earmark-pdf'],
        ['label' => 'Profil & TTD Digital', 'url' => route('cbt.profil.index'), 'icon' => 'bi-person-circle'],
    ];
    $tahap = [
        ['nomor' => 1, 'warna' => 'success', 'judul' => 'Tahap Persiapan', 'label' => 'H-1 / 30 menit sebelum', 'items' => [
            'Login ke aplikasi dan pastikan <strong>Profil &amp; TTD Digital</strong> sudah diisi.',
            'Siapkan <strong>Pakta Integritas</strong> pada menu Administrasi Ujian.',
            'Cek kesiapan perangkat (PC/Laptop/Tablet) di ruangan masing-masing.',
        ]],
        ['nomor' => 2, 'warna' => 'primary', 'judul' => 'Tahap Pelaksanaan', 'label' => 'Berlangsung', 'items' => [
            'Bagikan kartu login dan awasi proses login siswa.',
            'Buka <strong>Monitoring Ujian</strong> untuk memantau pengerjaan per ruang.',
            'Lakukan <strong>Reset Login</strong> bila siswa terputus dari jaringan atau pindah perangkat.',
        ]],
        ['nomor' => 3, 'warna' => 'warning', 'judul' => 'Tahap Penyelesaian', 'label' => 'Akhir sesi', 'items' => [
            'Pastikan seluruh peserta menekan tombol <strong>Selesai</strong>.',
            'Isi dan kirim <strong>Berita Acara</strong> melalui menu Arsip Laporan.',
            'Unggah bukti foto pelaksanaan ujian di ruangan tersebut.',
        ]],
    ];
    $aksi = [
        ['label' => 'Reset Login', 'icon' => 'bi-arrow-clockwise', 'varian' => 'primary', 'skenario' => 'Siswa terputus koneksi atau ingin pindah perangkat.', 'resiko' => 'Rendah', 'badge' => 'success'],
        ['label' => 'Selesai Paksa', 'icon' => 'bi-check-circle', 'varian' => 'warning', 'skenario' => 'Waktu habis namun siswa tidak menekan tombol selesai.', 'resiko' => 'Sedang', 'badge' => 'warning text-dark'],
        ['label' => 'Buka Kunci Peserta', 'icon' => 'bi-shield-check', 'varian' => 'success', 'skenario' => 'Peserta terkunci otomatis karena akumulasi pelanggaran yang terbukti bukan kecurangan.', 'resiko' => 'Sedang', 'badge' => 'warning text-dark'],
        ['label' => 'Tambah Waktu', 'icon' => 'bi-hourglass-split', 'varian' => 'info', 'skenario' => 'Sesi diperpanjang karena gangguan teknis di ruangan.', 'resiko' => 'Tinggi', 'badge' => 'danger'],
    ];
    $status = [
        ['warna' => 'warning', 'judul' => 'Belum Login', 'ket' => 'Siswa belum masuk ruang ujian'],
        ['warna' => 'primary', 'judul' => 'Mengerjakan', 'ket' => 'Siswa aktif menjawab'],
        ['warna' => 'success', 'judul' => 'Selesai', 'ket' => 'Jawaban terkirim'],
    ];
    $foto = [
        ['icon' => 'bi-people', 'judul' => 'Siswa Mengerjakan', 'ket' => 'Foto dari depan ruangan'],
        ['icon' => 'bi-door-open', 'judul' => 'Suasana Ruangan', 'ket' => 'Foto panoramik ruang'],
        ['icon' => 'bi-clipboard-check', 'judul' => 'Cek Absensi', 'ket' => 'Daftar hadir siswa'],
    ];
@endphp

<div class="row g-3">
    <div class="col-lg-3">
        <x-admin::card class="mb-3" padding="p-0">
            <div class="p-4">
                <h6 class="fw-semibold small mb-2">Pintasan</h6>
                @foreach ($tautan as $t)
                    <a href="{{ $t['url'] }}" class="d-flex align-items-center gap-2 text-decoration-none border rounded-3 p-2 mb-2 small">
                        <i class="bi {{ $t['icon'] }} text-primary"></i>{{ $t['label'] }}
                    </a>
                @endforeach
            </div>
        </x-admin::card>
    </div>

    <div class="col-lg-9">
        <x-admin::card class="mb-3" padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="card-title"><i class="bi bi-clock-history"></i> Timeline Pengawasan</h4>
            </div>
            <div class="p-4">
                @foreach ($tahap as $t)
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="d-flex align-items-center mb-2 gap-2">
                            <span class="badge bg-{{ $t['warna'] }}">{{ $t['nomor'] }}</span>
                            <h6 class="fw-semibold mb-0">{{ $t['judul'] }}</h6>
                            <span class="badge bg-{{ $t['warna'] }} bg-opacity-10 text-{{ $t['warna'] }} ms-auto">{{ $t['label'] }}</span>
                        </div>
                        <ul class="small text-muted mb-0 ps-4">
                            @foreach ($t['items'] as $item)
                                <li class="mb-1">{!! $item !!}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-admin::card>

        <x-admin::card class="mb-3" padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="card-title"><i class="bi bi-person-badge"></i> Identitas &amp; Tanda Tangan</h4>
            </div>
            <div class="p-4">
                <div class="cbt-alert cbt-alert-info mb-3" role="alert">
                    <i class="bi bi-lightbulb"></i>
                    <strong>Tips:</strong> gunakan tanda tangan digital yang presisi — berkasnya disimpan sebagai PNG
                    dan dipakai pada dokumen resmi pelaksanaan ujian.
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="fw-semibold small"><i class="bi bi-pencil-square"></i> Mengisi Profil</h6>
                        <ol class="small text-muted ps-4 mb-0">
                            <li class="mb-1">Buka menu <strong>Profil Saya</strong>.</li>
                            <li class="mb-1">Lengkapi nama, email, HP, dan alamat.</li>
                            <li class="mb-1">Unggah foto pada tab <strong>Foto, TTD &amp; Dokumen</strong>.</li>
                            <li>Klik <strong>Simpan Perubahan</strong>.</li>
                        </ol>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-semibold small"><i class="bi bi-vector-pen"></i> Membuat TTD</h6>
                        <ol class="small text-muted ps-4 mb-0">
                            <li class="mb-1">Navigasi ke tab <strong>Foto, TTD &amp; Dokumen</strong>.</li>
                            <li class="mb-1">Goreskan tanda tangan pada kanvas.</li>
                            <li class="mb-1">Kanvas menyimpan goresan terakhir saat tombol dilepas.</li>
                            <li>Klik <strong>Simpan TTD</strong>.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </x-admin::card>

        <x-admin::card class="mb-3" padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="card-title"><i class="bi bi-display"></i> Aksi Monitoring</h4>
            </div>
            <div class="p-4">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-3">
                        <thead>
                            <tr>
                                <th>Aksi</th>
                                <th>Skenario Penggunaan</th>
                                <th class="text-center">Resiko</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($aksi as $a)
                                <tr>
                                    <td><span class="badge bg-{{ $a['varian'] }} bg-opacity-10 text-{{ $a['varian'] }}"><i class="bi {{ $a['icon'] }}"></i> {{ $a['label'] }}</span></td>
                                    <td class="small text-muted">{{ $a['skenario'] }}</td>
                                    <td class="text-center"><span class="badge bg-{{ $a['badge'] }}">{{ $a['resiko'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <h6 class="fw-semibold small mb-2">Indikator status peserta</h6>
                <div class="row g-2">
                    @foreach ($status as $s)
                        <div class="col-md-4">
                            <div class="d-flex align-items-center p-2 border rounded-3">
                                <i class="bi bi-circle-fill text-{{ $s['warna'] }} me-2 small"></i>
                                <div>
                                    <span class="small fw-medium">{{ $s['judul'] }}</span>
                                    <p class="small text-muted mb-0">{{ $s['ket'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin::card>

        <x-admin::card padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="card-title"><i class="bi bi-file-earmark-text"></i> Administrasi Pelaporan</h4>
            </div>
            <div class="p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary"><i class="bi bi-shield-lock"></i></span>
                                <h6 class="fw-semibold mb-0">Pakta Integritas</h6>
                                <span class="badge bg-primary bg-opacity-10 text-primary ms-auto">1&times; per periode</span>
                            </div>
                            <p class="small text-muted mb-2">Pernyataan pengawas untuk menjaga kejujuran ujian; tanda tangan digital tersemat otomatis.</p>
                            <ol class="small text-muted ps-4 mb-0">
                                <li class="mb-1">Buka <strong>Administrasi Ujian</strong>.</li>
                                <li class="mb-1">Pilih jadwal dan sesi yang diawasi.</li>
                                <li>Cetak atau arsipkan berkas.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success"><i class="bi bi-file-earmark-check"></i></span>
                                <h6 class="fw-semibold mb-0">Berita Acara</h6>
                                <span class="badge bg-success bg-opacity-10 text-success ms-auto">Setiap sesi</span>
                            </div>
                            <p class="small text-muted mb-2">Laporan aktivitas ruangan. Wajib diisi setelah ujian selesai dan diverifikasi panitia.</p>
                            <ul class="small text-muted ps-4 mb-0">
                                <li class="mb-1">Jumlah siswa hadir</li>
                                <li class="mb-1">Siswa tidak hadir</li>
                                <li class="mb-1">Hambatan teknis</li>
                                <li>Unggah foto bukti</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <h6 class="fw-semibold small mb-2">Ketentuan foto laporan</h6>
                <div class="row g-2">
                    @foreach ($foto as $f)
                        <div class="col-md-4">
                            <div class="border rounded-3 p-3 text-center h-100">
                                <i class="bi {{ $f['icon'] }} text-muted d-block mb-2" style="font-size:1.5rem;"></i>
                                <h6 class="fw-semibold small mb-1">{{ $f['judul'] }}</h6>
                                <p class="small text-muted mb-0">{{ $f['ket'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin::card>
    </div>
</div>
@endsection
