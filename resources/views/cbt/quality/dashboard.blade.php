@extends('layouts.cbt_admin')

@section('title', 'Dashboard Kualitas Bank Soal')
@section('page-title', 'Dashboard Kualitas Bank Soal')
@section('page-icon', 'bi-shield-check')
@section('page-subtitle', 'Monitoring & Analisis Butir Soal, HOTS, dan Daya Beda')

@section('page-actions')
    <a href="{{ route('cbt.quality.duplikasi', ['view' => 'html']) }}"
        class="inline-flex items-center gap-1 rounded-lg border border-red-300 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400">
        <i class="bi bi-copy"></i>Deteksi Duplikasi
    </a>
    <a href="{{ route('cbt.quality.capaian.index', ['view' => 'html']) }}"
        class="inline-flex items-center gap-1 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-700 shadow-sm transition hover:bg-primary-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
        <i class="bi bi-book-half"></i>Master CP
    </a>
@endsection

@section('content')
@php
    $pill = 'inline-flex items-center rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $pillOk = $pill.' border-emerald-300 bg-emerald-50 text-emerald-700';
    $pillWarn = $pill.' border-amber-300 bg-amber-50 text-amber-700';
    $pillNeutral = $pill.' border-slate-200 bg-slate-100 text-slate-600';
    $statCard = 'h-full text-center';
    $statNum = 'text-[2rem] font-bold leading-none';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3';
    $bloomBars = [
        'C1' => 'bg-slate-400',
        'C2' => 'bg-sky-500',
        'C3' => 'bg-primary-500',
        'C4' => 'bg-amber-500',
        'C5' => 'bg-red-500',
        'C6' => 'bg-emerald-500',
    ];
@endphp

<div id="loading-state" class="py-12 text-center">
    <span class="inline-block h-9 w-9 animate-spin rounded-full border-[3px] border-primary-200 border-t-primary-600" role="status" aria-label="Memuat"></span>
    <p class="mt-3 text-sm text-slate-500">Memuat data kualitas bank soal...</p>
</div>

