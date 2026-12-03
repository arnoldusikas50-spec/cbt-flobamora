@extends('layouts.cbt_student')

@section('title', 'Konfirmasi Ujian Praktik')

@section('content')
<div class="max-w-3xl mx-auto space-y-6" x-data="praktikKonfirmasi()">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
        <a href="{{ route('cbt.praktik_siswa.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
            <i class="ri ri-arrow-left-line"></i>
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    <!-- Info Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold">
                <i class="ri ri-file-text-line"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Detail Ujian Praktik</h3>
                <p class="text-[11px] text-slate-400">{{ $praktik->mapel?->name ?? 'Ujian Praktik' }}</p>
            </div>
        </div>

        <h2 class="text-lg font-extrabold text-slate-900">{{ $praktik->judul }}</h2>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                <p class="text-slate-500 font-medium">Mulai</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ format_tanggal_waktu_id($praktik->tanggal_mulai, 'd M Y H:i') }}</p>
            </div>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                <p class="text-slate-500 font-medium">Batas akhir</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ format_tanggal_waktu_id($praktik->tanggal_selesai, 'd M Y H:i') }}</p>
            </div>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                <p class="text-slate-500 font-medium">Durasi</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ (int) $praktik->durasi_menit > 0 ? $praktik->durasi_menit.' menit' : 'Tanpa batas' }}</p>
            </div>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                <p class="text-slate-500 font-medium">Jenis</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ ucwords(str_replace('_', ' ', $praktik->jenis_praktik)) }}</p>
            </div>
        </div>

        @if($praktik->deskripsi)
            <p class="text-sm text-slate-600 leading-relaxed">{{ $praktik->deskripsi }}</p>
        @endif

        @if($praktik->instruksi)
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700 mb-1">Instruksi</p>
                <div class="text-sm text-slate-700 prose prose-sm max-w-none">{!! $praktik->instruksi !!}</div>
            </div>
        @endif
    </div>

    @if($rubriks->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm font-bold">
                    <i class="ri ri-list-check"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Aspek yang Dinilai</h3>
                    <p class="text-[11px] text-slate-400">Kriteria penilaian untuk ujian ini</p>
                </div>
            </div>
            <ul class="space-y-2">
                @foreach($rubriks as $rubrik)
                    <li class="flex items-start justify-between gap-3 text-sm bg-slate-50 border border-slate-100 rounded-xl p-3">
                        <div>
                            <p class="font-semibold text-slate-800">{{ $rubrik->nama_kriteria }}</p>
                            @if($rubrik->deskripsi)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $rubrik->deskripsi }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 px-2.5 py-1 rounded-lg bg-teal-100 text-teal-700 text-xs font-bold">{{ (float) $rubrik->bobot_persen }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-4 sm:p-6 space-y-4">
        <div class="flex items-center gap-2 border-b border-amber-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold">
                <i class="ri ri-shield-flash-line"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-amber-800">Aturan Pengerjaan</h3>
                <p class="text-[11px] text-amber-600">Ketentuan yang harus dipatuhi</p>
            </div>
        </div>
        <ul class="list-disc list-inside space-y-2 text-sm text-amber-900/90 pl-4">
            @if($praktik->aktifkan_anti_cheat)
                @if($praktik->wajib_fullscreen)
                    <li>Halaman harus dibuka layar penuh; setiap kali keluar layar penuh dicatat.</li>
                @endif
                @if($praktik->batas_tab_browser)
                    <li>Meninggalkan tab atau meminimalkan browser dicatat sebagai pelanggaran.</li>
                @endif
                @if($praktik->batas_copy_paste)
                    <li>Salin dan tempel dinonaktifkan selama pengerjaan.</li>
                @endif
                @if($praktik->batas_screenshot)
                    <li>Upaya mengambil tangkapan layar dicatat.</li>
                @endif
            @else
                <li>Pengerjaan ujian ini tidak diawasi otomatis oleh sistem.</li>
            @endif
            <li>Jawaban tersimpan otomatis sebagai draf; waktu dihitung server sejak tombol mulai ditekan.</li>
            @if((int) $praktik->durasi_menit > 0)
                <li>Bila waktu habis, jawaban disubmit sendiri oleh sistem.</li>
            @endif
        </ul>
    </div>

    <div class="flex items-center justify-end gap-3">
        <button type="button" @click="mulai($el)"
                :disabled="!bisaMulai"
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl text-sm font-bold shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2
                    {{ $gerbang['can_continue'] ? 'bg-amber-500 hover:bg-amber-600 text-amber-950 shadow-amber-500/20' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-indigo-600/20' }}">
            <i class="ri ri-play-fill mr-1"></i>
            {{ $gerbang['can_continue'] ? 'Lanjutkan Ujian' : 'Mulai Ujian' }}
        </button>
    </div>
</div>

<script>
    function praktikKonfirmasi() {
        return {
            bisaMulai: {{ ($gerbang['can_start'] || $gerbang['can_continue']) ? 'true' : 'false' }},

            async mulai(tombol) {
                tombol.disabled = true;

                try {
                    const respons = await fetch(@json(route('cbt.praktik_siswa.mulai')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ praktik_id: @json($praktik->id) }),
                    });

                    const data = await respons.json();

                    if (! respons.ok || ! data.success) {
                        beritahu(data.message || 'Ujian tidak dapat dimulai.');
                        tombol.disabled = false;

                        return;
                    }

                    window.location.assign(data.redirect);
                } catch (error) {
                    beritahu('Koneksi terputus. Periksa jaringan lalu coba lagi.');
                    tombol.disabled = false;
                }
            },
        };
    }

    function beritahu(pesan, ikon = 'warning') {
        if (typeof window.cbtAlert === 'function') {
            window.cbtAlert(pesan, { icon: ikon, okText: 'Mengerti' });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({ text: pesan, icon: ikon, confirmButtonColor: '#0b5fef', confirmButtonText: 'Mengerti' });
        }
    }
</script>
@endsection
