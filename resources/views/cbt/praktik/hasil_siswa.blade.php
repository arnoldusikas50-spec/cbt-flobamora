@extends('layouts.cbt_admin')

@section('title')Hasil Ujian Praktik - {{ $hasil->siswa->name ?? 'Siswa' }}@endsection
@section('page-title', 'Hasil Ujian Praktik')
@section('page-icon', 'bi-file-earmark-person')
@section('page-subtitle', 'Detail pengerjaan, jawaban, dan evaluasi hasil ujian praktik siswa')

@section('content')
@php
    $btnGhost = 'inline-flex items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $btnPrimary = 'inline-flex items-center justify-center gap-1 rounded-full bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $pill = 'inline-flex items-center rounded-full px-3 py-1 text-[0.7rem] font-bold uppercase';
    $pillOk = $pill.' bg-emerald-100 text-emerald-700';
    $pillWarn = $pill.' bg-amber-100 text-amber-700';
    $pillDanger = $pill.' bg-red-100 text-red-700';
    $label = 'mb-2 block text-[0.7rem] font-bold uppercase tracking-wider text-slate-500';
    $box = 'rounded-lg border border-slate-200 bg-slate-50 p-3';

    $nilai = (float) ($hasil->nilai_akhir ?? 0);
    $kkmTuntas = (float) ($hasil->praktik->kkm ?: 70);
    $lulus = $nilai >= $kkmTuntas;
    $kktp = $nilai >= 86 ? 'M (Mahir)' : ($nilai >= 66 ? 'C (Cakap)' : ($nilai >= 41 ? 'L (Layak)' : ($nilai > 0 ? 'BB (Baru Berkembang)' : '-')));
    $isSelesai = $hasil->status_pengerjaan === 'selesai';
@endphp

<div class="mb-2 flex justify-end">
    <a href="{{ route('cbt.praktik.hasil.index', ['id' => $hasil->praktik_id, 'view' => 'html']) }}" class="{{ $btnGhost }}">
        <i class="bi bi-arrow-left"></i> Kembali ke Penilaian
    </a>
</div>