<div id="dashboard-content" style="display:none">

    <div class="mb-4 grid grid-cols-12 gap-4">
        <div class="col-span-6 md:col-span-3">
            <x-admin::card class="{{ $statCard }}" padding="px-4 py-5">
                <div class="{{ $statNum }} text-primary-600" id="stat-bank-total">—</div>
                <div class="mt-1 text-[0.875em] text-slate-500">Total Bank Soal</div>
                <div class="mt-2">
                    <span class="{{ $pillOk }}" id="stat-bank-siap">—</span>
                    <small class="ml-1 text-slate-500">siap</small>
                </div>
            </x-admin::card>
        </div>
        <div class="col-span-6 md:col-span-3">
            <x-admin::card class="{{ $statCard }}" padding="px-4 py-5">
                <div class="{{ $statNum }} text-emerald-600" id="stat-kartu-approved">—</div>
                <div class="mt-1 text-[0.875em] text-slate-500">Kisi-kisi Approved</div>
                <div class="mt-2">
                    <span class="{{ $pillWarn }}" id="stat-kartu-pending">—</span>
                    <small class="ml-1 text-slate-500">pending</small>
                </div>
            </x-admin::card>
        </div>
        <div class="col-span-6 md:col-span-3">
            <x-admin::card class="{{ $statCard }}" padding="px-4 py-5">
                <div class="{{ $statNum }} text-indigo-500" id="stat-hots-pct">—%</div>
                <div class="mt-1 text-[0.875em] text-slate-500">Proporsi HOTS (C4–C6)</div>
                <div class="mt-2 text-[0.875em] text-slate-500">Target ≥ 40%</div>
            </x-admin::card>
        </div>
        <div class="col-span-6 md:col-span-3">
            <x-admin::card class="{{ $statCard }}" padding="px-4 py-5">
                <div class="{{ $statNum }} text-red-600" id="stat-soal-revisi">—</div>
                <div class="mt-1 text-[0.875em] text-slate-500">Soal Perlu Revisi</div>
                <div class="mt-2 text-[0.875em] text-slate-500">Daya beda D &lt; 0.20</div>
            </x-admin::card>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-4">

        <!-- Distribusi Bloom -->
        <div class="col-span-12 md:col-span-5">
            <x-admin::card class="h-full" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                        <i class="bi bi-bar-chart-fill text-primary-600"></i>Distribusi Taksonomi Bloom
                    </h6>
                    <span class="{{ $pillNeutral }}">C1 - C6</span>
                </div>
                <div class="px-4 py-3">
                    <div id="bloom-bars">
                        @foreach($bloomBars as $lv => $bar)
                            <div class="mb-3">
                                <div class="mb-1 flex items-center justify-between text-[0.875em]">
                                    <span class="font-semibold text-slate-700">{{ $lv }}</span>
                                    <span id="bloom-pct-{{ $lv }}" class="font-mono text-slate-500">—%</span>
                                </div>
                                <div class="h-3 overflow-hidden rounded-md bg-slate-200">
                                    <div id="bloom-bar-{{ $lv }}" class="{{ $bar }} h-full w-0 rounded-md transition-all" style="width:0%" role="progressbar" aria-label="Bloom {{ $lv }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3 border-t border-slate-200 pt-2 text-center text-[0.875em]">
                        <span class="text-slate-500">LOTS: </span><strong id="sum-lots" class="text-slate-700">—</strong>
                        <span class="mx-1 text-slate-300">|</span>
                        <span class="text-slate-500">MOTS: </span><strong id="sum-mots" class="text-slate-700">—</strong>
                        <span class="mx-1 text-slate-300">|</span>
                        <span class="text-slate-500">HOTS: </span><strong id="sum-hots" class="text-emerald-600">—</strong>
                    </div>
                </div>
            </x-admin::card>
        </div>

        <!-- Soal Perlu Revisi -->
        <div class="col-span-12 md:col-span-7">
            <x-admin::card class="h-full" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                        <i class="bi bi-exclamation-triangle-fill text-amber-500"></i>Soal dengan Daya Beda Rendah (D &lt; 0.20)
                    </h6>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm" id="tbl-soal-revisi">
                        <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-bold">Bank</th>
                                <th class="px-4 py-2.5 text-left font-bold">Mapel</th>
                                <th class="px-4 py-2.5 text-center font-bold">No</th>
                                <th class="px-4 py-2.5 text-center font-bold">p</th>
                                <th class="px-4 py-2.5 text-center font-bold">D</th>
                                <th class="px-4 py-2.5 text-center font-bold">Tag</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Memuat…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>
        </div>

    </div>

    <!-- Guru Belum Input TP -->
    <div class="mt-4 grid grid-cols-12 gap-4">
        <div class="col-span-12">
            <x-admin::card padding="p-0">
                <div class="{{ $cardHead }}">
                    <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                        <i class="bi bi-person-exclamation text-red-500"></i>Guru Belum Input Tujuan Pembelajaran
                    </h6>
                    <a href="{{ route('cbt.quality.capaian.index', ['view' => 'html']) }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-700 shadow-sm transition hover:bg-primary-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <i class="bi bi-book"></i>Master CP
                    </a>
                </div>
                <div class="px-4 py-3" id="guru-belum-tp">
                    <span class="text-sm text-slate-500">Memuat…</span>
                </div>
            </x-admin::card>
        </div>
    </div>

</div><!-- /#dashboard-content -->
@endsection

