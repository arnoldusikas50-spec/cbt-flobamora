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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-3">
        <x-admin::card class="mb-3" padding="p-0">
            <div class="p-4">
                <h6 class="font-semibold text-xs text-slate-500 uppercase tracking-wider mb-3">Pintasan</h6>
                <div class="space-y-2">
                    @foreach ($tautan as $t)
                        <a href="{{ $t['url'] }}" class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-primary-600 transition no-underline shadow-2xs">
                            <i class="bi {{ $t['icon'] }} text-primary-600 text-sm"></i>
                            <span>{{ $t['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </x-admin::card>
    </div>

    <div class="lg:col-span-9 space-y-4">
        <x-admin::card padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold text-sm text-ink-strong">
                <h4 class="card-title text-sm font-bold flex items-center gap-2 mb-0"><i class="bi bi-clock-history text-primary-600"></i> Timeline Pengawasan</h4>
            </div>
            <div class="p-4 space-y-3">
                @foreach ($tahap as $t)
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-{{ $t['warna'] === 'success' ? 'emerald' : ($t['warna'] === 'warning' ? 'amber' : 'primary') }}-600 text-xs font-bold text-white">{{ $t['nomor'] }}</span>
                                <h6 class="font-bold text-slate-800 text-sm mb-0">{{ $t['judul'] }}</h6>
                            </div>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $t['warna'] === 'success' ? 'bg-emerald-50 text-emerald-700' : ($t['warna'] === 'warning' ? 'bg-amber-50 text-amber-700' : 'bg-primary-50 text-primary-700') }}">{{ $t['label'] }}</span>
                        </div>
                        <ul class="text-xs text-slate-600 list-disc pl-5 space-y-1 mb-0">
                            @foreach ($t['items'] as $item)
                                <li>{!! $item !!}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-admin::card>

        <x-admin::card padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold text-sm text-ink-strong">
                <h4 class="card-title text-sm font-bold flex items-center gap-2 mb-0"><i class="bi bi-person-badge text-primary-600"></i> Identitas &amp; Tanda Tangan</h4>
            </div>
            <div class="p-4">
                <div class="rounded-lg bg-sky-50 border border-sky-200 p-3 text-sky-800 text-xs flex items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-lightbulb text-base text-sky-600 shrink-0"></i>
                    <div>
                        <strong>Tips:</strong> gunakan tanda tangan digital yang presisi — berkasnya disimpan sebagai PNG
                        dan dipakai pada dokumen resmi pelaksanaan ujian.
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/50">
                        <h6 class="font-bold text-xs text-slate-700 flex items-center gap-1.5 mb-2"><i class="bi bi-pencil-square text-primary-600"></i> Mengisi Profil</h6>
                        <ol class="text-xs text-slate-600 list-decimal pl-4 space-y-1 mb-0">
                            <li>Buka menu <strong>Profil Saya</strong>.</li>
                            <li>Lengkapi nama, email, HP, dan alamat.</li>
                            <li>Unggah foto pada tab <strong>Foto, TTD &amp; Dokumen</strong>.</li>
                            <li>Klik <strong>Simpan Perubahan</strong>.</li>
                        </ol>
                    </div>
                    <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/50">
                        <h6 class="font-bold text-xs text-slate-700 flex items-center gap-1.5 mb-2"><i class="bi bi-vector-pen text-primary-600"></i> Membuat TTD</h6>
                        <ol class="text-xs text-slate-600 list-decimal pl-4 space-y-1 mb-0">
                            <li>Navigasi ke tab <strong>Foto, TTD &amp; Dokumen</strong>.</li>
                            <li>Goreskan tanda tangan pada kanvas.</li>
                            <li>Kanvas menyimpan goresan terakhir saat tombol dilepas.</li>
                            <li>Klik <strong>Simpan TTD</strong>.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </x-admin::card>

        <x-admin::card padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold text-sm text-ink-strong">
                <h4 class="card-title text-sm font-bold flex items-center gap-2 mb-0"><i class="bi bi-display text-primary-600"></i> Aksi Monitoring</h4>
            </div>
            <div class="p-4">
                <div class="overflow-x-auto rounded-lg border border-slate-200 mb-4">
                    <table class="w-full text-left text-xs text-slate-700 divide-y divide-slate-200">
                        <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5">Aksi</th>
                                <th class="px-3 py-2.5">Skenario Penggunaan</th>
                                <th class="px-3 py-2.5 text-center">Resiko</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($aksi as $a)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-2">
                                        <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold {{ $a['varian'] === 'success' ? 'bg-emerald-50 text-emerald-700' : ($a['varian'] === 'warning' ? 'bg-amber-50 text-amber-700' : ($a['varian'] === 'danger' ? 'bg-rose-50 text-rose-700' : 'bg-sky-50 text-sky-700')) }}">
                                            <i class="bi {{ $a['icon'] }}"></i> {{ $a['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-slate-600">{{ $a['skenario'] }}</td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ str_contains($a['badge'], 'success') ? 'bg-emerald-100 text-emerald-800' : (str_contains($a['badge'], 'warning') ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                            {{ $a['resiko'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h6 class="font-bold text-xs text-slate-700 uppercase tracking-wider mb-2">Indikator status peserta</h6>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @foreach ($status as $s)
                        <div class="flex items-center gap-2.5 p-2.5 rounded-lg border border-slate-200 bg-slate-50/50">
                            <span class="h-3 w-3 rounded-full shrink-0 {{ $s['warna'] === 'success' ? 'bg-emerald-500' : ($s['warna'] === 'warning' ? 'bg-amber-500' : 'bg-primary-600') }}"></span>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block">{{ $s['judul'] }}</span>
                                <p class="text-[11px] text-slate-500 mb-0 leading-tight">{{ $s['ket'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin::card>

        <x-admin::card padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold text-sm text-ink-strong">
                <h4 class="card-title text-sm font-bold flex items-center gap-2 mb-0"><i class="bi bi-file-earmark-text text-primary-600"></i> Administrasi Pelaporan</h4>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div class="rounded-xl border border-slate-200 p-4 bg-white">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-primary-100 text-primary-700 text-xs"><i class="bi bi-shield-lock"></i></span>
                                <h6 class="font-bold text-sm text-slate-800 mb-0">Pakta Integritas</h6>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-semibold text-primary-700">1&times; per periode</span>
                        </div>
                        <p class="text-xs text-slate-600 mb-2">Pernyataan pengawas untuk menjaga kejujuran ujian; tanda tangan digital tersemat otomatis.</p>
                        <ol class="text-xs text-slate-500 list-decimal pl-4 space-y-1 mb-0">
                            <li>Buka <strong>Administrasi Ujian</strong>.</li>
                            <li>Pilih jadwal dan sesi yang diawasi.</li>
                            <li>Cetak atau arsipkan berkas.</li>
                        </ol>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4 bg-white">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 text-xs"><i class="bi bi-file-earmark-check"></i></span>
                                <h6 class="font-bold text-sm text-slate-800 mb-0">Berita Acara</h6>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Setiap sesi</span>
                        </div>
                        <p class="text-xs text-slate-600 mb-2">Laporan aktivitas ruangan. Wajib diisi setelah ujian selesai dan diverifikasi panitia.</p>
                        <ul class="text-xs text-slate-500 list-disc pl-4 space-y-1 mb-0">
                            <li>Jumlah siswa hadir</li>
                            <li>Siswa tidak hadir</li>
                            <li>Hambatan teknis</li>
                            <li>Unggah foto bukti</li>
                        </ul>
                    </div>
                </div>

                <h6 class="font-bold text-xs text-slate-700 uppercase tracking-wider mb-2">Ketentuan foto laporan</h6>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($foto as $f)
                        <div class="rounded-xl border border-slate-200 p-3 text-center bg-slate-50/50">
                            <i class="bi {{ $f['icon'] }} text-slate-400 text-2xl block mb-1"></i>
                            <h6 class="font-bold text-xs text-slate-800 mb-0.5">{{ $f['judul'] }}</h6>
                            <p class="text-[11px] text-slate-500 mb-0">{{ $f['ket'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin::card>
    </div>
</div>
@endsection
