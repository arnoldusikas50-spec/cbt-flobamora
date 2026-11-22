@extends('layouts.cbt_student')

@section('title', 'Ujian Praktik')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar (Consistent with other student pages) -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Beranda</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2">
                <i class="bi bi-pencil-square"></i>
                <span class="hidden sm:inline">Ujian Teori</span>
            </a>
        </div>
    </div>

    @error('praktik')
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 flex items-center gap-3 text-rose-800 text-xs shadow-xs">
            <i class="bi bi-exclamation-triangle-fill text-rose-600 text-base shrink-0"></i>
            <span>{{ $message }}</span>
        </div>
    @enderror

    <!-- Daftar Ujian Praktik -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold">
                <i class="bi bi-braces-asterisk"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-800">Daftar Ujian Praktik</h3>
                <p class="text-[11px] text-slate-400">Laboratorium digital dan materi praktik-terapan</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($praktiks as $praktik)
                @php
                    $hasil = $praktik->hasil->first();
                    $status = $praktik->status_siswa;
                    $sudahSelesai = in_array($status, ['selesai', 'sudah_dinilai'], true);
                    $belumWaktu = $status === 'belum_dimulai';
                    $nilai = $hasil?->nilai_akhir;
                    $tautan = $sudahSelesai
                        ? route('cbt.praktik_siswa.hasil', $praktik->id)
                        : route('cbt.praktik_siswa.konfirmasi', $praktik->id);
                @endphp
                <div class="group bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase bg-indigo-50 text-indigo-700 border border-indigo-100">
                                {{ ['coding' => 'Coding', 'simulasi' => 'Simulasi', 'upload_file' => 'Upload File', 'mixed' => 'Campuran'][$praktik->jenis_praktik] ?? 'Praktik' }}
                            </span>
                            @if($praktik->wajib_fullscreen)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <i class="bi bi-aspect-ratio-fill mr-0.5"></i>Fullscreen
                                </span>
                            @endif
                        </div>

                        <div>
                            <h4 class="text-sm font-bold text-slate-900 group-hover:text-indigo-600 transition">{{ $praktik->judul }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5 font-medium">{{ $praktik->mapel?->name ?? 'Tanpa Mapel' }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                            <div class="flex items-center gap-1.5">
                                <i class="bi bi-calendar-event text-slate-400"></i>
                                <span>{{ \Carbon\Carbon::parse($praktik->tanggal_mulai)->translatedFormat('d M Y') }}</span>
                            </div>
                            @if((int) $praktik->durasi_menit > 0)
                            <div class="flex items-center gap-1.5">
                                <i class="bi bi-stopwatch text-slate-400"></i>
                                <span>{{ $praktik->durasi_menit }} Menit</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="pt-4 mt-4 border-t border-slate-100">
                        @if($status === 'sudah_dinilai')
                            <div class="mb-3 text-center">
                                <span class="text-lg font-black font-mono {{ $nilai >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ number_format((float) $nilai, 2) }}
                                </span>
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider ml-1">
                                    {{ \App\Services\PraktikAutoGradeService::predikat((float) $nilai) }}
                                </span>
                            </div>
                        @endif

                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-center block mb-2
                            @class([
                                'bg-emerald-50 text-emerald-700 border border-emerald-200' => $sudahSelesai,
                                'bg-amber-50 text-amber-700 border border-amber-200' => $status === 'sedang_mengerjakan',
                                'bg-slate-100 text-slate-500' => $belumWaktu,
                                'bg-blue-50 text-blue-700 border border-blue-200' => $status === 'belum_mulai',
                            ])">
                            {{ [
                                'sudah_dinilai' => 'Sudah Dinilai',
                                'selesai' => 'Selesai',
                                'sedang_mengerjakan' => 'Sedang Dikerjakan',
                                'belum_dimulai' => 'Belum Dimulai',
                                'belum_mulai' => 'Belum Mulai',
                            ][$status] }}
                        </span>

                        @if($belumWaktu)
                            <button type="button" disabled
                                    class="w-full px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-400 cursor-not-allowed">
                                Belum Terbuka
                            </button>
                        @else
                            <a href="{{ $tautan }}"
                               class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2
                                @class([
                                    'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20' => $sudahSelesai,
                                    'bg-amber-500 hover:bg-amber-600 text-amber-950 shadow-md shadow-amber-500/20' => $status === 'sedang_mengerjakan',
                                    'bg-indigo-600 hover:bg-indigo-700 text-white shadow-md shadow-indigo-600/20' => $status === 'belum_mulai',
                                ])">
                                <i class="bi {{ $sudahSelesai ? 'bi-bar-chart-fill' : ($status === 'sedang_mengerjakan' ? 'bi-play-circle-fill' : 'bi-box-arrow-in-right') }}"></i>
                                <span>{{ $sudahSelesai ? 'Lihat Hasil' : ($status === 'sedang_mengerjakan' ? 'Lanjutkan' : 'Buka Ujian') }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center text-slate-400 space-y-2">
                    <i class="bi bi-inboxes text-4xl text-slate-300 block"></i>
                    <p class="text-xs font-semibold text-slate-600">Tidak ada ujian praktik</p>
                    <p class="text-[11px]">Ujian praktik yang dibuka guru untuk kelas Anda akan muncul di daftar ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
