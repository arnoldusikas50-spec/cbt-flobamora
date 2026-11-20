@extends('layouts.cbt_student')

@section('title', 'Konfirmasi Ujian Praktik')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">{{ $praktik->mapel?->name ?? 'Ujian Praktik' }}</p>
        <h2 class="mt-1 text-xl font-bold text-slate-900">{{ $praktik->judul }}</h2>

        <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <p class="text-slate-500">Mulai</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ $praktik->tanggal_mulai?->translatedFormat('d M Y H:i') }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <p class="text-slate-500">Batas akhir</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ $praktik->tanggal_selesai?->translatedFormat('d M Y H:i') }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <p class="text-slate-500">Durasi</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ (int) $praktik->durasi_menit > 0 ? $praktik->durasi_menit.' menit' : 'Tanpa batas' }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <p class="text-slate-500">Jenis</p>
                <p class="font-bold text-slate-800 mt-0.5">{{ ucwords(str_replace('_', ' ', $praktik->jenis_praktik)) }}</p>
            </div>
        </div>

        @if($praktik->deskripsi)
            <p class="mt-4 text-sm text-slate-600 leading-relaxed">{{ $praktik->deskripsi }}</p>
        @endif

        @if($praktik->instruksi)
            <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50/60 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700 mb-1">Instruksi</p>
                {{-- Instruksi ditulis guru di editor HTML; konten guru dianggap tepercaya, sama seperti sisi admin. --}}
                <div class="text-sm text-slate-700 prose prose-sm max-w-none">{!! $praktik->instruksi !!}</div>
            </div>
        @endif
    </div>

    @if($rubriks->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-sm font-bold text-slate-800 mb-3"><i class="bi bi-list-check text-indigo-600 mr-1"></i>Aspek yang dinilai</h3>
            <ul class="space-y-2">
                @foreach($rubriks as $rubrik)
                    <li class="flex items-start justify-between gap-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-800">{{ $rubrik->nama_kriteria }}</p>
                            @if($rubrik->deskripsi)
                                <p class="text-xs text-slate-500">{{ $rubrik->deskripsi }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-xs font-bold">{{ (float) $rubrik->bobot_persen }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-6">
        <h3 class="text-sm font-bold text-amber-800 mb-2"><i class="bi bi-shield-exclamation mr-1"></i>Aturan pengerjaan</h3>
        <ul class="list-disc list-inside space-y-1 text-sm text-amber-900/90">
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

    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('cbt.praktik_siswa.index') }}"
           class="px-4 py-2.5 rounded-xl text-sm font-bold bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition">
            Kembali
        </a>

        <button type="button" id="btnMulai"
                @disabled(! $gerbang['can_start'] && ! $gerbang['can_continue'])
                class="px-6 py-2.5 rounded-xl text-sm font-bold shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed
                    {{ $gerbang['can_continue'] ? 'bg-amber-500 hover:bg-amber-600 text-amber-950 shadow-amber-500/20' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-indigo-600/20' }}">
            <i class="bi bi-play-fill mr-1"></i>
            {{ $gerbang['can_continue'] ? 'Lanjutkan Ujian' : 'Mulai Ujian' }}
        </button>
    </div>
</div>

<script>
    function beritahu(pesan, ikon = 'warning') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ text: pesan, icon: ikon, confirmButtonColor: '#4f5bd5', confirmButtonText: 'Mengerti' });
        } else {
            alert(pesan);
        }
    }

    document.getElementById('btnMulai')?.addEventListener('click', async function () {
        const tombol = this;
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
    });
</script>
@endsection
