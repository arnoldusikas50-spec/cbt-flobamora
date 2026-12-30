@extends('layouts.cbt_admin')

@section('title')Laporan Survei — {{ $schedule->title }}@endsection
@section('page-title')Laporan Hasil Survei Karakter &amp; Sulingjar@endsection
@section('page-icon', 'ri-bar-chart-grouped-line')
@section('page-subtitle')
    Jadwal: {{ $schedule->title }} &bull; Pemetaan reflektif agregat (bukan nilai kelulusan / KKM)
@endsection

@section('content')
<div class="fade-in-up space-y-5">

    {{-- Toolbar Filter Kelas & Ekspor PDF --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
        <form method="GET" action="{{ route('cbt.admin.jadwal.laporan_survei', $schedule->id) }}" class="flex flex-wrap items-center gap-2">
            <label for="filter-kelas" class="text-xs font-semibold text-ink-strong">Filter Kelas:</label>
            <select id="filter-kelas" name="classroom_id" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong">
                <option value="">Semua Kelas / Sekolah</option>
                @foreach ($classrooms ?? [] as $cls)
                    <option value="{{ $cls->id }}" {{ (int) ($selectedClassroomId ?? 0) === (int) $cls->id ? 'selected' : '' }}>
                        {{ $cls->name }}
                    </option>
                @endforeach
            </select>
            @if(!empty($selectedClassroomId))
                <a href="{{ route('cbt.admin.jadwal.laporan_survei', $schedule->id) }}"
                   class="inline-flex h-9 items-center gap-1 rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink-muted hover:bg-surface-muted">
                    <i class="ri-close-line"></i> Reset
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            @if (!empty($laporan))
                <a href="{{ route('cbt.admin.jadwal.laporan_survei', array_filter(['id' => $schedule->id, 'classroom_id' => $selectedClassroomId, 'export' => 'excel'])) }}"
                   style="background-color: #0284c7;"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-bold text-white shadow-xs transition hover:opacity-90 no-underline">
                    <i class="ri-file-excel-2-line text-sm"></i> Export Excel
                </a>
                <a href="{{ route('cbt.admin.jadwal.laporan_survei', array_filter(['id' => $schedule->id, 'classroom_id' => $selectedClassroomId, 'export' => 'pdf'])) }}"
                   style="background-color: #059669;"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-bold text-white shadow-xs transition hover:opacity-90 no-underline">
                    <i class="ri-file-pdf-2-line text-sm"></i> Cetak PDF
                </a>
            @endif
            <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.admin.jadwal') }}">
                Kembali ke Jadwal
            </x-admin::button>
        </div>
    </div>

    @if (empty($laporan))
        <x-admin::card>
            <div class="py-12 text-center text-sm text-ink-muted">
                <i class="ri-survey-line mb-2 block text-4xl text-ink-muted/40"></i>
                Jadwal ini belum memiliki instrumen <strong>Survei Karakter</strong> atau <strong>Sulingjar</strong> yang terintegrasi.
                <div class="mt-3">
                    <x-admin::button variant="primary" size="sm" href="{{ route('cbt.admin.jadwal.edit', $schedule->id) }}">
                        Tambahkan Survei di Form Jadwal
                    </x-admin::button>
                </div>
            </div>
        </x-admin::card>
    @endif

    @foreach ($laporan as $rep)
        @php
            $katUmum = $rep['kategori_keseluruhan'] ?? ['label' => '-', 'warna' => 'sky'];
            $warnaUmum = match($katUmum['warna'] ?? 'sky') {
                'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                'amber' => 'border-amber-200 bg-amber-50 text-amber-800',
                'rose' => 'border-rose-200 bg-rose-50 text-rose-800',
                default => 'border-sky-200 bg-sky-50 text-sky-800',
            };
        @endphp

        <x-admin::card :title="$rep['bank']['code'] . ' — ' . $rep['bank']['label']" icon="ri ri-pie-chart-2-line">
            <x-slot:actions>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-500/20">
                    <i class="ri-user-follow-line"></i> {{ $rep['total_responden'] }} Responden
                </span>
            </x-slot:actions>

            {{-- 4 KPI Ringkasan --}}
            <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-xl border border-line bg-surface-muted/40 p-3.5">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Responden Mengisi</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold tabular-nums text-ink-strong">
                        {{ $rep['total_responden'] }}
                        <span class="text-xs font-medium text-ink-muted">/ {{ $rep['total_peserta'] }}</span>
                    </div>
                </div>
                <div class="rounded-xl border border-line bg-surface-muted/40 p-3.5">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Partisipasi</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold tabular-nums text-primary-600">
                        {{ number_format($rep['partisipasi_persen'], 1) }}%
                    </div>
                </div>
                <div class="rounded-xl border border-line bg-surface-muted/40 p-3.5">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Indeks Rata-rata</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold tabular-nums text-ink-strong">
                        {{ $rep['total_responden'] > 0 ? number_format($rep['rata_keseluruhan'], 2) : '-' }}
                        <span class="text-xs font-medium text-ink-muted">/ 4.00</span>
                    </div>
                </div>
                <div class="rounded-xl border p-3.5 {{ $warnaUmum }}">
                    <div class="text-[11px] font-bold uppercase tracking-wide opacity-80">Kategori Profil</div>
                    <div class="mt-1 text-sm font-extrabold leading-snug">
                        {{ $rep['total_responden'] > 0 ? $katUmum['label'] : 'Belum Ada Data' }}
                    </div>
                </div>
            </div>

            @if (count($rep['dimensi']) > 0)
                <div class="mb-5 grid grid-cols-1 gap-4 lg:grid-cols-12">
                    {{-- Grafik ApexCharts --}}
                    <div class="rounded-xl border border-line bg-surface p-4 lg:col-span-6">
                        <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-ink-muted">
                            Grafik Profil per Dimensi (Skala 1.00 – 4.00)
                        </h4>
                        <div id="chart-survei-{{ $rep['bank']['id'] }}" class="min-h-[280px]"></div>
                    </div>

                    {{-- Kartu Skor per Dimensi --}}
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:col-span-6 content-start">
                        @foreach ($rep['dimensi'] as $dim)
                            @php
                                $warna = $dim['kategori']['warna'] ?? 'sky';
                                $bgMap = [
                                    'emerald' => 'border-emerald-200 bg-emerald-50/80 text-emerald-900',
                                    'sky' => 'border-sky-200 bg-sky-50/80 text-sky-900',
                                    'amber' => 'border-amber-200 bg-amber-50/80 text-amber-900',
                                    'rose' => 'border-rose-200 bg-rose-50/80 text-rose-900',
                                ];
                                $barPct = min(100, max(0, ($dim['rata_rata'] / 4) * 100));
                            @endphp
                            <div class="rounded-xl border p-3 {{ $bgMap[$warna] ?? $bgMap['sky'] }}">
                                <div class="line-clamp-1 text-[11px] font-bold" title="{{ $dim['nama'] }}">{{ $dim['nama'] }}</div>
                                <div class="mt-1 flex items-baseline justify-between gap-2">
                                    <span class="font-mono text-xl font-extrabold tabular-nums">{{ $dim['jumlah_jawaban'] > 0 ? number_format($dim['rata_rata'], 2) : '-' }}</span>
                                    <span class="text-[10px] font-semibold opacity-75">{{ $dim['jumlah_butir'] }} butir</span>
                                </div>
                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-black/10">
                                    <div class="h-full rounded-full bg-current opacity-60" style="width: {{ $barPct }}%"></div>
                                </div>
                                <div class="mt-1 text-[10px] font-semibold opacity-85">{{ $dim['jumlah_jawaban'] > 0 ? $dim['kategori']['label'] : 'Belum ada jawaban' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (!empty($rep['indikator_ya_tidak']))
                <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50/40 p-4">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-sky-900">
                            <i class="ri-checkbox-multiple-line me-1"></i>Indikator Faktual (Persentase Ya / Tidak)
                        </h4>
                        <span class="rounded-full bg-white px-2.5 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-200">
                            Terpisah dari rata-rata indeks 1.00–4.00
                        </span>
                    </div>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($rep['indikator_ya_tidak'] as $yt)
                            <div class="rounded-lg border border-sky-100 bg-white p-3">
                                <div class="mb-1 flex items-center justify-between gap-2 text-[10px]">
                                    <span class="rounded bg-surface-muted px-1.5 py-0.5 font-semibold text-ink-strong">{{ $yt['dimensi_label'] }}</span>
                                    <span class="font-mono font-bold text-emerald-700">
                                        {{ $yt['total_jawaban'] > 0 ? number_format($yt['persen_ya'], 1) . '% Ya' : 'Belum ada data' }}
                                    </span>
                                </div>
                                <p class="text-xs font-medium text-ink-strong">{{ strip_tags($yt['content']) }}</p>
                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-rose-100">
                                    <div class="h-full rounded-full" style="width: {{ $yt['persen_ya'] }}%; background-color: #059669;"></div>
                                </div>
                                <div class="mt-1 flex justify-between text-[10px] text-ink-muted">
                                    <span>Ya: <strong>{{ number_format($yt['persen_ya'], 1) }}%</strong></span>
                                    <span>Tidak: <strong>{{ number_format($yt['persen_tidak'], 1) }}%</strong></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Tabel Rincian Pernyataan + Bar Distribusi --}}
            <div class="overflow-x-auto rounded-xl border border-line">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-left text-[11px] uppercase tracking-wider text-ink-muted">
                            <th class="w-12 px-3 py-2.5 text-center">No</th>
                            <th class="w-44 px-3 py-2.5">Dimensi</th>
                            <th class="px-3 py-2.5">Pernyataan</th>
                            <th class="w-20 px-3 py-2.5 text-center">Indeks</th>
                            <th class="w-72 px-3 py-2.5">Distribusi Jawaban</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($rep['butir'] as $b)
                            <tr class="align-top hover:bg-surface-muted/40">
                                <td class="px-3 py-3 text-center font-mono font-bold text-ink-strong">{{ $b['number'] }}</td>
                                <td class="px-3 py-3">
                                    <span class="inline-block rounded bg-surface-muted px-2 py-0.5 text-[11px] font-medium text-ink-strong">{{ $b['dimensi_label'] }}</span>
                                    @if ($b['arah'] === 'negatif')
                                        <span class="mt-1 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">Reverse</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 leading-relaxed text-ink-strong">{{ strip_tags($b['content']) }}</td>
                                <td class="px-3 py-3 text-center font-mono text-sm font-extrabold tabular-nums text-ink-strong">
                                    @if (!empty($b['is_ya_tidak']))
                                        <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200">
                                            {{ $b['total_jawaban'] > 0 ? number_format($b['persen_ya'], 1) . '% Ya' : '-' }}
                                        </span>
                                    @else
                                        {{ $b['total_jawaban'] > 0 ? number_format($b['rata_rata'], 2) : '-' }}
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="space-y-1.5">
                                        @foreach ($b['opsi'] as $op)
                                            <div>
                                                <div class="flex items-center justify-between text-[10px]">
                                                    <span class="truncate pr-2 text-ink-muted">{{ $op['label'] }}</span>
                                                    <span class="shrink-0 font-mono font-bold text-ink-strong">{{ $op['persen'] }}% ({{ $op['jumlah'] }})</span>
                                                </div>
                                                <div class="mt-0.5 h-1.5 w-full overflow-hidden rounded-full bg-surface-muted">
                                                    <div class="h-full rounded-full" style="width: {{ $op['persen'] }}%; background-color: #059669;"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-3 text-[11px] text-ink-muted">
                <i class="ri-information-line"></i> Catatan: Indeks 1.00–4.00 dihitung dengan <em>reverse coding</em> otomatis untuk pernyataan berarah negatif. Hasil digunakan untuk pemetaan karakter dan evaluasi lingkungan belajar, bukan penentuan kelulusan.
            </p>
        </x-admin::card>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') return;
    @foreach ($laporan as $rep)
        @if (count($rep['dimensi']) > 0)
        (function () {
            const el = document.getElementById('chart-survei-{{ $rep['bank']['id'] }}');
            if (!el) return;
            const labels = @json(array_column($rep['dimensi'], 'nama'));
            const values = @json(array_column($rep['dimensi'], 'rata_rata'));
            const isRadar = @json($rep['bank']['kategori'] === 'survei_karakter' && count($rep['dimensi']) >= 3);
            new ApexCharts(el, {
                chart: { type: isRadar ? 'radar' : 'bar', height: 290, toolbar: { show: false } },
                series: [{ name: 'Indeks Rata-rata', data: values }],
                xaxis: { categories: labels },
                yaxis: { min: 0, max: 4, tickAmount: 4 },
                colors: ['#059669'],
                stroke: { width: isRadar ? 2 : 0 },
                fill: { opacity: isRadar ? 0.25 : 1 },
                plotOptions: isRadar ? {} : { bar: { borderRadius: 6, horizontal: true, barHeight: '58%' } },
                dataLabels: { enabled: !isRadar, formatter: v => Number(v).toFixed(2) },
                tooltip: { y: { formatter: v => Number(v).toFixed(2) + ' / 4.00' } }
            }).render();
        })();
        @endif
    @endforeach
});
</script>
@endpush
