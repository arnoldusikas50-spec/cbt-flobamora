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
@endphp

        <!-- Metrik -->
        <div class="grid grid-cols-12 gap-4 mb-4">
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-primary">{{ count($audit) }}</div>
                        <div class="text-muted text-[0.875em]">Baris Riwayat</div>
                    </div>
                </div>
            </div>
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold text-info">{{ count($statistik_assessor) }}</div>
                        <div class="text-muted text-[0.875em]">Penilai Terlibat</div>
                    </div>
                </div>
            </div>
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm text-center h-full">
                    <div class="card-body py-3">
                        <div class="text-[2rem] font-bold {{ count($anomali) > 0 ? 'text-danger' : 'text-success' }}">{{ count($anomali) }}</div>
                        <div class="text-muted text-[0.875em]">Selisih &gt; {{ $ambang_anomali }} poin</div>
                    </div>
                </div>
            </div>
            <div class="md:col-span-3 col-span-6">
                <div class="card border-0 shadow-sm h-full">
                    <div class="card-body py-3">
                        <form method="GET" action="{{ route('cbt.praktik.audit.index', $praktik->id) }}" class="flex gap-2 items-end flex-wrap">
                            <input type="hidden" name="view" value="html">
                            <div>
                                <label class="form-label text-xs text-muted uppercase font-bold mb-1" for="filter_tipe">Tipe aksi</label>
                                <select name="tipe_aksi" id="filter_tipe" class="form-select form-select-sm">
                                    <option value="">Semua aksi</option>
                                    @foreach(\App\Services\PraktikAuditService::TIPE_AKSI as $tipe)
                                        <option value="{{ $tipe }}" @selected($tipeAksi === $tipe)>{{ ucfirst($tipe) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label text-xs text-muted uppercase font-bold mb-1" for="filter_limit">Batas baris</label>
                                <input type="number" name="limit" id="filter_limit" min="1" max="{{ \App\Services\PraktikAuditService::MAX_LIMIT }}"
                                    value="{{ $limit }}" class="form-control form-control-sm" style="width: 90px">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if(count($anomali) > 0)
        <!-- Anomali -->
        <div class="card border-0 shadow-sm mb-4 border-start border-4 border-danger">
            <div class="card-header bg-light border-b py-3">
                <h6 class="card-title font-bold text-dark mb-0">
                    <i class="bi bi-exclamation-triangle text-danger me-1"></i>
                    Perubahan nilai di atas ambang {{ $ambang_anomali }} poin
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Siswa</th>
                                <th>Penilai</th>
                                <th>Aksi</th>
                                <th class="text-center">Lama</th>
                                <th class="text-center">Baru</th>
                                <th class="text-center">Selisih</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($anomali as $a)
                            <tr>
                                <td class="text-muted">{{ $a['waktu'] ?? '-' }}</td>
                                <td class="font-semibold text-slate-800">{{ $a['nama_siswa'] }} <span class="text-muted">({{ $a['nis'] }})</span></td>
                                <td>{{ $a['penilai'] }}</td>
                                <td><span class="badge bg-secondary">{{ $a['aksi'] }}</span></td>
                                <td class="text-center">{{ $a['nilai_lama'] === null ? '—' : number_format($a['nilai_lama'], 1) }}</td>
                                <td class="text-center">{{ $a['nilai_baru'] === null ? '—' : number_format($a['nilai_baru'], 1) }}</td>
                                <td class="text-center font-bold text-danger">
                                    <span class="badge bg-danger">{{ $a['arah'] === 'naik' ? '▲' : '▼' }} {{ number_format(abs($a['selisih'] ?? 0), 1) }}</span>
                                    @if($a['persen_selisih'] !== null)
                                        <span class="text-muted">({{ number_format($a['persen_selisih'], 1) }}%)</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $a['alasan'] ?: '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-12 gap-4">
            <!-- Statistik per penilai -->
            <div class="lg:col-span-4 col-span-12">
                <div class="card border-0 shadow-sm h-full">
                    <div class="card-header bg-light border-b py-3">
                        <h6 class="card-title font-bold text-dark mb-0">
                            <i class="bi bi-person-lines-fill text-primary me-1"></i> Rekap per Penilai
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Penilai</th>
                                        <th class="text-center">Perubahan</th>
                                        <th class="text-center">Siswa</th>
                                        <th class="text-center">Terakhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($statistik_assessor as $s)
                                    <tr>
                                        <td>
                                            <div class="font-semibold text-slate-800">{{ $s['penilai'] }}</div>
                                            <div class="text-muted">
                                                buat {{ $s['total_create'] }} · ubah {{ $s['total_update'] }} · verifikasi {{ $s['total_verify'] }}
                                            </div>
                                        </td>
                                        <td class="text-center font-bold">{{ $s['total_perubahan'] }}</td>
                                        <td class="text-center">{{ $s['total_siswa'] }}</td>
                                        <td class="text-center text-muted">{{ $s['terakhir_aktif'] ?? '-' }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada perubahan nilai tercatat.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trail lengkap -->
            <div class="lg:col-span-8 col-span-12">
                <div class="card border-0 shadow-sm h-full">
                    <div class="card-header bg-light border-b py-3 flex flex-wrap justify-between items-center gap-2">
                        <h6 class="card-title font-bold text-dark mb-0">
                            <i class="bi bi-list-ul text-primary me-1"></i> Riwayat Perubahan Nilai
                            @if($tipeAksi) <span class="badge bg-primary">{{ $tipeAksi }}</span> @endif
                        </h6>
                        <a href="{{ route('cbt.praktik.hasil.index', $tautanDasar) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Penilaian
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Siswa</th>
                                        <th>Penilai</th>
                                        <th class="text-center">Aksi</th>
                                        <th class="text-center">Perubahan</th>
                                        <th>Alasan / IP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($audit as $a)
                                    <tr>
                                        <td class="text-muted">{{ $a['waktu'] ?? '-' }}</td>
                                        <td>
                                            <div class="font-semibold text-slate-800">{{ $a['nama_siswa'] }}</div>
                                            <div class="text-muted">{{ $a['nis'] }}</div>
                                        </td>
                                        <td>{{ $a['penilai'] }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $a['aksi'] }}</span>
                                            <div class="text-muted">{{ $a['field'] }}</div>
                                        </td>
                                        <td class="text-center">
                                            <span class="font-mono">{{ $a['nilai_lama'] === null ? '—' : number_format($a['nilai_lama'], 1) }}</span>
                                            <i class="bi bi-arrow-right text-muted mx-1"></i>
                                            <span class="font-mono font-bold">{{ $a['nilai_baru'] === null ? '—' : number_format($a['nilai_baru'], 1) }}</span>
                                            @if($a['selisih'] !== null)
                                                <div class="text-muted {{ abs($a['selisih']) > $ambang_anomali ? 'text-danger font-bold' : '' }}">
                                                    Δ {{ $a['selisih'] > 0 ? '+' : '' }}{{ number_format($a['selisih'], 1) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-muted">
                                            {{ $a['alasan'] ?: '-' }}
                                            @if($a['ip_address'])
                                                <div>{{ $a['ip_address'] }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">
                                            <i class="bi bi-inbox text-[2.5rem] block mb-2 text-slate-300"></i>
                                            {{ $tipeAksi ? 'Tidak ada perubahan bertipe "' . $tipeAksi . '" pada ujian praktik ini.' : 'Belum ada perubahan nilai yang tercatat pada ujian praktik ini.' }}
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
@endsection
