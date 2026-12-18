    <div class="p-0">
        <div class="tp-table-wrap">
        <table class="w-full min-w-[54rem] text-sm" id="tpTable">
            <thead>
                <tr class="whitespace-nowrap">
                    <th scope="col" width="40" class="py-3 text-center">
                        <input type="checkbox" id="check-all" aria-label="Pilih semua TP di halaman ini" title="Pilih semua di halaman ini"
                               class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    </th>
                    <th scope="col" width="5%" class="text-center font-bold text-slate-600">No</th>
                    <th scope="col" width="14%" class="font-bold text-slate-600 th-sort" data-sort-key="nama" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('nama')" title="Klik untuk mengurutkan berdasar mapel">Mata Pelajaran<span class="sort-ind" id="sort-ind-nama" aria-hidden="true"></span></button></th>
                    <th scope="col" width="9%" class="font-bold text-slate-600">Kelas</th>
                    <th scope="col" width="9%" class="font-bold text-slate-600 th-sort" data-sort-key="kode" aria-sort="none"><button type="button" class="th-sort-btn" onclick="toggleTpSort('kode')" title="Klik untuk mengurutkan berdasar kode">Kode TP<span class="sort-ind" id="sort-ind-kode" aria-hidden="true"></span></button></th>
                    <th scope="col" class="font-bold text-slate-600">Rumusan Tujuan Pembelajaran</th>
                    <th scope="col" width="10%" class="text-center font-bold text-slate-600">Status</th>
                    <th scope="col" width="12%" class="text-center font-bold text-slate-600">Aksi</th>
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
                                @php
                                    $dimensiList = method_exists($tp, 'dimensiProfilList') ? $tp->dimensiProfilList() : [];
                                    $hasRubrik4 = is_array($tp->kktp_rubrik ?? null) && count(array_filter($tp->kktp_rubrik)) > 0;
                                    $hasPm = is_array($tp->pengalaman_belajar ?? null) && count(array_filter($tp->pengalaman_belajar)) > 0;
                                @endphp
                                @if($dimensiList !== [] || $hasRubrik4 || $hasPm)
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        @foreach(array_slice($dimensiList, 0, 2) as $dim)
                                            <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[0.62rem] font-semibold text-indigo-700">{{ $dim }}</span>
                                        @endforeach
                                        @if(count($dimensiList) > 2)
                                            <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[0.62rem] font-semibold text-indigo-700" title="{{ implode(', ', $dimensiList) }}">+{{ count($dimensiList) - 2 }} dimensi</span>
                                        @endif
                                        @if($hasRubrik4)
                                            <span class="inline-flex items-center gap-0.5 rounded-full border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[0.62rem] font-semibold text-emerald-700" title="Rubrik KKTP 4 Level tersedia"><i class="ri ri-award-line"></i>Rubrik 4-Level</span>
                                        @endif
                                        @if($hasPm)
                                            <span class="inline-flex items-center gap-0.5 rounded-full border border-teal-200 bg-teal-50 px-1.5 py-0.5 text-[0.62rem] font-semibold text-teal-700" title="Pengalaman Belajar Pembelajaran Mendalam tersedia"><i class="ri ri-sparkling-2-line"></i>Pengalaman PM</span>
                                        @endif
                                    </div>
                                @endif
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
