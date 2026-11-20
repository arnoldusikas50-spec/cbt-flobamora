@extends('layouts.cbt_admin')

@section('title')Audit Nilai Praktik - {{ $praktik->judul }}@endsection
@section('page-title', 'Audit Nilai Ujian Praktik')
@section('page-icon', 'bi-clock-history')
@section('page-subtitle')
    {{ $praktik->judul }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.praktik.index') }}">Ujian Praktik</a></li>
    <li class="breadcrumb-item"><a href="{{ route('cbt.praktik.hasil.index', ['id' => $praktik->id, 'view' => 'html']) }}">Penilaian</a></li>
    <li class="breadcrumb-item active">Audit Nilai</li>
@endsection

@section('content')
@php
    $tautanDasar = ['id' => $praktik->id, 'view' => 'html'];
    $inpSm = 'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $badgeNeutral = $badgePill.' border-slate-300 bg-slate-100 text-slate-600';
    $badgeDanger = $badgePill.' border-red-300 bg-red-50 text-red-700';
    $badgePrimary = $badgePill.' border-primary-300 bg-primary-50 text-primary-700';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3';
    $cardTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800';
    $th = 'px-3 py-2.5 text-left font-bold';
    $thC = 'px-3 py-2.5 text-center font-bold';
    $tdMuted = 'px-3 py-2.5 text-xs text-slate-500';
@endphp

<!-- Metrik -->
<div class="mb-4 grid grid-cols-12 gap-4">
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold text-primary-600">{{ count($audit) }}</div>
                <div class="text-xs text-slate-500">Baris Riwayat</div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold text-sky-600">{{ count($statistik_assessor) }}</div>
                <div class="text-xs text-slate-500">Penilai Terlibat</div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full text-center" padding="p-0">
            <div class="px-4 py-3">
                <div class="text-[2rem] font-bold {{ count($anomali) > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ count($anomali) }}</div>
                <div class="text-xs text-slate-500">Selisih &gt; {{ $ambang_anomali }} poin</div>
            </div>
        </x-admin::card>
    </div>
    <div class="col-span-6 md:col-span-3">
        <x-admin::card class="h-full" padding="p-0">
            <div class="px-4 py-3">
                <form method="GET" action="{{ route('cbt.praktik.audit.index', $praktik->id) }}" class="flex flex-wrap items-end gap-2">
                    <input type="hidden" name="view" value="html">
                    <div>
                        <label class="{{ $lbl }}" for="filter_tipe">Tipe aksi</label>
                        <select name="tipe_aksi" id="filter_tipe" class="{{ $inpSm }}">
                            <option value="">Semua aksi</option>
                            @foreach(\App\Services\PraktikAuditService::TIPE_AKSI as $tipe)
                                <option value="{{ $tipe }}" @selected($tipeAksi === $tipe)>{{ ucfirst($tipe) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="filter_limit">Batas baris</label>
                        <input type="number" name="limit" id="filter_limit" min="1" max="{{ \App\Services\PraktikAuditService::MAX_LIMIT }}"
                            value="{{ $limit }}" class="{{ $inpSm }} w-[90px]">
                    </div>
                    <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-funnel"></i> Terapkan</button>
                </form>
            </div>
        </x-admin::card>
    </div>
</div>

@if(count($anomali) > 0)
<!-- Anomali -->
<x-admin::card class="mb-4 border-l-4 border-red-400" padding="p-0">
    <div class="{{ $cardHead }}">
        <h6 class="{{ $cardTitle }}">
            <i class="bi bi-exclamation-triangle text-red-600"></i>
            Perubahan nilai di atas ambang {{ $ambang_anomali }} poin
        </h6>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="{{ $th }}">Waktu</th>
                    <th class="{{ $th }}">Siswa</th>
                    <th class="{{ $th }}">Penilai</th>
                    <th class="{{ $th }}">Aksi</th>
                    <th class="{{ $thC }}">Lama</th>
                    <th class="{{ $thC }}">Baru</th>
                    <th class="{{ $thC }}">Selisih</th>
                    <th class="{{ $th }}">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($anomali as $a)
                <tr class="align-middle transition hover:bg-slate-50/70">
                    <td class="{{ $tdMuted }}">{{ $a['waktu'] ?? '-' }}</td>
                    <td class="px-3 py-2.5 font-semibold text-slate-800">{{ $a['nama_siswa'] }} <span class="font-normal text-slate-500">({{ $a['nis'] }})</span></td>
                    <td class="px-3 py-2.5">{{ $a['penilai'] }}</td>
                    <td class="px-3 py-2.5"><span class="{{ $badgeNeutral }}">{{ $a['aksi'] }}</span></td>
                    <td class="px-3 py-2.5 text-center">{{ $a['nilai_lama'] === null ? '—' : number_format($a['nilai_lama'], 1) }}</td>
                    <td class="px-3 py-2.5 text-center">{{ $a['nilai_baru'] === null ? '—' : number_format($a['nilai_baru'], 1) }}</td>
                    <td class="px-3 py-2.5 text-center font-bold text-red-600">
                        <span class="{{ $badgeDanger }}">{{ $a['arah'] === 'naik' ? '▲' : '▼' }} {{ number_format(abs($a['selisih'] ?? 0), 1) }}</span>
                        @if($a['persen_selisih'] !== null)
                            <span class="text-xs font-normal text-slate-500">({{ number_format($a['persen_selisih'], 1) }}%)</span>
                        @endif
                    </td>
                    <td class="{{ $tdMuted }}">{{ $a['alasan'] ?: '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin::card>
@endif

<div class="grid grid-cols-12 gap-4">
    <!-- Statistik per penilai -->
    <div class="col-span-12 lg:col-span-4">
        <x-admin::card class="h-full" padding="p-0">
            <div class="{{ $cardHead }}">
                <h6 class="{{ $cardTitle }}">
                    <i class="bi bi-person-lines-fill text-primary-600"></i> Rekap per Penilai
                </h6>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="{{ $th }}">Penilai</th>
                            <th class="{{ $thC }}">Perubahan</th>
                            <th class="{{ $thC }}">Siswa</th>
                            <th class="{{ $thC }}">Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($statistik_assessor as $s)
                        <tr class="align-middle transition hover:bg-slate-50/70">
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $s['penilai'] }}</div>
                                <div class="text-xs text-slate-500">
                                    buat {{ $s['total_create'] }} · ubah {{ $s['total_update'] }} · verifikasi {{ $s['total_verify'] }}
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold">{{ $s['total_perubahan'] }}</td>
                            <td class="px-3 py-2.5 text-center">{{ $s['total_siswa'] }}</td>
                            <td class="px-3 py-2.5 text-center text-xs text-slate-500">{{ $s['terakhir_aktif'] ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada perubahan nilai tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin::card>
    </div>

    <!-- Trail lengkap -->
    <div class="col-span-12 lg:col-span-8">
        <x-admin::card class="h-full" padding="p-0">
            <div class="{{ $cardHead }}">
                <h6 class="{{ $cardTitle }}">
                    <i class="bi bi-list-ul text-primary-600"></i> Riwayat Perubahan Nilai
                    @if($tipeAksi) <span class="{{ $badgePrimary }}">{{ $tipeAksi }}</span> @endif
                </h6>
                <a href="{{ route('cbt.praktik.hasil.index', $tautanDasar) }}" class="{{ $btnGhost }}">
                    <i class="bi bi-arrow-left"></i> Kembali ke Penilaian
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="{{ $th }}">Waktu</th>
                            <th class="{{ $th }}">Siswa</th>
                            <th class="{{ $th }}">Penilai</th>
                            <th class="{{ $thC }}">Aksi</th>
                            <th class="{{ $thC }}">Perubahan</th>
                            <th class="{{ $th }}">Alasan / IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($audit as $a)
                        <tr class="align-middle transition hover:bg-slate-50/70">
                            <td class="{{ $tdMuted }}">{{ $a['waktu'] ?? '-' }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $a['nama_siswa'] }}</div>
                                <div class="text-xs text-slate-500">{{ $a['nis'] }}</div>
                            </td>
                            <td class="px-3 py-2.5">{{ $a['penilai'] }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="{{ $badgeNeutral }}">{{ $a['aksi'] }}</span>
                                <div class="text-xs text-slate-500">{{ $a['field'] }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="font-mono">{{ $a['nilai_lama'] === null ? '—' : number_format($a['nilai_lama'], 1) }}</span>
                                <i class="bi bi-arrow-right mx-1 text-slate-400"></i>
                                <span class="font-mono font-bold">{{ $a['nilai_baru'] === null ? '—' : number_format($a['nilai_baru'], 1) }}</span>
                                @if($a['selisih'] !== null)
                                    <div class="text-xs text-slate-500 {{ abs($a['selisih']) > $ambang_anomali ? 'font-bold text-red-600' : '' }}">
                                        Δ {{ $a['selisih'] > 0 ? '+' : '' }}{{ number_format($a['selisih'], 1) }}
                                    </div>
                                @endif
                            </td>
                            <td class="{{ $tdMuted }}">
                                {{ $a['alasan'] ?: '-' }}
                                @if($a['ip_address'])
                                    <div>{{ $a['ip_address'] }}</div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-3 py-5 text-center text-slate-500">
                                <i class="bi bi-inbox mb-2 block text-[2.5rem] text-slate-300"></i>
                                {{ $tipeAksi ? 'Tidak ada perubahan bertipe "' . $tipeAksi . '" pada ujian praktik ini.' : 'Belum ada perubahan nilai yang tercatat pada ujian praktik ini.' }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin::card>
    </div>
</div>
@endsection
