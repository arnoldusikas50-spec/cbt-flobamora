<!-- Modal ATP/Sebaran Materi AI dari TP terpilih -->
<div id="modalAlut" role="dialog" aria-modal="true" aria-labelledby="modalAlutTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAlut'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} flex max-h-[90vh] max-w-2xl flex-col transition-all duration-200">
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                    <i class="ri ri-route-line"></i>
                </span>
                <div>
                    <h5 class="{{ $modalTitle }}" id="modalAlutTitle">ATP/Sebaran Materi dengan AI</h5>
                    <p class="text-[0.7rem] text-slate-400">Mengurutkan TP terpilih ke semester & alokasi JP — rumusan TP tidak diubah.</p>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
        </div>

        <div class="{{ $modalBody }} min-h-0 flex-1 space-y-3 overflow-y-auto">
            <div id="alutSetup">
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label class="{{ $lbl }}" for="alutMapel">Mata Pelajaran</label>
                        <select id="alutMapel" class="{{ $inpSm }}"></select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="alutJp">Kuota JP Alokasi TP (80%)</label>
                        <input type="number" id="alutJp" class="{{ $inpSm }}" min="2" max="300" value="36">
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="alutCatatan">Catatan (opsional)</label>
                        <input type="text" id="alutCatatan" class="{{ $inpSm }}" placeholder="mis. semester ganjil lebih padat">
                    </div>
                </div>
                <div class="mt-2.5 rounded-xl border border-violet-200 bg-violet-50/70 p-2.5 text-[0.72rem] text-violet-900">
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label class="mb-0.5 block text-[0.65rem] font-semibold text-violet-700" for="alutJpMinggu">JP / Minggu</label>
                            <input type="number" id="alutJpMinggu" min="1" max="16" value="3" oninput="hitungKuotaAtp80()" class="w-20 rounded-lg border border-violet-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="mb-0.5 block text-[0.65rem] font-semibold text-violet-700" for="alutMingguEfektif">Minggu Efektif</label>
                            <input type="number" id="alutMingguEfektif" min="1" max="42" value="18" oninput="hitungKuotaAtp80()" class="w-24 rounded-lg border border-violet-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700">
                        </div>
                        <button type="button" onclick="hitungKuotaAtp80(true)" class="rounded-lg border border-violet-300 bg-white px-2.5 py-1 text-[0.7rem] font-semibold text-violet-700 transition hover:bg-violet-100">
                            <i class="ri ri-calculator-line mr-1"></i>Pakai 80% JP
                        </button>
                        <span id="alutKuotaInfo" class="ml-auto text-[0.7rem] font-medium text-violet-800"></span>
                    </div>
                </div>
                <p id="alutCount" class="mt-2 text-[0.72rem] text-slate-500"></p>
                <p class="mt-1 text-[0.68rem] text-amber-700"><i class="ri ri-error-warning-line mr-1"></i>Centang TP yang ingin disusun ATP/Sebaran Materinya pada tabel sebelum membuka modal ini.</p>
            </div>

            <div id="alutLoading" class="hidden items-center gap-2 rounded-xl border border-violet-200 bg-violet-50 px-3.5 py-3 text-[0.78rem] text-violet-800">
                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-violet-500 border-t-transparent"></span>
                Menyusun ATP/Sebaran Materi...
            </div>

            <div id="alutResult" class="hidden space-y-3"></div>
        </div>

        <div class="{{ $modalFoot }} shrink-0">
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Tutup</button>
            <button type="button" id="btnAlutGenerate" class="{{ $btnBase }} bg-violet-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-violet-700 focus-visible:ring-violet-500" onclick="runGenerateAlut()">
                <i class="ri ri-route-line"></i>ATP/Sebaran Materi
            </button>
        </div>
    </div>
</div>

<!-- Modal ATP Manual: urutkan, atur JP & semester sendiri -->
<div id="modalAtpManual" role="dialog" aria-modal="true" aria-labelledby="modalAtpManualTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAtpManual'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} flex max-h-[90vh] max-w-4xl flex-col">
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                    <i class="ri ri-table-line"></i>
                </span>
                <div>
                    <h5 class="{{ $modalTitle }}" id="modalAtpManualTitle">Susun ATP Manual</h5>
                    <p class="text-[0.7rem] text-slate-400">Atur urutan, JP, dan semester TP terpilih. Rumusan TP tidak diubah.</p>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
        </div>
        <div class="{{ $modalBody }} min-h-0 flex-1 overflow-y-auto">
            <div id="atpManualEmpty" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-[0.78rem] text-amber-800"></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[0.75rem]">
                    <thead>
                        <tr class="border-b text-[0.65rem] uppercase tracking-wide text-slate-400">
                            <th class="px-2 py-1.5">Kode</th>
                            <th class="px-2 py-1.5">TP</th>
                            <th class="px-2 py-1.5">Semester</th>
                            <th class="px-2 py-1.5">Urutan</th>
                            <th class="px-2 py-1.5">JP</th>
                        </tr>
                    </thead>
                    <tbody id="atpManualBody"></tbody>
                </table>
            </div>
        </div>
        <div class="{{ $modalFoot }} shrink-0">
            <button type="button" class="{{ $btnGhost }}" onclick="tampilkanRiwayatAtp()"><i class="ri ri-history-line"></i>Riwayat ATP</button>
            <div class="ml-auto flex gap-2">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="button" id="btnAtpManualDraft" class="{{ $btnGhost }} border-amber-300 text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-400" onclick="kirimAtpManual(false, true)"><i class="ri ri-draft-line"></i>Simpan Draft</button>
                <button type="button" id="btnAtpManualApply" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="kirimAtpManual(false)"><i class="ri ri-save-line"></i>Terapkan ATP</button>
            </div>
        </div>
    </div>
</div>
