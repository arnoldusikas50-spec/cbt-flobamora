{{--
    Indikator tahap alur CP → TP → ATP → Sebaran untuk halaman lain.
    Ekspektasi:
      $alurTahap  : array tahap dari AlurKurikulumService::untuk()['tahap']
      $alurParams : parameter query scope (mapel_id, tingkat, semester, tahun_id, fase, id_guru)
    Kosongkan $alurTahap untuk menyembunyikan strip ini.
--}}
@if(!empty($alurTahap))
@php
    $dotTone = [
        'selesai' => 'bg-emerald-500',
        'parsial' => 'bg-sky-500',
        'proses' => 'bg-amber-500',
        'belum' => 'bg-slate-400',
        'kosong' => 'bg-slate-300',
    ];
@endphp
<div class="rounded-card border border-line bg-surface px-4 py-3 shadow-card">
    @php
        $tpRouteParams = array_filter([
            'id_guru' => $alurParams['id_guru'] ?? null,
            'mapel_id' => $alurParams['mapel_id'] ?? null,
            'tingkat' => $alurParams['tingkat'] ?? null,
            'semester' => $alurParams['semester_id'] ?? $alurParams['semester'] ?? null,
        ]);
        $sebaranRouteParams = array_filter([
            'mapel_id' => $alurParams['mapel_id'] ?? null,
            'tingkat' => $alurParams['tingkat'] ?? null,
            'fase' => $alurParams['fase'] ?? null,
        ]);
        $cpRouteParams = array_filter([
            'mapel_id' => $alurParams['mapel_id'] ?? null,
            'fase' => $alurParams['fase'] ?? null,
        ]);
        $atpRouteParams = array_filter([
            'id_guru' => $alurParams['id_guru'] ?? null,
            'mapel_id' => $alurParams['mapel_id'] ?? null,
            'tingkat' => $alurParams['tingkat'] ?? null,
            'tahun_id' => $alurParams['tahun_id'] ?? null,
        ]);
        $stepAktif = match (true) {
            request()->routeIs('cbt.quality.capaian.*') => 'cp',
            request()->routeIs('cbt.guru.tujuan.*') => 'tp',
            request()->routeIs('cbt.guru.atp.*') => 'atp',
            request()->routeIs('cbt.guru.sebaran.*') => 'sebaran',
            default => null,
        };
        $canManageCp = auth()->user()?->hasRole(['admin', 'panitia']);
        $stepLinks = [
            'cp' => $canManageCp ? route('cbt.quality.capaian.index', $cpRouteParams) : route('cbt.guru.kurikulum.index', $alurParams ?? []),
            'tp' => route('cbt.guru.tujuan.index', $tpRouteParams),
            'atp' => route('cbt.guru.atp.index', $atpRouteParams),
            'sebaran' => route('cbt.guru.sebaran.index', $sebaranRouteParams),
        ];
    @endphp
    <div class="flex flex-nowrap items-center gap-x-2.5 overflow-x-auto pb-0.5 text-xs lg:flex-wrap lg:overflow-visible" aria-label="Tahap alur kurikulum">
        <span class="shrink-0 font-bold uppercase tracking-wider whitespace-nowrap text-ink-muted"><i class="ri ri-flow-chart mr-1" aria-hidden="true"></i>Alur Kurikulum</span>
        @foreach($alurTahap as $t)
            @php
                $tahapHref = $stepLinks[$t['key'] ?? ''] ?? route('cbt.guru.kurikulum.index', $alurParams ?? []);
                $isAktif = ($t['key'] ?? null) === $stepAktif;
            @endphp
            <a href="{{ $tahapHref }}" @if($isAktif) aria-current="page" @endif
               class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 font-semibold whitespace-nowrap transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 {{ $isAktif ? 'border-primary-500 bg-primary-50 text-primary-700 ring-1 ring-primary-300' : 'border-line bg-surface-muted text-ink' }}"
               title="{{ $t['nama'] }}: {{ $t['ringkas'] }}">
                <span class="h-2 w-2 shrink-0 rounded-full {{ $dotTone[$t['status']] ?? 'bg-slate-300' }}"></span>
                <span>{{ $t['label'] }}</span>
                @if($isAktif)<span class="sr-only">(halaman saat ini)</span>@endif
                <span class="hidden max-w-[180px] truncate font-normal text-ink-muted md:inline">{{ $t['ringkas'] }}</span>
            </a>
            @unless($loop->last)
                <i class="ri ri-arrow-right-s-line shrink-0 text-ink-muted" aria-hidden="true"></i>
            @endunless
        @endforeach
        <div class="ml-auto flex shrink-0 flex-wrap items-center gap-2 whitespace-nowrap">
            @if(!empty($tpRouteParams['mapel_id']))
                <a href="{{ route('cbt.guru.kurikulum.studio.export_excel', $alurParams ?? []) }}"
                   class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 transition hover:bg-emerald-100"
                   title="Unduh Paket Perangkat Ajar Lengkap (.xlsx 8-Sheet)">
                    <i class="ri ri-file-excel-2-line"></i>Paket Excel (8-Sheet)
                </a>
            @endif
            <a href="{{ route('cbt.guru.modul_ajar.index', array_filter(['mapel_id' => $alurParams['mapel_id'] ?? null, 'tingkat' => $alurParams['tingkat'] ?? null])) }}"
               class="inline-flex items-center gap-1 font-semibold text-indigo-600 hover:underline">
                <i class="ri ri-book-2-line"></i>Modul Ajar
            </a>
            <a href="{{ route('cbt.guru.kurikulum.index', $alurParams ?? []) }}" class="font-semibold text-primary hover:underline">
                Studio 6-Tab &rarr;
            </a>
        </div>
    </div>
</div>
@endif
