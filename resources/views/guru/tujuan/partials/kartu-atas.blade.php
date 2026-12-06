<!-- Main Card Container -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-primary-50 text-primary-600">
                    <i class="ri ri-book-open-line text-xl"></i>
                </span>
                <div>
                    <h5 class="text-base font-bold text-slate-800">Data Tujuan Pembelajaran</h5>
                    <p class="text-xs text-slate-500">Rumuskan TP yang terukur sesuai pembelajaran mendalam</p>
                </div>
            </div>

            <!-- Bulk Actions Toolbar (Muncul saat ada checkbox terpilih) -->
            <div id="bulk-actions" class="hidden items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1">
                <span class="text-xs font-semibold text-slate-500">
                    <span id="count-checked" class="font-bold text-primary-600">0</span> dipilih:
                </span>
                <button type="button" class="{{ $btnPill }} bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500 whitespace-nowrap" onclick="bulkToggleStatus('aktif')" title="Aktifkan TP Terpilih">
                    <i class="ri ri-checkbox-circle-line"></i>Aktifkan
                </button>
                <button type="button" class="{{ $btnPill }} bg-slate-600 text-white hover:bg-slate-700 focus-visible:ring-slate-400 whitespace-nowrap" onclick="bulkToggleStatus('nonaktif')" title="Nonaktifkan TP Terpilih">
                    <i class="ri ri-close-circle-line"></i>Nonaktifkan
                </button>
                <button id="btn-bulk-delete" type="button" class="{{ $btnPill }} bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-400 whitespace-nowrap" onclick="bulkDelete()" title="Hapus TP Terpilih">
                    <i class="ri ri-delete-bin-line"></i>Hapus
                </button>
                <button type="button" class="inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-200 hover:text-slate-700" onclick="clearTpSelection()" title="Batalkan pilihan">
                    <i class="ri ri-close-line"></i>
                </button>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <!-- Dropdown Ekspor & Impor -->
            <div class="relative" x-data="{ open: false }">
                <button class="{{ $btnGhost }}" type="button" @click="open = !open" @click.outside="open = false" :aria-expanded="open.toString()">
                    <i class="ri ri-arrow-up-down-line"></i>Ekspor / Impor
                    <i class="ri ri-arrow-down-s-line text-[0.6rem] opacity-70"></i>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     class="absolute right-0 z-50 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-2 text-[0.85rem] shadow-xl">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Ekspor Data</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.export_pdf') }}{{ $exportQs }}" target="_blank">
                        <i class="ri ri-file-pdf-2-line text-red-600"></i>Ekspor Dokumen PDF
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.export') }}{{ $exportQs }}" target="_blank">
                        <i class="ri ri-file-excel-2-line text-emerald-600"></i>Ekspor Excel (.xlsx)
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.alut_export') }}" target="_blank" title="Dokumen ATP/Sebaran Materi dari TP yang sudah dialokasikan JP">
                        <i class="ri ri-route-line text-violet-600"></i>Ekspor ATP/Sebaran Materi (ATP)
                    </a>
                    <hr class="my-1 border-slate-200">
                    <p class="px-3 pb-1 pt-1 text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">Impor &amp; Template</p>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="javascript:void(0)" onclick="openImportModal()">
                        <i class="ri ri-upload-line text-primary-600"></i>Impor TP dari CSV / Excel
                    </a>
                    <a class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-slate-700 transition hover:bg-slate-50" href="{{ route('cbt.guru.tujuan.template') }}">
                        <i class="ri ri-download-line text-slate-500"></i>Unduh Format Template Excel
                    </a>
                </div>
            </div>

            <!-- Salin TP -->
            <button type="button" class="{{ $btnBase }} border border-sky-300 bg-white px-3 py-1.5 text-sky-700 hover:bg-sky-50 focus-visible:ring-sky-400" onclick="openCopyModal()" title="Salin TP dari Semester Lain">
                <i class="ri ri-file-copy-line"></i>Salin TP
            </button>

            <!-- Generate AI (CP 046) -->
            <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-primary-500/10 px-3 py-1.5 text-primary-700 hover:bg-primary-500/20 focus-visible:ring-primary-500 dark:text-primary-300" onclick="openAiTpModal()" title="Generate Tujuan Pembelajaran dengan AI sesuai CP 046">
                <i class="ri ri-star-smile-line"></i>Generate AI
            </button>

            <!-- Modal ATP/Sebaran Materi AI dari TP terpilih -->
            <button type="button" class="{{ $btnBase }} border border-violet-300 bg-violet-50 px-3 py-1.5 text-violet-700 hover:bg-violet-100 focus-visible:ring-violet-400" onclick="openAlutModal()" title="Susun ATP/Sebaran Materi dari TP yang dicentang">
                <i class="ri ri-route-line"></i>ATP/Sebaran Materi
            </button>
            <button type="button" class="{{ $btnBase }} border border-violet-300 bg-white px-3 py-1.5 text-violet-700 hover:bg-violet-50 focus-visible:ring-violet-400" onclick="openAtpManual()" title="Susun urutan, JP, dan semester ATP secara manual dari TP yang dicentang">
                <i class="ri ri-table-line"></i>ATP Manual
            </button>

            <!-- Tambah TP Utama -->
            <button type="button" class="{{ $btnBase }} bg-primary-600 px-3.5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" onclick="modalAdd()" id="btn-tambah-tp">
                <i class="ri ri-add-line"></i>Tambah TP
            </button>
        </div>
    </div>

    <!-- Filter Toolbar & Live Search -->
    <div class="border-b border-slate-200 bg-slate-50/75 px-4 py-2.5">
        <form action="{{ route('cbt.guru.tujuan.index') }}" method="get" id="filter-form" class="flex flex-wrap items-center gap-2">
            @if ($isAdmin || $isPanitia)
            {{-- Pemilihan guru ditangani oleh selector di kanan atas (page-actions) --}}
            <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">
            @endif

            <div>
                <select name="mapel_id" id="filter-mapel" aria-label="Filter mata pelajaran" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:160px;">
                    <option value="">— Semua Mapel —</option>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ (string)$mapelSelected === (string)$sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="tingkat" id="filter-tingkat" aria-label="Filter kelas" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:110px;">
                    <option value="">— Semua Kelas —</option>
                    @foreach ($tingkatList as $t)
                        <option value="{{ $t }}" {{ (string)$tingkatSelected === (string)$t ? 'selected' : '' }}>Kls {{ $tingkatLabel($t) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="semester" id="filter-semester" aria-label="Filter semester" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:125px;">
                    <option value="">— Semua Semester —</option>
                    @foreach ($semesters as $s)
                        <option value="{{ $s->id }}" {{ (string)$semesterSelected === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="status" id="filter-status" aria-label="Filter status" class="{{ $inpSel }}" onchange="this.form.submit()" style="min-width:110px;">
                    <option value="">— Status —</option>
                    <option value="aktif" {{ $statusSelected === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ $statusSelected === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    <option value="draft" {{ $statusSelected === 'draft' ? 'selected' : '' }}>Draf</option>
                    <option value="approved" {{ $statusSelected === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ $statusSelected === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>

            <!-- Live Search Input -->
            <div>
                <div class="relative">
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text" id="live-search-tp" aria-label="Cari tujuan pembelajaran"
                           class="{{ $inpSm }} pl-7 pr-8" placeholder="Cari TP, kode, mapel... ( / )" oninput="onLiveSearchInput()" style="min-width:200px;" autocomplete="off">
                    <button type="button" id="btn-clear-search" onclick="clearLiveSearch()" title="Hapus pencarian (Esc)"
                            class="absolute right-1.5 top-1/2 hidden -translate-y-1/2 rounded-full p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <i class="ri ri-close-circle-fill"></i>
                    </button>
                </div>
            </div>

            @php
                $hasActiveFilter = (!empty($mapelSelected) || !empty($tingkatSelected) || ($semesterSelected !== '' && $semesterSelected !== null) || !empty($statusSelected) || (!empty($idGuruSelected) && ($isAdmin || $isPanitia)));
            @endphp
            @if ($hasActiveFilter)
            <div>
                <a href="{{ route('cbt.guru.tujuan.index', ($isAdmin || $isPanitia) && $idGuruSelected > 0 ? ['id_guru' => $idGuruSelected] : []) }}" class="{{ $btnPill }} border border-red-300 bg-white text-red-600 hover:bg-red-50 focus-visible:ring-red-400" title="Reset Semua Filter">
                    <i class="ri ri-arrow-go-back-line mr-1"></i>Reset Filter
                </a>
            </div>
            @endif
            
            <div class="ml-auto flex flex-wrap items-center gap-2">
                @if(!empty($mapelSelected))
                    <a href="{{ route('cbt.guru.modul_ajar.analisis_cp.export_docx', array_filter(['subject_id' => $mapelSelected, 'teacher_id' => ($idGuruSelected ?? 0) > 0 ? $idGuruSelected : null])) }}"
                       class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                       title="Unduh DOCX Analisis CP, TP, dan ATP">
                        <i class="ri-file-word-2-line text-blue-600"></i> DOCX CP-ATP
                    </a>
                @endif
                <a href="{{ route('cbt.guru.modul_ajar.index', !empty($mapelSelected) ? ['subject_id' => $mapelSelected] : []) }}"
                   class="inline-flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                   title="Susun Modul Ajar / RPM dari TP">
                    <i class="ri-book-open-line"></i> Modul Ajar
                </a>
                <span class="inline-flex items-center gap-1 rounded-full border border-primary-500/30 bg-primary-50 px-3 py-2 text-xs font-semibold text-primary-700" id="filterActiveBadge">
                    <i class="ri ri-filter-fill mr-1"></i><span id="tp-count-badge">{{ $tujuanList->count() }}</span> TP Ditemukan
                </span>
            </div>
        </form>
    </div>

    @if (!empty($stats))
    <!-- Strip ringkasan: sebaran TP per mapel + filter cepat -->
    <div class="px-3 py-2 border-b bg-white flex items-center gap-2 overflow-auto" id="tp-stats-strip">
        <small class="text-slate-500 font-semibold whitespace-nowrap"><i class="ri ri-pie-chart-line mr-1"></i>Ringkasan:</small>
        <button type="button" class="tp-chip {{ empty($mapelSelected) ? 'active' : '' }}" onclick="filterByMapel('')" title="Tampilkan semua mapel">
            Semua <span class="tp-chip-n">{{ $tujuanList->count() }}</span>
        </button>
        @foreach ($stats as $mid => $s)
            <button type="button" class="tp-chip {{ ((string)$mapelSelected === (string)$mid) ? 'active' : '' }}" onclick="filterByMapel('{{ $mid }}')" title="Tampilkan TP {{ $s['nama'] }}">
                {{ $s['nama'] }} <span class="tp-chip-n">{{ $s['count'] }}</span>
            </button>
        @endforeach
    </div>
    @endif

    @include("guru.tujuan.partials.cakupan-cp")

