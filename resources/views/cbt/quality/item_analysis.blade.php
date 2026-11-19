@extends('layouts.cbt_admin')

@section('title', 'Item Analysis Bank Soal')
@section('page-title', 'Item Analysis Butir Soal')
@section('page-icon', 'bi-graph-up-arrow')
@section('page-subtitle')
    Indeks Kesulitan (p) &bull; Daya Beda (D) &bull; Tag Empiris
@endsection

@section('page-actions')
    <a href="{{ route('cbt.quality.summary', ['view' => 'html']) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
@endsection

@section('content')
        <!-- Info bank / jadwal -->
        <div class="card border-0 shadow-sm mb-4" id="card-bank-info">
            <div class="card-body py-3">
                <div class="grid grid-cols-12 gap-4 items-center md:flex md:flex-wrap">
                    <div class="md:basis-[41.67%]">
                        <h6 class="mb-1 font-bold" id="bank-nama-mapel">{{ $schedule->title ?? 'Jadwal Analisis' }}</h6>
                        <small class="text-muted" id="bank-kode">Bank: {{ $schedule->questionBank?->code ?? '-' }} - {{ $schedule->questionBank?->name ?? '-' }}</small>
                    </div>
                    <div class="col-span-6 text-center">
                        <div class="font-bold text-xl text-primary">{{ count($result['items'] ?? []) }}</div>
                        <div class="text-muted" style="font-size:.75rem">Total Butir Soal</div>
                    </div>
                    <div class="col-span-6 text-center">
                        <div class="font-bold text-xl text-success">{{ $result['total_students'] ?? 0 }}</div>
                        <div class="text-muted" style="font-size:.75rem">Peserta Dianalisis</div>
                    </div>
                    <div class="col-span-6 text-center">
                        @php
                            $avgP = count($result['items'] ?? []) > 0
                                ? round(array_sum(array_column($result['items'], 'tingkat_kesukaran.index')) / count($result['items']), 3)
                                : 0;
                        @endphp
                        <div class="font-bold text-xl">{{ $avgP }}</div>
                        <div class="text-muted" style="font-size:.75rem">Rerata p</div>
                    </div>
                    <div class="col-span-6 text-center">
                        @php
                            $avgD = count($result['items'] ?? []) > 0
                                ? round(array_sum(array_column($result['items'], 'daya_beda.index')) / count($result['items']), 3)
                                : 0;
                        @endphp
                        <div class="font-bold text-xl">{{ $avgD }}</div>
                        <div class="text-muted" style="font-size:.75rem">Rerata D</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel butir soal -->
        <div class="card border-0 shadow-sm" id="card-soal-table">
            <div class="card-header bg-transparent border-0 flex justify-between items-center">
                <h6 class="mb-0 font-bold"><i class="bi bi-table me-2 text-primary"></i>Statistik Parameter Butir Soal</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="tbl-soal">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="text-center" style="width:50px">No</th>
                                <th class="text-center" style="width:70px">Jenis</th>
                                <th>Cuplikan Butir Soal</th>
                                <th class="text-center" style="width:80px">
                                    p <i class="bi bi-info-circle text-muted" title="Indeks Kesulitan: 0=sulit, 1=mudah. Ideal: 0.30-0.70"></i>
                                </th>
                                <th class="text-center" style="width:80px">
                                    D <i class="bi bi-info-circle text-muted" title="Daya Beda: <0.20=jelek, 0.20-0.39=cukup, >=0.40=baik"></i>
                                </th>
                                <th class="text-center" style="width:110px">Tag Kesulitan</th>
                                <th class="text-center" style="width:120px">Kualitas Daya Beda</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-soal">
                            @forelse($result['items'] ?? [] as $item)
                            @php
                                $tk = $item['tingkat_kesukaran'] ?? [];
                                $db = $item['daya_beda'] ?? [];
                                $pVal = isset($tk['index']) ? number_format($tk['index'], 3) : '—';
                                $dVal = isset($db['index']) ? number_format($db['index'], 3) : '—';

                                $pClass = 'text-warning font-bold';
                                if (($tk['category'] ?? '') === 'Mudah') $pClass = 'text-success font-bold';
                                elseif (($tk['category'] ?? '') === 'Sukar') $pClass = 'text-danger font-bold';

                                $dClass = 'text-info font-bold';
                                if (($db['category'] ?? '') === 'Sangat Baik' || ($db['category'] ?? '') === 'Baik') $dClass = 'text-success font-bold';
                                elseif (($db['category'] ?? '') === 'Jelek / Revisi') $dClass = 'text-danger font-bold';
                            @endphp
                            <tr>
                                <td class="text-center text-muted text-[0.875em] font-bold">{{ $item['number'] }}</td>
                                <td class="text-center"><span class="badge bg-secondary">{{ strtoupper($item['type'] ?? 'PG') }}</span></td>
                                <td class="text-[0.875em] text-muted" style="max-width:300px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis">
                                    {{ Str::limit(strip_tags($item['content'] ?? ''), 90) }}
                                </td>
                                <td class="text-center {{ $pClass }}">{{ $pVal }}</td>
                                <td class="text-center {{ $dClass }}">{{ $dVal }}</td>
                                <td class="text-center">
                                    @if(($tk['category'] ?? '') === 'Mudah')
                                        <span class="badge bg-success">Mudah</span>
                                    @elseif(($tk['category'] ?? '') === 'Sukar')
                                        <span class="badge bg-danger">Sukar</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Sedang</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if(in_array($db['category'] ?? '', ['Sangat Baik', 'Baik']))
                                        <span class="badge bg-success">{{ $db['category'] }}</span>
                                    @elseif(($db['category'] ?? '') === 'Cukup')
                                        <span class="badge bg-info text-dark">Cukup</span>
                                    @else
                                        <span class="badge bg-danger">{{ $db['category'] ?? 'Perlu Revisi' }}</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-info-circle text-[1.75rem] block mb-1 text-slate-300"></i>
                                    Belum ada data butir soal untuk jadwal ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Legenda Klasifikasi -->
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body py-2">
                <div class="flex flex-wrap gap-4 text-[0.875em]">
                    <div>
                        <strong>Indeks Kesulitan (p):</strong>
                        <span class="badge bg-success ms-1">p ≥ 0.70 Mudah</span>
                        <span class="badge bg-warning text-dark ms-1">0.30 ≤ p &lt; 0.70 Sedang</span>
                        <span class="badge bg-danger ms-1">p &lt; 0.30 Sukar</span>
                    </div>
                    <div>
                        <strong>Daya Beda (D):</strong>
                        <span class="badge bg-success ms-1">D ≥ 0.40 Baik</span>
                        <span class="badge bg-info ms-1">0.20 ≤ D &lt; 0.40 Cukup</span>
                        <span class="badge bg-danger ms-1">D &lt; 0.20 Perlu Revisi</span>
                    </div>
                </div>
            </div>
        </div>
@endsection
