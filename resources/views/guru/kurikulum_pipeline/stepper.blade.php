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
        'belum' => 'bg-slate-300',
        'kosong' => 'bg-slate-300',
    ];
@endphp
<div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-[11px]">
        <span class="font-bold uppercase tracking-wide text-slate-400"><i class="ri-flow-chart mr-1"></i>Alur Kurikulum</span>
        @foreach($alurTahap as $t)
            <a href="{{ route('cbt.guru.kurikulum.index', $alurParams ?? []) }}"
               class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700"
               title="{{ $t['nama'] }}: {{ $t['ringkas'] }}">
                <span class="h-2 w-2 rounded-full {{ $dotTone[$t['status']] ?? 'bg-slate-300' }}"></span>
                <span>{{ $t['label'] }}</span>
                <span class="max-w-[180px] truncate font-normal text-slate-400">{{ $t['ringkas'] }}</span>
            </a>
            @unless($loop->last)
                <i class="ri-arrow-right-s-line text-slate-300"></i>
            @endunless
        @endforeach
        <a href="{{ route('cbt.guru.kurikulum.index', $alurParams ?? []) }}" class="ml-auto font-semibold text-primary-600 hover:underline">
            Detail &rarr;
        </a>
    </div>
</div>
@endif
