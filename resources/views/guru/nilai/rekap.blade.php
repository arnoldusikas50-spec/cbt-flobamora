@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Rekap Nilai' }}@endsection
@section('page-title')Rekap Nilai — {{ $namaMapel }}@endsection
@section('page-icon', 'ri-file-list-3-line')

@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted">{{ $namaKelas }}</span>
    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">KKTP {{ $kkm }}</span>
@endsection

@section('page-actions')
    <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected, 'format' => 'pdf']) }}"
       class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-rose-700">
        <i class="ri ri-file-pdf-2-line"></i> Unduh PDF
    </a>
    <a target="_blank"
       href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected, 'format' => 'stream']) }}"
       class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-primary-dark">
        <i class="ri ri-eye-line"></i> Pratinjau PDF
    </a>
    <a href="{{ route('cbt.guru.nilai.akhir_erapor', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-xs transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
        <i class="ri ri-file-excel-2-line"></i> Excel e-Rapor
    </a>
    <a href="{{ route('cbt.guru.nilai.akhir', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
       class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong shadow-xs transition hover:bg-surface-muted">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('content')
@php
    $bobotAktif = $bobot ?? ['proses' => 40, 'sts' => 20, 'sas' => 20, 'praktik' => 20];
    $kkmVal = (float) ($kkm ?? 75);
    $angka = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');

    $nilaiList = collect($rekap)
        ->map(fn ($r) => $r['nilai_rapor'] ?? ($r['nilai_akhir'] === null ? null : (int) round((float) $r['nilai_akhir'], 0)))
        ->filter(fn ($v) => $v !== null);
    $jmlTuntas = $nilaiList->filter(fn ($v) => $v >= $kkmVal)->count();
    $avgKelas = $nilaiList->isNotEmpty() ? round($nilaiList->avg(), 1) : null;
    $maxKelas = $nilaiList->isNotEmpty() ? $nilaiList->max() : null;
    $minKelas = $nilaiList->isNotEmpty() ? $nilaiList->min() : null;
    $alamat = method_exists($setting, 'alamatLengkap') ? $setting->alamatLengkap() : ($setting->address ?? '');
    $tahunTampil = $tahunAjaran !== null ? (trim((string) preg_replace('/^Tahun Pelajaran\s*/i', '', (string) $tahunAjaran)) ?: '-') : '-';
    $semesterTampil = $semesterNama !== null && trim((string) $semesterNama) !== '' ? ucfirst(strtolower(trim((string) $semesterNama))) : '-';
@endphp

