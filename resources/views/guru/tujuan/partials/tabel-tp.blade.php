    <div class="p-0">
        <div class="tp-table-wrap">
        <table class="w-full text-sm" id="tpTable">
            <thead>
                <tr class="whitespace-nowrap">
                    <th width="40" class="py-3 text-center">
                        <input type="checkbox" id="check-all" title="Pilih semua di halaman ini"
                               class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    </th>
                    <th width="5%" class="text-center font-bold text-slate-600">No</th>
                    <th width="14%" class="font-bold text-slate-600 th-sort" data-sort-key="nama" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('nama')" title="Klik untuk mengurutkan berdasar mapel">Mata Pelajaran<span class="sort-ind" id="sort-ind-nama" aria-hidden="true"></span></button></th>
                    <th width="9%" class="font-bold text-slate-600">Kelas</th>
                    <th width="9%" class="font-bold text-slate-600 th-sort" data-sort-key="kode" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('kode')" title="Klik untuk mengurutkan berdasar kode">Kode TP<span class="sort-ind" id="sort-ind-kode" aria-hidden="true"></span></button></th>
                    <th class="font-bold text-slate-600">Rumusan Tujuan Pembelajaran</th>
                    <th width="10%" class="text-center font-bold text-slate-600">Status</th>
                    <th width="12%" class="text-center font-bold text-slate-600">Aksi</th>
                </tr>
            </thead>
            <tbody id="tpTableBody">
                @if ($tujuanList->isEmpty())
                    <tr id="tp-empty-initial">
                        <td colspan="8" class="py-5 text-center text-slate-500">
                            <div class="flex flex-col items-center">
                                <div class="mb-3 flex h-[72px] w-[72px] items-center justify-center rounded-full bg-primary-100">
                                    <i class="ri ri-clipboard-line text-2xl text-primary-600"></i>
                                </div>
                                <h6 class="mb-1 font-bold text-slate-800">
                                    @if($idGuruSelected === 0 && ($isAdmin || $isPanitia))
                                        Belum ada guru yang dipilih
                                    @else
                                        Belum ada data Tujuan Pembelajaran
                                    @endif
                                </h6>
                                <p class="mx-auto mb-3 max-w-[380px] text-xs text-slate-500">
                                    @if($idGuruSelected === 0 && ($isAdmin || $isPanitia))
                                        Pilih salah satu guru pada bilah pemantauan guru di kanan atas untuk mengelola data Tujuan Pembelajarannya.
                                    @else
                                        Rumuskan TP yang terukur: diawali kata kerja operasional + konten/materi yang jelas, sesuai pembelajaran mendalam (berkesadaran, bermakna, menggembirakan).
                                    @endif
                                </p>
                                @if(!($idGuruSelected === 0 && ($isAdmin || $isPanitia)))
                                <div class="flex gap-2">
                                    <button onclick="modalAdd()" class="{{ $btnGhost }}">
                                        <i class="ri ri-add-line"></i>Tambah Manual
                                    </button>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @else
                    @php $lastTpGroup = null; @endphp
                    @foreach ($tujuanList as $i => $tp)
                        @php
                            // Header grup murni per kelas (tingkat) — fase hanya
                            // badge per baris, supaya kelas yang sama tidak
                            // terbelah karena beda nilai fase di data.
                            $tpGroupLabel = $tp->tingkat
                                ? 'Kelas '.$tingkatLabel($tp->tingkat)
                                : ($tp->fase ? 'Fase '.$tp->fase : 'Tanpa Kelas/Fase');
                            if ($tpGroupLabel !== $lastTpGroup) {
                                $lastTpGroup = $tpGroupLabel;
                                echo '<tr class="tp-group-row"><td colspan="8">'
                                    .'<span class="tp-group-label"><i class="ri ri-folder-2-line"></i>'.$tpGroupLabel.'</span>'
                                    .'</td></tr>';
                            }
                            $isActive = (bool) $tp->is_active;
                            $isDraft = in_array($tp->status ?? 'approved', ['draft', 'rejected'], true);
                            $dipakaiSebaran = (int) ($tp->sebaran_links_count ?? 0) > 0;
                            $isUsed = ((int)($tp->kartu_soal_items_count ?? 0) > 0 || (int)($tp->questions_count ?? 0) > 0 || $dipakaiSebaran);
                            $mapelNama = $tp->subject?->name ?? 'Umum';
                            $searchHaystack = mb_strtolower(($tp->kode ?? '') . ' ' . $tp->deskripsi . ' ' . ($tp->materi_pokok ?? '') . ' ' . $mapelNama);
                        @endphp
                        <tr class="tp-row {{ $isUsed ? 'bg-slate-100/40' : '' }}"
                            data-id="{{ $tp->id }}"
                            data-tpgroup="{{ $tpGroupLabel }}"
                            data-mapel="{{ $tp->mapel_id }}"
                            data-tingkat="{{ $tp->tingkat }}"
                            data-status="{{ $isActive ? 'aktif' : 'nonaktif' }}"
                            data-nama="{{ e(mb_strtolower($mapelNama)) }}"
                            data-kode="{{ e(mb_strtolower($tp->kode ?? '')) }}"
                            data-search="{{ e($searchHaystack) }}"
                            data-tp-kode="{{ e($tp->kode ?? '') }}"
                            data-tp-tujuan="{{ e(\Illuminate\Support\Str::limit($tp->deskripsi, 120)) }}"
                            data-tp-jp="{{ (int) ($tp->jp ?? 0) }}"
                            data-tp-urutan="{{ (int) ($tp->urutan ?? 0) }}"
                            data-tp-semester-id="{{ (int) ($tp->atp_semester_id ?? $tp->academic_semester_id ?? 0) }}"
                            data-tp-semester="{{ e(($tp->atpSemester ?? $tp->academicSemester)?->semester ?? '') }}">
                            <td class="text-center">
                                <input type="checkbox" class="check-item h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" value="{{ $tp->id }}" {{ $isUsed ? 'data-used="1" title="Sudah digunakan di Kartu Soal, Bank Soal, atau Sebaran Materi"' : '' }}>
                            </td>
                            <td class="text-center font-semibold text-slate-500 font-mono tp-num">{{ $i + 1 }}</td>
                            <td>
                                <div class="font-semibold text-slate-800">{{ $mapelNama }}</div>
                                @if (!empty($tp->materi_pokok))
                                    <small class="text-slate-500 block truncate" style="max-width: 170px;" title="{{ $tp->materi_pokok }}">
                                        <i class="ri ri-price-tag-3-line mr-1"></i>{{ $tp->materi_pokok }}
                                    </small>
                                @endif
                            </td>
                            <td>
                                @if ($tp->tingkat)
                                    <span class="{{ $badgePill }}">Kls {{ $tp->tingkat }}</span>
                                @else
                                    <span class="text-slate-500" style="font-size: 0.75rem;">—</span>
                                @endif
                                @if ($tp->fase)
                                    <span class="inline-flex items-center rounded-full border border-primary-500/30 bg-primary-50 px-2 py-0.5 text-[0.65rem] font-semibold text-primary-700">{{ $tp->fase }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 font-mono text-[0.75rem] font-semibold text-slate-700">{{ $tp->kode ?: '-' }}</span>
                                @if ($tp->level_kognitif)
                                    <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[0.65rem] font-semibold text-amber-700">{{ $tp->level_kognitif }}</span>
                                @endif
                                @if ($isDraft)
                                    @if (($tp->status ?? 'approved') === 'rejected')
                                        <span class="inline-flex items-center rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-[0.65rem] font-semibold text-red-700" title="Ditolak reviewer — edit untuk revisi lalu minta persetujuan ulang">Ditolak</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-orange-300 bg-orange-50 px-2 py-0.5 text-[0.65rem] font-semibold text-orange-700" title="Belum disetujui — belum bisa diekspor / disusun ATP">Draf</span>
                                    @endif
                                @endif
                                @if ($tp->jp || $tp->urutan)
                                    <span class="inline-flex items-center rounded-full border border-violet-300 bg-violet-50 px-2 py-0.5 text-[0.65rem] font-semibold text-violet-700" title="Alokasi ATP: urutan {{ $tp->urutan ?: '-' }}, {{ $tp->jp ?: '-' }} JP">
                                        <i class="ri ri-route-line mr-0.5"></i>#{{ $tp->urutan ?: '-' }} · {{ $tp->jp ?: '-' }} JP
                                    </span>
                                @endif
                                @if ($dipakaiSebaran)
                                    <span class="inline-flex items-center rounded-full border border-sky-300 bg-sky-50 px-2 py-0.5 text-[0.65rem] font-semibold text-sky-700"
                                          title="Dipakai di {{ $tp->sebaran_links_count }} unit Sebaran Materi">
                                        <i class="ri ri-links-line mr-0.5"></i>Dipakai di Sebaran · {{ $tp->sebaran_links_count }} unit
                                    </span>
                                @endif
                            </td>
                            <td class="text-xs">
                                <button type="button" class="font-medium text-slate-800 tp-text w-full text-left bg-transparent border-0 p-0" style="line-height: 1.45;" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this)" title="Klik untuk membentangkan/menciutkan" aria-label="Bentangkan atau ciutkan rumusan TP {{ $tp->kode ?: $tp->id }}">
                                    @if ($isUsed)
                                        <i class="ri ri-link text-sky-600 mr-1" title="Terdapat di Kartu Soal, Bank Soal, atau Sebaran Materi (masih bisa diedit)"></i>
                                    @endif
                                    {{ $tp->deskripsi }}
                                </button>
                                <div class="flex items-center gap-2 mt-1">
                                    <button type="button" class="tp-more hidden" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this.closest('tr').querySelector('.tp-text'))">Selengkapnya</button>
                                    <button type="button" class="tp-copy" onclick="copyTpText(this)" title="Salin rumusan TP" aria-label="Salin rumusan TP"><i class="ri ri-clipboard-line"></i></button>
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($isUsed && $isActive)
                                    <button type="button" class="tp-switch is-locked" aria-checked="true" aria-disabled="true" title="Terkunci: sudah digunakan di Kartu Soal, Bank Soal, atau Sebaran Materi" onclick="Swal.fire('Informasi', 'TP yang sudah digunakan di Kartu Soal, Bank Soal, atau Sebaran Materi tidak dapat dinonaktifkan.', 'info')">
                                        <span class="track"></span><span class="lbl">Aktif</span>
                                    </button>
                                @else
                                    <button type="button" class="tp-switch" role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}" aria-label="Ubah status TP {{ $tp->kode ?: $tp->id }}" title="{{ $isActive ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}" onclick="toggleStatusSwitch(this, {{ $tp->id }})">
                                        <span class="track"></span><span class="lbl">{{ $isActive ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="tp-btn-action-group justify-center">
                                    @if ($isDraft && auth()->user()?->hasRole(['admin', 'panitia']))
                                        <button type="button" onclick="approveTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-edit" style="color:#059669" title="Setujui TP (hapus status Draf/Ditolak)" aria-label="Setujui TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="ri ri-checkbox-circle-line"></i>
                                        </button>
                                        @if (($tp->status ?? 'approved') === 'draft')
                                            <button type="button" onclick="rejectTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-delete" style="color:#dc2626" title="Tolak TP (kembalikan untuk perbaikan)" aria-label="Tolak TP {{ $tp->kode ?: $tp->id }}">
                                                <i class="ri ri-close-circle-line"></i>
                                            </button>
                                        @endif
                                    @endif
                                    <button type="button" onclick="duplicateTp({{ $tp->id }})" class="tp-btn-action tp-btn-action-magic" title="Duplikat TP" aria-label="Duplikat TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="ri ri-file-copy-2-line"></i>
                                    </button>

                                    <button type="button" onclick='editTp(@json($tp))' class="tp-btn-action tp-btn-action-edit" title="Edit TP" aria-label="Edit TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="ri ri-edit-fill"></i>
                                    </button>

                                    @if ($isUsed)
                                        <button type="button" class="tp-btn-action tp-btn-action-delete" style="cursor: not-allowed;" onclick="Swal.fire('Informasi', 'Tujuan Pembelajaran yang sudah digunakan di Kartu Soal, Bank Soal, atau Sebaran Materi tidak dapat dihapus.', 'info')" title="Terkunci (Sudah Digunakan)" aria-label="Hapus dikunci">
                                            <i class="ri ri-delete-bin-fill"></i>
                                        </button>
                                    @else
                                        <button type="button" onclick="hapus({{ $tp->id }})" class="tp-btn-action tp-btn-action-delete" title="Hapus TP" aria-label="Hapus TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="ri ri-delete-bin-fill"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endif

                <!-- Empty state row untuk live search -->
                <tr id="tp-empty-search" style="display: none;">
                    <td colspan="8" class="py-5 text-center text-slate-500">
                        <div class="flex flex-col items-center">
                            <i class="ri ri-search-line mb-2 text-3xl text-slate-400"></i>
                            <h6 class="mb-1 font-bold text-slate-800">Tidak ada Tujuan Pembelajaran yang cocok</h6>
                            <p class="mb-2 text-xs text-slate-500">Coba kata kunci pencarian lain atau bersihkan pencarian.</p>
                            <button type="button" class="{{ $btnGhost }}" onclick="clearLiveSearch()">
                                <i class="ri ri-close-circle-line"></i>Bersihkan pencarian
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
