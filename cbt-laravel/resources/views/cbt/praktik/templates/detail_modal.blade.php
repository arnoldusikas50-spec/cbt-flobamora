@if (!isset($template) || !$template)
    <div class="alert alert-danger">Data template rubrik tidak ditemukan.</div>
@else
    <div class="grid grid-cols-12 gap-x-4 mb-4">
        <div class="col-span-12">
            <h5 class="font-bold text-primary mb-1">{{ $template->nama_template }}</h5>
            <p class="text-muted text-[0.875em] mb-3">{{ $template->deskripsi ?: 'Tidak ada deskripsi' }}</p>

            <div class="flex gap-2 flex-wrap">
                <span class="badge bg-light text-dark border"><i class="bi bi-tag me-1"></i>{{ strtoupper($template->jenis_praktik) }}</span>
                @if ($template->is_public)
                    <span class="badge bg-success"><i class="bi bi-globe me-1"></i>Publik</span>
                @else
                    <span class="badge bg-secondary"><i class="bi bi-lock me-1"></i>Privat</span>
                @endif
                <span class="badge bg-info text-dark"><i class="bi bi-card-checklist me-1"></i>{{ count($template->items ?? []) }} Kriteria</span>
            </div>
        </div>
    </div>

    <h6 class="font-bold mb-3 border-b pb-2"><i class="bi bi-list-stars text-warning me-2"></i>Kriteria Penilaian</h6>

    @if (empty($template->items))
        <div class="text-center py-4 text-muted border rounded bg-light">
            <i class="bi bi-inbox text-[1.75rem] block mb-2 text-secondary"></i>
            Belum ada kriteria penilaian.
        </div>
    @else
        <div class="accordion" id="accordionKriteria">
            @foreach ($template->items as $index => $item)
                <div class="accordion-item mb-2 border rounded shadow-sm">
                    <h2 class="accordion-header" id="heading{{ $item->id }}">
                        <button class="accordion-button collapsed py-2 px-3 font-bold" type="button"
                                @click="$store.collapse.toggle('kriteria{{ $item->id }}')"
                                :aria-expanded="$store.collapse.isOpen('kriteria{{ $item->id }}')"
                                :class="$store.collapse.isOpen('kriteria{{ $item->id }}') ? 'collapsed' : ''"
                                aria-controls="collapse{{ $item->id }}" style="background-color: #f8fafc;">
                            <span class="badge bg-primary me-2">{{ $item->kode_kriteria }}</span>
                            {{ $item->nama_kriteria }}
                            <span class="ms-auto badge bg-warning text-dark me-3">Bobot: {{ $item->bobot_persen }}%</span>
                        </button>
                    </h2>
                    <div id="collapse{{ $item->id }}" class="accordion-collapse collapse"
                         x-show="$store.collapse.isOpen('kriteria{{ $item->id }}')" x-cloak x-transition
                         :class="$store.collapse.isOpen('kriteria{{ $item->id }}') ? 'show' : ''"
                         aria-labelledby="heading{{ $item->id }}">
                        <div class="accordion-body p-3 bg-white">
                            @if ($item->deskripsi)
                                <p class="text-[0.875em] text-muted mb-3"><i class="bi bi-info-circle me-1"></i>{{ $item->deskripsi }}</p>
                            @endif

                            @php
                                $levels = json_decode($item->level_detail ?? '[]', true);
                            @endphp
                            @if (!empty($levels))
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="80" class="text-center text-[0.875em]">Skor</th>
                                            <th class="text-[0.875em]">Keterangan Tingkat Penilaian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($levels as $lvl)
                                            <tr>
                                                <td class="text-center align-middle font-bold text-[0.875em]">
                                                    {{ $lvl['nilai_min'] ?? 0 }} - {{ $lvl['nilai_max'] ?? 100 }}
                                                </td>
                                                <td class="text-[0.875em]">{{ $lvl['nama_level'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="text-muted text-[0.875em] italic">Tidak ada rincian tingkatan skor.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endif