<x-admin::card padding="p-0" class="overflow-hidden">
    {{-- Header pratinjau dokumen --}}
    <div class="border-b-2 border-slate-900 bg-white px-6 py-5 text-center dark:border-slate-500 dark:bg-surface">
        <h2 class="m-0 text-base font-extrabold uppercase tracking-wide text-ink-strong">{{ $setting->namaSekolah() }}</h2>
        @if($alamat !== '')
            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $alamat }}</p>
        @endif
        <div class="mx-auto mt-2.5 h-px w-full bg-slate-300 dark:bg-slate-600"></div>
        <h3 class="mt-2.5 text-sm font-bold uppercase text-ink-strong">
            Rekapitulasi Nilai Akhir (e-Rapor) — {{ strtoupper($namaMapel) }}
        </h3>
    </div>

    {{-- Metadata --}}
    <div class="grid grid-cols-1 gap-x-8 gap-y-1.5 border-b border-line bg-surface-muted/40 px-6 py-3.5 text-xs md:grid-cols-2">
        <div class="flex gap-2">
            <span class="w-32 shrink-0 font-semibold text-ink-muted">Mata Pelajaran</span>
            <span class="text-ink-strong">: {{ $namaMapel }}</span>
        </div>
        <div class="flex gap-2">
            <span class="w-32 shrink-0 font-semibold text-ink-muted">Tahun Pelajaran</span>
            <span class="text-ink-strong">: {{ $tahunTampil }}</span>
        </div>
        <div class="flex gap-2">
            <span class="w-32 shrink-0 font-semibold text-ink-muted">Kelas</span>
            <span class="text-ink-strong">: {{ $namaKelas }}</span>
        </div>
        <div class="flex gap-2">
            <span class="w-32 shrink-0 font-semibold text-ink-muted">Semester</span>
            <span class="text-ink-strong">: {{ $semesterTampil }}</span>
        </div>
        <div class="flex gap-2">
            <span class="w-32 shrink-0 font-semibold text-ink-muted">Guru Pengampu</span>
            <span class="text-ink-strong">: {{ $guru->name }}{{ $guru->nip ? ' (NIP '.$guru->nip.')' : '' }}</span>
        </div>
        <div class="flex gap-2">
            <span class="w-32 shrink-0 font-semibold text-ink-muted">KKTP / Bobot</span>
            <span class="text-ink-strong">: {{ $angka($kkmVal) }} &middot; LM {{ $bobotAktif['proses'] }}%, STS {{ $bobotAktif['sts'] }}%, SAS {{ $bobotAktif['sas'] }}%, Praktik {{ $bobotAktif['praktik'] }}%</span>
        </div>
    </div>

    {{-- Tabel data --}}
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
            <thead>
                <tr class="border-b border-line">
                    <th rowspan="2" class="w-12 border-r border-indigo-500/40 bg-indigo-600 px-2 py-2.5 text-center font-bold text-white">No</th>
                    <th rowspan="2" class="w-28 border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-center font-bold text-white">NISN</th>
                    <th rowspan="2" class="min-w-[190px] border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-left font-bold text-white">Nama Siswa</th>
                    <th colspan="4" class="border-b border-r border-indigo-200 bg-indigo-100 px-3 py-1.5 text-center text-[11px] font-bold text-indigo-950">Komponen Nilai</th>
                    <th rowspan="2" class="w-28 border-r border-emerald-500/40 bg-emerald-600 px-3 py-2.5 text-center font-bold text-white">Nilai Akhir<br>(e-Rapor)</th>
                    <th rowspan="2" class="min-w-[126px] border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-center font-bold text-white">Status</th>
                    <th rowspan="2" class="min-w-[230px] bg-indigo-600 px-3 py-2.5 text-left font-bold text-white">Keterangan</th>
                </tr>
                <tr class="border-b border-line bg-indigo-50 text-[11px] font-bold text-slate-700 dark:bg-indigo-950/40 dark:text-slate-200">
                    <th class="w-16 border-r border-line px-2 py-1.5 text-center">LM</th>
                    <th class="w-16 border-r border-line px-2 py-1.5 text-center">STS</th>
                    <th class="w-16 border-r border-line px-2 py-1.5 text-center">SAS</th>
                    <th class="w-16 border-r border-line px-2 py-1.5 text-center">Praktik</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($rekap as $r)
                    @php
                        $na = $r['nilai_akhir'];
                        $bulat = $r['nilai_rapor'] ?? ($na === null ? null : (int) round((float) $na, 0));
                        $tuntas = $bulat !== null && $bulat >= $kkmVal;
                    @endphp
                    <tr class="transition hover:bg-surface-muted/60 {{ $loop->even ? 'bg-surface-muted/25' : '' }}">
                        <td class="px-2 py-2 text-center font-mono text-ink-muted">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2 text-center font-mono text-ink-muted">{{ $r['siswa']->nisn ?? '—' }}</td>
                        <td class="px-3 py-2 font-semibold text-ink-strong">{{ $r['siswa']->name }}</td>
                        <td class="px-2 py-2 text-center font-mono text-ink-muted">{{ $angka($r['komponen']['proses'] ?? null) }}</td>
                        <td class="px-2 py-2 text-center font-mono text-ink-muted">{{ $angka($r['komponen']['sts'] ?? null) }}</td>
                        <td class="px-2 py-2 text-center font-mono text-ink-muted">{{ $angka($r['komponen']['sas'] ?? null) }}</td>
                        <td class="px-2 py-2 text-center font-mono text-ink-muted">{{ $angka($r['komponen']['praktik'] ?? null) }}</td>
                        <td class="px-3 py-2 text-center font-mono text-sm font-extrabold {{ $bulat !== null && !$tuntas ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/20 dark:text-rose-400' : 'bg-emerald-50/70 text-emerald-700 dark:bg-emerald-950/20 dark:text-emerald-400' }}">
                            {{ $bulat ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2 text-center">
                            @if($bulat === null)
                                <span class="inline-flex items-center whitespace-nowrap rounded-full bg-surface-muted px-2.5 py-0.5 text-[10px] font-bold text-ink-muted">BELUM LENGKAP</span>
                            @elseif($tuntas)
                                <span class="inline-flex items-center whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">TUNTAS</span>
                            @else
                                <span class="inline-flex items-center whitespace-nowrap rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">BELUM TUNTAS</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-[11px] leading-snug text-ink-muted">
                            @if(!empty($r['deskripsi_tinggi']))
                                {{ \Illuminate\Support\Str::limit($r['deskripsi_tinggi'], 160) }}
                            @elseif(!empty($r['deskripsi_rendah']))
                                {{ \Illuminate\Support\Str::limit($r['deskripsi_rendah'], 160) }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="py-10 text-center text-ink-muted">Belum ada siswa terdaftar pada kelas ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if($nilaiList->isNotEmpty())
                <tfoot>
                    <tr class="border-t border-line bg-surface-muted font-bold text-ink-strong">
                        <td colspan="7" class="px-3 py-2.5 text-right text-[11px] uppercase tracking-wide">
                            Ringkasan Kelas (Rata-Rata / Min–Max / Tuntas)
                        </td>
                        <td class="px-3 py-2.5 text-center font-mono">{{ $avgKelas }}</td>
                        <td class="px-3 py-2.5 text-center font-mono">{{ $jmlTuntas }}/{{ $nilaiList->count() }}</td>
                        <td class="px-3 py-2.5 text-[11px] font-normal text-ink-muted">Min {{ $minKelas }} &middot; Max {{ $maxKelas }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- Catatan & Tanda tangan --}}
    <div class="flex flex-col gap-4 border-t border-line px-6 py-5 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-[11px] italic text-ink-muted">
            * Nilai Akhir (e-Rapor) merupakan pembulatan bilangan bulat dari perhitungan tertimbang komponen yang terisi.
        </p>
        <div class="w-56 text-xs text-ink-strong">
            <div>{{ $setting->city ?? '................' }}, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="text-ink-muted">Guru Mata Pelajaran,</div>
            <div class="h-12"></div>
            <div class="inline-block border-b border-ink-strong pb-0.5 font-bold">{{ $guru->name }}</div>
            @if($guru->nip)
                <div class="text-[11px] text-ink-muted">NIP. {{ $guru->nip }}</div>
            @endif
        </div>
    </div>
</x-admin::card>
@endsection
