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
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs">
        <span class="font-bold uppercase tracking-wider text-ink-muted"><i class="ri ri-flow-chart mr-1" aria-hidden="true"></i>Alur Kurikulum</span>
        @foreach($alurTahap as $t)
            <a href="{{ route('cbt.guru.kurikulum.index', $alurParams ?? []) }}"
               class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface-muted px-2.5 py-1 font-semibold text-ink transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700"
               title="{{ $t['nama'] }}: {{ $t['ringkas'] }}">
                <span class="h-2 w-2 rounded-full {{ $dotTone[$t['status']] ?? 'bg-slate-300' }}"></span>
                <span>{{ $t['label'] }}</span>
                <span class="max-w-[180px] truncate font-normal text-ink-muted">{{ $t['ringkas'] }}</span>
            </a>
            @unless($loop->last)
                <i class="ri ri-arrow-right-s-line text-ink-muted" aria-hidden="true"></i>
            @endunless
        @endforeach
        <a href="{{ route('cbt.guru.kurikulum.index', $alurParams ?? []) }}" class="ml-auto font-semibold text-primary hover:underline">
            Detail &rarr;
        </a>
    </div>
</div>
@endif
