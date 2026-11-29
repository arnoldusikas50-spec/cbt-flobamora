@extends('layouts.cbt_admin')

@section('title', 'Item Analysis Bank Soal')
@section('page-title', 'Item Analysis Butir Soal')
@section('page-icon', 'ri-line-chart-line')
@section('page-subtitle')
    Indeks Kesulitan (p) &bull; Daya Beda (D) &bull; Tag Empiris
@endsection

@section('page-actions')
    <a href="{{ route('cbt.quality.summary', ['view' => 'html']) }}"
        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
        <i class="ri ri-arrow-left-line"></i>Kembali
    </a>
@endsection

@section('content')
@php
    $pill = 'inline-flex items-center rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $pillOk = $pill.' border-emerald-300 bg-emerald-50 text-emerald-700';
    $pillWarn = $pill.' border-amber-300 bg-amber-50 text-amber-700';
    $pillDanger = $pill.' border-red-300 bg-red-50 text-red-700';
    $pillSky = $pill.' border-sky-300 bg-sky-50 text-sky-700';
    $pillNeutral = $pill.' border-slate-200 bg-slate-100 text-slate-600';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3';
@endphp

<!-- Info bank / jadwal -->
<x-admin::card class="mb-4" id="card-bank-info" padding="p-0">
    <div class="grid grid-cols-12 items-center gap-4 px-4 py-3">
        <div class="col-span-12 md:col-span-4">
            <h6 class="mb-1 text-sm font-bold text-slate-800" id="bank-nama-mapel">{{ $schedule->title ?? 'Jadwal Analisis' }}</h6>
            <small class="text-slate-500" id="bank-kode">Bank: {{ $schedule->questionBank?->code ?? '-' }} - {{ $schedule->questionBank?->name ?? '-' }}</small>
        </div>
        <div class="col-span-6 text-center md:col-span-2">
            <div class="text-xl font-bold text-primary-600">{{ count($result['items'] ?? []) }}</div>
            <div class="text-[0.75rem] text-slate-500">Total Butir Soal</div>
        </div>
        <div class="col-span-6 text-center md:col-span-2">
            <div class="text-xl font-bold text-emerald-600">{{ $result['total_students'] ?? 0 }}</div>
            <div class="text-[0.75rem] text-slate-500">Peserta Dianalisis</div>
        </div>
        <div class="col-span-6 text-center md:col-span-2">
            @php
                $items = $result['items'] ?? [];
                $avgP = count($items) > 0
                    ? round(array_sum(array_map(fn ($i) => (float) ($i['tingkat_kesukaran']['index'] ?? 0), $items)) / count($items), 3)
                    : 0;
            @endphp
            <div class="font-mono text-xl font-bold text-slate-700">{{ $avgP }}</div>
            <div class="text-[0.75rem] text-slate-500">Rerata p</div>
        </div>
        <div class="col-span-6 text-center md:col-span-2">
            @php
                $avgD = count($items) > 0
                    ? round(array_sum(array_map(fn ($i) => (float) ($i['daya_beda']['index'] ?? 0), $items)) / count($items), 3)
                    : 0;
            @endphp
            <div class="font-mono text-xl font-bold text-slate-700">{{ $avgD }}</div>
            <div class="text-[0.75rem] text-slate-500">Rerata D</div>
        </div>
    </div>
</x-admin::card>

