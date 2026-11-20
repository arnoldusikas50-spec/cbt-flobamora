@if (!isset($template) || !$template)
    <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">Data template rubrik tidak ditemukan.</div>
@else
    @php
        $items = collect($template->items ?? []);
    @endphp

    <div class="mb-4">
        <h5 class="mb-1 text-base font-bold text-primary-700">{{ $template->nama_template }}</h5>
        <p class="mb-3 text-sm text-slate-500">{{ $template->deskripsi ?: 'Tidak ada deskripsi' }}</p>

        <div class="flex flex-wrap gap-2">
            <span class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-600"><i class="bi bi-tag"></i>{{ strtoupper($template->jenis_praktik) }}</span>
            @if ($template->is_public)
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[0.7rem] font-semibold text-emerald-700"><i class="bi bi-globe"></i>Publik</span>
            @else
                <span class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-600"><i class="bi bi-lock"></i>Privat</span>
            @endif
            <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-50 px-2 py-0.5 text-[0.7rem] font-semibold text-sky-700"><i class="bi bi-card-checklist"></i>{{ $items->count() }} Kriteria</span>
        </div>
    </div>

    <h6 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-slate-800"><i class="bi bi-list-stars mr-2 text-amber-500"></i>Kriteria Penilaian</h6>

    @if ($items->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 py-8 text-center text-sm text-slate-500">
            <i class="bi bi-inbox mb-2 block text-[1.75rem] text-slate-400"></i>
            Belum ada kriteria penilaian.
        </div>
    @else
        <div class="space-y-2">
            @foreach ($items as $item)
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <button type="button"
                            class="flex w-full flex-wrap items-center gap-2 bg-slate-50 px-3 py-2 text-left text-sm font-bold text-slate-700 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            @click="$store.collapse.toggle('kriteria{{ $item->id }}')"
                            :aria-expanded="$store.collapse.isOpen('kriteria{{ $item->id }}')"
                            aria-controls="collapse{{ $item->id }}">
                        <span class="inline-flex items-center rounded-md bg-primary-600 px-2 py-0.5 text-[0.7rem] font-semibold text-white">{{ $item->kode_kriteria }}</span>
                        <span class="flex-1">{{ $item->nama_kriteria }}</span>
                        <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700">Bobot: {{ $item->bobot_persen }}%</span>
                        <i class="bi" :class="$store.collapse.isOpen('kriteria{{ $item->id }}') ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                    </button>
                    <div id="collapse{{ $item->id }}" x-show="$store.collapse.isOpen('kriteria{{ $item->id }}')" x-cloak x-transition>
                        <div class="border-t border-slate-200 bg-white px-3 py-3">
                            @if ($item->deskripsi)
                                <p class="mb-3 text-sm text-slate-500"><i class="bi bi-info-circle mr-1"></i>{{ $item->deskripsi }}</p>
                            @endif

                            @php
                                $levels = json_decode($item->level_detail ?? '[]', true);
                            @endphp
                            @if (!empty($levels))
                                <div class="overflow-x-auto rounded-lg border border-slate-200">
                                    <table class="w-full border-collapse text-sm">
                                        <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th class="w-[80px] px-3 py-2 text-center font-bold">Skor</th>
                                                <th class="px-3 py-2 text-left font-bold">Keterangan Tingkat Penilaian</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($levels as $lvl)
                                                <tr>
                                                    <td class="px-3 py-2 text-center align-middle font-bold text-slate-800">
                                                        {{ $lvl['nilai_min'] ?? 0 }} - {{ $lvl['nilai_max'] ?? 100 }}
                                                    </td>
                                                    <td class="px-3 py-2 text-slate-600">{{ $lvl['nama_level'] ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="text-sm italic text-slate-500">Tidak ada rincian tingkatan skor.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endif
