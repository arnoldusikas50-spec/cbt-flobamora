    <!-- Toast Notification Container -->
    <div id="tp-toast-container"></div>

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
