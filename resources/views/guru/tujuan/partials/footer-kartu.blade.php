    <!-- Toast Notification Container -->
    <div id="tp-toast-container"></div>

    <!-- Filter Chips — active filters shown as removable badges -->
    <div class="flex items-center gap-2 overflow-auto border-b border-slate-200 bg-white px-4 py-2" id="tp-filter-chips" style="display:none;">
        <small class="text-slate-500 font-semibold whitespace-nowrap">Aktif:</small>
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('all')" title="Hapus semua filter">
            Semua <span class="tp-filter-chip-remove" aria-label="Hapus filter semua">×</span>
        </button>
        @if (!empty($mapelSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('mapel')" title="Hapus filter mata pelajaran">
            Mapel: {{ $subjects->firstWhere('id', $mapelSelected)?->name ?? '—' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter mapel">×</span>
        </button>
        @endif
        @if (!empty($tingkatSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('tingkat')" title="Hapus filter kelas">
            Kelas {{ $tingkatSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter kelas">×</span>
        </button>
        @endif
        @if (!empty($semesterSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('semester')" title="Hapus filter semester">
            Semester {{ $semesters->firstWhere('id', $semesterSelected)?->semester ?? $semesterSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter semester">×</span>
        </button>
        @endif
        @if (!empty($statusSelected))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('status')" title="Hapus filter status">
            {{ ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'draft' => 'Draf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$statusSelected] ?? $statusSelected }} <span class="tp-filter-chip-remove" aria-label="Hapus filter status">×</span>
        </button>
        @endif
        @if ($idGuruSelected > 0 && ($isAdmin || $isPanitia))
        <button type="button" class="tp-filter-chip" onclick="removeTpFilter('guru')" title="Hapus filter guru">
            Guru: {{ App\Models\Teacher::find($idGuruSelected)?->name ?? '' }} <span class="tp-filter-chip-remove" aria-label="Hapus filter guru">×</span>
        </button>
        @endif
    </div>

    <!-- Card Footer: Pagination Controls & Information -->
    <div class="border-t border-slate-200 bg-white px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-3" id="tp-pagination-container">
            <!-- Showing info + Rows per page -->
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <div>
                    Menampilkan <span id="pagination-from" class="font-bold text-slate-800">0</span> – <span id="pagination-to" class="font-bold text-slate-800">0</span> dari <span id="pagination-total" class="font-bold text-slate-800">{{ $tujuanList->count() }}</span> data TP
                </div>
                <div class="flex items-center sm:ml-2">
                    <span>Tampilkan</span>
                    <select id="tp-per-page" aria-label="Jumlah baris per halaman" class="{{ $inpSel }} mx-1 inline-block w-auto" onchange="changeTpPageSize(this.value)">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="-1">Semua</option>
                    </select>
                    <span>baris</span>
                </div>
            </div>

            <!-- Pagination Navigation Buttons -->
            <nav aria-label="Navigasi Halaman Tujuan Pembelajaran">
                <ul class="flex flex-wrap items-center gap-1" id="tp-pagination-nav">
                    <!-- Populated dynamically via JS -->
                </ul>
            </nav>
        </div>
    </div>

    <div class="rounded-b-2xl border-t border-slate-200 bg-slate-50/60 p-3">
        <small class="flex items-center gap-2 text-slate-500">
            <i class="ri ri-information-fill text-primary-600"></i>
            <span>
                Rumuskan TP yang <strong>terukur</strong> (KKO + materi jelas) sesuai <strong>pembelajaran mendalam</strong>: berkesadaran, bermakna, menggembirakan.
            </span>
        </small>
    </div>