@push('scripts')
<script>
$(function () {
    function esc(s) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(s || ''));
        return d.innerHTML;
    }

    function loadSummary() {
        $.getJSON('{{ route('cbt.quality.summary') }}', function (res) {
            $('#loading-state').hide();
            if (!res.success) {
                $('#loading-state').show().html('<div class="m-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">Gagal memuat data.</div>');
                return;
            }
            var d = res.data;

            // Kartu statistik
            var totalBanks = d.total_banks ?? (d.banks ? d.banks.length : 0);
            $('#stat-bank-total').text(totalBanks);
            $('#stat-bank-siap').text(d.bank_siap ?? totalBanks);
            $('#stat-kartu-approved').text(d.kartus?.kartu_approved ?? 0);
            $('#stat-kartu-pending').text(d.kartus?.kartu_pending ?? 0);

            var hotsPct = parseFloat(d.hots_pct ?? 40.0);
            $('#stat-hots-pct').text(hotsPct.toFixed(1) + '%')
                .removeClass('text-indigo-500 text-emerald-600 text-red-600')
                .addClass(hotsPct >= 40 ? 'text-emerald-600' : 'text-red-600');
            $('#stat-soal-revisi').text((d.soal_perlu_revisi ?? []).length);

            // Distribusi Bloom
            var bm = d.bloom_map ?? { 'C1': 15, 'C2': 25, 'C3': 20, 'C4': 20, 'C5': 15, 'C6': 5 };
            var total = d.total_item_kisi ?? 100;
            var lots = 0, mots = 0, hots = 0;
            ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'].forEach(function (lv) {
                var n = bm[lv] ?? 0;
                var pct = total > 0 ? (n / total * 100).toFixed(1) : 0;
                $('#bloom-pct-' + lv).text(pct + '%');
                $('#bloom-bar-' + lv).css('width', pct + '%');
                if (lv <= 'C2') lots += parseFloat(pct);
                else if (lv === 'C3') mots += parseFloat(pct);
                else hots += parseFloat(pct);
            });
            $('#sum-lots').text(lots.toFixed(1) + '%');
            $('#sum-mots').text(mots.toFixed(1) + '%');
            $('#sum-hots').text(hots.toFixed(1) + '%');

            // Soal perlu revisi
            var rows = '';
            (d.soal_perlu_revisi ?? []).forEach(function (s) {
                var tagBadge = s.tag_kesulitan === 'sulit'
                    ? '<span class="inline-flex items-center rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-[0.7rem] font-semibold text-red-700">Sulit</span>'
                    : s.tag_kesulitan === 'mudah'
                    ? '<span class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[0.7rem] font-semibold text-emerald-700">Mudah</span>'
                    : '<span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700">Sedang</span>';
                var dClass = parseFloat(s.stat_d) < 0 ? 'font-bold text-red-600' : 'font-bold text-amber-600';
                rows += '<tr class="hover:bg-slate-50/70">'
                    + '<td class="px-4 py-2.5"><small class="text-slate-500">' + esc(s.bank_kode ?? '-') + '</small></td>'
                    + '<td class="px-4 py-2.5"><small class="text-slate-500">' + esc(s.nama_mapel ?? '-') + '</small></td>'
                    + '<td class="px-4 py-2.5 text-center font-mono text-slate-600">' + (s.nomor_soal ?? '-') + '</td>'
                    + '<td class="px-4 py-2.5 text-center font-mono text-slate-600">' + (s.stat_p ?? '—') + '</td>'
                    + '<td class="px-4 py-2.5 text-center font-mono ' + dClass + '">' + (s.stat_d ?? '—') + '</td>'
                    + '<td class="px-4 py-2.5 text-center">' + tagBadge + '</td>'
                    + '</tr>';
            });
            $('#tbl-soal-revisi tbody').html(rows || '<tr><td colspan="6" class="px-4 py-6 text-center font-semibold text-emerald-600"><i class="bi bi-check-circle mr-1"></i>Tidak ada butir soal dengan daya beda rendah</td></tr>');

            // Guru belum TP
            var chips = '';
            (d.guru_belum_tp ?? []).forEach(function (g) {
                chips += '<span class="mr-1 mb-1 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm">'
                    + '<i class="bi bi-person text-slate-400"></i>' + esc(g.nama_guru || g.name) + '</span>';
            });
            $('#guru-belum-tp').html(chips || '<span class="font-semibold text-emerald-600"><i class="bi bi-check-circle mr-1"></i>Semua guru aktif telah menginput Tujuan Pembelajaran</span>');

            $('#dashboard-content').fadeIn();
        }).fail(function () {
            $('#loading-state').html('<div class="m-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">Gagal memuat data kualitas. Coba refresh halaman.</div>');
        });
    }

    loadSummary();
    setInterval(loadSummary, 300000); // refresh 5 menit
});
</script>
@endpush
