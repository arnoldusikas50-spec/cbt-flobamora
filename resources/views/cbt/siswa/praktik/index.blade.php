@extends('layouts.cbt_student')

@section('title', 'Ujian Praktik')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <div class="w-1.5 h-6 bg-indigo-600 rounded-full"></div>
            <h2 class="text-lg font-bold text-slate-800">Ujian Praktik</h2>
        </div>
        <a href="{{ route('cbt.siswa.dashboard') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 rounded-xl text-xs font-semibold shadow-xs transition">
            <i class="bi bi-arrow-left"></i> Kembali ke Beranda
        </a>
    </div>

    @error('praktik')
        <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold">
            <i class="bi bi-exclamation-triangle-fill mr-1"></i>{{ $message }}
        </div>
    @enderror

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
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                <i class="bi bi-{{ ['coding' => 'file-type', 'simulasi' => 'window-stack', 'upload_file' => 'cloud-arrow-up', 'mixed' => 'collection'][$praktik->jenis_praktik] ?? 'tools' }}"></i>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-slate-900">{{ $praktik->judul }}</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-slate-100 text-slate-600">
                        {{ $praktik->mapel?->name ?? 'Tanpa Mapel' }}
                    </span>
                    @if($praktik->wajib_fullscreen)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Fullscreen wajib</span>
                    @endif
                </div>

                <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span><i class="bi bi-calendar-event"></i> {{ \Carbon\Carbon::parse($praktik->tanggal_mulai)->translatedFormat('d M Y H:i') }}</span>
                    <span><i class="bi bi-calendar-check"></i> s/d {{ \Carbon\Carbon::parse($praktik->tanggal_selesai)->translatedFormat('d M Y H:i') }}</span>
                    @if((int) $praktik->durasi_menit > 0)
                        <span><i class="bi bi-stopwatch"></i> {{ $praktik->durasi_menit }} menit</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col items-stretch gap-2 shrink-0">
                @if($status === 'sudah_dinilai')
                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 text-center">
                        Nilai {{ number_format((float) $nilai, 2) }} · {{ \App\Services\PraktikAutoGradeService::predikat((float) $nilai) }}
                    </span>
                @endif

                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-center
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
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-400 cursor-not-allowed">
                        Belum Terbuka
                    </button>
                @else
                    <a href="{{ $tautan }}"
                       class="px-4 py-2 rounded-xl text-xs font-bold text-center transition
                        @class([
                            'bg-emerald-600 hover:bg-emerald-700 text-white' => $sudahSelesai,
                            'bg-amber-500 hover:bg-amber-600 text-amber-950' => $status === 'sedang_mengerjakan',
                            'bg-indigo-600 hover:bg-indigo-700 text-white' => $status === 'belum_mulai',
                        ])">
                        {{ $sudahSelesai ? 'Lihat Hasil' : ($status === 'sedang_mengerjakan' ? 'Lanjutkan' : 'Buka Ujian') }}
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
            <i class="bi bi-inboxes text-4xl text-slate-300"></i>
            <p class="mt-3 font-bold text-slate-700">Tidak ada ujian praktik</p>
            <p class="text-sm text-slate-500">Ujian yang dibuka guru untuk kelas Anda akan muncul di daftar ini.</p>
        </div>
    @endforelse
</div>
@endsection
