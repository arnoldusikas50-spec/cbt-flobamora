@extends('layouts.cbt_admin')

@section('title')Hasil Ujian Praktik - {{ $hasil->siswa->name ?? 'Siswa' }}@endsection
@section('page-title', 'Hasil Ujian Praktik')
@section('page-icon', 'bi-file-earmark-person')
@section('page-subtitle', 'Detail pengerjaan, jawaban, dan evaluasi hasil ujian praktik siswa')

@section('styles')
<style>
    .avatar-circle {
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        background: linear-gradient(135deg, #6366f1, #4f46e5);
        color: white;
    }
</style>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="flex justify-end mb-2">
            <a href="{{ route('cbt.praktik.hasil.index', ['id' => $hasil->praktik_id, 'view' => 'html']) }}" class="btn btn-outline-secondary btn-sm inline-flex items-center gap-1">
                <i class="bi bi-arrow-left"></i> Kembali ke Penilaian
            </a>
        </div>
    </div>
</div>

<div class="grid grid-cols-12 gap-6">
    {{-- Student & Exam Info (Left) --}}
    <div class="lg:col-span-4">
        <div class="cbt-card mb-4">
            <div class="cbt-card-body text-center p-4">
                <div class="avatar-circle mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                    {{ strtoupper(substr($hasil->siswa->name ?? 'S', 0, 1)) }}
                </div>
                <h5 class="font-bold mb-1 text-slate-800">{{ $hasil->siswa->name ?? '-' }}</h5>
                <p class="text-muted text-[0.875em] mb-3">
                    NIS: {{ $hasil->siswa->nis ?? '-' }} • {{ $hasil->siswa->classroom->name ?? '-' }}
                </p>
                <hr>
                <div class="text-start text-[0.875em]">
                    <div class="mb-2">
                        <span class="text-muted block">Ujian:</span>
                        <strong class="text-slate-700">{{ $hasil->praktik->judul ?? '-' }}</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted block">Mulai:</span>
                        <strong class="text-slate-700">{{ $hasil->waktu_mulai ? date('d M Y, H:i', strtotime($hasil->waktu_mulai)) : '-' }}</strong>
                    </div>
                    @if ($hasil->waktu_submit)
                    <div class="mb-2">
                        <span class="text-muted block">Selesai:</span>
                        <strong class="text-slate-700">{{ date('d M Y, H:i', strtotime($hasil->waktu_submit)) }}</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted block">Durasi:</span>
                        <strong class="text-slate-700">{{ floor($hasil->durasi_pengerjaan_detik / 60) }} Menit</strong>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="cbt-card">
            <div class="cbt-card-header bg-light py-3">
                <h6 class="card-title mb-0" style="font-size: .9rem;"><i class="bi bi-star me-2"></i>Penilaian</h6>
            </div>
            <div class="cbt-card-body p-4 text-center">
                @php
                    $nilai = (float)($hasil->nilai_akhir ?? 0);
                    $kkmTuntas = (float)($hasil->praktik->kkm ?: 70);
                    $lulus = $nilai >= $kkmTuntas;
                    $kktp = $nilai >= 86 ? 'M (Mahir)' : ($nilai >= 66 ? 'C (Cakap)' : ($nilai >= 41 ? 'L (Layak)' : ($nilai > 0 ? 'BB (Baru Berkembang)' : '-')));
                @endphp
                <div class="text-[3rem] font-bold {{ $lulus ? 'text-success' : 'text-danger' }}">
                    {{ number_format($nilai, 1) }}
                </div>
                <div class="text-muted text-[0.875em] mb-2">Nilai Akhir (KKM: {{ (int) ($hasil->praktik->kkm ?: 70) }})</div>
                <span class="badge {{ $lulus ? 'bg-success' : 'bg-danger' }} px-3 py-2 rounded-full">{{ $kktp }}</span>
                <div class="grid gap-2 mt-3">
                    <a href="{{ route('cbt.praktik.hasil.index', ['id' => $hasil->praktik_id, 'view' => 'html']) }}" class="btn btn-primary rounded-full btn-sm">
                        <i class="bi bi-pencil-square me-1"></i> Beri/Ubah Nilai
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Submission Detail (Right) --}}
    <div class="lg:col-span-8">
        <div class="cbt-card mb-4">
            <div class="cbt-card-header flex justify-between items-center">
                <h5 class="card-title mb-0"><i class="bi bi-journal-text me-2"></i>Jawaban & Pengumpulan</h5>
                <span class="badge {{ $hasil->status_pengerjaan === 'selesai' ? 'bg-success' : 'bg-warning text-dark' }} rounded-full px-3">
                    {{ strtoupper(str_replace('_', ' ', $hasil->status_pengerjaan)) }}
                </span>
            </div>
            <div class="cbt-card-body p-4">
                @if ($hasil->jawaban_teks)
                    <div class="mb-4">
                        <label class="font-bold text-muted text-[0.875em] mb-2 uppercase">Jawaban Teks / Narasi</label>
                        <div class="p-3 bg-light rounded border">
                            {!! nl2br(e($hasil->jawaban_teks)) !!}
                        </div>
                    </div>
                @endif

                @if ($hasil->kode_jawaban)
                    <div class="mb-4">
                        <label class="font-bold text-muted text-[0.875em] mb-2 uppercase">Kode Program ({{ strtoupper($hasil->bahasa_pemrograman ?? 'CODE') }})</label>
                        <pre class="p-3 bg-dark text-white rounded font-mono" style="overflow-x: auto;"><code>{{ $hasil->kode_jawaban }}</code></pre>
                    </div>
                @endif

                @if ($hasil->url_simulasi)
                    <div class="mb-4">
                        <label class="font-bold text-muted text-[0.875em] mb-2 uppercase">URL Simulasi / Project</label>
                        <div class="flex items-center p-3 border rounded bg-light">
                            <i class="bi bi-link-45deg text-[1.5rem] me-3 text-primary"></i>
                            <a href="{{ $hasil->url_simulasi }}" target="_blank" class="no-underline font-bold">{{ $hasil->url_simulasi }}</a>
                        </div>
                    </div>
                @endif

                @if (!empty($hasil->files) && count($hasil->files) > 0)
                    <div class="mb-4">
                        <label class="font-bold text-muted text-[0.875em] mb-2 uppercase">File Lampiran</label>
                        <div class="grid grid-cols-12 gap-2">
                            @foreach ($hasil->files as $file)
                            <div class="md:col-span-6">
                                <div class="flex items-center p-2 border rounded bg-light">
                                    <i class="bi bi-file-earmark-arrow-down text-[1.5rem] me-2 text-primary"></i>
                                    <div class="overflow-hidden text-ellipsis whitespace-nowrap">
                                        <small class="block overflow-hidden text-ellipsis whitespace-nowrap font-bold">{{ $file->nama_file ?? $file->nama_file_asli ?? 'Berkas' }}</small>
                                        <a href="{{ asset($file->path_file ?? '') }}" target="_blank" class="text-[0.875em] no-underline">Unduh Berkas</a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (!$hasil->jawaban_teks && !$hasil->kode_jawaban && !$hasil->url_simulasi && empty($hasil->files))
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-inbox text-[2.5rem] block mb-3 opacity-50"></i>
                        Belum ada data jawaban yang dikumpulkan oleh peserta.
                    </div>
                @endif
            </div>
        </div>

        {{-- Feedback Section --}}
        @if ($hasil->feedback_guru)
        <div class="cbt-card mb-4" style="background: #f0f9ff; border-left: 5px solid #0ea5e9 !important;">
            <div class="cbt-card-body p-4">
                <h6 class="font-bold text-info mb-2"><i class="bi bi-chat-left-dots me-2"></i>Catatan / Feedback Guru</h6>
                <p class="mb-0 text-slate-800">{!! nl2br(e($hasil->feedback_guru)) !!}</p>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
