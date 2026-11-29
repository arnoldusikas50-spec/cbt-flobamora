@extends('layouts.cbt_admin')
@section('title', 'Panduan Pengawas')
@section('page-title', 'Panduan Pengawas')
@section('page-icon', 'ri-article-line')
@section('page-subtitle')Petunjuk teknis & operasional pengawasan ujian — {{ $setting->school_name }}@endsection

@section('content')
@php
    $tautan = [
        ['label' => 'Monitoring Ujian', 'url' => route('cbt.status.index'), 'icon' => 'ri-computer-line', 'desc' => 'Pantau real-time'],
        ['label' => 'Jadwal Ujian', 'url' => route('cbt.admin.jadwal'), 'icon' => 'ri-calendar-2-line', 'desc' => 'Lihat jadwal'],
        ['label' => 'Administrasi & Cetak', 'url' => route('cbt.admin.cetak'), 'icon' => 'ri-file-text-line', 'desc' => 'Cetak berkas'],
        ['label' => 'Arsip Laporan', 'url' => route('cbt.laporan.index'), 'icon' => 'ri-file-pdf-2-line', 'desc' => 'Berita acara'],
        ['label' => 'Profil & TTD Digital', 'url' => route('cbt.profil.index'), 'icon' => 'ri-account-circle-line', 'desc' => 'Kelola profil'],
    ];
    $tahap = [
        ['nomor' => 1, 'warna' => 'success', 'judul' => 'Tahap Persiapan', 'label' => 'H-1 / 30 menit sebelum', 'icon' => 'ri-clipboard-line', 'items' => [
            'Login ke aplikasi dan pastikan <strong>Profil &amp; TTD Digital</strong> sudah diisi.',
            'Siapkan <strong>Pakta Integritas</strong> pada menu Administrasi Ujian.',
            'Cek kesiapan perangkat (PC/Laptop/Tablet) di ruangan masing-masing.',
        ]],
        ['nomor' => 2, 'warna' => 'primary', 'judul' => 'Tahap Pelaksanaan', 'label' => 'Berlangsung', 'icon' => 'ri-play-circle-line', 'items' => [
            'Bagikan kartu login dan awasi proses login siswa.',
            'Buka <strong>Monitoring Ujian</strong> untuk memantau pengerjaan per ruang.',
            'Lakukan <strong>Reset Login</strong> bila siswa terputus dari jaringan atau pindah perangkat.',
        ]],
        ['nomor' => 3, 'warna' => 'warning', 'judul' => 'Tahap Penyelesaian', 'label' => 'Akhir sesi', 'icon' => 'ri-flag-line', 'items' => [
            'Pastikan seluruh peserta menekan tombol <strong>Selesai</strong>.',
            'Isi dan kirim <strong>Berita Acara</strong> melalui menu Arsip Laporan.',
            'Unggah bukti foto pelaksanaan ujian di ruangan tersebut.',
        ]],
    ];
    $aksi = [
        ['label' => 'Reset Login', 'icon' => 'ri-refresh-line', 'varian' => 'primary', 'skenario' => 'Siswa terputus koneksi atau ingin pindah perangkat.', 'resiko' => 'Rendah', 'badge' => 'success'],
        ['label' => 'Selesai Paksa', 'icon' => 'ri-checkbox-circle-line', 'varian' => 'warning', 'skenario' => 'Waktu habis namun siswa tidak menekan tombol selesai.', 'resiko' => 'Sedang', 'badge' => 'warning'],
        ['label' => 'Buka Kunci Peserta', 'icon' => 'ri-shield-check-line', 'varian' => 'success', 'skenario' => 'Peserta terkunci otomatis karena akumulasi pelanggaran yang terbukti bukan kecurangan.', 'resiko' => 'Sedang', 'badge' => 'warning'],
        ['label' => 'Tambah Waktu', 'icon' => 'ri-timer-flash-line', 'varian' => 'info', 'skenario' => 'Sesi diperpanjang karena gangguan teknis di ruangan.', 'resiko' => 'Tinggi', 'badge' => 'danger'],
    ];
    $status = [
        ['warna' => 'warning', 'judul' => 'Belum Login', 'ket' => 'Siswa belum masuk ruang ujian', 'icon' => 'ri-circle-line'],
        ['warna' => 'primary', 'judul' => 'Mengerjakan', 'ket' => 'Siswa aktif menjawab', 'icon' => 'ri-circle-fill'],
        ['warna' => 'success', 'judul' => 'Selesai', 'ket' => 'Jawaban terkirim', 'icon' => 'ri-checkbox-circle-fill'],
    ];
    $foto = [
        ['icon' => 'ri-group-line', 'judul' => 'Siswa Mengerjakan', 'ket' => 'Foto dari depan ruangan'],
        ['icon' => 'ri-door-open-line', 'judul' => 'Suasana Ruangan', 'ket' => 'Foto panoramik ruang'],
        ['icon' => 'ri-clipboard-line', 'judul' => 'Cek Absensi', 'ket' => 'Daftar hadir siswa'],
    ];

    // Peta warna tahap → token tema (bukan warna literal).
    // `marker` memakai class Tailwind literal agar tetap ditemukan scanner
    // (kelas hasil rangkaian string tidak pernah di-generate).
    $toneMap = [
        'success' => [
            'badge'  => 'bg-success-500/15 text-success-700 ring-success-500/25 dark:text-success-500',
            'num'    => 'bg-success-500 text-white',
            'iconBg' => 'bg-success-500/15',
            'icon'   => 'text-success-500',
            'marker' => 'marker:text-success-500',
        ],
        'primary' => [
            'badge'  => 'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400',
            'num'    => 'bg-primary-500 text-white',
            'iconBg' => 'bg-primary-500/15',
            'icon'   => 'text-primary-500',
            'marker' => 'marker:text-primary-500',
        ],
        'warning' => [
            'badge'  => 'bg-warning-500/20 text-warning-700 ring-warning-500/30 dark:text-warning-500',
            'num'    => 'bg-warning-500 text-white',
            'iconBg' => 'bg-warning-500/20',
            'icon'   => 'text-warning-500',
            'marker' => 'marker:text-warning-500',
        ],
    ];
    $statusMap = [
        'warning' => ['dot' => 'bg-warning-500', 'text' => 'text-warning-700 dark:text-warning-500', 'iconBg' => 'bg-warning-500/15'],
        'primary' => ['dot' => 'bg-primary-500', 'text' => 'text-primary-700 dark:text-primary-400', 'iconBg' => 'bg-primary-500/15'],
        'success' => ['dot' => 'bg-success-500', 'text' => 'text-success-700 dark:text-success-500', 'iconBg' => 'bg-success-500/15'],
    ];
    $aksiVarian = [
        'primary' => 'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400',
        'warning' => 'bg-warning-500/20 text-warning-700 ring-warning-500/30 dark:text-warning-500',
        'success' => 'bg-success-500/15 text-success-700 ring-success-500/25 dark:text-success-500',
        'info'    => 'bg-info-500/15 text-info-700 ring-info-500/25 dark:text-info-500',
        'danger'  => 'bg-danger-500/15 text-danger-700 ring-danger-500/25 dark:text-danger-500',
    ];
    $resikoBadge = [
        'success' => 'bg-success-500/15 text-success-700 ring-success-500/25 dark:text-success-500',
        'warning' => 'bg-warning-500/20 text-warning-700 ring-warning-500/30 dark:text-warning-500',
        'danger'  => 'bg-danger-500/15 text-danger-700 ring-danger-500/25 dark:text-danger-500',
    ];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

    {{-- ── Konten Utama ── --}}
    <div class="lg:col-span-8 space-y-5">

        {{-- ── Timeline Pengawasan ── --}}
        <x-admin::card title="Timeline Pengawasan" icon="ri ri-history-line" padding="p-4">
            <div class="space-y-3">
                @foreach ($tahap as $t)
                    @php
                        $tone       = $toneMap[$t['warna']];
                        $toneBadge  = $tone['badge'];
                        $toneNum    = $tone['num'];
                        $toneIconBg = $tone['iconBg'];
                        $toneIcon   = $tone['icon'];
                        $toneMarker = $tone['marker'];
                        $tahapIcon  = $t['icon'];
                        $tahapNomor = $t['nomor'];
                        $tahapJudul = $t['judul'];
                        $tahapLabel = $t['label'];
                    @endphp
                    <div class="rounded-xl border border-line bg-surface p-4 transition hover:border-primary-500/30">
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $toneNum }} text-xs font-bold">{{ $tahapNomor }}</span>
                                <h6 class="font-bold text-sm text-ink-strong mb-0 flex items-center gap-2 min-w-0">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg {{ $toneIconBg }}">
                                        <i class="ri {{ $tahapIcon }} text-xs {{ $toneIcon }}"></i>
                                    </span>
                                    <span class="truncate">{{ $tahapJudul }}</span>
                                </h6>
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $toneBadge }}">{{ $tahapLabel }}</span>
                        </div>
                        <ul class="text-xs text-ink space-y-2 mb-0 ps-5 list-disc marker:text-ink-muted {{ $toneMarker }}">
                            @foreach ($t['items'] as $item)
                                <li class="ps-2 leading-relaxed">{!! $item !!}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-admin::card>

        {{-- ── Identitas & Tanda Tangan ── --}}
        <x-admin::card title="Identitas & Tanda Tangan" icon="ri ri-id-card-line" padding="p-4">
            <div class="rounded-lg bg-info-500/10 border border-info-500/20 p-3 text-info-700 dark:text-info-500 text-xs flex items-start gap-2.5 mb-4" role="alert">
                <i class="ri ri-lightbulb-line text-base shrink-0 mt-0.5"></i>
                <div class="leading-relaxed">
                    <strong>Tips:</strong> gunakan tanda tangan digital yang presisi — berkasnya disimpan sebagai PNG
                    dan dipakai pada dokumen resmi pelaksanaan ujian.
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-xl border border-line bg-ink/5 p-4">
                    <h6 class="font-bold text-xs text-ink-strong flex items-center gap-1.5 mb-3">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-primary-500/10 text-primary-500"><i class="ri ri-edit-box-line"></i></span>
                        Mengisi Profil
                    </h6>
                    <ol class="text-xs text-ink list-decimal pl-4 space-y-1.5 mb-0">
                        <li>Buka menu <strong>Profil Saya</strong>.</li>
                        <li>Lengkapi nama, email, HP, dan alamat.</li>
                        <li>Unggah foto pada tab <strong>Foto, TTD &amp; Dokumen</strong>.</li>
                        <li>Klik <strong>Simpan</strong>.</li>
                    </ol>
                </div>
                <div class="rounded-xl border border-line bg-ink/5 p-4">
                    <h6 class="font-bold text-xs text-ink-strong flex items-center gap-1.5 mb-3">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-primary-500/10 text-primary-500"><i class="ri ri-quill-pen-line"></i></span>
                        Membuat TTD
                    </h6>
                    <ol class="text-xs text-ink list-decimal pl-4 space-y-1.5 mb-0">
                        <li>Navigasi ke tab <strong>Foto, TTD &amp; Dokumen</strong>.</li>
                        <li>Goreskan tanda tangan pada kanvas.</li>
                        <li>Kanvas menyimpan goresan terakhir saat tombol dilepas.</li>
                        <li>Klik <strong>Simpan TTD</strong>.</li>
                    </ol>
                </div>
            </div>
        </x-admin::card>

        {{-- ── Aksi Monitoring ── --}}
        <x-admin::card title="Aksi Monitoring" icon="ri ri-computer-line" padding="p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-line bg-ink/5 text-xs font-semibold text-ink-muted uppercase tracking-wider">
                            <th class="ps-4 py-3 w-44">Aksi</th>
                            <th class="px-4 py-3">Skenario Penggunaan</th>
                            <th class="px-4 py-3 text-center w-24">Resiko</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($aksi as $a)
                            @php
                                $aksiCls  = $aksiVarian[$a['varian']] ?? $aksiVarian['primary'];
                                $resikoCls = $resikoBadge[$a['badge']] ?? $resikoBadge['warning'];
                                $aksiIcon = $a['icon'];
                                $aksiLabel = $a['label'];
                                $aksiSkenario = $a['skenario'];
                                $aksiResiko = $a['resiko'];
                            @endphp
                            <tr class="hover:bg-primary-500/5 transition-colors">
                                <td class="ps-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $aksiCls }}">
                                        <i class="ri {{ $aksiIcon }}"></i> {{ $aksiLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-ink leading-relaxed">{{ $aksiSkenario }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $resikoCls }}">
                                        {{ $aksiResiko }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- ── Indikator Status ── --}}
            <div class="border-t border-line p-4">
                <h6 class="font-bold text-xs text-ink-muted uppercase tracking-wider mb-3 flex items-center gap-2">
                    <i class="ri ri-checkbox-blank-circle-line text-primary-500"></i> Indikator Status Peserta
                </h6>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($status as $s)
                        @php
                            $stIconBg = $statusMap[$s['warna']]['iconBg'];
                            $stText   = $statusMap[$s['warna']]['text'];
                            $stIcon   = $s['icon'];
                            $stJudul  = $s['judul'];
                            $stKet    = $s['ket'];
                        @endphp
                        <div class="flex items-center gap-3 p-3 rounded-lg border border-line bg-surface">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $stIconBg }}">
                                <i class="ri {{ $stIcon }} {{ $stText }} text-sm"></i>
                            </span>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-ink-strong block">{{ $stJudul }}</span>
                                <p class="text-[11px] text-ink-muted mb-0 leading-tight">{{ $stKet }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin::card>

        {{-- ── Administrasi Pelaporan ── --}}
        <x-admin::card title="Administrasi Pelaporan" icon="ri ri-file-text-line" padding="p-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div class="rounded-xl border border-line bg-surface p-4">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-primary-500/10 text-primary-500"><i class="ri ri-shield-keyhole-line"></i></span>
                            <h6 class="font-bold text-sm text-ink-strong mb-0">Pakta Integritas</h6>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-primary-500/10 px-2 py-0.5 text-[11px] font-semibold text-primary-500 ring-1 ring-inset ring-primary-500/20">1&times; per periode</span>
                    </div>
                    <p class="text-xs text-ink leading-relaxed mb-3">Pernyataan pengawas untuk menjaga kejujuran ujian; tanda tangan digital tersemat otomatis.</p>
                    <ol class="text-xs text-ink-muted list-decimal pl-4 space-y-1 mb-0">
                        <li>Buka <strong>Administrasi Ujian</strong>.</li>
                        <li>Pilih jadwal dan sesi yang diawasi.</li>
                        <li>Cetak atau arsipkan berkas.</li>
                    </ol>
                </div>

                <div class="rounded-xl border border-line bg-surface p-4">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-success-500/10 text-success-500"><i class="ri ri-file-check-line"></i></span>
                            <h6 class="font-bold text-sm text-ink-strong mb-0">Berita Acara</h6>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-success-500/10 px-2 py-0.5 text-[11px] font-semibold text-success-500 ring-1 ring-inset ring-success-500/20">Setiap sesi</span>
                    </div>
                    <p class="text-xs text-ink leading-relaxed mb-3">Laporan aktivitas ruangan. Wajib diisi setelah ujian selesai dan diverifikasi panitia.</p>
                    <ul class="text-xs text-ink-muted list-disc pl-4 space-y-1 mb-0">
                        <li>Jumlah siswa hadir</li>
                        <li>Siswa tidak hadir</li>
                        <li>Hambatan teknis</li>
                        <li>Unggah foto bukti</li>
                    </ul>
                </div>
            </div>

            {{-- ── Ketentuan Foto ── --}}
            <div class="border-t border-line pt-4">
                <h6 class="font-bold text-xs text-ink-muted uppercase tracking-wider mb-3 flex items-center gap-2">
                    <i class="ri ri-camera-line text-primary-500"></i> Ketentuan Foto Laporan
                </h6>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($foto as $f)
                        <div class="rounded-xl border border-line bg-ink/5 p-4 text-center">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-primary-500/10 text-primary-500 mb-2">
                                <i class="ri {{ $f['icon'] }} text-lg"></i>
                            </span>
                            <h6 class="font-bold text-xs text-ink-strong mb-0.5">{{ $f['judul'] }}</h6>
                            <p class="text-[11px] text-ink-muted mb-0">{{ $f['ket'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin::card>

    </div>

    {{-- ── Sidebar Pintasan ── --}}
    <aside class="lg:col-span-4">
        <div class="lg:sticky lg:top-20 space-y-4">
            <x-admin::card padding="p-4">
                <h6 class="font-semibold text-xs text-ink-muted uppercase tracking-wider mb-3 flex items-center gap-2">
                    <i class="ri ri-bookmark-line text-primary-500"></i> Pintasan
                </h6>
                <nav class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($tautan as $t)
                        <a href="{{ $t['url'] }}" class="group flex items-center gap-2.5 rounded-lg border border-line bg-surface px-3 py-2.5 text-xs font-medium text-ink hover:border-primary-500/40 hover:bg-primary-500/5 transition no-underline">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary-500/10 text-primary-500 transition group-hover:bg-primary-500/15">
                                <i class="ri {{ $t['icon'] }} text-sm"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-ink-strong leading-tight">{{ $t['label'] }}</span>
                                <span class="block text-[11px] text-ink-muted leading-tight mt-0.5">{{ $t['desc'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </nav>
            </x-admin::card>

            <x-admin::card padding="p-4">
                <h6 class="font-semibold text-xs text-ink-muted uppercase tracking-wider mb-3 flex items-center gap-2">
                    <i class="ri ri-information-line text-primary-500"></i> Butuh Bantuan?
                </h6>
                <p class="text-xs text-ink-muted leading-relaxed mb-3">
                    Hubungi koordinator ujian atau panitia teknis jika mengalami kendala yang memerlukan eskalasi.
                </p>
                <div class="flex items-center gap-2 text-xs text-ink-muted">
                    <i class="ri ri-phone-line text-success-500"></i>
                    <span class="font-medium">Panitia Ujian</span>
                </div>
            </x-admin::card>
        </div>
    </aside>
</div>
@endsection
