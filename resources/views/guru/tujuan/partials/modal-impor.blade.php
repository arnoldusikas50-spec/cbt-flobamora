<!-- Modal Import CSV / Excel -->
<div id="modalImport" role="dialog" aria-modal="true" aria-labelledby="modalImportTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalImport'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-lg">
        <form id="formImport" enctype="multipart/form-data">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}" id="modalImportTitle"><i class="ri ri-file-excel-2-line text-emerald-600" aria-hidden="true"></i>Import TP dari CSV / Excel</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h6 class="mb-1 text-xs font-bold text-slate-800">Template Excel Resmi</h6>
                            <small class="text-slate-500">Gunakan format template agar import berjalan lancar</small>
                        </div>
                        <a href="{{ route('cbt.guru.tujuan.template') }}" class="{{ $btnGhost }} border-emerald-300 text-emerald-700 hover:bg-emerald-50 focus-visible:ring-emerald-400">
                            <i class="ri ri-download-line"></i>Unduh Template
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Mata Pelajaran Target <span class="text-red-600">*</span></label>
                    <select name="mapel_id" id="import-id-mapel" class="{{ $inp }}" required>
                        <option value="">&mdash; Pilih Mapel &mdash;</option>
                        @foreach ($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Pilih File (.xlsx / .csv / .txt) <span class="text-red-600">*</span></label>
                    <input type="file" name="file_csv" id="file_csv" class="{{ $inp }} file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700" accept=".csv, .txt, .xlsx, .xls" required>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" id="btn-submit-import">
                    <i class="ri ri-upload-line"></i>Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>
