    <div class="p-0">
        <div class="tp-table-wrap">
        <table class="w-full min-w-[54rem] text-sm" id="tpTable">
            <thead>
                <tr class="whitespace-nowrap">
                    <th scope="col" class="w-10 text-center">
                        <input type="checkbox" id="check-all" aria-label="Pilih semua TP di halaman ini" title="Pilih semua di halaman ini"
                               class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary focus:ring-primary">
                    </th>
                    <th scope="col" class="w-11 text-center">No</th>
                    <th scope="col" class="w-[15%] th-sort" data-sort-key="nama" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('nama')" title="Klik untuk mengurutkan berdasar mapel">Mata Pelajaran<span class="sort-ind" id="sort-ind-nama" aria-hidden="true"></span></button></th>
                    <th scope="col" class="w-[10%] text-center">Kelas</th>
                    <th scope="col" class="w-[11%] th-sort" data-sort-key="kode" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('kode')" title="Klik untuk mengurutkan berdasar kode">Kode TP<span class="sort-ind" id="sort-ind-kode" aria-hidden="true"></span></button></th>
                    <th scope="col">Rumusan Tujuan Pembelajaran</th>
                    <th scope="col" class="w-[11%] text-center">Status</th>
                    <th scope="col" class="w-[11%] text-center">Aksi</th>
                </tr>
            </thead>
            <tbody id="tpTableBody">
                @if ($tujuanList->isEmpty())
                    @php
                        $belumPilihGuru = $idGuruSelected === 0 && ($isAdmin || $isPanitia);
                        $filterKontenAktif = !empty($mapelSelected)
                            || !empty($tingkatSelected)
                            || (($semesterSelected ?? '') !== '' && ($semesterSelected ?? null) !== null)
                            || !empty($statusSelected);
                    @endphp
                    <tr id="tp-empty-initial">
                        <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                            <div class="mx-auto flex max-w-md flex-col items-center">
                                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-50 text-primary-600">
                                    <i class="ri ri-focus-3-line text-2xl" aria-hidden="true"></i>
                                </div>
                                <h6 class="mt-4 text-base font-bold text-slate-800">
                                    @if ($belumPilihGuru)
                                        Belum ada guru yang dipilih
                                    @elseif ($filterKontenAktif)
                                        Tidak ada TP untuk filter ini
                                    @else
                                        Belum ada data Tujuan Pembelajaran
                                    @endif
                                </h6>
                                <p class="mt-1 text-sm leading-relaxed text-slate-500">
                                    @if ($belumPilihGuru)
                                        Pilih salah satu guru pada bilah pemantauan guru di kanan atas untuk mengelola data Tujuan Pembelajarannya.
                                    @elseif ($filterKontenAktif)
                                        Belum ada TP yang cocok dengan mata pelajaran, kelas, semester, atau status yang dipilih. Ubah filternya, atau tambahkan TP baru.
                                    @else
                                        Rumuskan TP yang terukur: diawali kata kerja operasional + konten/materi yang jelas, sesuai pembelajaran mendalam (berkesadaran, bermakna, menggembirakan).
                                    @endif
                                </p>
                                @if (!$belumPilihGuru)
                                <div class="mt-4 flex flex-wrap justify-center gap-2">
                                    @if ($filterKontenAktif)
                                    <a href="{{ route('cbt.guru.tujuan.index', ($isAdmin || $isPanitia) && $idGuruSelected > 0 ? ['id_guru' => $idGuruSelected] : []) }}"
                                       class="{{ $btnBase }} border border-red-200 bg-white px-3 py-1.5 text-red-600 hover:border-red-300 hover:bg-red-50 focus-visible:ring-red-400"
                                       title="Reset Semua Filter">
                                        <i class="ri ri-arrow-go-back-line"></i>Reset Filter
                                    </a>
                                    @endif
                                    <button type="button" onclick="modalAdd()" class="{{ $btnBase }} bg-primary-600 px-3.5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500">
                                        <i class="ri ri-add-line"></i>Tambah Manual
                                    </button>
                                    @if (!$filterKontenAktif)
                                    <button type="button" onclick="openAiTpModal()" class="{{ $btnGhost }}">
                                        <i class="ri ri-star-smile-line"></i>Generate AI
                                    </button>
                                    @endif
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
                            <td class="text-center font-mono text-xs font-semibold text-ink-muted tp-num">{{ $i + 1 }}</td>
                            <td>
                                <div class="text-xs font-bold text-ink-strong">{{ $mapelNama }}</div>
                                @if (!empty($tp->materi_pokok))
                                    <small class="mt-0.5 block truncate text-[11px] text-ink-muted" style="max-width: 175px;" title="{{ $tp->materi_pokok }}">
                                        <i class="ri ri-price-tag-3-line mr-1" aria-hidden="true"></i>{{ $tp->materi_pokok }}
                                    </small>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1">
                                    @if ($tp->tingkat)
                                        <span class="inline-flex items-center rounded-md border border-line bg-surface-muted px-2 py-0.5 text-[11px] font-semibold text-ink-strong">Kls {{ $tp->tingkat }}</span>
                                    @else
                                        <span class="text-xs text-ink-muted">&mdash;</span>
                                    @endif
                                    @if ($tp->fase)
                                        <span class="inline-flex items-center rounded-md border border-primary/25 bg-primary/10 px-1.5 py-0.5 text-[10.5px] font-bold text-primary">{{ $tp->fase }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <code class="inline-flex items-center rounded-md border border-line bg-surface-muted px-2 py-0.5 font-mono text-xs font-bold text-ink-strong">{{ $tp->kode ?: '-' }}</code>
                                    @if ($tp->level_kognitif)
                                        <span class="inline-flex items-center rounded-md border border-amber-300/80 bg-amber-50 px-1.5 py-0.5 text-[10.5px] font-bold text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">{{ $tp->level_kognitif }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-xs">
                                <button type="button" class="tp-text w-full border-0 bg-transparent p-0 text-left text-[12.5px] font-medium leading-relaxed text-ink-strong" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this)" title="Klik untuk membentangkan/menciutkan" aria-label="Bentangkan atau ciutkan rumusan TP {{ $tp->kode ?: $tp->id }}">
                                    @if ($isUsed)
                                        <i class="ri ri-link mr-1 text-sky-600" title="Terdapat di Kartu Soal, Bank Soal, atau Sebaran Materi (masih bisa diedit)"></i>
                                    @endif
                                    {{ $tp->deskripsi }}
                                </button>
                                @php
                                    $dimensiList = method_exists($tp, 'dimensiProfilList') ? $tp->dimensiProfilList() : [];
                                    $hasRubrik4 = is_array($tp->kktp_rubrik ?? null) && count(array_filter($tp->kktp_rubrik)) > 0;
                                    $hasPm = is_array($tp->pengalaman_belajar ?? null) && count(array_filter($tp->pengalaman_belajar)) > 0;
                                @endphp
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if ($isDraft)
                                        @if (($tp->status ?? 'approved') === 'rejected')
                                            <span class="inline-flex items-center rounded-full border border-rose-300 bg-rose-50 px-2 py-0.5 text-[10.5px] font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300" title="Ditolak reviewer — edit untuk revisi lalu minta persetujuan ulang">Ditolak</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10.5px] font-semibold text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300" title="Belum disetujui — belum bisa diekspor / disusun ATP">Draf</span>
                                        @endif
                                    @endif
                                    @if ($tp->jp || $tp->urutan)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[10.5px] font-semibold text-violet-700 dark:border-violet-800 dark:bg-violet-950/40 dark:text-violet-300" title="Alokasi ATP: urutan {{ $tp->urutan ?: '-' }}, {{ $tp->jp ?: '-' }} JP">
                                            <i class="ri ri-route-line" aria-hidden="true"></i>#{{ $tp->urutan ?: '-' }} &middot; {{ $tp->jp ?: '-' }} JP
                                        </span>
                                    @endif
                                    @if ($dipakaiSebaran)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10.5px] font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300"
                                              title="Dipakai di {{ $tp->sebaran_links_count }} unit Sebaran Materi">
                                            <i class="ri ri-links-line" aria-hidden="true"></i>Sebaran &middot; {{ $tp->sebaran_links_count }} unit
                                        </span>
                                    @endif
                                    @foreach(array_slice($dimensiList, 0, 2) as $dim)
                                        <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10.5px] font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">{{ $dim }}</span>
                                    @endforeach
                                    @if(count($dimensiList) > 2)
                                        <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10.5px] font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300" title="{{ implode(', ', $dimensiList) }}">+{{ count($dimensiList) - 2 }} dimensi</span>
                                    @endif
                                    @if($hasRubrik4)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10.5px] font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300" title="Rubrik KKTP 4 Level tersedia"><i class="ri ri-award-line" aria-hidden="true"></i>Rubrik 4-Level</span>
                                    @endif
                                    @if($hasPm)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-teal-200 bg-teal-50 px-2 py-0.5 text-[10.5px] font-semibold text-teal-700 dark:border-teal-800 dark:bg-teal-950/40 dark:text-teal-300" title="Pengalaman Belajar Pembelajaran Mendalam tersedia"><i class="ri ri-sparkling-2-line" aria-hidden="true"></i>Pengalaman PM</span>
                                    @endif
                                    <button type="button" class="tp-more hidden" onclick="this.closest('tr').classList.toggle('expanded');syncMoreLabel(this.closest('tr').querySelector('.tp-text'))">Selengkapnya</button>
                                    <button type="button" class="tp-copy cursor-pointer" onclick="copyTpText(this)" title="Salin rumusan TP" aria-label="Salin rumusan TP"><i class="ri ri-clipboard-line"></i></button>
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
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    @if ($isDraft && auth()->user()?->hasRole(['admin', 'panitia']))
                                        <button type="button" onclick="approveTp({{ $tp->id }})" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-[0.82rem] text-emerald-600 transition hover:border-emerald-600 hover:bg-emerald-600 hover:text-white active:scale-95 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-400" title="Setujui TP (hapus status Draf/Ditolak)" aria-label="Setujui TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="ri ri-checkbox-circle-line" aria-hidden="true"></i>
                                        </button>
                                        @if (($tp->status ?? 'approved') === 'draft')
                                            <button type="button" onclick="rejectTp({{ $tp->id }})" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[0.82rem] text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white active:scale-95 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400" title="Tolak TP (kembalikan untuk perbaikan)" aria-label="Tolak TP {{ $tp->kode ?: $tp->id }}">
                                                <i class="ri ri-close-circle-line" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    @endif
                                    <button type="button" onclick="duplicateTp({{ $tp->id }})" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-surface text-[0.82rem] text-ink-muted transition hover:border-sky-400 hover:bg-sky-500/10 hover:text-sky-600 active:scale-95" title="Duplikat TP" aria-label="Duplikat TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="ri ri-file-copy-2-line" aria-hidden="true"></i>
                                    </button>

                                    <button type="button" onclick='editTp(@json($tp))' class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-surface text-[0.82rem] text-ink-muted transition hover:border-primary/40 hover:bg-primary/10 hover:text-primary active:scale-95" title="Edit TP" aria-label="Edit TP {{ $tp->kode ?: $tp->id }}">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>

                                    @if ($isUsed)
                                        <button type="button" class="inline-flex size-8 cursor-not-allowed items-center justify-center rounded-lg border border-line bg-surface-muted text-[0.82rem] text-ink-muted/50" onclick="Swal.fire('Informasi', 'Tujuan Pembelajaran yang sudah digunakan di Kartu Soal, Bank Soal, atau Sebaran Materi tidak dapat dihapus.', 'info')" title="Terkunci (Sudah Digunakan)" aria-label="Hapus dikunci">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    @else
                                        <button type="button" onclick="hapus({{ $tp->id }})" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[0.82rem] text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white active:scale-95 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-600 dark:hover:text-white" title="Hapus TP" aria-label="Hapus TP {{ $tp->kode ?: $tp->id }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endif

                <!-- Empty state row untuk live search -->
                <tr id="tp-empty-search" style="display: none;">
                    <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                        <div class="mx-auto flex max-w-md flex-col items-center">
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                <i class="ri ri-search-line text-xl" aria-hidden="true"></i>
                            </div>
                            <h6 class="mt-3 font-bold text-slate-800">Tidak ada Tujuan Pembelajaran yang cocok</h6>
                            <p class="mt-1 text-sm text-slate-500">Coba kata kunci pencarian lain atau bersihkan pencarian.</p>
                            <button type="button" class="{{ $btnGhost }} mt-3" onclick="clearLiveSearch()">
                                <i class="ri ri-close-circle-line"></i>Bersihkan pencarian
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