<div class="grid grid-cols-12 gap-6">
    {{-- Student & Exam Info (Left) --}}
    <div class="col-span-12 lg:col-span-4">
        <x-admin::card class="mb-4" padding="p-0">
            <div class="p-4 text-center">
                <div class="mx-auto mb-3 flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-indigo-600 text-[2rem] font-bold text-white shadow-lg">
                    {{ strtoupper(substr($hasil->siswa->name ?? 'S', 0, 1)) }}
                </div>
                <h5 class="mb-1 text-lg font-bold text-slate-800">{{ $hasil->siswa->name ?? '-' }}</h5>
                <p class="mb-3 text-[0.875em] text-slate-500">
                    NIS: {{ $hasil->siswa->nis ?? '-' }} • {{ $hasil->siswa->classroom->name ?? '-' }}
                </p>
                <hr class="mb-3 border-slate-200">
                <div class="text-left text-[0.875em]">
                    <div class="mb-2">
                        <span class="block text-slate-500">Ujian:</span>
                        <strong class="text-slate-700">{{ $hasil->praktik->judul ?? '-' }}</strong>
                    </div>
                    <div class="mb-2">
                        <span class="block text-slate-500">Mulai:</span>
                        <strong class="text-slate-700">{{ $hasil->waktu_mulai ? date('d M Y, H:i', strtotime($hasil->waktu_mulai)) : '-' }}</strong>
                    </div>
                    @if ($hasil->waktu_submit)
                    <div class="mb-2">
                        <span class="block text-slate-500">Selesai:</span>
                        <strong class="text-slate-700">{{ date('d M Y, H:i', strtotime($hasil->waktu_submit)) }}</strong>
                    </div>
                    <div class="mb-2">
                        <span class="block text-slate-500">Durasi:</span>
                        <strong class="text-slate-700">{{ floor($hasil->durasi_pengerjaan_detik / 60) }} Menit</strong>
                    </div>
                    @endif
                </div>
            </div>
        </x-admin::card>

        <x-admin::card padding="p-0">
            <div class="flex items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
                <h6 class="text-[0.9rem] font-bold text-slate-700"><i class="bi bi-star mr-2"></i>Penilaian</h6>
            </div>
            <div class="p-4 text-center">
                <div class="text-[3rem] font-bold leading-none {{ $lulus ? 'text-emerald-600' : 'text-red-600' }}">
                    {{ number_format($nilai, 1) }}
                </div>
                <div class="mb-2 mt-1 text-[0.875em] text-slate-500">Nilai Akhir (KKM: {{ (int) ($hasil->praktik->kkm ?: 70) }})</div>
                <span class="{{ $lulus ? $pillOk : $pillDanger }}">{{ $kktp }}</span>
                <div class="mt-3">
                    <a href="{{ route('cbt.praktik.hasil.index', ['id' => $hasil->praktik_id, 'view' => 'html']) }}" class="{{ $btnPrimary }}">
                        <i class="bi bi-pencil-square"></i> Beri/Ubah Nilai
                    </a>
                </div>
            </div>
        </x-admin::card>
    </div>

    {{-- Submission Detail (Right) --}}
    <div class="col-span-12 lg:col-span-8">
        <x-admin::card class="mb-4" padding="p-0">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
                <h5 class="text-base font-bold text-slate-700"><i class="bi bi-journal-text mr-2"></i>Jawaban &amp; Pengumpulan</h5>
                <span class="{{ $isSelesai ? $pillOk : $pillWarn }}">
                    {{ strtoupper(str_replace('_', ' ', $hasil->status_pengerjaan)) }}
                </span>
            </div>
            <div class="p-4">
                @if ($hasil->jawaban_teks)
                    <div class="mb-4">
                        <label class="{{ $label }}">Jawaban Teks / Narasi</label>
                        <div class="{{ $box }} text-slate-700">
                            {!! nl2br(e($hasil->jawaban_teks)) !!}
                        </div>
                    </div>
                @endif

                @if ($hasil->kode_jawaban)
                    <div class="mb-4">
                        <label class="{{ $label }}">Kode Program ({{ strtoupper($hasil->bahasa_pemrograman ?? 'CODE') }})</label>
                        <pre class="overflow-x-auto rounded-lg p-3 font-mono text-sm" style="background:#0f172a;color:#e2e8f0;"><code>{{ $hasil->kode_jawaban }}</code></pre>
                    </div>
                @endif

                @if ($hasil->url_simulasi)
                    <div class="mb-4">
                        <label class="{{ $label }}">URL Simulasi / Project</label>
                        <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <i class="bi bi-link-45deg text-[1.5rem] text-primary-600"></i>
                            <a href="{{ $hasil->url_simulasi }}" target="_blank" class="font-semibold text-primary-600 no-underline hover:underline">{{ $hasil->url_simulasi }}</a>
                        </div>
                    </div>
                @endif

                @if (!empty($hasil->files) && count($hasil->files) > 0)
                    <div class="mb-4">
                        <label class="{{ $label }}">File Lampiran</label>
                        <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                            @foreach ($hasil->files as $file)
                            <div class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2">
                                <i class="bi bi-file-earmark-arrow-down text-[1.5rem] text-primary-600"></i>
                                <div class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-bold text-slate-700">{{ $file->nama_file ?? $file->nama_file_asli ?? 'Berkas' }}</span>
                                    <a href="{{ asset($file->path_file ?? '') }}" target="_blank" class="text-[0.875em] font-semibold text-primary-600 no-underline hover:underline">Unduh Berkas</a>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (!$hasil->jawaban_teks && !$hasil->kode_jawaban && !$hasil->url_simulasi && empty($hasil->files))
                    <div class="py-5 text-center text-slate-500">
                        <i class="bi bi-inbox mb-3 block text-[2.5rem] opacity-50"></i>
                        Belum ada data jawaban yang dikumpulkan oleh peserta.
                    </div>
                @endif
            </div>
        </x-admin::card>

        {{-- Feedback Section --}}
        @if ($hasil->feedback_guru)
        <x-admin::card class="mb-4" style="border-left: 4px solid #0ea5e9;" padding="p-0">
            <div class="p-4">
                <h6 class="mb-2 font-bold text-sky-600"><i class="bi bi-chat-left-dots mr-2"></i>Catatan / Feedback Guru</h6>
                <p class="mb-0 text-slate-800">{!! nl2br(e($hasil->feedback_guru)) !!}</p>
            </div>
        </x-admin::card>
        @endif
    </div>
</div>
@endsection
