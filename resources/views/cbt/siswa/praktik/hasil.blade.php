@extends('layouts.cbt_student')

@section('title', 'Hasil Ujian Praktik')

@section('content')
@php
    $nilai = $hasil->nilai_akhir !== null ? (float) $hasil->nilai_akhir : null;
    $predikat = \App\Services\PraktikAutoGradeService::predikat($nilai);
    $tuntas = \App\Services\PraktikAutoGradeService::tuntas($praktik, $nilai);
    $rincianPerRubrik = collect($rincian)->keyBy('rubrik_id');
    $sudahDinilai = $hasil->status_penilaian === \App\Models\PraktikHasil::PENILAIAN_SUDAH || $nilai !== null;
@endphp

<div class="max-w-4xl mx-auto space-y-6">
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
                <h3 class="text-sm font-bold text-slate-800">Hasil Ujian Praktik</h3>
                <p class="text-[11px] text-slate-400">{{ $praktik->mapel?->name ?? 'Ujian Praktik' }}</p>
            </div>
        </div>

        <h2 class="text-lg font-extrabold text-slate-900">{{ $praktik->judul }}</h2>
        <p class="text-xs text-slate-500">
            Dikumpulkan {{ format_tanggal_waktu_id($hasil->waktu_submit, 'd M Y H:i') }}
            @if($hasil->durasi_pengerjaan_detik > 0)
                · lama pengerjaan {{ intdiv((int) $hasil->durasi_pengerjaan_detik, 60) }} menit
            @endif
        </p>
    </div>

    <!-- Nilai Card -->
    <div class="rounded-2xl border p-5 sm:p-6 text-center
        @class([
            'bg-emerald-50 border-emerald-200' => $tuntas,
            'bg-rose-50 border-rose-200' => $sudahDinilai && ! $tuntas,
            'bg-slate-50 border-slate-200' => ! $sudahDinilai,
        ])">
        @if($nilai !== null)
            <p class="text-4xl font-black text-slate-900">{{ number_format($nilai, 2) }}</p>
            <p class="mt-1 text-sm font-bold text-slate-600">
                Predikat {{ $predikat }} · KKM {{ (int) ($praktik->kkm ?: 70) }} ·
                {{ $tuntas ? 'TUNTAS' : 'BELUM TUNTAS' }}
            </p>
        @elseif($sudahDinilai)
            <p class="text-lg font-bold text-slate-700">Menunggu nilai akhir</p>
        @else
            <p class="text-lg font-bold text-slate-700"><i class="ri ri-timer-flash-line mr-1"></i> Jawaban Anda sudah terkumpul</p>
        @endif

        <p class="mt-1 text-xs text-slate-500">
            {{ $hasil->status_penilaian === \App\Models\PraktikHasil::PENILAIAN_SUDAH ? 'Sudah dinilai guru' : 'Belum dinilai guru' }}
        </p>
    </div>

    @if($rincianPerRubrik->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="flex items-center gap-2 border-b border-slate-100 p-4">
                <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm font-bold">
                    <i class="ri ri-list-check"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Rincian Nilai per Aspek</h3>
                    <p class="text-[11px] text-slate-400">Detail penilaian berdasarkan kriteria</p>
                </div>
            </div>
            <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="text-left px-4 py-2.5 font-bold">Aspek</th>
                        <th class="text-left px-4 py-2.5 font-bold">Level tercapai</th>
                        <th class="text-right px-4 py-2.5 font-bold">Bobot</th>
                        <th class="text-right px-4 py-2.5 font-bold">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rincianPerRubrik as $rubrikId => $baris)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-800">{{ $baris['nama_kriteria'] ?? '#' }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $baris['nama_level'] ?? 'belum teridentifikasi' }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-600">{{ number_format((float) ($baris['bobot_persen'] ?? 0), 0) }}%</td>
                            <td class="px-4 py-2.5 text-right font-bold text-slate-800">{{ number_format((float) ($baris['nilai'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>
    @endif

    @if($hasil->feedback_guru)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm font-bold">
                    <i class="ri ri-chat-1-line"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Catatan Guru</h3>
                    <p class="text-[11px] text-slate-400">Umpan dan evaluasi dari guru</p>
                </div>
            </div>
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $hasil->feedback_guru }}</p>
        </div>
    @endif

    @if($berkas->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold">
                    <i class="ri ri-folder-line"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Berkas Terkumpul</h3>
                    <p class="text-[11px] text-slate-400">File yang Anda unggah selama ujian</p>
                </div>
            </div>
            <ul class="space-y-2">
                @foreach($berkas as $file)
                    <li class="flex items-center justify-between gap-3 text-sm bg-slate-50 border border-slate-100 rounded-xl p-3">
                        <a href="{{ asset($file->path_file) }}" target="_blank" rel="noopener"
                           class="min-w-0 truncate text-indigo-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2">
                            <i class="ri ri-file-download-line mr-1"></i>{{ $file->nama_file_asli }}
                        </a>
                        <span class="shrink-0 text-xs text-slate-500">{{ number_format($file->ukuran_file / 1048576, 2) }} MB</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-center text-xs text-slate-600">
        <i class="ri ri-information-fill mr-1"></i>
        Nilai akhir ditentukan guru; hasil penilaian otomatis hanya muncul bila guru mengaktifkannya.
    </div>
</div>
@endsection
