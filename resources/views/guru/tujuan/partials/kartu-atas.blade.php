<!-- Main Card Container -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3.5">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <i class="ri ri-book-open-line text-xl" aria-hidden="true"></i>
                </span>
                <div>
                    <h5 class="m-0 text-sm font-bold text-ink-strong sm:text-base">Data Tujuan Pembelajaran</h5>
                    <p class="m-0 text-xs text-ink-muted">Rumuskan TP yang terukur sesuai pembelajaran mendalam</p>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <!-- Dropdown Ekspor & Impor -->
            <div class="relative" x-data="{ open: false }">
                <button class="{{ $btnGhost }} cursor-pointer" type="button" @click="open = !open" @click.outside="open = false" :aria-expanded="open.toString()">
                    <i class="ri ri-arrow-up-down-line"></i>Ekspor / Impor
                    <i class="ri ri-arrow-down-s-line text-[0.6rem] opacity-70"></i>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-line bg-surface p-2 text-[0.82rem] shadow-xl">
                    <p class="px-3 pb-1 pt-1 text-[0.68rem] font-bold uppercase tracking-wide text-ink-muted">Ekspor Data <span class="font-normal normal-case">(Disetujui &amp; Aktif)</span></p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="{{ route('cbt.guru.tujuan.export_pdf') }}{{ $exportQs }}" target="_blank">
                        <i class="ri ri-file-pdf-2-line text-red-600"></i>Ekspor Dokumen PDF
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="{{ route('cbt.guru.tujuan.export') }}{{ $exportQs }}" target="_blank">
                        <i class="ri ri-file-excel-2-line text-emerald-600"></i>Ekspor Excel (.xlsx)
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink" href="{{ route('cbt.guru.tujuan.export_pdf') }}{{ $exportDraftQs }}" target="_blank">
                        <i class="ri ri-file-pdf-line text-amber-600"></i>Ekspor PDF (+ Draf &amp; Nonaktif)
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink" href="{{ route('cbt.guru.tujuan.export') }}{{ $exportDraftQs }}" target="_blank">
                        <i class="ri ri-file-excel-line text-amber-600"></i>Ekspor Excel (+ Draf &amp; Nonaktif)
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="{{ route('cbt.guru.tujuan.alut_export') }}{{ $exportQs }}" target="_blank" title="Dokumen ATP/Sebaran Materi dari TP yang sudah dialokasikan JP">
                        <i class="ri ri-route-line text-violet-600"></i>Ekspor ATP/Sebaran Materi (ATP)
                    </a>
                    <button type="button" class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-3 py-1.5 text-left text-ink transition hover:bg-surface-muted" onclick="exportPaketPerangkat8Sheet()" title="Ekspor CP, TP, ATP 80%, KKTP 4-Level, Pengalaman PM &amp; Rekap Nilai (8-Sheet Excel)">
                        <i class="ri ri-file-excel-2-fill text-emerald-700"></i>Paket Perangkat 8-Sheet (.xlsx)
                    </button>
                    <hr class="my-1 border-line">
                    <p class="px-3 pb-1 pt-1 text-[0.68rem] font-bold uppercase tracking-wide text-ink-muted">Langkah Lanjutan</p>
                    <button type="button" class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-3 py-1.5 text-left text-ink transition hover:bg-surface-muted" onclick="openSebaranPrefilled()">
                        <i class="ri ri-calendar-check-line text-sky-600"></i>Susun Sebaran Materi (RPE)
                    </button>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="{{ route('cbt.guru.atp.index', array_filter(['id_guru' => ($idGuruSelected ?? 0) > 0 ? $idGuruSelected : null, 'mapel_id' => $mapelSelected ?: null, 'tingkat' => $tingkatSelected ?: null])) }}">
                        <i class="ri ri-route-line text-violet-600"></i>Buka Halaman ATP
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="{{ route('cbt.guru.kurikulum.index', array_filter(['id_guru' => ($idGuruSelected ?? 0) > 0 ? $idGuruSelected : null, 'mapel_id' => $mapelSelected ?: null, 'tingkat' => $tingkatSelected ?: null, 'semester_id' => $semesterSelected ?: null])) }}">
                        <i class="ri ri-flow-chart text-indigo-600"></i>Buka Studio Kurikulum
                    </a>
                    <hr class="my-1 border-line">
                    <p class="px-3 pb-1 pt-1 text-[0.68rem] font-bold uppercase tracking-wide text-ink-muted">Impor &amp; Template</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="javascript:void(0)" onclick="openImportModal()">
                        <i class="ri ri-upload-line text-primary"></i>Impor TP dari CSV / Excel
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-ink transition hover:bg-surface-muted" href="{{ route('cbt.guru.tujuan.template') }}">
                        <i class="ri ri-download-line text-ink-muted"></i>Unduh Format Template Excel
                    </a>
                </div>
            </div>

            <!-- Salin TP -->
            <button type="button" class="{{ $btnGhost }} cursor-pointer" onclick="openCopyModal()"
                    @disabled($belumPilihGuru)
                    title="{{ $belumPilihGuru ? 'Pilih guru terlebih dahulu' : 'Salin TP dari Semester Lain' }}">
                <i class="ri ri-file-copy-line"></i>Salin TP
            </button>

            <!-- Generate AI (CP 046) -->
            <button type="button" class="{{ $btnBase }} cursor-pointer border border-primary-500/40 bg-primary-500/10 px-3 py-1.5 text-primary-700 hover:bg-primary-500/20 focus-visible:ring-primary-500 dark:text-primary-300" onclick="openAiTpModal()"
                    @disabled($belumPilihGuru)
                    title="{{ $belumPilihGuru ? 'Pilih guru terlebih dahulu' : 'Generate Tujuan Pembelajaran dengan AI sesuai CP 046' }}">
                <i class="ri ri-star-smile-line"></i>Generate AI
            </button>

            <!-- Susun ATP/Sebaran Materi dari TP terpilih -->
            <div class="relative" x-data="{ open: false }">
                <button type="button"
                        class="{{ $btnBase }} cursor-pointer border border-violet-300 bg-white px-3 py-1.5 text-violet-700 hover:bg-violet-50 focus-visible:ring-violet-400"
                        @disabled($belumPilihGuru)
                        @click="open = !open" @click.outside="open = false"
                        :aria-expanded="open.toString()" aria-haspopup="menu"
                        title="{{ $belumPilihGuru ? 'Pilih guru terlebih dahulu' : 'Susun ATP/Sebaran Materi dari TP yang dicentang' }}">
                    <i class="ri ri-route-line"></i>Susun ATP
                    <i class="ri ri-arrow-down-s-line text-[0.6rem] opacity-70"></i>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" role="menu"
                     class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-2 text-[0.85rem] shadow-xl">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Dari TP yang dicentang</p>
                    <button type="button" role="menuitem"
                            class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2 text-left text-slate-700 transition hover:bg-slate-50"
                            onclick="openAlutModal()" @click="open = false"
                            title="Susun ATP/Sebaran Materi dengan bantuan AI">
                        <i class="ri ri-route-line mt-0.5 text-violet-600"></i>
                        <span>
                            <span class="block font-semibold">ATP/Sebaran Materi</span>
                            <small class="block text-xs font-normal text-slate-500">Disusun dengan bantuan AI dari TP terpilih</small>
                        </span>
                    </button>
                    <button type="button" role="menuitem"
                            class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2 text-left text-slate-700 transition hover:bg-slate-50"
                            onclick="openAtpManual()" @click="open = false"
                            title="Susun urutan, JP, dan semester ATP secara manual dari TP yang dicentang">
                        <i class="ri ri-table-line mt-0.5 text-violet-600"></i>
                        <span>
                            <span class="block font-semibold">ATP Manual</span>
                            <small class="block text-xs font-normal text-slate-500">Atur urutan, JP, dan semester sendiri</small>
                        </span>
                    </button>
                    <hr class="my-1 border-slate-200">
                    <a role="menuitem"
                       class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2 text-left text-slate-700 transition hover:bg-slate-50"
                       href="{{ route('cbt.guru.atp.index', array_filter(['id_guru' => ($idGuruSelected ?? 0) > 0 ? $idGuruSelected : null, 'mapel_id' => $mapelSelected ?: null, 'tingkat' => $tingkatSelected ?: null])) }}">
                        <i class="ri ri-external-link-line mt-0.5 text-primary-600"></i>
                        <span>
                            <span class="block font-semibold">Buka Halaman ATP</span>
                            <small class="block text-xs font-normal text-slate-500">Matriks Ganjil/Genap, 80% JP &amp; riwayat versi</small>
                        </span>
                    </a>
                </div>
            </div>

            <!-- Tambah TP Utama -->
            <button type="button" class="{{ $btnBase }} cursor-pointer bg-primary-600 px-3.5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500"
                    onclick="modalAdd()" id="btn-tambah-tp"
                    @disabled($belumPilihGuru)
                    title="{{ $belumPilihGuru ? 'Pilih guru terlebih dahulu' : 'Tambah Tujuan Pembelajaran baru' }}">
                <i class="ri ri-add-line"></i>Tambah TP
            </button>
        </div>
    </div>

    <!-- Bulk Actions Toolbar (muncul saat ada checkbox terpilih) -->
    <div id="bulk-actions" class="hidden flex-wrap items-center gap-2 border-b border-primary-100 bg-primary-50/70 px-4 py-2">
        <span class="text-xs font-semibold text-slate-600">
            <span id="count-checked" class="font-bold text-primary-700">0</span> TP dipilih
        </span>
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <button type="button" class="{{ $btnPill }} bg-indigo-600 text-white hover:bg-indigo-700 focus-visible:ring-indigo-500 whitespace-nowrap" onclick="bulkGenerateKktpRubrik()" title="Susun KKTP Rubrik 4 Level (Belum Layak - Mahir) dengan AI untuk TP terpilih">
                <i class="ri ri-award-line"></i>KKTP 4-Level (AI)
            </button>
            <button type="button" class="{{ $btnPill }} bg-teal-600 text-white hover:bg-teal-700 focus-visible:ring-teal-500 whitespace-nowrap" onclick="bulkGeneratePengalamanPm()" title="Susun Pengalaman Belajar PM (Memahami, Mengaplikasikan, Merefleksikan) dengan AI untuk TP terpilih">
                <i class="ri ri-sparkling-2-line"></i>Pengalaman PM (AI)
            </button>
            <button type="button" class="{{ $btnPill }} bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500 whitespace-nowrap" onclick="bulkToggleStatus('aktif')" title="Aktifkan TP Terpilih">
                <i class="ri ri-checkbox-circle-line"></i>Aktifkan
            </button>
            <button type="button" class="{{ $btnPill }} bg-slate-600 text-white hover:bg-slate-700 focus-visible:ring-slate-400 whitespace-nowrap" onclick="bulkToggleStatus('nonaktif')" title="Nonaktifkan TP Terpilih">
                <i class="ri ri-close-circle-line"></i>Nonaktifkan
            </button>
            <button id="btn-bulk-delete" type="button" class="{{ $btnPill }} bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-400 whitespace-nowrap" onclick="bulkDelete()" title="Hapus TP Terpilih">
                <i class="ri ri-delete-bin-line"></i>Hapus
            </button>
            <button type="button" aria-label="Batalkan pilihan" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-200 hover:text-slate-700" onclick="clearTpSelection()" title="Batalkan pilihan">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
    </div>

    <!-- Filter Toolbar & Live Search -->
    <div class="border-b border-line bg-surface-muted/60 px-4 py-2.5">
        <form action="{{ route('cbt.guru.tujuan.index') }}" method="get" id="filter-form" class="tp-filter-form flex flex-wrap items-center gap-2">
            @if ($isAdmin || $isPanitia)
            {{-- Pemilihan guru ditangani oleh selector di kanan atas (page-actions) --}}
            <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">
            @endif

            <div class="min-w-0 flex-1 basis-40">
                <select name="mapel_id" id="filter-mapel" aria-label="Filter mata pelajaran" class="w-full {{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">— Semua Mapel —</option>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ (string)$mapelSelected === (string)$sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0 flex-1 basis-28">
                <select name="tingkat" id="filter-tingkat" aria-label="Filter kelas" class="w-full {{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">— Semua Kelas —</option>
                    @foreach ($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string)$tingkatSelected === (string)$t ? 'selected' : '' }}>Kls {{ $tingkatLabel($t) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0 flex-1 basis-36">
                <select name="semester" id="filter-semester" aria-label="Filter semester" class="w-full {{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">— Semua Semester —</option>
                    @foreach ($semesters as $s)
                        <option value="{{ $s->id }}" {{ (string)$semesterSelected === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0 flex-1 basis-32">
                <select name="approval_status" id="filter-approval" aria-label="Filter status persetujuan" class="w-full {{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">— Semua Persetujuan —</option>
                    <option value="draft" {{ ($approvalSelected ?? '') === 'draft' || $statusSelected === 'draft' ? 'selected' : '' }}>Draf</option>
                    <option value="approved" {{ ($approvalSelected ?? '') === 'approved' || $statusSelected === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ ($approvalSelected ?? '') === 'rejected' || $statusSelected === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>

            <div class="min-w-0 flex-1 basis-28">
                <select name="is_active" id="filter-active" aria-label="Filter status aktif" class="w-full {{ $inpSel }}" onchange="this.form.submit()">
                    <option value="">— Semua Status —</option>
                    <option value="1" {{ ($activeSelected ?? '') === '1' || $statusSelected === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ ($activeSelected ?? '') === '0' || $statusSelected === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Live Search Input -->
            <div class="min-w-0 flex-[1.6] basis-52">
                <div class="relative">
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text" id="live-search-tp" aria-label="Cari tujuan pembelajaran"
                           class="w-full {{ $inpSm }} pl-7 pr-8" placeholder="Cari TP, kode, mapel... ( / )" oninput="onLiveSearchInput()" autocomplete="off">
                    <button type="button" id="btn-clear-search" aria-label="Hapus pencarian" onclick="clearLiveSearch()" title="Hapus pencarian (Esc)"
                            class="absolute right-1.5 top-1/2 hidden -translate-y-1/2 rounded-full p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <i class="ri ri-close-circle-fill"></i>
                    </button>
                </div>
            </div>

            @php
                $hasActiveFilter = (!empty($mapelSelected) || !empty($tingkatSelected) || ($semesterSelected !== '' && $semesterSelected !== null) || !empty($statusSelected) || !empty($approvalSelected) || ($activeSelected !== '' && $activeSelected !== null) || (!empty($idGuruSelected) && ($isAdmin || $isPanitia)));
            @endphp
            @if ($hasActiveFilter)
            <div class="shrink-0">
                <a href="{{ route('cbt.guru.tujuan.index', ($isAdmin || $isPanitia) && $idGuruSelected > 0 ? ['id_guru' => $idGuruSelected] : []) }}"
                   class="{{ $btnBase }} border border-red-200 bg-white px-3 py-1.5 text-red-600 hover:border-red-300 hover:bg-red-50 focus-visible:ring-red-400"
                   title="Reset Semua Filter">
                    <i class="ri ri-arrow-go-back-line"></i>Reset Filter
                </a>
            </div>
            @endif

            <div class="ml-auto flex basis-full flex-wrap items-center justify-end gap-2 2xl:basis-auto">
                <a href="{{ route('cbt.guru.modul_ajar.index', !empty($mapelSelected) ? ['subject_id' => $mapelSelected] : []) }}"
                   class="{{ $btnBase }} border border-emerald-500/30 bg-emerald-50 px-3 py-1.5 text-emerald-700 hover:bg-emerald-100 focus-visible:ring-emerald-400"
                   title="Susun Modul Ajar / RPM dari TP">
                    <i class="ri-book-open-line"></i>Modul Ajar
                </a>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600"
                      id="filterActiveBadge" title="Jumlah TP yang cocok dengan filter saat ini">
                    <i class="ri ri-list-check-2" aria-hidden="true"></i><span id="tp-count-badge" class="font-bold text-slate-800">{{ $tujuanList->count() }}</span> TP ditemukan
                </span>
            </div>
        </form>
    </div>

    <!-- Filter Chips — filter aktif tampil dekat toolbar agar mudah dilepas satu per satu -->
    <div class="flex items-center gap-2 overflow-auto border-b border-line bg-surface px-4 py-2" id="tp-filter-chips" style="display:none;">
        <small class="whitespace-nowrap font-semibold text-slate-500">Filter aktif:</small>
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('all')" title="Hapus semua filter">
            Semua <span class="tp-filter-chip-remove" aria-hidden="true">×</span>
        </button>
        @if (!empty($mapelSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('mapel')" title="Hapus filter mata pelajaran">
            Mapel: {{ $subjects->firstWhere('id', $mapelSelected)?->name ?? '—' }} <span class="tp-filter-chip-remove" aria-hidden="true">×</span>
        </button>
        @endif
        @if (!empty($tingkatSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('tingkat')" title="Hapus filter kelas">
            Kelas {{ $tingkatLabel($tingkatSelected) }} <span class="tp-filter-chip-remove" aria-hidden="true">×</span>
        </button>
        @endif
        @if (!empty($semesterSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('semester')" title="Hapus filter semester">
            {{ $semesters->firstWhere('id', $semesterSelected)?->semester ?? $semesterSelected }} ({{ $semesters->firstWhere('id', $semesterSelected)?->academicYear?->year ?? '' }}) <span class="tp-filter-chip-remove" aria-hidden="true">×</span>
        </button>
        @endif
        @if (!empty($statusSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('status')" title="Hapus filter status">
            {{ ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$statusSelected] ?? $statusSelected }} <span class="tp-filter-chip-remove" aria-hidden="true">×</span>
        </button>
        @endif
        @if ($idGuruSelected > 0 && ($isAdmin || $isPanitia))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('guru')" title="Hapus filter guru">
            Guru: {{ App\Models\Teacher::find($idGuruSelected)?->name ?? '' }} <span class="tp-filter-chip-remove" aria-hidden="true">×</span>
        </button>
        @endif
    </div>



