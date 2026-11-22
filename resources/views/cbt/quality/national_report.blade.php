@extends('layouts.cbt_admin')

@section('title', 'Laporan Standar Bank Soal')
@section('page-title', 'Laporan Standar Bank Soal')
@section('page-icon', 'bi-bar-chart-line')
@section('page-subtitle', 'Rekap bank soal + parameter psikometri (standar asesmen nasional)')

@section('page-actions')
    <a href="{{ route('cbt.quality.national_report') }}"
        class="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-100">
        <i class="bi bi-file-earmark-excel"></i>Ekspor Excel
    </a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-xs">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2 text-left font-bold">Kode</th>
                    <th class="px-3 py-2 text-left font-bold">Nama Bank</th>
                    <th class="px-3 py-2 text-left font-bold">Mapel</th>
                    <th class="px-3 py-2 text-center font-bold">Total Butir</th>
                    <th class="px-3 py-2 text-center font-bold">Terkalibrasi</th>
                    <th class="px-3 py-2 text-center font-bold">Rata TK (P)</th>
                    <th class="px-3 py-2 text-center font-bold">Rata DB (D)</th>
                    <th class="px-3 py-2 text-center font-bold">Rata Point-Biserial</th>
                    <th class="px-3 py-2 text-center font-bold">Terakhir Dianalisis</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-mono font-bold text-slate-700">{{ $r['code'] }}</td>
                        <td class="px-3 py-2 text-slate-800">{{ $r['name'] }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $r['subject'] }}</td>
                        <td class="px-3 py-2 text-center">{{ $r['total'] }}</td>
                        <td class="px-3 py-2 text-center">
                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.65rem] font-semibold {{ $r['calibrated'] > 0 ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-500' }}">
                                {{ $r['calibrated'] }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-center">{{ $r['avg_p'] ?? '-' }}</td>
                        <td class="px-3 py-2 text-center">{{ $r['avg_d'] ?? '-' }}</td>
                        <td class="px-3 py-2 text-center">{{ $r['avg_pbis'] ?? '-' }}</td>
                        <td class="px-3 py-2 text-center text-slate-500">{{ $r['last']?->format('Y-m-d H:i') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-3 py-6 text-center text-slate-400">Belum ada bank soal.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection