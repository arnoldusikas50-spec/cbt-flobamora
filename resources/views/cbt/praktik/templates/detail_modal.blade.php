@if (!isset($template) || !$template)
    <div class="rounded-lg border border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/30 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
        Data template rubrik tidak ditemukan.
    </div>
@else
    @php
        $items = collect($template->items ?? []);
    @endphp

    <div class="mb-4">
        <h5 class="mb-1 text-base font-bold text-ink-strong">{{ $template->nama_template }}</h5>
        <p class="mb-3 text-xs text-ink-muted">{{ $template->deskripsi ?: 'Tidak ada deskripsi' }}</p>

        <div class="flex flex-wrap gap-2">
            <x-admin::badge variant="secondary" icon="ri-price-tag-3-line">{{ strtoupper($template->jenis_praktik) }}</x-admin::badge>
            @if ($template->is_public)
                <x-admin::badge variant="success" icon="ri-global-line">Publik</x-admin::badge>
            @else
                <x-admin::badge variant="secondary" icon="ri-lock-line">Privat</x-admin::badge>
            @endif
            <x-admin::badge variant="info" icon="ri-checkbox-multiple-line">{{ $items->count() }} Kriteria</x-admin::badge>
        </div>
    </div>

    <h6 class="mb-3 border-b border-line pb-2 text-xs font-bold uppercase tracking-wider text-ink-muted">
        <i class="ri ri-star-smile-line mr-1.5 text-amber-500"></i>Kriteria Penilaian
    </h6>

    @if ($items->isEmpty())
        <x-admin::empty-state icon="ri-inbox-line" title="Belum Ada Kriteria" text="Belum ada kriteria penilaian pada template ini." size="sm" />
    @else
        <div class="space-y-2.5">
            @foreach ($items as $item)
                <div class="overflow-hidden rounded-xl border border-line-strong bg-surface shadow-xs">
                    <button type="button"
                            class="flex w-full flex-wrap items-center gap-2 bg-surface-muted px-3.5 py-2.5 text-left text-xs font-bold text-ink-strong transition hover:bg-surface cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            @click="$store.collapse.toggle('kriteria{{ $item->id }}')"
                            :aria-expanded="$store.collapse.isOpen('kriteria{{ $item->id }}')"
                            aria-controls="collapse{{ $item->id }}">
                        <span class="inline-flex items-center rounded-md bg-primary-600 px-2 py-0.5 font-mono text-[0.7rem] font-semibold text-white">{{ $item->kode_kriteria }}</span>
                        <span class="flex-1">{{ $item->nama_kriteria }}</span>
                        <x-admin::badge variant="warning" size="xs">Bobot: {{ $item->bobot_persen }}%</x-admin::badge>
                        <i class="ri text-ink-muted" :class="$store.collapse.isOpen('kriteria{{ $item->id }}') ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"></i>
                    </button>
                    <div id="collapse{{ $item->id }}" x-show="$store.collapse.isOpen('kriteria{{ $item->id }}')" x-cloak x-transition>
                        <div class="border-t border-line bg-surface px-3.5 py-3">
                            @if ($item->deskripsi)
                                <p class="mb-3 text-xs text-ink-muted"><i class="ri ri-information-line mr-1"></i>{{ $item->deskripsi }}</p>
                            @endif

                            @php
                                $levels = json_decode($item->level_detail ?? '[]', true);
                            @endphp
                            @if (!empty($levels))
                                <div class="overflow-x-auto rounded-lg border border-line">
                                    <table class="w-full border-collapse text-xs">
                                        <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                                            <tr>
                                                <th class="w-[100px] px-3 py-2 text-center font-semibold">Skor</th>
                                                <th class="px-3 py-2 text-left font-semibold">Keterangan Tingkat Penilaian</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($levels as $lvl)
                                                <tr>
                                                    <td class="px-3 py-2 text-center align-middle font-mono font-bold text-primary-600 dark:text-primary-400">
                                                        {{ $lvl['nilai_min'] ?? 0 }} – {{ $lvl['nilai_max'] ?? 100 }}
                                                    </td>
                                                    <td class="px-3 py-2 text-ink">{{ $lvl['nama_level'] ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="text-xs italic text-ink-muted">Tidak ada rincian tingkatan skor.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endif