<!-- Tabel butir soal -->
<x-admin::card id="card-soal-table" padding="p-0">
    <div class="{{ $cardHead }}">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <i class="ri ri-table-line text-primary-600"></i>Statistik Parameter Butir Soal
        </h6>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm" id="tbl-soal">
            <thead class="sticky top-0 z-10 bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="w-[50px] px-4 py-2.5 text-center font-bold">No</th>
                    <th class="w-[70px] px-4 py-2.5 text-center font-bold">Jenis</th>
                    <th class="px-4 py-2.5 text-left font-bold">Cuplikan Butir Soal</th>
                    <th class="w-[80px] px-4 py-2.5 text-center font-bold">
                        p <i class="ri ri-information-line text-slate-400" title="Indeks Kesulitan: 0=sulit, 1=mudah. Ideal: 0.30-0.70"></i>
                    </th>
                    <th class="w-[80px] px-4 py-2.5 text-center font-bold">
                        D <i class="ri ri-information-line text-slate-400" title="Daya Beda: <0.20=jelek, 0.20-0.39=cukup, >=0.40=baik"></i>
                    </th>
                    <th class="w-[110px] px-4 py-2.5 text-center font-bold">Tag Kesulitan</th>
                    <th class="w-[120px] px-4 py-2.5 text-center font-bold">Kualitas Daya Beda</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="tbody-soal">
                @forelse($result['items'] ?? [] as $item)
                @php
                    $tk = $item['tingkat_kesukaran'] ?? [];
                    $db = $item['daya_beda'] ?? [];
                    $pVal = isset($tk['index']) ? number_format($tk['index'], 3) : '—';
                    $dVal = isset($db['index']) ? number_format($db['index'], 3) : '—';

                    $pClass = 'font-bold text-amber-600';
                    if (($tk['category'] ?? '') === 'Mudah') $pClass = 'font-bold text-emerald-600';
                    elseif (($tk['category'] ?? '') === 'Sukar') $pClass = 'font-bold text-red-600';

                    $dClass = 'font-bold text-sky-600';
                    if (($db['category'] ?? '') === 'Sangat Baik' || ($db['category'] ?? '') === 'Baik') $dClass = 'font-bold text-emerald-600';
                    elseif (($db['category'] ?? '') === 'Jelek / Revisi') $dClass = 'font-bold text-red-600';
                @endphp
                <tr class="transition hover:bg-slate-50/70">
                    <td class="px-4 py-2.5 text-center font-mono text-[0.875em] font-bold text-slate-500">{{ $item['number'] }}</td>
                    <td class="px-4 py-2.5 text-center"><span class="{{ $pillNeutral }}">{{ strtoupper($item['type'] ?? 'PG') }}</span></td>
                    <td class="max-w-[300px] truncate px-4 py-2.5 text-[0.875em] text-slate-500">
                        {{ Str::limit(strip_tags($item['content'] ?? ''), 90) }}
                    </td>
                    <td class="px-4 py-2.5 text-center font-mono {{ $pClass }}">{{ $pVal }}</td>
                    <td class="px-4 py-2.5 text-center font-mono {{ $dClass }}">{{ $dVal }}</td>
                    <td class="px-4 py-2.5 text-center">
                        @if(($tk['category'] ?? '') === 'Mudah')
                            <span class="{{ $pillOk }}">Mudah</span>
                        @elseif(($tk['category'] ?? '') === 'Sukar')
                            <span class="{{ $pillDanger }}">Sukar</span>
                        @else
                            <span class="{{ $pillWarn }}">Sedang</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-center">
                        @if(in_array($db['category'] ?? '', ['Sangat Baik', 'Baik']))
                            <span class="{{ $pillOk }}">{{ $db['category'] }}</span>
                        @elseif(($db['category'] ?? '') === 'Cukup')
                            <span class="{{ $pillSky }}">Cukup</span>
                        @else
                            <span class="{{ $pillDanger }}">{{ $db['category'] ?? 'Perlu Revisi' }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                        <i class="ri ri-information-line mb-1 block text-[1.75rem] text-slate-300"></i>
                        Belum ada data butir soal untuk jadwal ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

<!-- Legenda Klasifikasi -->
<x-admin::card class="mt-4" padding="p-0">
    <div class="flex flex-wrap gap-x-6 gap-y-2 px-4 py-3 text-[0.875em]">
        <div>
            <strong class="text-slate-700">Indeks Kesulitan (p):</strong>
            <span class="{{ $pillOk }} ml-1">p ≥ 0.70 Mudah</span>
            <span class="{{ $pillWarn }} ml-1">0.30 ≤ p &lt; 0.70 Sedang</span>
            <span class="{{ $pillDanger }} ml-1">p &lt; 0.30 Sukar</span>
        </div>
        <div>
            <strong class="text-slate-700">Daya Beda (D):</strong>
            <span class="{{ $pillOk }} ml-1">D ≥ 0.40 Baik</span>
            <span class="{{ $pillSky }} ml-1">0.20 ≤ D &lt; 0.40 Cukup</span>
            <span class="{{ $pillDanger }} ml-1">D &lt; 0.20 Perlu Revisi</span>
        </div>
    </div>
</x-admin::card>
@endsection
