<!-- Modal Salin TP dari Semester Lain -->
<div id="modalCopy" role="dialog" aria-modal="true" aria-labelledby="modalCopyTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalCopy'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-lg">
        <form id="formCopy">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }}" id="modalCopyTitle"><i class="ri ri-file-copy-line text-sky-600" aria-hidden="true"></i>Salin TP dari Semester Lain</h5>
                <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="{{ $modalBody }}">
                <div class="mb-3 rounded-xl border border-sky-300 bg-sky-50 p-3 text-sky-800">
                    <small><i class="ri ri-information-line mr-1"></i>Fitur ini akan menyalin seluruh TP pada Mapel &amp; Semester asal ke <strong>Semester aktif</strong> Anda.</small>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Pilih Mata Pelajaran <span class="text-red-600">*</span></label>
                    <select name="mapel_id" id="copy-id-mapel" class="{{ $inp }}" required>
                        <option value="">&mdash; Pilih Mapel &mdash;</option>
                        @foreach ($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Salin Dari Semester <span class="text-red-600">*</span></label>
                    <select name="semester_asal" id="copy-id-smt-source" class="{{ $inp }}" required>
                        @foreach ($semesters as $s)
                            <option value="{{ $s->id }}" {{ !$s->is_active ? 'selected' : '' }}>
                                {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnBase }} bg-sky-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-sky-700 focus-visible:ring-sky-500" id="btn-submit-copy">
                    <i class="ri ri-file-copy-line"></i>Proses Salin
                </button>
            </div>
        </form>
    </div>
</div>

