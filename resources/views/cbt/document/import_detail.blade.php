@extends('layouts.cbt_admin')

@section('title')
    Detail Impor | {{ $import->file_name }}
@endsection
@section('page-title', 'Detail Impor')
@section('page-icon', 'ri ri-file-text-line')
@section('page-subtitle', 'Lihat hasil validasi dan rincian baris yang gagal diimpor')

@section('content')

<div class="rounded-xl border border-line bg-surface shadow-card mb-4">
    <div class="border-b border-line px-4 py-3 flex justify-between items-center">
        <div>
            <h6 class="font-bold text-slate-800 mb-0">{{ $import->file_name }}</h6>
            <p class="text-xs text-slate-500 mb-0">{{ ucfirst($import->module) }} · {{ $import->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $import->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($import->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-800') }}">
            {{ ucfirst(str_replace('_', ' ', $import->status)) }}
        </span>
    </div>

    <div class="p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                    <div class="text-xs uppercase font-bold text-slate-500">Total Baris</div>
                    <div class="text-2xl font-bold text-slate-800 mt-1">{{ $import->total_rows }}</div>
                </div>
            </div>
            <div>
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-center">
                    <div class="text-xs uppercase font-bold text-emerald-600">Berhasil</div>
                    <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $import->success_rows }}</div>
                </div>
            </div>
            <div>
                <div class="p-3 bg-orange-50 rounded-xl border border-orange-200 text-center">
                    <div class="text-xs uppercase font-bold text-orange-600">Gagal</div>
                    <div class="text-2xl font-bold text-orange-600 mt-1">{{ $import->failed_rows }}</div>
                </div>
            </div>
            <div>
                <div class="p-3 bg-blue-50 rounded-xl border border-blue-200 text-center">
                    <div class="text-xs uppercase font-bold text-blue-600">Success Rate</div>
                    <div class="text-2xl font-bold text-blue-600 mt-1">{{ $import->success_rate }}%</div>
                </div>
            </div>
        </div>

        @if ($import->error_summary && count($import->error_summary) > 0)
            <div class="mt-4">
                <h6 class="font-bold text-slate-800 mb-3 text-sm">Rincian Kesalahan</h6>
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full text-left text-sm text-slate-700 divide-y divide-slate-200">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5" style="width:10%;">Baris</th>
                                <th class="px-4 py-2.5" style="width:25%;">Kolom</th>
                                <th class="px-4 py-2.5">Pesan Kesalahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($import->error_summary as $error)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 font-mono text-slate-500 text-xs">{{ $error['row'] ?? '-' }}</td>
                                    <td class="px-4 py-2 text-slate-500 text-xs">{{ $error['field'] ?? '-' }}</td>
                                    <td class="px-4 py-2 text-rose-600 text-xs font-medium">{{ $error['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="mt-4">
            <a href="{{ route('cbt.documents.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 no-underline">
                <i class="ri ri-arrow-left-line"></i> Kembali
            </a>
        </div>
    </div>
</div>

@endsection
